# -*- coding: utf-8 -*-
"""
train_sentiment.py

Versi bersih & runnable dari sentiment_analyze.py (yang aslinya export mentah
dari Google Colab dan TIDAK bisa dijalankan sebagai script biasa).

Perbaikan utama dibanding sentiment_analyze.py:
  1. Menghapus perintah magic Colab `!pip install ...` (lihat requirements.txt).
  2. Membuka kembali blok preprocessing yang tadinya di-comment, sehingga
     `cleaned_dataset.csv` benar-benar dibuat (bukan hanya dibaca).
  3. MENYIMPAN ketiga artefak yang dibutuhkan sentiment_predict.py:
        - best_xgb_model.pkl
        - tfidf_vectorizer.pkl   <-- sebelumnya TIDAK pernah disimpan
        - label_encoder.pkl      <-- sebelumnya TIDAK pernah disimpan
  4. Semua path relatif terhadap folder script + bisa diatur lewat konstanta.

Cara pakai:
    pip install -r requirements.txt
    python -m spacy download en_core_web_sm   # hanya untuk tagging (opsional)
    python train_sentiment.py

Prasyarat data (letakkan di folder sentiment/sample_data/):
    dataset_tweet_sentiment_cellular_service_provider_balanced.csv
    dataset_tweet_sentiment_opini_film.csv
    dataset_tweet_sentiment_pilkada_DKI_2017.csv
    dataset_komentar_instagram_cyberbullying.csv
    dataset_tweet_sentimen_tayangan_tv.csv
    positif.txt
    negatif.txt
Kamus slang/stopwords (slang_dictionary.csv, stop_words_dictionary.csv,
root_dictionary.csv) sudah tersedia di folder sentiment/.
"""

import os
import re
import joblib
import numpy as np
import pandas as pd
import nltk

from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import LabelEncoder
from sklearn.metrics import accuracy_score, classification_report
from imblearn.over_sampling import SMOTE
from xgboost import XGBClassifier
from nltk.sentiment.vader import SentimentIntensityAnalyzer
from deep_translator import GoogleTranslator

# ================= PATH =================
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
SAMPLE_DIR = os.path.join(BASE_DIR, "sample_data")

# Artefak output (nama HARUS sama dengan yang dibaca sentiment_predict.py)
MODEL_PATH = os.path.join(BASE_DIR, "best_xgb_model.pkl")
VECTORIZER_PATH = os.path.join(BASE_DIR, "tfidf_vectorizer.pkl")
ENCODER_PATH = os.path.join(BASE_DIR, "label_encoder.pkl")

# Kamus (sudah ada di folder sentiment/)
SLANG_PATH = os.path.join(BASE_DIR, "slang_dictionary.csv")
STOPWORDS_PATH = os.path.join(BASE_DIR, "stop_words_dictionary.csv")

# Setel False kalau tidak mau/ tidak bisa akses internet untuk translate.
# Catatan: VADER hanya akurat untuk bahasa Inggris, jadi tanpa translate
# kualitas label akan menurun.
USE_TRANSLATION = True

RANDOM_STATE = 42


def load_word_set(path):
    with open(path, "r", encoding="utf-8") as f:
        return set(w.strip().lower() for w in f if w.strip())


def build_combined_dataset():
    """Gabungkan 5 dataset mentah menjadi satu (Text, Sentiment)."""
    files = [
        "dataset_tweet_sentiment_cellular_service_provider_balanced.csv",
        "dataset_tweet_sentiment_opini_film.csv",
        "dataset_tweet_sentiment_pilkada_DKI_2017.csv",
        "dataset_komentar_instagram_cyberbullying.csv",
        "dataset_tweet_sentimen_tayangan_tv.csv",
    ]
    frames = []
    for name in files:
        path = os.path.join(SAMPLE_DIR, name)
        if not os.path.exists(path):
            raise FileNotFoundError(
                f"Dataset tidak ditemukan: {path}\n"
                "Letakkan file dataset mentah di folder sentiment/sample_data/."
            )
        df = pd.read_csv(path)[["Text", "Sentiment"]]
        frames.append(df)

    combined = pd.concat(frames, ignore_index=True)
    combined.dropna(subset=["Text", "Sentiment"], inplace=True)
    return combined


# ---------- preprocessing ----------
def replace_slang(text, slang_dict):
    return " ".join(slang_dict.get(w.lower(), w) for w in str(text).split())


def remove_special_tokens(text):
    tokens = ["<USER_MENTION>", "<PROVIDER_NAME>", "<URL>", "<PRODUCT_NAME>",
              "<USERNAME>", "<Trophy>"]
    pattern = "|".join(map(re.escape, tokens)) + r"|#\w+"
    cleaned = re.sub(pattern, "", str(text))
    return re.sub(r"\s+", " ", cleaned).strip()


def remove_stopwords(text, stopwords_set, positive_words, negative_words):
    words = str(text).split()
    return " ".join(
        w for w in words
        if w.lower() not in stopwords_set
        or w.lower() in positive_words
        or w.lower() in negative_words
    )


def translate_text(text):
    if not USE_TRANSLATION:
        return text
    try:
        return GoogleTranslator(source="auto", target="en").translate(text)
    except Exception as e:  # noqa: BLE001
        print(f"[warn] translate gagal: {e}")
        return text


def calculate_sentiment(sia, comment, threshold=0.49):
    if not isinstance(comment, str) or not comment.strip():
        return "neutral"
    compound = sia.polarity_scores(comment)["compound"]
    if compound > threshold:
        return "positive"
    if compound < -threshold:
        return "negative"
    return "neutral"


def balance_by_oversampling(df, label_col="New_Sentiment"):
    """Samakan jumlah tiap kelas via oversampling (resample dengan replacement)."""
    from sklearn.utils import resample

    groups = [df[df[label_col] == lbl] for lbl in df[label_col].unique()]
    max_size = max(len(g) for g in groups)
    oversampled = [
        resample(g, replace=True, n_samples=max_size, random_state=RANDOM_STATE)
        for g in groups
    ]
    balanced = pd.concat(oversampled)
    return balanced.sample(frac=1, random_state=RANDOM_STATE).reset_index(drop=True)


def main():
    nltk.download("vader_lexicon", quiet=True)
    sia = SentimentIntensityAnalyzer()

    print(">> Memuat kamus & word list ...")
    positive_words = load_word_set(os.path.join(SAMPLE_DIR, "positif.txt"))
    negative_words = load_word_set(os.path.join(SAMPLE_DIR, "negatif.txt"))

    slang_df = pd.read_csv(SLANG_PATH)
    slang_dict = dict(zip(slang_df["Slang"], slang_df["Kata Asli"]))
    stopwords_df = pd.read_csv(STOPWORDS_PATH)
    stopwords_set = set(str(w).lower() for w in stopwords_df["Stop Words"])

    print(">> Menggabungkan dataset mentah ...")
    dataset = build_combined_dataset()

    print(">> Preprocessing (slang -> hapus token -> stopwords -> translate) ...")
    dataset["Cleaned_Text"] = (
        dataset["Text"]
        .apply(lambda x: replace_slang(x, slang_dict))
        .apply(remove_special_tokens)
        .apply(lambda x: remove_stopwords(x, stopwords_set, positive_words, negative_words))
    )
    dataset["Translated"] = dataset["Cleaned_Text"].apply(translate_text)
    dataset.to_csv(os.path.join(BASE_DIR, "cleaned_dataset.csv"), index=False)

    print(">> Membuat label sentimen via VADER ...")
    dataset["New_Sentiment"] = dataset["Translated"].apply(
        lambda t: calculate_sentiment(sia, t)
    )
    dataset.dropna(subset=["Cleaned_Text"], inplace=True)
    dataset = dataset[dataset["Cleaned_Text"].str.strip() != ""]
    print(dataset["New_Sentiment"].value_counts())

    print(">> Balancing dataset ...")
    dataset = balance_by_oversampling(dataset)

    X_text = dataset["Cleaned_Text"]
    y = dataset["New_Sentiment"]

    print(">> TF-IDF vectorization ...")
    tfidf = TfidfVectorizer(
        max_df=0.85, min_df=5, ngram_range=(1, 2), max_features=5000
    )
    X_tfidf = tfidf.fit_transform(X_text)

    print(">> Encoding label + SMOTE ...")
    label_encoder = LabelEncoder()
    y_encoded = label_encoder.fit_transform(y)

    smote = SMOTE(random_state=RANDOM_STATE)
    X_res, y_res = smote.fit_resample(X_tfidf, y_encoded)

    X_train, X_test, y_train, y_test = train_test_split(
        X_res, y_res, test_size=0.2, random_state=RANDOM_STATE
    )

    print(">> Training XGBoost ...")
    model = XGBClassifier(eval_metric="mlogloss")
    model.fit(X_train, y_train)

    y_pred = model.predict(X_test)
    acc = accuracy_score(y_test, y_pred)
    print(f"Accuracy: {acc * 100:.2f}%")
    print(classification_report(y_test, y_pred, target_names=label_encoder.classes_))

    print(">> Menyimpan artefak ...")
    joblib.dump(model, MODEL_PATH)
    joblib.dump(tfidf, VECTORIZER_PATH)          # <-- perbaikan penting
    joblib.dump(label_encoder, ENCODER_PATH)     # <-- perbaikan penting
    print(f"  - {MODEL_PATH}")
    print(f"  - {VECTORIZER_PATH}")
    print(f"  - {ENCODER_PATH}")
    print("Selesai. sentiment_predict.py sekarang memakai model hasil training ini.")


if __name__ == "__main__":
    main()
