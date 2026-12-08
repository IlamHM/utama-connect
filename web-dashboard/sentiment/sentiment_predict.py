import sys
import json
import joblib
import os
import warnings
import re
import spacy
import pandas as pd
from collections import Counter
from spacy.lang.id.stop_words import STOP_WORDS as STOP_WORDS_ID

warnings.filterwarnings("ignore")

# ================= PATH =================
BASE_DIR = os.path.dirname(os.path.abspath(__file__))

MODEL_PATH = os.path.join(BASE_DIR, 'best_xgb_model.pkl')
VECTORIZER_PATH = os.path.join(BASE_DIR, 'tfidf_vectorizer.pkl')
ENCODER_PATH = os.path.join(BASE_DIR, 'label_encoder.pkl')

STOPWORDS_PATH = os.path.join(BASE_DIR, 'stop_words_dictionary.csv')
ROOT_PATH = os.path.join(BASE_DIR, 'root_dictionary.csv')
SLANG_PATH = os.path.join(BASE_DIR, 'slang_dictionary.csv')

# ================= LOAD =================
model = joblib.load(MODEL_PATH)
vectorizer = joblib.load(VECTORIZER_PATH)
encoder = joblib.load(ENCODER_PATH)

# Load stopwords (buat tags)
stopwords_df = pd.read_csv(STOPWORDS_PATH)
root_df = pd.read_csv(ROOT_PATH)
slang_df = pd.read_csv(SLANG_PATH)

root_dict = set(root_df["Root"])
slang_dict = dict(zip(slang_df["Slang"], slang_df["Kata Asli"]))
stopwords_set = set(stopwords_df["Stop Words"])
STOP_WORDS_ID.update(stopwords_set)

# ================= LOAD SPACY =================
nlp = spacy.load("en_core_web_sm")

# ================= NORMALIZE =================
def normalize_text(text):
    words = text.split()
    normalized = []

    for w in words:
        w_lower = w.lower()

        # slang convert
        if w_lower in slang_dict:
            w_lower = slang_dict[w_lower]

        normalized.append(w_lower)

    return " ".join(normalized)

# ================= TAG FUNCTION =================
def extract_tags(text):
    # bersihin mention & hashtag
    text = re.sub(r"@\w+", "", text)
    text = re.sub(r"#\w+", "", text)

    # normalize slang
    text = normalize_text(text)

    doc = nlp(text)
    tags = []

    for token in doc:
        if token.pos_ in ["NOUN", "PROPN"] and token.text.lower() not in STOP_WORDS_ID:
            tags.append(token.lemma_.lower())

    return [tag for tag, _ in Counter(tags).most_common(5)]
# ================= INPUT =================
if len(sys.argv) < 2:
    print(json.dumps({"error": "No text input"}))
    sys.exit(1)

text = sys.argv[1]

# ================= SENTIMENT (UNCHANGED) =================
X = vectorizer.transform([text])
y_pred = model.predict(X)
sentiment = encoder.inverse_transform(y_pred)[0]

# Confidence = probabilitas tertinggi model untuk prediksi ini
try:
    proba = model.predict_proba(X)[0]
    confidence = round(float(proba.max()), 4)
except Exception:
    confidence = None

# ================= TAGS (NEW) =================
tags = extract_tags(text)

# ================= OUTPUT =================
result = {
    "input": text,
    "sentiment": sentiment,
    "confidence": confidence,
    "tags": tags
}

print(json.dumps(result, ensure_ascii=False))