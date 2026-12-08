# UtamaConnect

Social media platform internal kampus **Widyatama University**. Mahasiswa bisa posting di Feeds, diskusi di Forum, dan setiap konten otomatis dianalisis sentiment-nya menggunakan Machine Learning (XGBoost).

## Struktur Project

| Folder | Deskripsi |
|---|---|
| [`mobile-app/`](mobile-app/) | React Native mobile app (Android & iOS) |
| [`web-dashboard/`](web-dashboard/) | Laravel backend API + admin web dashboard |

## Quick Start

Kedua komponen harus jalan bersamaan — mobile app memanggil REST API dari web-dashboard.

### 1. Jalankan Backend (web-dashboard)

```bash
cd web-dashboard
composer install
cp .env.example .env
php artisan key:generate
# Edit .env — sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan migrate --seed

# Setup sentiment analysis (Python)
cd sentiment
pip install -r requirements.txt
cd ..

php artisan serve --host=0.0.0.0
```

Backend jalan di `http://localhost:8000`.

### 2. Jalankan Mobile App

```bash
cd mobile-app
npm install
cp .env.example .env
# Edit .env — default API_BASE_URL=http://10.0.2.2:8000 (untuk emulator)
npx react-native start
npx react-native run-android
```

Detail lengkap per komponen:
- **Mobile:** lihat [`mobile-app/README.md`](mobile-app/README.md)
- **Web Dashboard:** lihat [`web-dashboard/README.md`](web-dashboard/README.md)

## Tech Stack

| Layer | Teknologi |
|---|---|
| Mobile | React Native 0.77, React Navigation, Axios |
| Backend API | Laravel 9 (PHP ^8.0), Sanctum, Spatie Permission |
| Database | MySQL / MariaDB |
| Sentiment Analysis | Python, XGBoost + TF-IDF (dilatih pada 5 dataset publik Bahasa Indonesia) |

## Fitur Utama

- **Feeds** — post text/image, like, komentar
- **Forum** — post, upvote/downvote, reply, join/leave komunitas
- **Sentiment Analysis** — otomatis analisis setiap konten & komentar (positif / netral / negatif)
- **Rating Algorithm** — konten diurutkan berdasarkan engagement + sentiment
- **Admin Dashboard** — moderasi konten, user management, audit log, laporan CSV
