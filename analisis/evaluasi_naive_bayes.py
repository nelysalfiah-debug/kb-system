"""
Evaluasi Naive Bayes kategorik untuk prediksi keterlambatan kunjungan ulang.

Membaca database/data/register_anonim.csv (tanpa nama, NIK, dan alamat lengkap).
Menjalankan validasi silang 5-lipatan yang dikelompokkan per peserta, diulang 20 kali.

Pemakaian (dari folder proyek):
    pip install pandas scikit-learn
    python analisis/evaluasi_naive_bayes.py
"""
import warnings

import numpy as np
import pandas as pd
from sklearn.metrics import (accuracy_score, confusion_matrix, f1_score,
                             precision_score, recall_score, roc_auc_score)
from sklearn.model_selection import StratifiedGroupKFold
from sklearn.naive_bayes import CategoricalNB

warnings.filterwarnings("ignore")

BATAS_TERLAMBAT = 7  # hari setelah tanggal jadwal

r = pd.read_csv("database/data/register_anonim.csv",
                parse_dates=["tanggal_kunjungan", "tanggal_kembali"])
r = r.sort_values(["kode_peserta", "tanggal_kunjungan"]).reset_index(drop=True)

r["berikutnya"] = r.groupby("kode_peserta")["tanggal_kunjungan"].shift(-1)
r["kunj"] = r.groupby("kode_peserta").cumcount() + 1
r["selisih"] = (r["berikutnya"] - r["tanggal_kembali"]).dt.days
r["selisih_sebelumnya"] = r.groupby("kode_peserta")["selisih"].shift(1)

d = r[r["berikutnya"].notna() & r["tanggal_kembali"].notna() & r["metode"].notna()].copy()
d["y"] = (d["selisih"] > BATAS_TERLAMBAT).astype(int)
d["prev_late"] = (d["selisih_sebelumnya"] > BATAS_TERLAMBAT).fillna(False).astype(int)

fitur = pd.DataFrame({
    "jenis": d["metode"],
    "wilayah": d["wilayah"],
    "kunj": pd.cut(d["kunj"], [0, 1, 2, 99], labels=["1", "2", "3+"]).astype(str),
    "bb": pd.cut(d["bb"], [0, 50, 60, 999], labels=["<=50", "51-60", ">60"]).astype(object).fillna("kosong").astype(str),
    "td": pd.cut(d["sistolik"], [0, 119, 139, 999], labels=["normal", "pra", "tinggi"]).astype(object).fillna("kosong").astype(str),
    "prev_late": d["prev_late"].astype(str),
})
X = fitur.apply(lambda s: s.astype("category").cat.codes).values
y = d["y"].values
grup = d["kode_peserta"].values

print(f"Pasangan kunjungan berlabel: {len(y)} | terlambat: {y.sum()} ({y.mean():.1%}) | peserta: {d['kode_peserta'].nunique()}")
print(f"Akurasi dasar (tebak semua tepat waktu): {1 - y.mean():.1%}")

hasil, matriks = [], []
for seed in range(20):
    cv = StratifiedGroupKFold(5, shuffle=True, random_state=seed)
    proba = np.zeros(len(y))
    pred = np.zeros(len(y))
    for latih, uji in cv.split(X, y, grup):
        m = CategoricalNB(alpha=1.0, min_categories=X.max(0) + 1).fit(X[latih], y[latih])
        p = m.predict_proba(X[uji])[:, 1]
        proba[uji] = p
        pred[uji] = (p >= y[latih].mean()).astype(int)  # ambang = proporsi terlambat di data latih
    hasil.append([roc_auc_score(y, proba), f1_score(y, pred), precision_score(y, pred, zero_division=0),
                  recall_score(y, pred), accuracy_score(y, pred)])
    matriks.append(confusion_matrix(y, pred).ravel())

h = np.array(hasil)
nama = ["AUC", "F1", "Precision", "Recall", "Akurasi"]
print("\nRerata dan simpangan baku dari 20 pengulangan:")
for n, rata, sd in zip(nama, h.mean(0), h.std(0)):
    print(f"  {n:<10} {rata:.3f} +/- {sd:.3f}")
tn, fp, fn, tp = np.mean(matriks, axis=0)
print(f"\nMatriks konfusi rata-rata (n={len(y)}): TN={tn:.1f} FP={fp:.1f} FN={fn:.1f} TP={tp:.1f}")
