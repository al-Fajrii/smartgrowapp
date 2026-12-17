#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <DHT.h>

// ============================================================================
// SMARTGROW — Firmware ESP32 <-> Aplikasi Android APK (Supabase Cloud)
// Pinout disesuaikan 100% dengan rangkaian fisik prototype (tanpa ubah pin):
//   - Soil Moisture #1 : GPIO 34 (ADC1)
//   - Soil Moisture #2 : GPIO 35 (ADC1)
//   - DHT22 Suhu Udara : GPIO 4
//   - HC-SR04 TRIG     : GPIO 5
//   - HC-SR04 ECHO     : GPIO 18 (via Voltage Divider)
//   - Relay Pompa IN1  : GPIO 26 (Active-LOW)
//
// Library wajib di Arduino IDE / PlatformIO:
//   - ArduinoJson (by Benoit Blanchon, v7.x)
//   - DHT sensor library (by Adafruit) + Adafruit Unified Sensor
// ============================================================================

#if __has_include("secrets.h")
  #include "secrets.h"
#endif

#ifndef WIFI_SSID
  #define WIFI_SSID     "NAMA_WIFI_ANDA"
#endif
#ifndef WIFI_PASSWORD
  #define WIFI_PASSWORD "PASSWORD_WIFI_ANDA"
#endif
#ifndef SUPABASE_URL
  #define SUPABASE_URL  "https://wkpyoywawqqgokcnegvg.supabase.co"
#endif
#ifndef SUPABASE_KEY
  #define SUPABASE_KEY  "ISI_SUPABASE_PUBLISHABLE_KEY_ANDA"
#endif
#ifndef DEVICE_ID
  #define DEVICE_ID     "SG-LITE-001"
#endif
#ifndef DEVICE_TOKEN
  #define DEVICE_TOKEN  "ISI_SMARTGROW_DEVICE_TOKEN_ANDA"
#endif

// ============================================================================
// 1. PEMETAAN PIN PERANGKAT KERAS (SESUAI WIRING FISIK, TIDAK DIUBAH)
// ============================================================================
#define PIN_SOIL_1 34  // AOUT Soil Moisture #1 (j12)
#define PIN_SOIL_2 35  // AOUT Soil Moisture #2 (j11)
#define PIN_DHT    4   // DATA DHT22 (Baris 5 kiri)
#define PIN_TRIG   5   // TRIG HC-SR04 (Baris 8 kiri)
#define PIN_ECHO   18  // ECHO HC-SR04 via Voltage Divider (Baris 9 kiri)
#define PIN_RELAY  26  // IN1 Modul Relay Pompa Air (j7)

#define DHTTYPE DHT22
DHT dht(PIN_DHT, DHTTYPE);

// Modul Relay 2-Channel umumnya Active-LOW (LOW = ON, HIGH = OFF)
constexpr bool RELAY_ACTIVE_LOW = true;
constexpr int  RELAY_ON         = RELAY_ACTIVE_LOW ? LOW : HIGH;
constexpr int  RELAY_OFF        = RELAY_ACTIVE_LOW ? HIGH : LOW;

// ============================================================================
// 2. PARAMETER KALIBRASI SENSOR & INTERVAL SINKRONISASI
// ============================================================================
// Kalibrasi Soil Moisture (ubah sesuai hasil uji di Serial Monitor)
const int SOIL_DRY_VAL     = 3100; // Nilai ADC saat kering di udara (0%)
const int SOIL_WET_VAL     = 1300; // Nilai ADC saat basah/tercelup air (100%)
const int ADC_SAMPLE_COUNT = 9;    // Filter median agar pembacaan stabil

// Kalibrasi Tangki Air Ultrasonik HC-SR04 (dalam cm)
const float TANK_HEIGHT_CM     = 25.0f; // Jarak sensor ke dasar tangki kosong
const float MIN_WATER_LEVEL_CM = 4.0f;  // < 4 cm  => "Empty" (Auto-Cutoff Pompa)
const float LOW_WATER_LEVEL_CM = 10.0f; // < 10 cm => "Low"   (Segera Isi Air)

// Interval sinkronisasi & pengiriman telemetri ke Supabase Cloud
const unsigned long DEFAULT_SYNC_MS    = 5000;  // Sinkronisasi kontrol & preset dari APK
const unsigned long TELEMETRY_INTERVAL = 15000; // Kirim rutin ke database tiap 15 detik
const unsigned long FAST_PUSH_MIN_MS   = 4000;  // Kirim cepat jika ada perubahan signifikan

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

unsigned long lastSyncTime      = 0;
unsigned long lastTelemetryTime = 0;
unsigned long lastWifiRetryTime = 0;

float  lastValidTemp = 25.0f;
float  prevTemp      = -99.0f;
float  prevMoisture  = -99.0f;
String prevWl        = "";

// ============================================================================
// 4. FUNGSI AKTUATOR & PEMBACAAN SENSOR
// ============================================================================
void setPump(bool on) {
  pumpState = on;
  digitalWrite(PIN_RELAY, on ? RELAY_ON : RELAY_OFF);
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

int readSoilPercent(int pin) {
  int raw = readMedianAdc(pin);
  int pct = map(raw, SOIL_DRY_VAL, SOIL_WET_VAL, 0, 100);
  return constrain(pct, 0, 100);
}

float readAirTempC() {
  float t = dht.readTemperature();
  if (isnan(t) || t < -10.0f || t > 60.0f) {
    return lastValidTemp;
  }
  lastValidTemp = roundf(t * 10.0f) / 10.0f;
  return lastValidTemp;
}

float readWaterLevelCm() {
  digitalWrite(PIN_TRIG, LOW);
  delayMicroseconds(2);
  digitalWrite(PIN_TRIG, HIGH);
  delayMicroseconds(10);
  digitalWrite(PIN_TRIG, LOW);

  long duration = pulseIn(PIN_ECHO, HIGH, 30000);
  if (duration == 0) return -1.0f; // Sensor tidak merespons

  float distanceCm = (duration * 0.0343f) / 2.0f;
  float waterLevel = TANK_HEIGHT_CM - distanceCm;
  return constrain(waterLevel, 0.0f, TANK_HEIGHT_CM);
}

// Konversi ketinggian air (cm) dari HC-SR04 ke enum database Supabase ('Safe' | 'Low' | 'Empty')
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

  String postUrl = String(SUPABASE_URL) + "/rest/v1/sensor_logs";
  if (http.begin(client, postUrl)) {
    addSupabaseHeaders(http, true);
    http.addHeader("Prefer", "return=minimal");

    JsonDocument body;
    body["device_id"]     = DEVICE_ID;
    body["ph_value"]      = 6.50; // Nilai kompatibilitas skema DB (tidak ditampilkan di APK)
    body["tds_value"]     = 600;  // Nilai kompatibilitas skema DB (tidak ditampilkan di APK)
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
    // Mode MANUAL: ikuti sakelar dari APK (atau mati saat manual nonaktif)
    autoIrrigationActive = false;
    setPump(false);
  }
}

// ============================================================================
// 7. KONEKSI WIFI, SETUP & LOOP UTAMA
// ============================================================================
void setupWiFi() {
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  Serial.print("Menghubungkan ke WiFi");
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 20) {
    delay(500);
    Serial.print(".");
    attempts++;
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWiFi Terhubung! IP: " + WiFi.localIP().toString());
  } else {
    Serial.println("\nWiFi gagal terhubung, berjalan dalam mode offline-safe.");
  }
}

void setup() {
  Serial.begin(115200);
  analogReadResolution(12);
  analogSetAttenuation(ADC_11db);

  dht.begin();

  pinMode(PIN_TRIG, OUTPUT);
  pinMode(PIN_ECHO, INPUT);
  pinMode(PIN_RELAY, OUTPUT);

  setPump(false); // Pastikan pompa mati saat booting
  setupWiFi();

  if (WiFi.status() == WL_CONNECTED) {
    syncFromMobileApk();
  }
}

void loop() {
  unsigned long now = millis();

  // Coba sambungkan ulang Wi-Fi secara berkala jika terputus (tanpa memblokir otomasi lokal)
  if (WiFi.status() != WL_CONNECTED && (now - lastWifiRetryTime >= 15000)) {
    lastWifiRetryTime = now;
    WiFi.reconnect();
  }

  // 1. Baca semua sensor fisik (pinout tetap sama)
  int    soil1      = readSoilPercent(PIN_SOIL_1);
  int    soil2      = readSoilPercent(PIN_SOIL_2);
  float  avgSoil    = (soil1 + soil2) / 2.0f;
  float  airTempC   = readAirTempC();
  float  waterCm    = readWaterLevelCm();
  String waterLevel = mapWaterLevelStatus(waterCm);

  // 2. Jalankan kontrol pompa & proteksi dry-running (tetap aktif walau Wi-Fi offline)
  runPumpControl(avgSoil, waterLevel);

  // 3. Sinkronisasi preset & sakelar dari APK sesuai poll_interval_ms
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

    Serial.printf("[SENSOR] Soil1=%d%% | Soil2=%d%% | Avg=%.1f%% | Suhu=%.1fC | Air=%.1fcm (%s) | Pompa=%s\n",
                  soil1, soil2, avgSoil, airTempC, waterCm, waterLevel.c_str(), pumpState ? "ON" : "OFF");

    sendTelemetryToSupabase(airTempC, avgSoil, waterLevel);
  }

  delay(500);
}
