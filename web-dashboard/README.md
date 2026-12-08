# UtamaConnect — Admin Dashboard & API

Backend + Web Admin Dashboard untuk **UtamaConnect**, social media platform internal kampus Widyatama University.

**Mobile App:** *[link repo mobile — akan ditambahkan]*
**Repository:** *[link repo ini — akan ditambahkan]*

## Tech Stack

- **Laravel 9 (PHP ^8.0)** — REST API (Laravel Sanctum) + Web Dashboard (Blade, `laravel/ui`)
- **MySQL / MariaDB** — Database (phpMyAdmin)
- **Python (XGBoost + TF-IDF)** — Sentiment Analysis (`sentiment/`)
- **Spatie Laravel Permission** — Role & permission management

## Arsitektur

```mermaid
flowchart LR
    Mobile[Mobile App] <-->|REST API + Bearer Token| Laravel[Laravel App]
    Admin[Web Browser - Admin] <--> Laravel
    Laravel <-->|Eloquent| MySQL[(MySQL)]
    Laravel -->|shell_exec - JSON| Python[Python Sentiment Engine]
```

## Fitur Utama

### REST API (Mobile) — `routes/api.php`

- **Auth** — register/login/logout via Bearer token (Sanctum), rate-limited
- **Feeds** — CRUD post, like, komentar
- **Forum** — CRUD post, vote (up/down), reply, vote per komentar, join/leave komunitas
- **Profile & Follow** — lihat/edit profil, follow/unfollow user
- **Notifikasi** — fetch & mark-as-read
- **Sentiment Analysis** — otomatis dipanggil saat create konten/komentar
- **Rating Algorithm** — sorting konten berdasarkan engagement + sentiment

### Web Dashboard (Admin)

- Dashboard overview
- Feeds & Forum management
- Moderasi konten
- User management (role-based)
- Audit log (append-only)
- Laporan CSV (user, konten, statistik sentiment)

## Setup & Installation

### Prerequisites

- PHP >= 8.0.2 + Composer
- MySQL / MariaDB
- Python 3.x + pip (untuk sentiment analysis)

### 1. Clone & Install

```bash
git clone <repo-url>
cd admin-social-media-app
composer install
```

### 2. Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` — sesuaikan `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.

### 3. Database

```bash
php artisan migrate --seed
```

Seeder membuat role & user admin default (cek `database/seeders/`).

### 4. Sentiment Analysis (Python)

```bash
cd sentiment
pip install -r requirements.txt
```

Laravel memanggil `sentiment/sentiment_predict.py` via `shell_exec` — pastikan `python` tersedia di PATH server dan artefak model (`best_xgb_model.pkl`, `tfidf_vectorizer.pkl`, `label_encoder.pkl`) ada di folder `sentiment/`.

### 5. Run

```bash
php artisan serve
# API:       http://localhost:8000/api
# Dashboard: http://localhost:8000
```

## Struktur Project

| Path | Deskripsi |
|---|---|
| `app/Http/Controllers/API/` | Controller REST API (Feeds, Forum, User/Auth) |
| `app/Http/Controllers/` | Controller web dashboard admin |
| `app/Models/` | Model Eloquent |
| `app/Services/` | Business logic (sentiment, rating, dsb.) |
| `database/migrations/` | Skema database |
| `database/seeders/` | Role, permission, user admin default |
| `sentiment/` | Modul ML Python (training + serving) |
| `resources/views/` | Blade dashboard admin |
| `routes/api.php`, `routes/web.php` | Definisi route API & web |

## Log Files

- `storage/logs/laravel.log` — log aplikasi umum
- `storage/logs/sentiment_analysis.log` — log hasil analisa sentiment (channel `sentiment_analysis`, daily rotate, retensi 14 hari; konfigurasi di `config/logging.php`)

## Sentiment Analysis

Model: **XGBoost + TF-IDF**, dilatih pada 5 dataset publik berbahasa Indonesia (tweet provider seluler, opini film, pilkada DKI 2017, komentar Instagram cyberbullying, sentimen tayangan TV). Detail pipeline, eksperimen komparasi model, dan reproduksi training: lihat [`sentiment/README.md`](sentiment/README.md).

## Role & Permission

Menggunakan **Spatie Laravel Permission**. Role default: `Admin` dan `User`, dibuat oleh seeder di `database/seeders/`. Kredensial user admin default bisa dicek di seeder yang bersangkutan.
