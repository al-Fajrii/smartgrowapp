#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include "driver/gpio.h"
#include "esp_timer.h"

// ============================================================================
// SMARTGROW — Firmware ESP32 DevKit V1 <-> Aplikasi Android APK (Supabase)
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
//   - DHT sensor library (by Adafruit) + Adafruit Unified Sensor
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

// Pembacaan DHT22 native ESP32 (anti Interrupt WDT timeout pada Arduino-ESP32 v3.x)
static portMUX_TYPE dhtMux = portMUX_INITIALIZER_UNLOCKED;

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
const int ADC_SAMPLE_COUNT = 9;    // Filter median 9 sampel agar bebas noise pompa

// Kalibrasi Tangki Air Ultrasonik HC-SR04 (dalam cm)
const float TANK_HEIGHT_CM     = 25.0f; // Jarak dari mata sensor ke dasar tangki kosong
const float MIN_WATER_LEVEL_CM = 4.0f;  // < 4 cm  => "Empty" (Auto-Cutoff Pompa)
const float LOW_WATER_LEVEL_CM = 10.0f; // < 10 cm => "Low"   (Segera Isi Air)

// Interval operasional
const unsigned long DHT_MIN_INTERVAL_MS = 2500;  // DHT22 wajib jeda >= 2 detik antar pembacaan
const unsigned long DEFAULT_SYNC_MS     = 5000;  // Sinkronisasi kontrol & preset dari APK
const unsigned long TELEMETRY_INTERVAL  = 15000; // Kirim rutin ke Supabase tiap 15 detik
const unsigned long FAST_PUSH_MIN_MS    = 4000;  // Kirim cepat jika ada perubahan signifikan

// ============================================================================
// 3. STATE SINKRONISASI DARI APK / SUPABASE
// ============================================================================
struct SmartGrowState {
  bool          pumpAuto        = true;
  bool          pumpOn          = false;
  bool          autoCutoffPump  = true;
  unsigned long pollIntervalMs  = DEFAULT_SYNC_MS;

  String        activePreset    = "selada";
  float         minTemp         = 18.0f;
  float         maxTemp         = 28.0f;
  float         minMoisture     = 60.0f; // Otomatis ikut preset APK (Selada/Pakcoy/Stroberi/Kustom)
  float         maxMoisture     = 80.0f;
} state;

bool pumpState            = false;
bool autoIrrigationActive = false;

unsigned long lastDhtReadTime   = 0;
unsigned long lastSyncTime      = 0;
unsigned long lastTelemetryTime = 0;
unsigned long lastWifiRetryTime = 0;

float  lastValidTemp    = 25.0f;
bool   dhtHasReading    = false;
bool   dhtAttempted     = false;
int    dhtLastErr       = 0;
float  lastValidWaterCm = -1.0f;
int    waterFailCount   = 0;
float  prevTemp      = -99.0f;
float  prevMoisture  = -99.0f;
String prevWl        = "";

// ============================================================================
// 4. FUNGSI AKTUATOR & PEMBACAAN SENSOR TERFILTER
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
    delay(4);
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

  long duration = pulseIn(PIN_ECHO, HIGH, 30000);
  if (duration == 0) {
    // Recovery khusus modul HC-SR04 clone yang macet (latch-up)
    pinMode(PIN_ECHO, OUTPUT);
    digitalWrite(PIN_ECHO, LOW);
    delay(2);
    pinMode(PIN_ECHO, INPUT);
    return -1.0f;
  }

  float distanceCm = (duration * 0.0343f) / 2.0f;
  // Rentang fisik HC-SR04 adalah 2 cm - 300 cm (< 2 cm biasanya noise/ghost echo)
  if (distanceCm < 2.0f || distanceCm > 300.0f) {
    return -1.0f;
  }

  float waterLevel = TANK_HEIGHT_CM - distanceCm;
  return constrain(waterLevel, 0.0f, TANK_HEIGHT_CM);
}

// Ambil 3 sampel ultrasonik (jeda 65 ms sesuai datasheet HC-SR04) lalu ambil median
float readWaterLevelCm() {
  float valid[3];
  int count = 0;
  for (int i = 0; i < 3; i++) {
    float v = pingSingleWaterCm();
    if (v >= 0.0f) {
      valid[count++] = v;
    }
    if (i < 2) delay(65);
  }

  if (count == 0) {
    waterFailCount++;
    if (waterFailCount <= 3 && lastValidWaterCm >= 0.0f) {
      return lastValidWaterCm; // Tahan pembacaan valid terakhir saat gangguan sesaat
    }
    return -1.0f;
  }

  waterFailCount = 0;
  float result = valid[0];
  if (count == 2) {
    result = (valid[0] + valid[1]) / 2.0f;
  } else if (count == 3) {
    for (int i = 0; i < 2; i++) {
      for (int j = i + 1; j < 3; j++) {
        if (valid[j] < valid[i]) {
          float tmp = valid[i];
          valid[i]  = valid[j];
          valid[j]  = tmp;
        }
      }
    }
    result = valid[1];
  }

  lastValidWaterCm = result;
  return result;
}

// Konversi ketinggian air (cm) HC-SR04 -> enum database Supabase ('Safe' | 'Low' | 'Empty')
String mapWaterLevelStatus(float waterCm) {
  if (waterCm < 0.0f)               return "Safe";  // Abaikan timeout ultrasonik sementara
  if (waterCm < MIN_WATER_LEVEL_CM) return "Empty"; // < 4 cm  -> Tangki Kosong (Auto-Cutoff)
  if (waterCm < LOW_WATER_LEVEL_CM) return "Low";   // < 10 cm -> Segera Isi Air
  return "Safe";                                    // >= 10 cm -> Penuh / Aman
}

// ============================================================================
// 5. KOMUNIKASI 2 ARAH DENGAN SUPABASE CLOUD (REST API)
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

void syncFromMobileApk() {
  if (WiFi.status() != WL_CONNECTED) return;

  WiFiClientSecure client;
  client.setInsecure();
  HTTPClient http;
  http.setTimeout(10000);

  // 1. Ambil status kontrol aktuator dari tabel device_controls
  String ctrlUrl = String(SUPABASE_URL) + "/rest/v1/device_controls?device_id=eq." + DEVICE_ID
                 + "&select=pump_on,pump_auto,auto_cutoff_pump,poll_interval_ms&limit=1";
  if (http.begin(client, ctrlUrl)) {
    addSupabaseHeaders(http, false);
    if (http.GET() == 200) {
      JsonDocument doc;
      if (!deserializeJson(doc, http.getString()) && doc.is<JsonArray>() && doc.size() > 0) {
        JsonObject c         = doc[0];
        state.pumpOn         = c["pump_on"] | false;
        state.pumpAuto       = c["pump_auto"].isNull() ? true : (bool)c["pump_auto"];
        state.autoCutoffPump = c["auto_cutoff_pump"].isNull() ? true : (bool)c["auto_cutoff_pump"];
        unsigned long dbPoll = c["poll_interval_ms"] | DEFAULT_SYNC_MS;
        if (dbPoll >= 3000 && dbPoll <= 30000) {
          state.pollIntervalMs = dbPoll;
        }
      }
    }
    http.end();
  }

  // 2. Ambil target ambang batas tanaman aktif dari tabel device_thresholds
  String thUrl = String(SUPABASE_URL) + "/rest/v1/device_thresholds?device_id=eq." + DEVICE_ID
               + "&select=preset_key,active_preset_slug,min_temp,max_temp,min_moisture,max_moisture&limit=1";
  if (http.begin(client, thUrl)) {
    addSupabaseHeaders(http, false);
    if (http.GET() == 200) {
      JsonDocument doc;
      if (!deserializeJson(doc, http.getString()) && doc.is<JsonArray>() && doc.size() > 0) {
        JsonObject t       = doc[0];
        const char* slug   = t["active_preset_slug"] | t["preset_key"] | "selada";
        state.activePreset = String(slug);
        state.minTemp      = t["min_temp"] | 18.0f;
        state.maxTemp      = t["max_temp"] | 28.0f;
        state.minMoisture  = t["min_moisture"] | 60.0f;
        state.maxMoisture  = t["max_moisture"] | 80.0f;
      }
    }
    http.end();
  }

  Serial.printf("[SYNC APK] Preset=%s (Suhu %.0f-%.0fC | Tanah %.0f-%.0f%%) | Mode=%s\n",
                state.activePreset.c_str(), state.minTemp, state.maxTemp,
                state.minMoisture, state.maxMoisture,
                state.pumpAuto ? "AUTO" : "MANUAL");
}

void sendTelemetryToSupabase(float airTempC, float avgSoilPct, const String& waterLevel) {
  if (WiFi.status() != WL_CONNECTED) return;

  WiFiClientSecure client;
  client.setInsecure();
  HTTPClient http;
  http.setTimeout(10000);

  String postUrl = String(SUPABASE_URL) + "/rest/v1/sensor_logs";
  if (http.begin(client, postUrl)) {
    addSupabaseHeaders(http, true);
    http.addHeader("Prefer", "return=minimal");

    JsonDocument body;
    body["device_id"]     = DEVICE_ID;
    body["ph_value"]      = 6.50; // Kompatibilitas skema DB (tidak ditampilkan di APK)
    body["tds_value"]     = 600;  // Kompatibilitas skema DB (tidak ditampilkan di APK)
    body["temperature"]   = serialized(String(airTempC, 1));
    body["soil_moisture"] = serialized(String(avgSoilPct, 1));
    body["water_level"]   = waterLevel;

    String payload;
    serializeJson(body, payload);
    int httpCode = http.POST(payload);

    Serial.printf("[SUPABASE] Suhu=%.1fC | Tanah=%.1f%% | Air=%s -> HTTP %d\n",
                  airTempC, avgSoilPct, waterLevel.c_str(), httpCode);
    http.end();
  }
}

// ============================================================================
// 6. LOGIKA OTOMATISASI & DRY-RUNNING PROTECTION (TETAP JALAN WALAU OFFLINE)
// ============================================================================
void runPumpControl(float avgSoilPct, const String& waterLevel) {
  // Prioritas 1: Proteksi Dry-Running jika air tangki habis ("Empty")
  if (waterLevel == "Empty" && state.autoCutoffPump) {
    autoIrrigationActive = false;
    if (pumpState) {
      setPump(false);
      Serial.println("!!! [PROTEKSI] Air tangki kosong (Empty), pompa dimatikan paksa!");
    }
    return;
  }

  // Prioritas 2: Mode AUTO (Histeresis kelembaban tanah sesuai preset APK)
  if (state.pumpAuto) {
    if (avgSoilPct < state.minMoisture) {
      if (!autoIrrigationActive) {
        Serial.printf("AUTO: Media kering (%.1f%% < %.0f%%), pompa menyala.\n", avgSoilPct, state.minMoisture);
      }
      autoIrrigationActive = true;
    } else if (avgSoilPct >= state.maxMoisture) {
      if (autoIrrigationActive) {
        Serial.printf("AUTO: Media cukup lembab (%.1f%% >= %.0f%%), pompa mati.\n", avgSoilPct, state.maxMoisture);
      }
      autoIrrigationActive = false;
    }
    setPump(autoIrrigationActive || state.pumpOn);
  } else {
    // Mode MANUAL: otomasi nonaktif
    autoIrrigationActive = false;
    setPump(false);
  }
}

// ============================================================================
// 7. KONEKSI WIFI, SETUP & LOOP UTAMA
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
  if (WiFi.status() == WL_CONNECTED) {
    syncFromMobileApk();
  }
}

void loop() {
  unsigned long now = millis();

  // Driver WiFi sudah mengaktifkan setAutoReconnect(true); hanya reset jika benar-benar gagal
  if (WiFi.status() == WL_NO_SSID_AVAIL || WiFi.status() == WL_CONNECT_FAILED) {
    if (now - lastWifiRetryTime >= 20000) {
      lastWifiRetryTime = now;
      WiFi.disconnect();
      WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    }
  }

  // 1. Baca semua sensor sesuai wiring breadboard
  int    raw1       = 0;
  int    raw2       = 0;
  int    soil1      = readSoilPercent(PIN_SOIL_1, &raw1);
  int    soil2      = readSoilPercent(PIN_SOIL_2, &raw2);
  float  avgSoil    = (soil1 + soil2) / 2.0f;
  float  airTempC   = readAirTempC();
  float  waterCm    = readWaterLevelCm();
  String waterLevel = mapWaterLevelStatus(waterCm);

  // 2. Jalankan kontrol pompa & proteksi dry-running (tetap aktif walau Wi-Fi offline)
  runPumpControl(avgSoil, waterLevel);                                          

  // 3. Sinkronisasi preset & kontrol dari APK sesuai poll_interval_ms
  if (WiFi.status() == WL_CONNECTED && (now - lastSyncTime >= state.pollIntervalMs)) {
    lastSyncTime = now;
    syncFromMobileApk();
    runPumpControl(avgSoil, waterLevel);
  }

  // 4. Kirim telemetri ke Supabase (rutin 15 dtk, atau cepat 4 dtk saat berubah signifikan)
  bool significantChange = (fabs(airTempC - prevTemp) >= 0.5f)
                        || (fabs(avgSoil - prevMoisture) >= 3.0f)
                        || (waterLevel != prevWl);

  if ((significantChange && (now - lastTelemetryTime >= FAST_PUSH_MIN_MS)) || (now - lastTelemetryTime >= TELEMETRY_INTERVAL)) {
    lastTelemetryTime = now;
    prevTemp          = airTempC;
    prevMoisture      = avgSoil;
    prevWl            = waterLevel;

    String dhtTag = (dhtLastErr == 0) ? "" : (String("(DHT_E") + dhtLastErr + ")");
    Serial.printf("[SENSOR] Soil1=%d%%(adc:%d) | Soil2=%d%%(adc:%d) | Avg=%.1f%% | Suhu=%.1fC%s | Air=%.1fcm(%s) | Pompa=%s\n",
                  soil1, raw1, soil2, raw2, avgSoil, airTempC,
                  dhtTag.c_str(),
                  waterCm, waterLevel.c_str(), pumpState ? "ON" : "OFF");

    sendTelemetryToSupabase(airTempC, avgSoil, waterLevel);
  }

  delay(500);
}
