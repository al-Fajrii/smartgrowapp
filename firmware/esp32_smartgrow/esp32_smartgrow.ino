#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <DHT.h>
#include <time.h>

// ============================================================================
// SMARTGROW IoT — Firmware Prototype Fisik ESP32 <-> Mobile APK (Supabase)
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
  #define SUPABASE_URL  "https://your_project_ref.supabase.co"
#endif
#ifndef SUPABASE_KEY
  #define SUPABASE_KEY  "your_supabase_publishable_anon_key"
#endif
#ifndef DEVICE_ID
  #define DEVICE_ID     "SG-LITE-001"
#endif
#ifndef DEVICE_TOKEN
  #define DEVICE_TOKEN  "your_device_secret_token"
#endif

// ============================================================================
// KONFIGURASI PIN SENSOR & AKTUATOR FISIK ESP32
// Sensor Aktif: Suhu Udara (DHT22), Kelembaban Tanah Kapasitif, Float Switch Air
// Aktuator Aktif: Pompa Penyiraman & Lampu Tanam (Grow Light)
// ============================================================================
constexpr int PIN_DHT_SENSOR      = 4;  // Sensor Suhu Udara DHT22 (atau ganti DHT11 di bawah)
#define       DHT_TYPE            DHT22

constexpr int PIN_SOIL_MOISTURE   = 32; // Modul Capacitive Soil Moisture v1.2 (0-100%) -> ADC1
constexpr int PIN_FLOAT_LOW       = 18; // Float Switch Atas (Air Menipis) -> GND (INPUT_PULLUP)
constexpr int PIN_FLOAT_EMPTY     = 19; // Float Switch Dasar (Air Habis)  -> GND (INPUT_PULLUP)

constexpr int PIN_RELAY_PUMP      = 26; // Ch 1: Pompa Penyiraman & Sirkulasi Air
constexpr int PIN_RELAY_LIGHT     = 27; // Ch 2: Lampu Tanam (Grow Light)

// Modul Relay Optocoupler fisik umumnya Active-LOW (LOW = Nyala, HIGH = Mati).
// Ubah ke false jika menggunakan modul SSR / MOSFET Active-HIGH.
constexpr bool RELAY_ACTIVE_LOW = true;
constexpr int  RELAY_ON         = RELAY_ACTIVE_LOW ? LOW : HIGH;
constexpr int  RELAY_OFF        = RELAY_ACTIVE_LOW ? HIGH : LOW;

// ============================================================================
// PARAMETER KALIBRASI SENSOR FISIK & INTERVAL SINKRONISASI
// ============================================================================
constexpr int   ADC_SAMPLE_COUNT        = 15;

// Kalibrasi Capacitive Soil Moisture v1.2 (ADC 12-bit: nilai kering di udara > nilai basah di air)
constexpr int   SOIL_ADC_AIR_DRY        = 3100;   // Nilai ADC saat probe kering di udara
constexpr int   SOIL_ADC_WATER_WET      = 1350;   // Nilai ADC saat probe dicelup air (100% basah)

// Interval operasional sistem fisik (ms)
constexpr unsigned long DEFAULT_SYNC_MS = 5000;   // Sinkronisasi sakelar & preset APK default
constexpr unsigned long TELEMETRY_MS    = 15000;  // Pengiriman rutin data sensor ke Supabase

DHT dht(PIN_DHT_SENSOR, DHT_TYPE);

struct SmartGrowState {
  bool          pumpOn            = true;
  bool          pumpAuto          = true;
  bool          growLightOn       = false;
  bool          growLightAuto     = true;
  int           lightOnHour       = 6;
  int           lightOffHour      = 20;
  bool          autoCutoffPump    = true;
  unsigned long pollIntervalMs    = DEFAULT_SYNC_MS;

  String        activePreset      = "selada";
  float         minTemp           = 18.0f;
  float         maxTemp           = 28.0f;
  float         minMoisture       = 60.0f;
  float         maxMoisture       = 80.0f;
} state;

bool autoIrrigationActive = false;

unsigned long lastSyncMs      = 0;
unsigned long lastTelemetryMs = 0;

float  lastValidTemp = 25.0f;
float  prevTemp      = -99.0f;
float  prevMoisture  = -99.0f;
String prevWl        = "";

// ============================================================================
// FILTER MEDIAN ADC & PEMBACAAN SENSOR FISIK
// ============================================================================
int readMedianAdc(int pin) {
  int samples[ADC_SAMPLE_COUNT];
  for (int i = 0; i < ADC_SAMPLE_COUNT; i++) {
    samples[i] = analogRead(pin);
    delay(6);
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

float readAirTemperatureC() {
  float t = dht.readTemperature();
  if (isnan(t) || t < -10.0f || t > 60.0f) {
    return lastValidTemp;
  }
  lastValidTemp = roundf(t * 10.0f) / 10.0f;
  return lastValidTemp;
}

float readSoilMoisturePct() {
  int   medianAdc = readMedianAdc(PIN_SOIL_MOISTURE);
  float pct       = ((float)(SOIL_ADC_AIR_DRY - medianAdc) / (float)(SOIL_ADC_AIR_DRY - SOIL_ADC_WATER_WET)) * 100.0f;
  if (pct < 0.0f)   pct = 0.0f;
  if (pct > 100.0f) pct = 100.0f;
  return roundf(pct * 10.0f) / 10.0f;
}

String readWaterLevel() {
  // Float switch terhubung ke GND (INPUT_PULLUP): LOW = sakelar tertutup (terpicu)
  bool isEmptyTriggered = (digitalRead(PIN_FLOAT_EMPTY) == LOW);
  bool isLowTriggered   = (digitalRead(PIN_FLOAT_LOW) == LOW);

  if (isEmptyTriggered) return "Empty";
  if (isLowTriggered)   return "Low";
  return "Safe";
}

// ============================================================================
// EVALUASI JADWAL FOTOPERIODE LAMPU TANAM (ZONA WAKTU WIB / UTC+7)
// ============================================================================
bool resolveEffectiveLightState() {
  if (!state.growLightAuto) {
    return state.growLightOn;
  }

  struct tm timeinfo;
  if (!getLocalTime(&timeinfo, 50)) {
    return state.growLightOn;
  }

  int curHour = timeinfo.tm_hour;
  int onH     = state.lightOnHour;
  int offH    = state.lightOffHour;

  if (onH == offH) return true;
  if (onH < offH)  return (curHour >= onH && curHour < offH);
  return (curHour >= onH || curHour < offH);
}

// ============================================================================
// KOMUNIKASI DUA ARAH DENGAN SUPABASE CLOUD (REST API)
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

  // 1. Ambil status kontrol aktuator, mode siram otomatis, & jadwal lampu dari APK
  String ctrlUrl = String(SUPABASE_URL) + "/rest/v1/device_controls?device_id=eq." + DEVICE_ID
                 + "&select=pump_on,pump_auto,grow_light_on,grow_light_auto,light_on_hour,light_off_hour,"
                 + "auto_cutoff_pump,poll_interval_ms&limit=1";
  if (http.begin(client, ctrlUrl)) {
    addSupabaseHeaders(http, false);
    if (http.GET() == 200) {
      JsonDocument doc;
      if (!deserializeJson(doc, http.getString()) && doc.is<JsonArray>() && doc.size() > 0) {
        JsonObject c         = doc[0];
        state.pumpOn         = c["pump_on"] | true;
        state.pumpAuto       = c["pump_auto"].isNull() ? true : (bool)c["pump_auto"];
        state.growLightOn    = c["grow_light_on"] | false;
        state.growLightAuto  = c["grow_light_auto"] | true;
        state.lightOnHour    = c["light_on_hour"] | 6;
        state.lightOffHour   = c["light_off_hour"] | 20;
        state.autoCutoffPump = c["auto_cutoff_pump"] | true;
        unsigned long dbPoll = c["poll_interval_ms"] | DEFAULT_SYNC_MS;
        if (dbPoll >= 3000 && dbPoll <= 30000) {
          state.pollIntervalMs = dbPoll;
        }
      }
    }
    http.end();
  }

  // 2. Ambil target ambang batas tanaman (Suhu Udara & Kelembaban Tanah) dari APK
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

  Serial.printf("[SYNC APK] Preset=%s (Suhu %.1f-%.1fC | Tanah %.0f-%.0f%%) | ModePompa=%s | Lampu=%s\n",
                state.activePreset.c_str(), state.minTemp, state.maxTemp,
                state.minMoisture, state.maxMoisture,
                state.pumpAuto ? "AUTO" : (state.pumpOn ? "MANUAL-ON" : "MANUAL-OFF"),
                resolveEffectiveLightState() ? "ON" : "OFF");
}

void sendTelemetryToApk(float airTempC, float soilMoisture, const String& waterLevel) {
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
    body["ph_value"]      = 6.50; // Kompatibilitas skema DB (sensor pH tidak digunakan)
    body["tds_value"]     = 600;  // Kompatibilitas skema DB (sensor TDS tidak digunakan)
    body["temperature"]   = serialized(String(airTempC, 1));
    body["soil_moisture"] = serialized(String(soilMoisture, 1));
    body["water_level"]   = waterLevel;

    String payload;
    serializeJson(body, payload);
    int httpCode = http.POST(payload);

    Serial.printf("[TELEMETRI] SuhuUdara=%.1fC | Tanah=%.0f%% | Air=%s -> HTTP %d\n",
                  airTempC, soilMoisture, waterLevel.c_str(), httpCode);
    http.end();
  }
}

// ============================================================================
// KONTROL RELAY POMPA PENYIRAMAN OTOMATIS & LAMPU TANAM
// ============================================================================
void runHardwareControl(float soilMoisture, const String& waterLevel) {
  bool allowPump = false;

  // Histeresis penyiraman otomatis berdasarkan sensor kelembaban tanah ketika mode AUTO aktif
  if (state.pumpAuto) {
    if (soilMoisture < state.minMoisture) {
      autoIrrigationActive = true;
    } else if (soilMoisture >= state.maxMoisture) {
      autoIrrigationActive = false;
    }
    allowPump = autoIrrigationActive || state.pumpOn;
  } else {
    autoIrrigationActive = false;
    allowPump            = false;
  }

  if (waterLevel == "Empty" && state.autoCutoffPump) {
    allowPump            = false;
    autoIrrigationActive = false;
    Serial.println("!!! [PROTEKSI] Tandon air kosong (Empty)! Pompa penyiraman dimatikan otomatis.");
  }

  bool lightShouldOn = resolveEffectiveLightState();

  digitalWrite(PIN_RELAY_PUMP,  allowPump ? RELAY_ON : RELAY_OFF);
  digitalWrite(PIN_RELAY_LIGHT, lightShouldOn ? RELAY_ON : RELAY_OFF);
}

// ============================================================================
// SETUP & LOOP UTAMA
// ============================================================================
void setup() {
  Serial.begin(115200);
  analogReadResolution(12);
  analogSetAttenuation(ADC_11db);

  dht.begin();

  pinMode(PIN_FLOAT_LOW, INPUT_PULLUP);
  pinMode(PIN_FLOAT_EMPTY, INPUT_PULLUP);

  pinMode(PIN_RELAY_PUMP, OUTPUT);
  pinMode(PIN_RELAY_LIGHT, OUTPUT);

  digitalWrite(PIN_RELAY_PUMP, RELAY_OFF);
  digitalWrite(PIN_RELAY_LIGHT, RELAY_OFF);

  Serial.println("====================================================");
  Serial.println("  SMARTGROW IoT — NODE PROTOTYPE FISIK ESP32");
  Serial.println("====================================================");
  Serial.printf("Menghubungkan ke Wi-Fi %s", WIFI_SSID);

  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  while (WiFi.status() != WL_CONNECTED) {
    delay(400);
    Serial.print(".");
  }
  Serial.println("\nWi-Fi Terhubung! IP: " + WiFi.localIP().toString());

  configTime(7 * 3600, 0, "pool.ntp.org", "time.nist.gov");

  syncFromMobileApk();
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    WiFi.reconnect();
    delay(2000);
    return;
  }

  unsigned long now = millis();

  float  airTempC = readAirTemperatureC();
  float  moisture = readSoilMoisturePct();
  String wl       = readWaterLevel();

  bool significantChange = (fabs(airTempC - prevTemp) >= 0.5f)
                        || (fabs(moisture - prevMoisture) >= 3.0f)
                        || (wl != prevWl);

  if (now - lastSyncMs >= state.pollIntervalMs) {
    lastSyncMs = now;
    syncFromMobileApk();
    runHardwareControl(moisture, wl);
  }

  if ((significantChange && (now - lastTelemetryMs >= 4000)) || (now - lastTelemetryMs >= TELEMETRY_MS)) {
    lastTelemetryMs = now;
    prevTemp        = airTempC;
    prevMoisture    = moisture;
    prevWl          = wl;
    sendTelemetryToApk(airTempC, moisture, wl);
    runHardwareControl(moisture, wl);
  }

  delay(500);
}
