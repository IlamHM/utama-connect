# Modul Machine Learning — Sentiment Analysis & Tagging

Modul Python untuk analisis sentiment (positif / netral / negatif) dan auto-tagging pada konten Bahasa Indonesia. Dipakai oleh backend Laravel untuk menganalisis setiap post dan komentar yang dibuat user.

## Cara Kerja (dari Laravel)

Setiap kali user membuat atau mengupdate konten, Laravel memanggil script Python ini secara synchronous:

```
User post/komentar → Laravel Controller → App\Services\SentimentAnalyzer
    → shell_exec("python sentiment/sentiment_predict.py <teks>")
    → output JSON: {"sentiment": "positive|neutral|negative", "tags": "..."}
    → disimpan ke kolom sentiment & tags di tabel contents/comments
```

Titik pemanggilan di kode Laravel:

| File | Kapan dipanggil |
|---|---|
| `app/Http/Controllers/API/Feeds/ContentController.php` | Buat / update post Feeds |
| `app/Http/Controllers/API/Forum/ContentController.php` | Buat / update post Forum |
| `app/Http/Controllers/API/Feeds/CommentController.php` | Buat / update komentar Feeds |
| `app/Http/Controllers/API/Forum/CommentController.php` | Buat / update komentar Forum |

Service wrapper: `app/Services/SentimentAnalyzer.php` — handle caching (per-teks), error fallback (sentiment = `null` jika Python gagal, aplikasi tetap jalan), dan logging via `App\Services\SentimentLogger` ke `storage/logs/sentiment_analysis.log`.

## Model

- **Algoritma:** XGBoost classifier
- **Fitur:** TF-IDF (unigram–bigram, `max_features=5000`)
- **Artefak model** (sudah di-commit, langsung dipakai aplikasi):
  - `best_xgb_model.pkl` — model XGBoost terlatih
  - `tfidf_vectorizer.pkl` — vectorizer TF-IDF
  - `label_encoder.pkl` — encoder label kelas
- **Dataset training:** gabungan 5 dataset publik Bahasa Indonesia (tweet provider seluler, opini film, pilkada DKI 2017, komentar Instagram cyberbullying, sentimen tayangan TV). Label dilatih via weak-labeling VADER (translate EN → VADER compound).

## Struktur Folder

```
sentiment/
├── sentiment_predict.py       # SERVING — dipanggil Laravel via shell_exec, output JSON
├── train_sentiment.py         # Training pipeline utama (menghasilkan 3 artefak .pkl)
├── experiments/
│   ├── compare_models.py      # Komparasi 6 model, CV 5-fold, output CSV+PNG
│   ├── evaluation_report.md   # Laporan evaluasi (template; isi angka hasil run)
│   └── results/               # Output compare_models.py (dibuat otomatis)
├── nlp_tags.py                # (legacy) tagging alternatif — referensi
├── sentiment_analyze.py       # (legacy) ekspor Colab mentah — referensi, JANGAN dijalankan langsung
├── slang_dictionary.csv       # Kamus slang Indonesia
├── stop_words_dictionary.csv
├── root_dictionary.csv
├── best_xgb_model.pkl         # Artefak model (dipakai aplikasi)
├── tfidf_vectorizer.pkl
├── label_encoder.pkl
└── requirements.txt
```

File legacy (`nlp_tags.py`, `sentiment_analyze.py`) disimpan hanya sebagai referensi/arsip eksperimen — tidak dipakai aplikasi.

## Setup (untuk serving oleh aplikasi)

```bash
cd sentiment
pip install -r requirements.txt
```

Pastikan `python` tersedia di PATH server yang menjalankan Laravel. Tes manual:

```bash
python sentiment_predict.py "kampusnya asik banget"
# → {"sentiment": "positive", "confidence": ..., ...}
```

## Reproduksi Training (opsional)

```bash
pip install -r requirements.txt
# Letakkan 5 dataset + positif.txt + negatif.txt ke sample_data/
python train_sentiment.py
```

Semua random state = 42 (train, split, SMOTE, CV) → hasil reproducible.

## Eksperimen Komparasi Model

```bash
python experiments/compare_models.py
```

- Membandingkan: MultinomialNB, LogisticRegression, LinearSVC, RandomForest, GradientBoosting, XGBoost — pada pipeline/split/seed identik.
- Output: `experiments/results/model_comparison.csv`, heatmap confusion matrix, bar chart F1, classification report per model.
- Hasil akhir dituangkan di `experiments/evaluation_report.md`.

## Catatan Keterbatasan

- Label dataset berasal dari weak-labeling (VADER over translation), bukan ground truth manusia.
- Dataset berdomain tweet/komentar media sosial umum; distribusi konten aplikasi (feeds/forum) mungkin berbeda.
