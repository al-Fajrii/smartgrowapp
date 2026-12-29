#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include "driver/gpio.h"
#include "esp_timer.h"

// ============================================================================
// SMARTGROW — Firmware ESP32 DevKit V1 <-> Aplikasi Android APK (Supabase)
// Arsitektur Dual-Core Non-Blocking (Core 1: Sensor & Pompa ~100ms, Core 0: Cloud HTTPS)
// Disesuaikan 100% dengan panduan wiring breadboard (ESP32 mulai baris 1):
//   - Jalur 3.3V Kiri  : 3V3 (Baris 1 kiri) -> DHT22, Soil #1, Soil #2
//   - Jalur 5V Kanan   : LM2596 OUT+ -> VIN (j1), Relay VCC & COM K1, HC-SR04 VCC
//   - Common Ground    : Garis Biru Kanan <-> Garis Biru Kiri (LM2596 OUT-, ESP32 GND,
//                        Relay GND, Pompa-, HC-SR04 GND, Soil #1/#2 GND, DHT22 GND, R 2kΩ)
//
// Pemetaan Pin ESP32:
//   - D4  (Baris 5 kiri) : OUT / DATA DHT22 (Suhu Udara)
//   - D5  (Baris 8 kiri) : TRIG Ultrasonik HC-SR04
//   - D18 (Baris 9 kiri) : ECHO Ultrasonik HC-SR04 (via Voltage Divider 1kΩ & 2kΩ)
//   - D26 (Lubang j7)    : IN1 Modul Relay 2-Ch (Active-LOW, K1 COM=5V, NO=Pompa+, IN2 kosong)
//   - D35 (Lubang j11)   : AOUT Soil Moisture #2 (ADC1)
//   - D34 (Lubang j12)   : AOUT Soil Moisture #1 (ADC1)
//
// Library wajib di Arduino IDE:
//   - ArduinoJson (v7.x by Benoit Blanchon)
// ============================================================================

#if __has_include("secrets.h")
  #include "secrets.h"
#endif

#ifndef WIFI_SSID
  #define WIFI_SSID     "Sadewa 1"
#endif
#ifndef WIFI_PASSWORD
  #define WIFI_PASSWORD "srikandi205"
#endif
#ifndef SUPABASE_URL
  #define SUPABASE_URL  "https://wkpyoywawqqgokcnegvg.supabase.co"
#endif
#ifndef SUPABASE_KEY
  #define SUPABASE_KEY  "sb_publishable_9KE6wt3fLBDQF0DXHcT7Ng_CSej32eB"
#endif
#ifndef DEVICE_ID
  #define DEVICE_ID     "SG-LITE-001"
#endif
#ifndef DEVICE_TOKEN
  #define DEVICE_TOKEN  "sg-iot-token-2026-lite001"
#endif

// ============================================================================
// 1. PEMETAAN PIN PERANGKAT KERAS (ESP32 DEVKIT V1 MULAI BARIS 1)
// ============================================================================
#define PIN_DHT    4   // Baris 5 kiri  -> OUT / DATA DHT22
#define PIN_TRIG   5   // Baris 8 kiri  -> TRIG Ultrasonik HC-SR04
#define PIN_ECHO   18  // Baris 9 kiri  -> Titik tengah resistor 1kΩ & 2kΩ dari ECHO HC-SR04
#define PIN_RELAY  26  // Lubang j7     -> IN1 Modul Relay 2-Channel (IN2 kosong)
#define PIN_SOIL_2 35  // Lubang j11    -> AOUT Soil Moisture #2
#define PIN_SOIL_1 34  // Lubang j12    -> AOUT Soil Moisture #1

// Spinlock untuk pembacaan DHT22 native & pertukaran data aman antar Core 0 dan Core 1
static portMUX_TYPE dhtMux   = portMUX_INITIALIZER_UNLOCKED;
static portMUX_TYPE stateMux = portMUX_INITIALIZER_UNLOCKED;

// Modul Relay 2-Channel dengan jumper JD-VCC terpasang: Active-LOW (LOW = ON, HIGH = OFF)
constexpr bool RELAY_ACTIVE_LOW = true;
constexpr int  RELAY_ON         = RELAY_ACTIVE_LOW ? LOW : HIGH;
constexpr int  RELAY_OFF        = RELAY_ACTIVE_LOW ? HIGH : LOW;

// ============================================================================
// 2. PARAMETER KALIBRASI SENSOR & INTERVAL SINKRONISASI
// ============================================================================
// Kalibrasi Soil Moisture 3.3V (ubah sesuai nilai raw ADC di Serial Monitor)
const int SOIL_DRY_VAL     = 3100; // Nilai ADC saat probe kering di udara (0%)
const int SOIL_WET_VAL     = 1300; // Nilai ADC saat probe dicelup air (100%)
const int ADC_SAMPLE_COUNT = 5;    // Filter median 5 sampel cepat (~2.5ms) agar bebas noise pompa

// Kalibrasi Tangki Air Ultrasonik HC-SR04 (dalam cm)
const float TANK_HEIGHT_CM     = 13.0f; // Jarak maksimal dari mata sensor ke dasar tangki kosong (13 cm)
const float MIN_WATER_LEVEL_CM = 2.5f;  // Tinggi air < 2.5 cm (jarak > 10.5 cm) => "Empty" (Auto-Cutoff Pompa)
const float LOW_WATER_LEVEL_CM = 6.0f;  // Tinggi air < 6.0 cm (jarak > 7.0 cm)  => "Low"   (Segera Isi Air)
const uint8_t WATER_DEBOUNCE_COUNT = 2; // Konfirmasi 2 pembacaan (~200ms) agar anti-flicker & tetap cepat

// Interval operasional (responsif & non-blocking)
const unsigned long LOCAL_LOOP_MS       = 100;  // Loop sensor lokal & proteksi pompa tiap 100 ms (10 Hz)
const unsigned long DHT_MIN_INTERVAL_MS = 2500; // DHT22 wajib jeda >= 2 detik antar pembacaan
const unsigned long DEFAULT_SYNC_MS     = 2500; // Tarik kontrol & preset APK tiap 2.5 detik di Core 0
const unsigned long TELEMETRY_INTERVAL  = 8000; // Kirim rutin ke Supabase tiap 8 detik
const unsigned long FAST_PUSH_MIN_MS    = 1500; // Kirim cepat 1.5 detik jika sensor/air/pompa berubah

// ============================================================================
// 3. STATE SINKRONISASI ANTAR CORE (BEBAS ARDUINO STRING AGAR SPINLOCK-SAFE)
// ============================================================================
struct SmartGrowState {
  bool          pumpAuto        = true;
  bool          pumpOn          = false;
  bool          autoCutoffPump  = true;
  unsigned long pollIntervalMs  = DEFAULT_SYNC_MS;

  char          activePreset[32] = "selada";
  float         minTemp          = 18.0f;
  float         maxTemp          = 28.0f;
  float         minMoisture      = 60.0f; // Otomatis ikut preset APK (Selada/Pakcoy/Stroberi/Kustom)
  float         maxMoisture      = 80.0f;
};

struct LiveTelemetrySnapshot {
  bool  ready        = false;
  int   soil1        = 0;
  int   soil2        = 0;
  int   raw1         = 0;
  int   raw2         = 0;
  float avgSoil      = 0.0f;
  float airTempC     = 25.0f;
  float waterCm      = -1.0f;
  char  waterLevel[8] = "Safe";
  bool  pumpState    = false;
  int   dhtLastErr   = 0;
};

SmartGrowState        sharedState;
LiveTelemetrySnapshot sharedSnapshot;

bool pumpState            = false;
bool autoIrrigationActive = false;

unsigned long lastDhtReadTime = 0;

float lastValidTemp    = 25.0f;
bool  dhtHasReading    = false;
bool  dhtAttempted     = false;
int   dhtLastErr       = 0;

// Rolling 3-sample median buffer untuk HC-SR04 (1 ping per 100ms, nol delay 3x65ms)
float waterRing[3]     = { -1.0f, -1.0f, -1.0f };
int   waterRingCount   = 0;
int   waterRingIdx     = 0;
float lastValidWaterCm = -1.0f;
int   waterFailCount   = 0;

// Debounce status tangki air agar respons ~0.2 detik tanpa salah deteksi sesaat
char    confirmedWaterLevel[8] = "Safe";
char    pendingWaterLevel[8]   = "Safe";
uint8_t pendingWaterHits       = 0;

// ============================================================================
// 4. FUNGSI AKTUATOR & PEMBACAAN SENSOR TERFILTER (CORE 1 - CEPAT & NON-BLOCKING)
// ============================================================================
void setPump(bool on, bool forceWrite = false) {
  if (!forceWrite && pumpState == on) {
    return; // Hindari tulis ulang pin relay jika state tidak berubah
  }
  pumpState = on;
  if (RELAY_ACTIVE_LOW) {
    if (on) {
      // Tarik IN1 ke 0V (GND) agar kumparan Relay 5V aktif penuh
      pinMode(PIN_RELAY, OUTPUT);
      digitalWrite(PIN_RELAY, LOW);
    } else {
      // Lepas pin ke High-Z (INPUT) agar beda tegangan 5V-3.3V tidak membuat Relay 5V tetap menyala
      pinMode(PIN_RELAY, INPUT);
    }
  } else {
    pinMode(PIN_RELAY, OUTPUT);
    digitalWrite(PIN_RELAY, on ? HIGH : LOW);
  }
}

int readMedianAdc(int pin) {
  int samples[ADC_SAMPLE_COUNT];
  for (int i = 0; i < ADC_SAMPLE_COUNT; i++) {
    samples[i] = analogRead(pin);
    delayMicroseconds(500);
  }
  for (int i = 0; i < ADC_SAMPLE_COUNT - 1; i++) {
    for (int j = i + 1; j < ADC_SAMPLE_COUNT; j++) {
      if (samples[j] < samples[i]) {
        int tmp    = samples[i];
        samples[i] = samples[j];
        samples[j] = tmp;
      }
    }
  }
  return samples[ADC_SAMPLE_COUNT / 2];
}

int readSoilPercent(int pin, int* rawOut = nullptr) {
  int raw = readMedianAdc(pin);
  if (rawOut != nullptr) {
    *rawOut = raw;
  }
  int pct = map(raw, SOIL_DRY_VAL, SOIL_WET_VAL, 0, 100);
  return constrain(pct, 0, 100);
}

int64_t waitDhtLevel(int level, int64_t timeoutUs) {
  int64_t start = esp_timer_get_time();
  while (gpio_get_level((gpio_num_t)PIN_DHT) == level) {
    if ((esp_timer_get_time() - start) > timeoutUs) {
      return -1;
    }
  }
  return esp_timer_get_time() - start;
}

float readDht22TempNativeWithPulse(uint32_t startLowMs) {
  uint8_t data[5] = {0, 0, 0, 0, 0};

  // 1. Pastikan bus idle HIGH dulu 1 ms
  pinMode(PIN_DHT, INPUT_PULLUP);
  delay(1);

  // 2. Tarik LOW pakai pinMode(OUTPUT) + digitalWrite(LOW) agar GPIO matrix ESP32 Core 3.x aktif
  pinMode(PIN_DHT, OUTPUT);
  digitalWrite(PIN_DHT, LOW);
  delay(startLowMs);

  // 3. Lepas ke INPUT_PULLUP di luar critical section, lalu langsung baca respon + 40 bit
  pinMode(PIN_DHT, INPUT_PULLUP);

  int err = 0;
  portENTER_CRITICAL(&dhtMux);
  if (waitDhtLevel(1, 250) < 0) {
    err = 1; // Garis DATA tetap HIGH (DHT22 tidak merespons)
  } else if (waitDhtLevel(0, 150) < 0) {
    err = 2; // Garis DATA stuck LOW
  } else if (waitDhtLevel(1, 150) < 0) {
    err = 3; // Respon HIGH 80us timeout
  } else {
    for (int i = 0; i < 40; i++) {
      if (waitDhtLevel(0, 120) < 0) {
        err = 4;
        break;
      }
      int64_t highUs = waitDhtLevel(1, 150);
      if (highUs < 0) {
        err = 5;
        break;
      }
      data[i / 8] <<= 1;
      if (highUs > 45) {
        data[i / 8] |= 1;
      }
    }
  }
  portEXIT_CRITICAL(&dhtMux);

  if (err != 0) {
    dhtLastErr = err;
    return NAN;
  }

  uint8_t checksum = (uint8_t)(data[0] + data[1] + data[2] + data[3]);
  if (checksum != data[4]) {
    dhtLastErr = 6; // Checksum mismatch
    return NAN;
  }

  dhtLastErr = 0;
  int16_t rawTemp = ((data[2] & 0x7F) << 8) | data[3];
  float tempC = rawTemp * 0.1f;
  if (data[2] & 0x80) tempC = -tempC;
  return tempC;
}

float readDht22TempNative() {
  return readDht22TempNativeWithPulse(2);
}

float readAirTempC() {
  unsigned long now = millis();
  if (dhtAttempted && (now - lastDhtReadTime < DHT_MIN_INTERVAL_MS)) {
    return lastValidTemp;
  }
  dhtAttempted    = true;
  lastDhtReadTime = now;

  float t = readDht22TempNative();
  if (isnan(t) || t < -10.0f || t > 60.0f) {
    return lastValidTemp;
  }
  dhtHasReading = true;
  lastValidTemp = roundf(t * 10.0f) / 10.0f;
  return lastValidTemp;
}

float pingSingleWaterCm() {
  digitalWrite(PIN_TRIG, LOW);
  delayMicroseconds(2);
  digitalWrite(PIN_TRIG, HIGH);
  delayMicroseconds(10);
  digitalWrite(PIN_TRIG, LOW);

  // Timeout 15.000 us (~250 cm) cukup jauh untuk tangki 25 cm & memangkas stall hingga 50%
  long duration = pulseIn(PIN_ECHO, HIGH, 15000);
  if (duration == 0) {
    // Recovery khusus modul HC-SR04 clone yang macet (latch-up)
    pinMode(PIN_ECHO, OUTPUT);
    digitalWrite(PIN_ECHO, LOW);
    delay(2);
    pinMode(PIN_ECHO, INPUT);
    return -1.0f;
  }

  float distanceCm = (duration * 0.0343f) / 2.0f;
  // Rentang fisik HC-SR04 adalah 2 cm - 250 cm (< 2 cm biasanya noise/ghost echo)
  if (distanceCm < 2.0f || distanceCm > 250.0f) {
    return -1.0f;
  }

  float waterLevel = TANK_HEIGHT_CM - distanceCm;
  return constrain(waterLevel, 0.0f, TANK_HEIGHT_CM);
}

// 1 ping per iterasi (~100ms) dengan rolling median 3 sampel -> cepat, halus, anti-glitch
float readWaterLevelCmFast() {
  float v = pingSingleWaterCm();
  if (v < 0.0f) {
    waterFailCount++;
    if (waterFailCount <= 2 && lastValidWaterCm >= 0.0f) {
      return lastValidWaterCm; // Tahan singkat saat 1-2 ping gagal
    }
    return -1.0f;
  }

  waterFailCount = 0;
  waterRing[waterRingIdx] = v;
  waterRingIdx = (waterRingIdx + 1) % 3;
  if (waterRingCount < 3) {
    waterRingCount++;
  }

  float result = v;
  if (waterRingCount == 2) {
    result = (waterRing[0] + waterRing[1]) / 2.0f;
  } else if (waterRingCount == 3) {
    float s[3] = { waterRing[0], waterRing[1], waterRing[2] };
    for (int i = 0; i < 2; i++) {
      for (int j = i + 1; j < 3; j++) {
        if (s[j] < s[i]) {
          float tmp = s[i];
          s[i] = s[j];
          s[j] = tmp;
        }
      }
    }
    result = s[1];
  }

  lastValidWaterCm = result;
  return result;
}

// Konversi ketinggian air (cm) HC-SR04 -> enum database Supabase ('Safe' | 'Low' | 'Empty')
const char* mapWaterLevelRaw(float waterCm) {
  if (waterCm < 0.0f)               return "Safe";  // Abaikan timeout ultrasonik sementara
  if (waterCm < MIN_WATER_LEVEL_CM) return "Empty"; // < 2.5 cm (jarak > 10.5 cm) -> Tangki Kosong (Auto-Cutoff)
  if (waterCm < LOW_WATER_LEVEL_CM) return "Low";   // < 6.0 cm (jarak > 7.0 cm)  -> Segera Isi Air
  return "Safe";                                    // >= 6.0 cm (jarak <= 7.0 cm) -> Penuh / Aman
}

// Debounce 2 sampel berturut-turut (~200ms) agar pompa tidak bolak-balik ON/OFF karena riak air
const char* updateConfirmedWaterLevel(float waterCm) {
  const char* rawStatus = mapWaterLevelRaw(waterCm);
  if (strcmp(rawStatus, confirmedWaterLevel) == 0) {
    pendingWaterHits = 0;
    strlcpy(pendingWaterLevel, rawStatus, sizeof(pendingWaterLevel));
    return confirmedWaterLevel;
  }

  if (strcmp(rawStatus, pendingWaterLevel) == 0) {
    pendingWaterHits++;
  } else {
    strlcpy(pendingWaterLevel, rawStatus, sizeof(pendingWaterLevel));
    pendingWaterHits = 1;
  }

  if (pendingWaterHits >= WATER_DEBOUNCE_COUNT) {
    strlcpy(confirmedWaterLevel, rawStatus, sizeof(confirmedWaterLevel));
    pendingWaterHits = 0;
  }
  return confirmedWaterLevel;
}

// ============================================================================
// 5. LOGIKA OTOMATISASI & DRY-RUNNING PROTECTION (CORE 1 - TETAP JALAN OFFLINE)
// ============================================================================
void runPumpControl(float avgSoilPct, const char* waterLevel, const SmartGrowState& st) {
  // Prioritas 1: Proteksi Dry-Running jika air tangki habis ("Empty")
  if (strcmp(waterLevel, "Empty") == 0 && st.autoCutoffPump) {
    autoIrrigationActive = false;
    if (pumpState) {
      setPump(false);
      Serial.println("!!! [PROTEKSI] Air tangki kosong (Empty), pompa dimatikan paksa!");
    }
    return;
  }

  // Prioritas 2: Mode AUTO (Histeresis kelembaban tanah sesuai preset APK)
  if (st.pumpAuto) {
    if (avgSoilPct < st.minMoisture) {
      if (!autoIrrigationActive) {
        Serial.printf("AUTO: Media kering (%.1f%% < %.0f%%), pompa menyala.\n", avgSoilPct, st.minMoisture);
      }
      autoIrrigationActive = true;
    } else if (avgSoilPct >= st.maxMoisture) {
      if (autoIrrigationActive) {
        Serial.printf("AUTO: Media cukup lembab (%.1f%% >= %.0f%%), pompa mati.\n", avgSoilPct, st.maxMoisture);
      }
      autoIrrigationActive = false;
    }
    setPump(autoIrrigationActive || st.pumpOn);
  } else {
    // Mode MANUAL: otomasi nonaktif
    autoIrrigationActive = false;
    setPump(false);
  }
}

// ============================================================================
// 6. KOMUNIKASI 2 ARAH DENGAN SUPABASE CLOUD (CORE 0 - TIDAK MEMBLOKIR SENSOR!)
// ============================================================================
void addSupabaseHeaders(HTTPClient& http, bool includeWriteToken = false) {
  http.addHeader("apikey", SUPABASE_KEY);
  http.addHeader("Authorization", String("Bearer ") + SUPABASE_KEY);
  http.addHeader("Accept", "application/json");
  if (includeWriteToken) {
    http.addHeader("Content-Type", "application/json");
    http.addHeader("x-smartgrow-token", DEVICE_TOKEN);
  }
}

void syncFromMobileApk(WiFiClientSecure& client, HTTPClient& http) {
  if (WiFi.status() != WL_CONNECTED) return;

  SmartGrowState nextSt;
  portENTER_CRITICAL(&stateMux);
  nextSt = sharedState;
  portEXIT_CRITICAL(&stateMux);

  bool updated = false;

  // 1. Ambil status kontrol aktuator dari tabel device_controls
  String ctrlUrl = String(SUPABASE_URL) + "/rest/v1/device_controls?device_id=eq." + DEVICE_ID
                 + "&select=pump_on,pump_auto,auto_cutoff_pump,poll_interval_ms&limit=1";
  if (http.begin(client, ctrlUrl)) {
    addSupabaseHeaders(http, false);
    int code = http.GET();
    if (code == 200) {
      JsonDocument doc;
      if (!deserializeJson(doc, http.getString()) && doc.is<JsonArray>() && doc.size() > 0) {
        JsonObject c          = doc[0];
        nextSt.pumpOn         = c["pump_on"] | false;
        nextSt.pumpAuto       = c["pump_auto"].isNull() ? true : (bool)c["pump_auto"];
        nextSt.autoCutoffPump = c["auto_cutoff_pump"].isNull() ? true : (bool)c["auto_cutoff_pump"];
        unsigned long dbPoll  = c["poll_interval_ms"] | DEFAULT_SYNC_MS;
        if (dbPoll >= 2000 && dbPoll <= 30000) {
          nextSt.pollIntervalMs = dbPoll;
        }
        updated = true;
      }
    }
    http.end();
  }

  // 2. Ambil target ambang batas tanaman aktif dari tabel device_thresholds
  String thUrl = String(SUPABASE_URL) + "/rest/v1/device_thresholds?device_id=eq." + DEVICE_ID
               + "&select=preset_key,active_preset_slug,min_temp,max_temp,min_moisture,max_moisture&limit=1";
  if (http.begin(client, thUrl)) {
    addSupabaseHeaders(http, false);
    int code = http.GET();
    if (code == 200) {
      JsonDocument doc;
      if (!deserializeJson(doc, http.getString()) && doc.is<JsonArray>() && doc.size() > 0) {
        JsonObject t       = doc[0];
        const char* slug   = t["active_preset_slug"] | t["preset_key"] | "selada";
        strlcpy(nextSt.activePreset, slug, sizeof(nextSt.activePreset));
        nextSt.minTemp     = t["min_temp"] | 18.0f;
        nextSt.maxTemp     = t["max_temp"] | 28.0f;
        nextSt.minMoisture = t["min_moisture"] | 60.0f;
        nextSt.maxMoisture = t["max_moisture"] | 80.0f;
        updated = true;
      }
    }
    http.end();
  }

  if (updated) {
    portENTER_CRITICAL(&stateMux);
    sharedState = nextSt;
    portEXIT_CRITICAL(&stateMux);

    Serial.printf("[SYNC APK] Preset=%s (Suhu %.0f-%.0fC | Tanah %.0f-%.0f%%) | Mode=%s\n",
                  nextSt.activePreset, nextSt.minTemp, nextSt.maxTemp,
                  nextSt.minMoisture, nextSt.maxMoisture,
                  nextSt.pumpAuto ? "AUTO" : "MANUAL");
  }
}

void sendTelemetryToSupabase(WiFiClientSecure& client, HTTPClient& http, const LiveTelemetrySnapshot& snap) {
  if (WiFi.status() != WL_CONNECTED) return;

  String postUrl = String(SUPABASE_URL) + "/rest/v1/sensor_logs";
  if (http.begin(client, postUrl)) {
    addSupabaseHeaders(http, true);
    http.addHeader("Prefer", "return=minimal");

    JsonDocument body;
    body["device_id"]     = DEVICE_ID;
    body["ph_value"]      = 6.50; // Kompatibilitas skema DB (tidak ditampilkan di APK)
    body["tds_value"]     = 600;  // Kompatibilitas skema DB (tidak ditampilkan di APK)
    body["temperature"]   = serialized(String(snap.airTempC, 1));
    body["soil_moisture"] = serialized(String(snap.avgSoil, 1));
    body["water_level"]   = snap.waterLevel;

    String payload;
    serializeJson(body, payload);
    int httpCode = http.POST(payload);

    Serial.printf("[SUPABASE] Suhu=%.1fC | Tanah=%.1f%% | Air=%s -> HTTP %d\n",
                  snap.airTempC, snap.avgSoil, snap.waterLevel, httpCode);
    http.end();
  }
}

void cloudSyncTask(void* pvParameters) {
  (void)pvParameters;

  WiFiClientSecure client;
  client.setInsecure();
  HTTPClient http;
  http.setTimeout(8000);
  http.setReuse(true); // Reuse koneksi TLS agar tidak handshake ulang setiap request

  unsigned long lastSyncTime      = 0;
  unsigned long lastTelemetryTime = 0;
  unsigned long lastWifiRetryTime = 0;

  float prevTemp     = -99.0f;
  float prevMoisture = -99.0f;
  char  prevWl[8]    = "";
  bool  prevPump     = false;
  bool  hasPushed    = false;

  // Sinkronisasi awal segera setelah task mulai
  if (WiFi.status() == WL_CONNECTED) {
    syncFromMobileApk(client, http);
    lastSyncTime = millis();
  }

  for (;;) {
    unsigned long now = millis();

    // Driver WiFi sudah mengaktifkan setAutoReconnect(true); reset hanya jika gagal keras
    if (WiFi.status() == WL_NO_SSID_AVAIL || WiFi.status() == WL_CONNECT_FAILED) {
      if (now - lastWifiRetryTime >= 20000) {
        lastWifiRetryTime = now;
        WiFi.disconnect();
        WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
      }
    }

    if (WiFi.status() == WL_CONNECTED) {
      // Ambil snapshot terbaru dari Core 1 secara atomic
      LiveTelemetrySnapshot snap;
      unsigned long syncInterval = DEFAULT_SYNC_MS;
      portENTER_CRITICAL(&stateMux);
      snap         = sharedSnapshot;
      syncInterval = sharedState.pollIntervalMs;
      portEXIT_CRITICAL(&stateMux);

      if (syncInterval > 4000) {
        // Batasi maksimal 4 detik agar perintah dari APK tetap responsif
        syncInterval = 4000;
      }

      // 1. Kirim telemetri ke Supabase (cepat 1.5 dtk saat ada perubahan, rutin tiap 8 dtk)
      if (snap.ready) {
        bool significantChange = !hasPushed
                              || (fabs(snap.airTempC - prevTemp) >= 0.3f)
                              || (fabs(snap.avgSoil - prevMoisture) >= 2.0f)
                              || (strcmp(snap.waterLevel, prevWl) != 0)
                              || (snap.pumpState != prevPump);

        if ((significantChange && (now - lastTelemetryTime >= FAST_PUSH_MIN_MS))
            || !hasPushed
            || (now - lastTelemetryTime >= TELEMETRY_INTERVAL)) {
          lastTelemetryTime = now;
          prevTemp          = snap.airTempC;
          prevMoisture      = snap.avgSoil;
          strlcpy(prevWl, snap.waterLevel, sizeof(prevWl));
          prevPump          = snap.pumpState;
          hasPushed         = true;

          String dhtTag = (snap.dhtLastErr == 0) ? "" : (String("(DHT_E") + snap.dhtLastErr + ")");
          Serial.printf("[SENSOR] Soil1=%d%%(adc:%d) | Soil2=%d%%(adc:%d) | Avg=%.1f%% | Suhu=%.1fC%s | Air=%.1fcm(%s) | Pompa=%s\n",
                        snap.soil1, snap.raw1, snap.soil2, snap.raw2, snap.avgSoil, snap.airTempC,
                        dhtTag.c_str(),
                        snap.waterCm, snap.waterLevel, snap.pumpState ? "ON" : "OFF");

          sendTelemetryToSupabase(client, http, snap);
        }
      }

      // 2. Sinkronisasi preset & kontrol dari APK
      if (now - lastSyncTime >= syncInterval) {
        lastSyncTime = now;
        syncFromMobileApk(client, http);
      }
    }

    vTaskDelay(pdMS_TO_TICKS(150));
  }
}

// ============================================================================
// 7. KONEKSI WIFI, SETUP & LOOP UTAMA (CORE 1 - 100% RESPONSIF)
// ============================================================================
void setupWiFi() {
  Serial.println("[BOOT] 2. Menginisialisasi Wi-Fi...");
  WiFi.mode(WIFI_STA);
  delay(200);
  WiFi.setTxPower(WIFI_POWER_11dBm); // Kurangi lonjakan arus puncak Wi-Fi untuk mencegah Brownout
  WiFi.setSleep(false);
  WiFi.setAutoReconnect(true);

  Serial.printf("Menghubungkan ke WiFi: %s", WIFI_SSID);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 24) {
    delay(500);
    Serial.print(".");
    attempts++;
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWiFi Terhubung! IP: " + WiFi.localIP().toString());
  } else {
    wl_status_t st = WiFi.status();
    Serial.printf("\nWiFi gagal terhubung (status=%d). ", (int)st);
    if (st == WL_NO_SSID_AVAIL) {
      Serial.println("SSID tidak ditemukan! Pastikan Wi-Fi 2.4 GHz.");
    } else {
      Serial.println("Cek password / pastikan keamanan Wi-Fi WPA2.");
    }
  }
}

void setup() {
  // Set pin Relay OFF (High-Z) sejak awal agar pompa tidak menyala sesaat saat booting
  setPump(false, true);

  Serial.begin(115200);
  delay(500); // Beri waktu catu daya stabil sebelum inisialisasi sensor & Wi-Fi
  Serial.printf("\n[BOOT] 1. SmartGrow ESP32 dimulai... (reset_reason=%d)\n", (int)esp_reset_reason());
  analogReadResolution(12);
  analogSetAttenuation(ADC_11db);

  pinMode(PIN_SOIL_1, INPUT);
  pinMode(PIN_SOIL_2, INPUT);
  pinMode(PIN_DHT, INPUT_PULLUP);
  pinMode(PIN_TRIG, OUTPUT);
  pinMode(PIN_ECHO, INPUT);
  digitalWrite(PIN_TRIG, LOW);

  setupWiFi();

  // Jalankan komunikasi HTTPS Supabase di Core 0 agar loop() Core 1 tidak pernah terblokir
  xTaskCreatePinnedToCore(
    cloudSyncTask,
    "CloudSyncTask",
    8192,
    nullptr,
    1,
    nullptr,
    0
  );
  Serial.println("[BOOT] 3. Dual-Core aktif: Core 1 (Sensor/Pompa 100ms) | Core 0 (Supabase Sync)");
}

void loop() {
  // 1. Baca semua sensor secara cepat & non-blocking
  int         raw1       = 0;
  int         raw2       = 0;
  int         soil1      = readSoilPercent(PIN_SOIL_1, &raw1);
  int         soil2      = readSoilPercent(PIN_SOIL_2, &raw2);
  float       avgSoil    = (soil1 + soil2) / 2.0f;
  float       airTempC   = readAirTempC();
  float       waterCm    = readWaterLevelCmFast();
  const char* waterLevel = updateConfirmedWaterLevel(waterCm);

  // 2. Ambil target & mode terbaru dari Core 0 secara atomic
  SmartGrowState localState;
  portENTER_CRITICAL(&stateMux);
  localState = sharedState;
  portEXIT_CRITICAL(&stateMux);

  // 3. Jalankan kontrol pompa & proteksi dry-running langsung (~100ms respons!)
  runPumpControl(avgSoil, waterLevel, localState);

  // 4. Publikasikan snapshot terbaru ke Core 0 untuk dikirim ke Supabase
  portENTER_CRITICAL(&stateMux);
  sharedSnapshot.ready      = true;
  sharedSnapshot.soil1      = soil1;
  sharedSnapshot.soil2      = soil2;
  sharedSnapshot.raw1       = raw1;
  sharedSnapshot.raw2       = raw2;
  sharedSnapshot.avgSoil    = avgSoil;
  sharedSnapshot.airTempC   = airTempC;
  sharedSnapshot.waterCm    = waterCm;
  strlcpy(sharedSnapshot.waterLevel, waterLevel, sizeof(sharedSnapshot.waterLevel));
  sharedSnapshot.pumpState  = pumpState;
  sharedSnapshot.dhtLastErr = dhtLastErr;
  portEXIT_CRITICAL(&stateMux);

  delay(LOCAL_LOOP_MS);
}
