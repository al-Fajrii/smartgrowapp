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

// Kalibrasi Tangki Air Ultrasonik HC-SR04 (dalam cm) — dengan Histeresis Anti-Chatter
const float   TANK_HEIGHT_CM         = 14.0f; // Jarak maksimal dari mata sensor ke dasar tangki kosong (14 cm)
const float   EMPTY_ENTER_CM         = 2.5f;  // Masuk "Empty" jika tinggi air < 2.5 cm (jarak > 11.5 cm)
const float   EMPTY_EXIT_CM          = 4.2f;  // Keluar dari "Empty" HANYA jika air diisi lagi >= 4.2 cm (histeresis +1.7 cm)
const float   LOW_ENTER_CM           = 6.5f;  // Masuk "Low" jika tinggi air < 6.5 cm (jarak > 7.5 cm)
const float   LOW_EXIT_CM            = 7.8f;  // Kembali "Safe" jika tinggi air >= 7.8 cm (histeresis +1.3 cm)
const uint8_t WATER_DEBOUNCE_DOWN    = 3;     // Konfirmasi 3 pembacaan (~0.3 dtk) saat air turun/habis
const uint8_t WATER_DEBOUNCE_RECOVER = 6;     // Konfirmasi 6 pembacaan (~0.6 dtk) saat keluar dari Empty/Low

// Interval operasional (responsif & non-blocking)
const unsigned long LOCAL_LOOP_MS       = 100;   // Loop sensor lokal & proteksi pompa tiap 100 ms (10 Hz)
const unsigned long PUMP_PULSE_ON_MS    = 1000;  // Siram berkala (Pulse): pompa ON 1 detik
const unsigned long PUMP_PULSE_OFF_MS   = 3000;  // Siram berkala (Pulse): jeda OFF 3 detik agar air meresap
const unsigned long LOW_WATER_CUTOFF_MS = 15000; // Jika air Menipis (Low) terus-menerus >= 15 dtk -> kunci pompa MATI sampai Safe
const unsigned long DHT_MIN_INTERVAL_MS = 2500;  // DHT22 wajib jeda >= 2 detik antar pembacaan
const unsigned long DEFAULT_SYNC_MS     = 2500;  // Tarik kontrol & preset APK tiap 2.5 detik di Core 0
const unsigned long TELEMETRY_INTERVAL  = 8000;  // Kirim rutin ke Supabase tiap 8 detik
const unsigned long FAST_PUSH_MIN_MS    = 1500;  // Kirim cepat 1.5 detik jika sensor/air/irigasi berubah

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
  bool  ready            = false;
  int   soil1            = 0;
  int   soil2            = 0;
  int   raw1             = 0;
  int   raw2             = 0;
  float avgSoil          = 0.0f;
  float airTempC         = 25.0f;
  float waterCm          = -1.0f;
  char  waterLevel[8]    = "Safe";
  bool  pumpState        = false;
  bool  irrigationActive = false;
  int   dhtLastErr       = 0;
};

SmartGrowState        sharedState;
LiveTelemetrySnapshot sharedSnapshot;

bool          pumpState            = false;
bool          autoIrrigationActive = false;
bool          pumpPulseActive      = false;
unsigned long pumpPulseStartMs     = 0;
unsigned long lowWaterSinceMs      = 0;
bool          lowWaterLockout      = false;

unsigned long lastDhtReadTime = 0;

float lastValidTemp    = 25.0f;
bool  dhtHasReading    = false;
bool  dhtAttempted     = false;
int   dhtLastErr       = 0;

// Rolling 5-sample median buffer untuk HC-SR04 (1 ping per 100ms, halus & anti pantulan dasar tangki)
const int WATER_RING_SIZE = 5;
float waterRing[WATER_RING_SIZE] = { -1.0f, -1.0f, -1.0f, -1.0f, -1.0f };
int   waterRingCount             = 0;
int   waterRingIdx               = 0;
float lastValidWaterCm           = -1.0f;
int   waterFailCount             = 0;

// Debounce + histeresis status tangki air agar pompa & status tidak bolak-balik Empty <-> Low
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
  static uint8_t dhtConsecErr = 0;
  // Coba pulsa standar 2 ms; jika macet DHT_E1, selang-seling pulsa 10 ms / 18 ms untuk membangunkan sensor
  uint32_t pulseMs = 2;
  if (dhtConsecErr >= 2) {
    pulseMs = (dhtConsecErr % 2 == 0) ? 10 : 18;
  }
  float t = readDht22TempNativeWithPulse(pulseMs);
  if (isnan(t)) {
    if (dhtConsecErr < 10) dhtConsecErr++;
  } else {
    dhtConsecErr = 0;
  }
  return t;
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

// 1 ping per iterasi (~100ms) dengan rolling median 5 sampel -> cepat, halus, anti-glitch
float readWaterLevelCmFast() {
  float v = pingSingleWaterCm();
  if (v < 0.0f) {
    waterFailCount++;
    if (waterFailCount <= 3 && lastValidWaterCm >= 0.0f) {
      return lastValidWaterCm; // Tahan singkat saat 1-3 ping gagal
    }
    return -1.0f;
  }

  waterFailCount = 0;
  waterRing[waterRingIdx] = v;
  waterRingIdx = (waterRingIdx + 1) % WATER_RING_SIZE;
  if (waterRingCount < WATER_RING_SIZE) {
    waterRingCount++;
  }

  float s[WATER_RING_SIZE];
  for (int i = 0; i < waterRingCount; i++) {
    s[i] = waterRing[i];
  }
  for (int i = 0; i < waterRingCount - 1; i++) {
    for (int j = i + 1; j < waterRingCount; j++) {
      if (s[j] < s[i]) {
        float tmp = s[i];
        s[i] = s[j];
        s[j] = tmp;
      }
    }
  }

  float result = (waterRingCount % 2 == 1)
    ? s[waterRingCount / 2]
    : (s[(waterRingCount / 2) - 1] + s[waterRingCount / 2]) / 2.0f;

  lastValidWaterCm = result;
  return result;
}

// Evaluasi status tangki air dengan Histeresis (mencegah bolak-balik Empty <-> Low & Low <-> Safe)
const char* evaluateWaterLevelWithHysteresis(float waterCm) {
  // Jika timeout ultrasonik sementara, PERTAHANKAN status terakhir (jangan pernah lompat jadi Safe!)
  if (waterCm < 0.0f) {
    return confirmedWaterLevel;
  }

  if (strcmp(confirmedWaterLevel, "Empty") == 0) {
    // Tetap Empty sampai air benar-benar diisi melewati EMPTY_EXIT_CM (4.2 cm)
    if (waterCm < EMPTY_EXIT_CM) return "Empty";
    if (waterCm < LOW_EXIT_CM)   return "Low";
    return "Safe";
  }

  if (strcmp(confirmedWaterLevel, "Low") == 0) {
    if (waterCm < EMPTY_ENTER_CM) return "Empty";
    if (waterCm >= LOW_EXIT_CM)   return "Safe";
    return "Low";
  }

  // Saat ini Safe
  if (waterCm < EMPTY_ENTER_CM) return "Empty";
  if (waterCm < LOW_ENTER_CM)   return "Low";
  return "Safe";
}

// Debounce asimetris: cepat turun ke Empty (~0.3 dtk), hati-hati saat naik kembali (~0.6 dtk)
const char* updateConfirmedWaterLevel(float waterCm) {
  const char* candidate = evaluateWaterLevelWithHysteresis(waterCm);
  if (strcmp(candidate, confirmedWaterLevel) == 0) {
    pendingWaterHits = 0;
    strlcpy(pendingWaterLevel, candidate, sizeof(pendingWaterLevel));
    return confirmedWaterLevel;
  }

  if (strcmp(candidate, pendingWaterLevel) == 0) {
    pendingWaterHits++;
  } else {
    strlcpy(pendingWaterLevel, candidate, sizeof(pendingWaterLevel));
    pendingWaterHits = 1;
  }

  bool isRecoveringFromEmpty = (strcmp(confirmedWaterLevel, "Empty") == 0);
  bool isGoingUp = isRecoveringFromEmpty || (strcmp(candidate, "Safe") == 0);
  uint8_t neededHits = isGoingUp ? WATER_DEBOUNCE_RECOVER : WATER_DEBOUNCE_DOWN;

  if (pendingWaterHits >= neededHits) {
    strlcpy(confirmedWaterLevel, candidate, sizeof(confirmedWaterLevel));
    pendingWaterHits = 0;
  }
  return confirmedWaterLevel;
}

// ============================================================================
// 5. LOGIKA OTOMATISASI & DRY-RUNNING PROTECTION (CORE 1 - TETAP JALAN OFFLINE)
// ============================================================================
void runPumpControl(float avgSoilPct, const char* waterLevel, const SmartGrowState& st) {
  unsigned long now = millis();

  // 1. Cek apakah air sudah diisi kembali (Safe) -> buka kunci & reset timer Low
  if (strcmp(waterLevel, "Safe") == 0) {
    lowWaterSinceMs = 0;
    if (lowWaterLockout) {
      lowWaterLockout = false;
      Serial.println("[PROTEKSI] Air tangki sudah terisi kembali (Safe), pompa boleh menyala lagi.");
    }
  }

  // 2. Evaluasi kebutuhan siram dari kelembaban tanah (histeresis preset APK)
  if (st.pumpAuto) {
    if (avgSoilPct < st.minMoisture) {
      if (!autoIrrigationActive && !lowWaterLockout && strcmp(waterLevel, "Empty") != 0) {
        Serial.printf("AUTO: Media kering (%.1f%% < %.0f%%), siram berkala ON 1 dtk / OFF 3 dtk aktif.\n",
                      avgSoilPct, st.minMoisture);
      }
      autoIrrigationActive = true;
    } else if (avgSoilPct >= st.maxMoisture) {
      if (autoIrrigationActive) {
        Serial.printf("AUTO: Media cukup lembab (%.1f%% >= %.0f%%), pompa mati.\n", avgSoilPct, st.maxMoisture);
      }
      autoIrrigationActive = false;
    }
  } else {
    autoIrrigationActive = false;
  }

  bool wantIrrigate = st.pumpAuto && (autoIrrigationActive || st.pumpOn);

  // 3. Timer 15 detik HANYA berjalan saat air Menipis (Low) DAN pompa sedang aktif menyiram
  if (strcmp(waterLevel, "Low") == 0) {
    if (wantIrrigate && !lowWaterLockout) {
      if (lowWaterSinceMs == 0) {
        lowWaterSinceMs = now;
      } else if (now - lowWaterSinceMs >= LOW_WATER_CUTOFF_MS) {
        lowWaterLockout = true;
        Serial.println("!!! [PROTEKSI] Menyiram saat air menipis >= 15 detik, pompa MATI TOTAL sampai air diisi (Safe)!");
      }
    } else if (!wantIrrigate) {
      // Tanah sudah lembab & pompa tidak menyiram -> reset timer agar tidak langsung terkunci
      lowWaterSinceMs = 0;
    }
  }

  // 4. Prioritas 1: Proteksi Dry-Running (air Habis "Empty" ATAU terkunci karena Low >= 15 detik)
  bool isWaterEmpty = (strcmp(waterLevel, "Empty") == 0);
  if ((isWaterEmpty || lowWaterLockout) && st.autoCutoffPump) {
    bool wasActive = (pumpState || pumpPulseActive);
    autoIrrigationActive = false;
    pumpPulseActive      = false;
    setPump(false);
    if (isWaterEmpty && wasActive) {
      Serial.println("!!! [PROTEKSI] Air tangki kosong (Empty), pompa dimatikan paksa!");
    }
    return;
  }

  // 5. Prioritas 2: Jalankan siram berkala (ON 1 dtk / OFF 3 dtk) jika butuh menyiram
  if (wantIrrigate) {
    if (!pumpPulseActive) {
      pumpPulseActive  = true;
      pumpPulseStartMs = now;
    }
    unsigned long cycleMs = PUMP_PULSE_ON_MS + PUMP_PULSE_OFF_MS;
    unsigned long elapsed = (now - pumpPulseStartMs) % cycleMs;
    setPump(elapsed < PUMP_PULSE_ON_MS);
  } else {
    pumpPulseActive = false;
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

  float prevTemp       = -99.0f;
  float prevMoisture   = -99.0f;
  char  prevWl[8]      = "";
  bool  prevIrrigation = false;
  bool  hasPushed      = false;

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
                              || (snap.irrigationActive != prevIrrigation);

        if ((significantChange && (now - lastTelemetryTime >= FAST_PUSH_MIN_MS))
            || !hasPushed
            || (now - lastTelemetryTime >= TELEMETRY_INTERVAL)) {
          lastTelemetryTime = now;
          prevTemp          = snap.airTempC;
          prevMoisture      = snap.avgSoil;
          strlcpy(prevWl, snap.waterLevel, sizeof(prevWl));
          prevIrrigation    = snap.irrigationActive;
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
  sharedSnapshot.ready            = true;
  sharedSnapshot.soil1            = soil1;
  sharedSnapshot.soil2            = soil2;
  sharedSnapshot.raw1             = raw1;
  sharedSnapshot.raw2             = raw2;
  sharedSnapshot.avgSoil          = avgSoil;
  sharedSnapshot.airTempC         = airTempC;
  sharedSnapshot.waterCm          = waterCm;
  strlcpy(sharedSnapshot.waterLevel, waterLevel, sizeof(sharedSnapshot.waterLevel));
  sharedSnapshot.pumpState        = pumpState;
  sharedSnapshot.irrigationActive = pumpPulseActive;
  sharedSnapshot.dhtLastErr       = dhtLastErr;
  portEXIT_CRITICAL(&stateMux);

  delay(LOCAL_LOOP_MS);
}
