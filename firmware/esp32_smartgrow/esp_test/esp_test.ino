#include <WiFi.h>
#include <DHT.h>

// ============================================================================
// SMARTGROW — SKETCH TESTING ESP32 & SENSOR (TANPA MQTT / TANPA DATABASE)
// Khusus untuk mengecek kesehatan board ESP32, Wi-Fi, sensor, dan relay.
// Pinout 100% sama dengan rangkaian fisik (tidak diubah):
//   - Soil Moisture #1 : GPIO 34 (j12)
//   - Soil Moisture #2 : GPIO 35 (j11)
//   - DHT22            : GPIO 4  (Baris 5 kiri)
//   - HC-SR04 TRIG     : GPIO 5  (Baris 8 kiri)
//   - HC-SR04 ECHO     : GPIO 18 (Baris 9 kiri, via resistor 1kΩ & 2kΩ)
//   - Relay Pompa IN1  : GPIO 26 (j7, Active-LOW)
// ============================================================================

// 1. KONFIGURASI WIFI TESTING
const char* WIFI_SSID     = "otter";
const char* WIFI_PASSWORD = "12345678";

// Set ke false jika ingin tes ESP32 + sensor TANPA menyalakan Wi-Fi sama sekali
// (berguna untuk memastikan apakah BOD hanya muncul saat Wi-Fi aktif)
const bool ENABLE_WIFI_TEST = true;

// 2. PEMETAAN PIN PERANGKAT KERAS
#define PIN_SOIL_1 34  // AOUT Soil Moisture #1 (j12)
#define PIN_SOIL_2 35  // AOUT Soil Moisture #2 (j11)
#define PIN_DHT    4   // DATA DHT22 (Baris 5 kiri)
#define PIN_TRIG   5   // TRIG HC-SR04 (Baris 8 kiri)
#define PIN_ECHO   18  // ECHO HC-SR04 via Voltage Divider (Baris 9 kiri)
#define PIN_RELAY  26  // IN1 Modul Relay (j7)
#define PIN_LED    2   // LED biru bawaan ESP32 DevKit V1

#define DHTTYPE DHT22
DHT dht(PIN_DHT, DHTTYPE);

// 3. PARAMETER KALIBRASI & AMBANG BATAS
const int   SOIL_DRY_VAL            = 3100; // Nilai ADC saat kering (0%)
const int   SOIL_WET_VAL            = 1300; // Nilai ADC saat basah/tercelup (100%)
const float TANK_HEIGHT_CM          = 25.0; // Jarak sensor ke dasar tangki kosong
const float MIN_WATER_LEVEL_CM      = 4.0;  // Batas aman minimal air (dry-running protection)
const int   MOISTURE_THRESHOLD_LOW  = 40;   // Pompa nyala jika rata-rata kelembapan < 40%
const int   MOISTURE_THRESHOLD_HIGH = 75;   // Pompa mati jika rata-rata kelembapan >= 75%

// Status Sistem
bool autoMode  = true;
bool pumpState = false;
unsigned long lastTestTime = 0;
const unsigned long TEST_INTERVAL = 3000; // Tampilkan tiap 3 detik

// ============================================================================
// FUNGSI AKTUATOR & SENSOR
// ============================================================================
void setPump(bool state) {
  pumpState = state;
  // Modul Relay 2-Channel Active-LOW (LOW = ON, HIGH = OFF)
  digitalWrite(PIN_RELAY, state ? LOW : HIGH);
}

int readSoilPercent(int pin, int* rawOut = nullptr) {
  int raw = analogRead(pin);
  if (rawOut) *rawOut = raw;
  int pct = map(raw, SOIL_DRY_VAL, SOIL_WET_VAL, 0, 100);
  return constrain(pct, 0, 100);
}

float readWaterLevelCm() {
  digitalWrite(PIN_TRIG, LOW);
  delayMicroseconds(2);
  digitalWrite(PIN_TRIG, HIGH);
  delayMicroseconds(10);
  digitalWrite(PIN_TRIG, LOW);

  long duration = pulseIn(PIN_ECHO, HIGH, 30000);
  if (duration == 0) return -1.0; // Sensor tidak merespons / belum terpasang

  float distanceCm = (duration * 0.0343) / 2.0;
  float waterLevel = TANK_HEIGHT_CM - distanceCm;
  return constrain(waterLevel, 0.0, TANK_HEIGHT_CM);
}

// ============================================================================
// TEST KONEKSI WIFI
// ============================================================================
void testWiFi() {
  Serial.println("\n[TEST WIFI] Menyalakan radio Wi-Fi (TX Power 11dBm)...");
  WiFi.mode(WIFI_STA);
  delay(200);
  WiFi.setTxPower(WIFI_POWER_11dBm);
  WiFi.setSleep(false);

  Serial.printf("[TEST WIFI] Menghubungkan ke SSID: %s", WIFI_SSID);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 20) {
    delay(500);
    Serial.print(".");
    attempts++;
  }

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\n[TEST WIFI] BERHASIL TERHUBUNG!");
    Serial.println("  IP Address : " + WiFi.localIP().toString());
    Serial.printf("  Sinyal RSSI: %d dBm\n", WiFi.RSSI());
  } else {
    Serial.printf("\n[TEST WIFI] Gagal terhubung (status=%d), lanjut mode offline.\n", (int)WiFi.status());
  }
}

// ============================================================================
// PERINTAH SERIAL MONITOR (OPSIONAL UNTUK TES RELAY)
// Ketik: ON | OFF | AUTO | WIFI
// ============================================================================
void handleSerialCommand() {
  if (!Serial.available()) return;
  String cmd = Serial.readStringUntil('\n');
  cmd.trim();
  cmd.toUpperCase();

  if (cmd == "ON") {
    autoMode = false;
    setPump(true);
    Serial.println("[CMD] Mode MANUAL -> Pompa ON");
  } else if (cmd == "OFF") {
    autoMode = false;
    setPump(false);
    Serial.println("[CMD] Mode MANUAL -> Pompa OFF");
  } else if (cmd == "AUTO") {
    autoMode = true;
    Serial.println("[CMD] Mode dikembalikan ke AUTO");
  } else if (cmd == "WIFI") {
    testWiFi();
  }
}

// ============================================================================
// SETUP & LOOP UTAMA
// ============================================================================
void setup() {
  // Pastikan relay OFF saat booting
  digitalWrite(PIN_RELAY, HIGH);
  pinMode(PIN_RELAY, OUTPUT);
  setPump(false);

  pinMode(PIN_LED, OUTPUT);
  pinMode(PIN_TRIG, OUTPUT);
  pinMode(PIN_ECHO, INPUT);
  digitalWrite(PIN_TRIG, LOW);

  Serial.begin(115200);
  delay(500);

  Serial.println("\n==========================================");
  Serial.println("   SMARTGROW — ESP32 HARDWARE SELF-TEST   ");
  Serial.println("==========================================");
  Serial.printf("[OK] CPU ESP32 Hidup | Freq: %d MHz | Free Heap: %u bytes\n",
                ESP.getCpuFreqMHz(), ESP.getFreeHeap());

  analogReadResolution(12);
  analogSetAttenuation(ADC_11db);
  dht.begin();
  Serial.println("[OK] Pin Sensor & Relay siap.");

  if (ENABLE_WIFI_TEST) {
    testWiFi();
  } else {
    Serial.println("[SKIP] Tes Wi-Fi dinonaktifkan (ENABLE_WIFI_TEST = false).");
  }

  Serial.println("\nPerintah Serial Monitor: ON | OFF | AUTO | WIFI");
  Serial.println("------------------------------------------");
}

void loop() {
  handleSerialCommand();

  unsigned long now = millis();
  if (now - lastTestTime >= TEST_INTERVAL) {
    lastTestTime = now;

    // Kedipkan LED biru bawaan sebagai tanda ESP32 hidup & tidak hang
    digitalWrite(PIN_LED, !digitalRead(PIN_LED));

    // 1. Baca semua sensor
    int raw1 = 0, raw2 = 0;
    int soil1   = readSoilPercent(PIN_SOIL_1, &raw1);
    int soil2   = readSoilPercent(PIN_SOIL_2, &raw2);
    int avgSoil = (soil1 + soil2) / 2;
    float temp  = dht.readTemperature();
    float hum   = dht.readHumidity();
    float waterCm = readWaterLevelCm();

    bool lowWaterAlert = (waterCm >= 0 && waterCm < MIN_WATER_LEVEL_CM);

    // 2. Logika Otomatisasi & Dry-Running Protection
    if (lowWaterAlert) {
      if (pumpState) {
        setPump(false);
        Serial.println("PERINGATAN: Tangki air kosong, pompa dimatikan paksa!");
      }
    } else if (autoMode) {
      if (avgSoil < MOISTURE_THRESHOLD_LOW && !pumpState) {
        setPump(true);
        Serial.println("AUTO: Media kering, pompa menyala.");
      } else if (avgSoil >= MOISTURE_THRESHOLD_HIGH && pumpState) {
        setPump(false);
        Serial.println("AUTO: Media cukup basah, pompa mati.");
      }
    }

    // 3. Tampilkan hasil tes di Serial Monitor
    Serial.printf("[TEST] WiFi:%s | Soil1:%d%%(raw:%d) | Soil2:%d%%(raw:%d) | Suhu:%.1fC | Udara:%.1f%% | Air:%.1fcm | Pompa:%s(%s)\n",
                  (WiFi.status() == WL_CONNECTED) ? "OK" : "OFF",
                  soil1, raw1, soil2, raw2,
                  isnan(temp) ? -1.0 : temp,
                  isnan(hum)  ? -1.0 : hum,
                  waterCm,
                  pumpState ? "ON" : "OFF",
                  autoMode ? "AUTO" : "MAN");
  }
}
