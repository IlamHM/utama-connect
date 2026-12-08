# Laporan Evaluasi - Perbandingan Model Klasifikasi Sentimen

> MUST #2 (dokumen 02, bagian A). Template ini diisi otomatis/manual setelah
> menjalankan `python experiments/compare_models.py`. Semua angka di bawah
> adalah placeholder - ganti dengan hasil aktual dari
> `results/model_comparison.csv`.

## 1. Setup Eksperimen

- **Dataset:** gabungan 5 dataset publik bahasa Indonesia
  (cellular provider, opini film, pilkada DKI 2017, Instagram cyberbullying,
  tayangan TV) dengan label weak-labeling VADER (translate → VADER compound).
- **Preprocessing:** normalisasi slang (`slang_dictionary.csv`), penghapusan
  token khusus, stopwords dengan proteksi kata positif/negatif
  (`positif.txt`, `negatif.txt`).
- **Fitur:** TF-IDF, unigram–bigram, `max_features=5000`, `max_df=0.85`, `min_df=5`.
- **Balancing:** oversampling per kelas (train) + SMOTE pada train set.
- **Split:** 80/20 stratified, `random_state=42` (identik dengan
  `train_sentiment.py` → hasil apples-to-apples).
- **Validasi tambahan:** 5-fold stratified cross-validation (F1-macro) pada
  train set sebelum SMOTE.

## 2. Hasil Perbandingan

Sumber: `results/model_comparison.csv`

| Model | Accuracy | Precision (macro) | Recall (macro) | F1 (macro) | F1 (weighted) | CV5 F1-macro | Train (s) | Inference (ms/sampel) |
|---|---|---|---|---|---|---|---|---|
| NaiveBayes(Multinomial) | - | - | - | - | - | - | - | - |
| LogisticRegression | - | - | - | - | - | - | - | - |
| SVM(LinearSVC) | - | - | - | - | - | - | - | - |
| RandomForest | - | - | - | - | - | - | - | - |
| GradientBoosting | - | - | - | - | - | - | - | - |
| **XGBoost (dipakai aplikasi)** | - | - | - | - | - | - | - | - |

Grafik: `results/f1_comparison.png`

## 3. Analisis per Kelas

Sumber: `results/classification_report_<model>.txt` (precision/recall/F1
per kelas positif / netral / negatif untuk setiap model).

Confusion matrix tiap model: `results/confusion_matrix_<model>.png`

Catatan pola misclassifikasi (isi setelah melihat confusion matrix):
- Kelas ___ paling sering tertukar dengan ___ karena ___.
- Contoh: netral ↔ negatif umumnya karena ... (idsiom/sarkasme/tidak ada
  kata polaritas eksplisit).

## 4. Kesimpulan Pemilihan Model

> Template argumen sidang (sesuaikan dengan angka aktual):
>
> "Model X dipilih karena komparasi menunjukkan F1-macro tertinggi
> (___ vs ___ untuk runner-up), konsisten pada cross-validation
> (___ ± ___), dengan waktu inference ___ ms/sampel yang memadai untuk
> serving aplikasi. Meskipun model ___ lebih cepat, selisih F1 sebesar ___
> tidak sebanding dengan penurunan kualitas."

## 5. Keterbatasan

- Label dataset berasal dari weak-labeling (VADER over translation), bukan
  ground truth manusia - lihat dokumen 02 bagian B untuk mitigasi
  (sample manual labeling / human-labeled test set).
- Dataset berdomain tweet/komentar media sosial umum; distribusi konten
  aplikasi (feeds/forum) mungkin berbeda.

## 6. Reproduksibilitas

```bash
cd sentiment
pip install -r requirements.txt
python experiments/compare_models.py
```

- `random_state = 42` untuk semua model, split, SMOTE, dan CV.
- Versi pustaka: lihat `sentiment/requirements.txt` (jalankan
  `pip freeze > experiments/requirements_freeze.txt` untuk snapshot penuh).
