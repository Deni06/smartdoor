#include <WiFi.h>
#include <PubSubClient.h>
#include <ArduinoJson.h>
#include "mbedtls/gcm.h"
#include "mbedtls/base64.h"
#include <time.h> // TAMBAHAN 1: Library waktu

// ==========================================
// KONFIGURASI WIFI & MQTT
// ==========================================
const char* ssid        = "Nunung Leo";
const char* password    = "dewanta0ke";
const char* mqtt_server = "103.127.132.111";
const int   mqtt_port   = 1883;
const char* mqtt_topic  = "smartdoor/control/1";

// ==========================================
// KONFIGURASI KRIPTOGRAFI (AES-256-GCM)
// ==========================================
const unsigned char* aes_key = (const unsigned char*)"4fE9xR2wL7pM1nQ8vB5zY3tS6hG0kC4j";

const int RELAY_PIN = 14; 
WiFiClient espClient;
PubSubClient client(espClient);

void setup_wifi() {
  delay(10);
  Serial.println();
  Serial.print("Menghubungkan ke ");
  Serial.println(ssid);
  WiFi.begin(ssid, password);

  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println("\nWiFi terhubung!");

  // TAMBAHAN 2: Sinkronisasi waktu UTC dari server NTP
  configTime(0, 0, "pool.ntp.org", "time.nist.gov");
  Serial.print("Menunggu sinkronisasi waktu NTP...");
  time_t now = time(nullptr);
  while (now < 24 * 3600) { // Tunggu hingga waktu valid (melewati tahun 1970)
    delay(500);
    Serial.print(".");
    now = time(nullptr);
  }
  Serial.println("\nWaktu tersinkronisasi!");
}

bool decrypt_aes_gcm(const unsigned char* iv, size_t iv_len, 
                     const unsigned char* ciphertext, size_t ciphertext_len, 
                     const unsigned char* tag, size_t tag_len, 
                     unsigned char* plaintext) {
            
  mbedtls_gcm_context ctx;
  mbedtls_gcm_init(&ctx);
  mbedtls_gcm_setkey(&ctx, MBEDTLS_CIPHER_ID_AES, aes_key, 256);
  
  int ret = mbedtls_gcm_auth_decrypt(&ctx, ciphertext_len, iv, iv_len, NULL, 0, tag, tag_len, ciphertext, plaintext);
  mbedtls_gcm_free(&ctx);

  if (ret == 0) {
    return true;
  } else {
    Serial.printf("Gagal Dekripsi! Error Code: %d\n", ret);
    return false;
  }
}

void callback(char* topic, byte* payload, unsigned int length) {
  Serial.println("\n=== PESAN MQTT DITERIMA ===");

  // Catat waktu saat pesan pertama kali mendarat di ESP32
  uint32_t receiveTime = millis();

  // Ubah payload menjadi string
  String messageTemp;
  for (int i = 0; i < length; i++) {
    messageTemp += (char)payload[i];
  }

  // 1. Parsing JSON awal (yang berisi data terenkripsi)
  DynamicJsonDocument doc(1024);
  DeserializationError error = deserializeJson(doc, messageTemp);

  if (error) {
    Serial.println("Gagal parsing JSON MQTT");
    return;
  }

  const char* b64_iv = doc["iv"];
  const char* b64_ciphertext = doc["ciphertext"];
  const char* b64_tag = doc["tag"];

  if (!b64_iv || !b64_ciphertext || !b64_tag) {
    Serial.println("Format JSON tidak sesuai");
    return;
  }

  // 2. Decode Base64 ke Byte Array
  unsigned char iv[16], ciphertext[256], tag[16], decryptedText[256];
  size_t iv_len, ciphertext_len, tag_len;

  mbedtls_base64_decode(iv, sizeof(iv), &iv_len, (const unsigned char*)b64_iv, strlen(b64_iv));
  mbedtls_base64_decode(ciphertext, sizeof(ciphertext), &ciphertext_len, (const unsigned char*)b64_ciphertext, strlen(b64_ciphertext));
  mbedtls_base64_decode(tag, sizeof(tag), &tag_len, (const unsigned char*)b64_tag, strlen(b64_tag));

  // 3. Lakukan Dekripsi GCM
  memset(decryptedText, 0, sizeof(decryptedText));

  // ==========================================
  // PENGUKURAN KINERJA DIMULAI
  // ==========================================
  uint32_t startHeap = ESP.getFreeHeap();
  uint32_t startDecryptTime = micros();

  bool isDecrypted = decrypt_aes_gcm(iv, iv_len, ciphertext, ciphertext_len, tag, tag_len, decryptedText);

  uint32_t endDecryptTime = micros();
  uint32_t endHeap = ESP.getFreeHeap();

  if (isDecrypted) {
    // Tampilkan Hasil Pengukuran di Serial Monitor
    Serial.println("\n--- DATA PENGUJIAN KINERJA (SKENARIO B) ---");
    Serial.printf("Waktu Komputasi Dekripsi : %lu mikrodetik (%.2f ms)\n", (endDecryptTime - startDecryptTime), (endDecryptTime - startDecryptTime) / 1000.0);
    Serial.printf("RAM Bebas Sebelum        : %u Bytes\n", startHeap);
    Serial.printf("RAM Bebas Sesudah        : %u Bytes\n", endHeap);
    
    // Perhitungan Overhead dan Persentase
    uint32_t overheadRAM = startHeap - endHeap;
    float sisaPersentaseRAM = (endHeap / 328000.0) * 100.0; // Total RAM ESP32 sekitar 320-328KB
    
    Serial.printf("Overhead RAM (AES)       : %u Bytes\n", overheadRAM);
    Serial.printf("Sisa Memori Tersedia     : %.2f%%\n", sisaPersentaseRAM);
    Serial.println("-------------------------------------------");

    // 4. Parsing JSON dari hasil dekripsi
    DynamicJsonDocument decryptedDoc(512);
    DeserializationError decError = deserializeJson(decryptedDoc, decryptedText);

    if (!decError) {
      String action = decryptedDoc["action"];
      uint32_t msg_timestamp = decryptedDoc["timestamp"]; // TAMBAHAN 3: Ambil timestamp
      
      // Ambil waktu ESP32 saat ini
      time_t now;
      time(&now);

      // HITUNG SELISIH WAKTU (Maksimal toleransi 30 detik)
      long time_difference = abs((long)now - (long)msg_timestamp);
      
      if (time_difference > 30) {
        Serial.println("\n[!] ⚠️ REPLAY ATTACK TERDETEKSI ⚠️ [!]");
        Serial.printf("Pesan ini usang. Selisih waktu: %ld detik\n", time_difference);
        Serial.println("Akses Ditolak. Pintu tetap aman.");
        return; // Hentikan eksekusi, jangan buka pintu
      }

      Serial.println("\nTimestamp valid. Melanjutkan instruksi...");

      // 5. Eksekusi Perintah Hardware
      if (action == "buka pintu") { 
        Serial.println("MEMBUKA PINTU...");
        digitalWrite(RELAY_PIN, LOW); 
        client.publish("smartdoor/status/1", "1", true); 
      } 
      else if (action == "kunci pintu") { 
        Serial.println("MENGUNCI PINTU...");
        digitalWrite(RELAY_PIN, HIGH); 
        client.publish("smartdoor/status/1", "0", true); 
      }
    }
  } else {
    Serial.println("PERINGATAN: Potensi serangan (Tampering) atau Kunci Salah!");
  }
}

void reconnect() {
  while (!client.connected()) {
    Serial.print("Menghubungkan ke MQTT Broker...");
    String clientId = "ESP32DoorClient-";
    clientId += String(random(0xffff), HEX);
    if (client.connect(clientId.c_str(), "admin_pintu", "12345678")) {
      Serial.println("Terhubung!");
      client.subscribe(mqtt_topic);

      client.publish("smartdoor/status/1", "1", true);
    } else {
      Serial.print("Gagal, rc=");
      Serial.print(client.state());
      Serial.println(" Coba lagi dalam 5 detik");
      delay(5000);
    }
  }
}

void setup() {
  Serial.begin(115200);
  pinMode(RELAY_PIN, OUTPUT);
  digitalWrite(RELAY_PIN, LOW);
  setup_wifi();  
  client.setServer(mqtt_server, mqtt_port);
  client.setCallback(callback);
}

void loop() {
  if (!client.connected()) {
    reconnect();
  }
  client.loop(); 
}