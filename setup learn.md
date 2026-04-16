# Laravel Data Pipeline Setup & Test Flow

Dokumentasi ini menjelaskan arsitektur baru menggunakan Laravel sebagai orchestrator untuk pipeline data dari NAS ke Parquet.

## 🏗️ Struktur Proyek (Laravel)
```text
app/
├── Console/Commands/WatchNas.php      # Watcher CLI (php artisan nas:watch)
├── Jobs/ProcessFileJob.php            # Queue Job untuk processing
├── Services/
│   ├── FileProcessorService.php       # Orchestrator proses (Parse -> Transform -> Save)
│   ├── Parsers/                       # Logic pembaca file (CSV, JSON)
│   └── Transformers/                  # Logic normalisasi data
storage/app/
├── raw/                               # Folder input (Simulasi NAS Mount)
├── staging/                           # Output normalisasi (JSON) untuk audit
└── parquet/                           # Output final (Partitioned Parquet)
```

## 🔁 Flow Pipeline
1. **Watcher** ([WatchNas.php](file:///d%3A/_Learn%20project/datacsv/app/Console/Commands/WatchNas.php)): Monitor folder `storage/app/raw`. Jika ada file baru/update, kirim job ke Queue.
2. **Queue** ([ProcessFileJob.php](file:///d%3A/_Learn%20project/datacsv/app/Jobs/ProcessFileJob.php)): Menjalankan proses di background agar watcher tetap responsif.
3. **Service** ([FileProcessorService.php](file:///d%3A/_Learn%20project/datacsv/app/Services/FileProcessorService.php)):
    - **Detect & Parse**: Menggunakan [CsvParser.php](file:///d%3A/_Learn%20project/datacsv/app/Services/Parsers/CsvParser.php) atau [JsonParser.php](file:///d%3A/_Learn%20project/datacsv/app/Services/Parsers/JsonParser.php).
    - **Normalize**: Menggunakan [NormalizeData.php](file:///d%3A/_Learn%20project/datacsv/app/Services/Transformers/NormalizeData.php) untuk menyamakan skema data.
    - **Save Staging**: Simpan hasil normalisasi ke folder `staging` (format JSON).
    - **Save Parquet**: Simpan ke folder `parquet` dengan sistem partitioning `date=YYYY-MM-DD`.

---

## 🚀 Cara Menjalankan & Testing

Ikuti langkah-langkah ini untuk mencoba flow secara end-to-end:

### 1. Persiapan Terminal
Buka 2 terminal terpisah:
- **Terminal 1 (Watcher)**: Jalankan perintah untuk monitor file.
  ```bash
  php artisan nas:watch
  ```
- **Terminal 2 (Queue Worker)**: Jalankan perintah untuk memproses antrian job.
  ```bash
  php artisan queue:listen
  ```

### 2. Simulasi Input Data
Masukkan file contoh ke folder `storage/app/raw/`. Kamu bisa buat file baru:
- **Contoh CSV (`sales.csv`)**:
  ```csv
  id,amount,created_at
  10,5000,2026-04-16 15:00:00
  ```
- **Contoh JSON (`users.json`)**:
  ```json
  [{"id": 201, "amount": 150.0}]
  ```

### 3. Verifikasi Hasil
Setelah file dimasukkan, perhatikan log di terminal dan cek folder output:
- **Logs**: Lihat `storage/logs/laravel.log` untuk detail proses.
- **Staging**: Cek `storage/app/staging/sales_normalized.json`. Isinya harus sudah rapi/ternormalisasi.
- **Parquet**: Cek `storage/app/parquet/sales/date=2026-04-16/part-001.parquet`. Folder ini terbagi berdasarkan nama file dan tanggal hari ini.

---

## 💡 Gambaran Hasil Akhir
Sistem ini memastikan data dari berbagai sumber (NAS) masuk ke data lake (Parquet) secara otomatis, konsisten, dan terstruktur. Laravel hanya mengatur alurnya (orchestrator), sehingga sistem ini sangat **scalable** untuk menangani ribuan file sekaligus melalui Laravel Queue.
