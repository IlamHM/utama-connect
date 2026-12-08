# UtamaConnect — Mobile App

Social media platform internal kampus Widyatama University. Mahasiswa bisa posting di Feeds, diskusi di Forum, dan setiap konten otomatis dianalisis sentiment-nya.

**Backend & Admin Dashboard:** [`../web-dashboard`](../web-dashboard)

## Tech Stack

- **React Native 0.77** — Cross-platform mobile (Android & iOS)
- **React Navigation** — Stack + Bottom Tabs
- **AsyncStorage** — Token & session management
- **React Native Config** — Environment variables
- **Axios** — HTTP client (media upload)
- **React Native Image Picker** — Media upload
- **Toast Message** — Error/success notifications

## Fitur Utama

- **Feeds** — Post text/image, like, komentar (inline collapsible)
- **Forum** — Post, upvote/downvote (3 transisi), reply, vote per-reply, join/leave komunitas
- **Sentiment Analysis** — Setiap konten & komentar otomatis dianalisis (via backend)
- **Rating Algorithm** — Konten diurutkan berdasarkan engagement + sentiment
- **Notifikasi** — On-demand fetch, mark-as-read
- **Optimistic Updates** — UI responsif dengan rollback on failure

## Setup & Installation

### Prerequisites

- Node.js >= 18
- React Native CLI + Android Studio (untuk Android)
- JDK >= 17
- Backend Laravel sudah running (lihat [`../web-dashboard/README.md`](../web-dashboard/README.md))

> Environment development: Node 25, JDK 25 (Temurin), Android Studio terbaru — versi lebih baru umumnya tetap kompatibel selama memenuhi minimum di atas.

### 1. Install

```bash
cd mobile-app
npm install
```

### 2. Environment

```bash
cp .env.example .env
```

Edit `.env`:

```
API_BASE_URL=http://10.0.2.2:8000
```

- `10.0.2.2` = localhost dari Android emulator
- Untuk device fisik: ganti ke IP LAN laptop, misal `http://192.168.1.x:8000`
- Pastikan backend jalan dengan `php artisan serve --host=0.0.0.0`

### 3. Run

```bash
npx react-native start          # Metro bundler
npx react-native run-android    # Build & install ke emulator/device
```

## Struktur Project

```
src/
├── components/     # Reusable UI components (Feed, Forum, dll)
├── screens/        # Screen-level components
├── navigation/     # React Navigation setup (Stack + Bottom Tabs)
├── hooks/          # Custom hooks (usePaginatedResource, useFeedCard, dll)
├── context/        # AuthProvider, dll
├── utils/          # apiFetch, media helpers
└── theme/          # Color palette
```

## Pola Arsitektur

- **Custom hooks** memisahkan logic dari UI (`useFeedCard`, `useForumCard`)
- **Optimistic update** + rollback untuk like, vote, join
- **Server sebagai single source of truth** — hitungan final selalu dari server
- **Helper terpusat** — `apiFetch`, `resolveMediaUrl`, `avatarSource`

## Testing

```bash
npm test    # Jest unit tests
```

## Catatan Penting

- Sentiment analysis membutuhkan Python + model di backend — jika gagal, sentiment = `null` (app tetap jalan)
- Rating dihitung on-the-fly di SQL query backend
- `CommentScreen` (dummy) sudah dihapus dari navigator — tidak ada dead routes
