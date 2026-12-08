# -*- coding: utf-8 -*-
"""
compare_models.py - Eksperimen perbandingan model (MUST #2, dokumen 02 bagian A)

Membandingkan beberapa kandidat model klasifikasi sentimen pada pipeline
YANG SAMA PERSIS dengan train_sentiment.py (dataset gabungan 5 sumber,
preprocessing slang/token/stopwords, TF-IDF 1–2 gram max 5000 fitur,
SMOTE pada data train, random_state=42) sehingga hasilnya apples-to-apples.

Model yang dibandingkan:
  1. Multinomial Naive Bayes  (baseline klasik sentimen teks)
  2. Logistic Regression
  3. Linear SVM (LinearSVC)
  4. Random Forest            (opsional, bisa di-skip - lambat di TF-IDF)
  5. Gradient Boosting        (opsional, bisa di-skip - lambat di TF-IDF)
  6. XGBoost                  (model yang dipakai aplikasi saat ini)

Yang dilaporkan per model:
  - Accuracy, Precision, Recall, F1 (macro & weighted), classification report per kelas
  - Confusion matrix (PNG heatmap + CSV)
  - Waktu training & inference rata-rata per sampel
  - Cross-validation 5-fold (F1-macro, mean ± std) - pada data train
    SEBELUM SMOTE agar skornya mencerminkan distribusi asli.

Output (folder sentiment/experiments/results/):
  - model_comparison.csv              : tabel gabungan semua metrik
  - confusion_matrix_<model>.png      : heatmap confusion matrix per model
  - f1_comparison.png                 : bar chart F1-macro semua model
  - classification_report_<model>.txt : laporan lengkap per kelas

Cara pakai:
    cd sentiment
    pip install -r requirements.txt
    python experiments/compare_models.py

Catatan:
  - Bagian labeling VADER tidak diulang di sini. Kalau file
    cleaned_dataset.csv (hasil train_sentiment.py) sudah ada, file itu
    langsung dipakai. Kalau belum, script akan membangunnya dengan cara
    yang sama seperti train_sentiment.py (butuh internet untuk translate).
"""

import os
import sys
import time

# Pastikan folder sentiment/ ada di sys.path agar train_sentiment bisa diimpor
BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
sys.path.insert(0, BASE_DIR)

import numpy as np
import pandas as pd
import matplotlib

matplotlib.use("Agg")  # backend non-interaktif (aman di server/CI)
import matplotlib.pyplot as plt
import seaborn as sns

from sklearn.pipeline import Pipeline
from sklearn.model_selection import StratifiedKFold, cross_validate, train_test_split
from sklearn.metrics import (
    accuracy_score,
    precision_recall_fscore_support,
    classification_report,
    confusion_matrix,
)
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.preprocessing import LabelEncoder
from sklearn.naive_bayes import MultinomialNB
from sklearn.linear_model import LogisticRegression
from sklearn.svm import LinearSVC
from sklearn.ensemble import RandomForestClassifier, GradientBoostingClassifier
from imblearn.over_sampling import SMOTE
from xgboost import XGBClassifier

from train_sentiment import (
    SAMPLE_DIR,
    RANDOM_STATE,
    build_combined_dataset,
    replace_slang,
    remove_special_tokens,
    remove_stopwords,
    balance_by_oversampling,
    load_word_set,
    translate_text,
    calculate_sentiment,
)

# ================= PATH OUTPUT =================
RESULTS_DIR = os.path.join(BASE_DIR, "experiments", "results")


# ================= KANDIDAT MODEL =================
# Semua dalam bentuk Pipeline agar perlakuan identik antar-model.
def build_candidates():
    return {
        "NaiveBayes(Multinomial)": Pipeline([
            ("clf", MultinomialNB(alpha=1.0)),
        ]),
        "LogisticRegression": Pipeline([
            ("clf", LogisticRegression(max_iter=1000, random_state=RANDOM_STATE)),
        ]),
        "SVM(LinearSVC)": Pipeline([
            ("clf", LinearSVC(random_state=RANDOM_STATE)),
        ]),
    }


def build_tree_candidates():
    # Model berbasis pohon lambat pada data TF-IDF sparse berukuran besar,
    # jadi dibuat terpisah dan bisa di-skip lewat flag.
    return {
        "RandomForest": Pipeline([
            ("clf", RandomForestClassifier(n_estimators=200, random_state=RANDOM_STATE, n_jobs=-1)),
        ]),
        "GradientBoosting": Pipeline([
            ("clf", GradientBoostingClassifier(random_state=RANDOM_STATE)),
        ]),
    }


USE_TREE_MODELS = True  # set False untuk mempercepat iterasi


# ================= PREPARE DATA =================
def prepare_data():
    """Muat cleaned_dataset.csv bila ada, kalau tidak bangun dari nol
    dengan pipeline yang sama seperti train_sentiment.py."""
    cleaned_path = os.path.join(BASE_DIR, "cleaned_dataset.csv")

    if os.path.exists(cleaned_path):
        print(">> Memuat cleaned_dataset.csv hasil train_sentiment.py ...")
        return pd.read_csv(cleaned_path)

    print(">> cleaned_dataset.csv tidak ditemukan - membangun dari nol ...")
    from nltk.sentiment.vader import SentimentIntensityAnalyzer
    import nltk

    nltk.download("vader_lexicon", quiet=True)
    sia = SentimentIntensityAnalyzer()

    positive_words = load_word_set(os.path.join(SAMPLE_DIR, "positif.txt"))
    negative_words = load_word_set(os.path.join(SAMPLE_DIR, "negatif.txt"))
    slang_df = pd.read_csv(os.path.join(BASE_DIR, "slang_dictionary.csv"))
    slang_dict = dict(zip(slang_df["Slang"], slang_df["Kata Asli"]))
    stopwords_df = pd.read_csv(os.path.join(BASE_DIR, "stop_words_dictionary.csv"))
    stopwords_set = set(str(w).lower() for w in stopwords_df["Stop Words"])

    dataset = build_combined_dataset()
    dataset["Cleaned_Text"] = (
        dataset["Text"]
        .apply(lambda x: replace_slang(x, slang_dict))
        .apply(remove_special_tokens)
        .apply(lambda x: remove_stopwords(x, stopwords_set, positive_words, negative_words))
    )
    dataset["Translated"] = dataset["Cleaned_Text"].apply(translate_text)
    dataset["New_Sentiment"] = dataset["Translated"].apply(
        lambda t: calculate_sentiment(sia, t)
    )
    dataset.dropna(subset=["Cleaned_Text"], inplace=True)
    dataset = dataset[dataset["Cleaned_Text"].str.strip() != ""]
    dataset.to_csv(cleaned_path, index=False)
    return dataset


def main():
    os.makedirs(RESULTS_DIR, exist_ok=True)

    dataset = prepare_data()
    print(f">> Dataset: {len(dataset)} baris")
    print(dataset["New_Sentiment"].value_counts())

    # Balancing yang sama seperti train_sentiment.py
    dataset = balance_by_oversampling(dataset)
    X_text = dataset["Cleaned_Text"]
    y_raw = dataset["New_Sentiment"]

    print(">> TF-IDF vectorization ...")
    tfidf = TfidfVectorizer(max_df=0.85, min_df=5, ngram_range=(1, 2), max_features=5000)
    X_tfidf = tfidf.fit_transform(X_text)

    label_encoder = LabelEncoder()
    y = label_encoder.fit_transform(y_raw)
    class_names = list(label_encoder.classes_)

    # Split sebelum SMOTE - sama seperti train_sentiment.py
    X_train, X_test, y_train, y_test = train_test_split(
        X_tfidf, y, test_size=0.2, random_state=RANDOM_STATE, stratify=y
    )

    # SMOTE hanya pada train
    print(">> SMOTE pada data train ...")
    smote = SMOTE(random_state=RANDOM_STATE)
    X_train_res, y_train_res = smote.fit_resample(X_train, y_train)

    # 5-fold CV pada train SEBELUM SMOTE (distribusi asli)
    print(">> Cross-validation 5-fold (F1-macro) pada data train ...")
    cv = StratifiedKFold(n_splits=5, shuffle=True, random_state=RANDOM_STATE)

    candidates = build_candidates()
    if USE_TREE_MODELS:
        candidates.update(build_tree_candidates())
    candidates["XGBoost"] = Pipeline([
        ("clf", XGBClassifier(eval_metric="mlogloss", random_state=RANDOM_STATE)),
    ])

    rows = []
    confusion_matrices = {}

    for name, pipeline in candidates.items():
        print(f"\n===== {name} =====")
        t0 = time.time()
        pipeline.fit(X_train_res, y_train_res)
        train_time = time.time() - t0

        t0 = time.time()
        y_pred = pipeline.predict(X_test)
        inference_time = time.time() - t0
        n_test = len(y_test)

        acc = accuracy_score(y_test, y_pred)
        prec_m, rec_m, f1_m, _ = precision_recall_fscore_support(
            y_test, y_pred, average="macro", zero_division=0
        )
        _, _, f1_w, _ = precision_recall_fscore_support(
            y_test, y_pred, average="weighted", zero_division=0
        )

        report = classification_report(
            y_test, y_pred, target_names=class_names, zero_division=0
        )
        with open(
            os.path.join(RESULTS_DIR, f"classification_report_{name}.txt"),
            "w", encoding="utf-8",
        ) as f:
            f.write(f"Model: {name}\n\n{report}")

        cm = confusion_matrix(y_test, y_pred, labels=range(len(class_names)))
        confusion_matrices[name] = cm

        # Cross-validation
        try:
            cv_res = cross_validate(
                pipeline, X_train, y_train, cv=cv,
                scoring="f1_macro", n_jobs=-1,
            )
            cv_mean = cv_res["test_score"].mean()
            cv_std = cv_res["test_score"].std()
        except Exception as e:
            print(f"   CV gagal: {e}")
            cv_mean, cv_std = None, None

        rows.append({
            "model": name,
            "accuracy": round(acc, 4),
            "precision_macro": round(prec_m, 4),
            "recall_macro": round(rec_m, 4),
            "f1_macro": round(f1_m, 4),
            "f1_weighted": round(f1_w, 4),
            "cv5_f1_macro_mean": round(cv_mean, 4) if cv_mean is not None else None,
            "cv5_f1_macro_std": round(cv_std, 4) if cv_std is not None else None,
            "train_time_sec": round(train_time, 2),
            "inference_ms_per_sample": round(inference_time * 1000 / n_test, 3),
        })

        if cv_mean is not None:
            print(f"   Accuracy: {acc*100:.2f}% | F1-macro: {f1_m:.4f} | CV: {cv_mean:.4f} ± {cv_std:.4f}")
        else:
            print(f"   Accuracy: {acc*100:.2f}% | F1-macro: {f1_m:.4f}")

    # ===== Simpan tabel gabungan =====
    df = pd.DataFrame(rows).sort_values("f1_macro", ascending=False)
    csv_path = os.path.join(RESULTS_DIR, "model_comparison.csv")
    df.to_csv(csv_path, index=False)
    print(f"\n>> Tabel hasil: {csv_path}")
    print(df.to_string(index=False))

    # ===== Grafik: bar chart F1-macro =====
    plt.figure(figsize=(10, 6))
    ax = sns.barplot(x="f1_macro", y="model", data=df, palette="viridis")
    ax.set_xlabel("F1-score (macro)")
    ax.set_title("Perbandingan F1-macro antar model\n(pipeline & split identik, TF-IDF + SMOTE, seed=42)")
    ax.set_xlim(0, 1)
    for i, v in enumerate(df["f1_macro"]):
        ax.text(v + 0.01, i, f"{v:.3f}", va="center")
    plt.tight_layout()
    plt.savefig(os.path.join(RESULTS_DIR, "f1_comparison.png"), dpi=150)
    plt.close()

    # ===== Grafik: confusion matrix per model =====
    for name, cm in confusion_matrices.items():
        plt.figure(figsize=(6, 5))
        sns.heatmap(
            cm, annot=True, fmt="d", cmap="Blues",
            xticklabels=class_names, yticklabels=class_names,
        )
        plt.xlabel("Prediksi")
        plt.ylabel("Aktual")
        plt.title(f"Confusion Matrix - {name}")
        plt.tight_layout()
        plt.savefig(
            os.path.join(RESULTS_DIR, f"confusion_matrix_{name}.png"), dpi=150
        )
        plt.close()

    print("\nSelesai. Semua hasil ada di:", RESULTS_DIR)


if __name__ == "__main__":
    main()
