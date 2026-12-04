"""Measure photo retrieval on a labelled gallery and separate query photographs."""

import argparse
from collections import Counter
import json
from pathlib import Path

import numpy as np

from embed import PhotoEncoder


def evaluate(manifest, encoder, threshold):
    labels = json.loads(manifest.read_text(encoding="utf-8"))
    root = manifest.parent
    gallery = labels["gallery"]
    queries = labels["queries"]
    positives = [query for query in queries if query["expected"] is not None]
    negatives = [query for query in queries if query["expected"] is None]
    if len(gallery) < 6 or len(positives) < 5 or not negatives:
        raise ValueError("Gunakan minimal 6 kandidat, 5 foto pencarian yang memiliki pasangan, dan 1 foto tanpa pasangan.")

    if any(query["photo"] in gallery.values() for query in queries):
        raise ValueError("Gunakan foto pencarian terpisah dari foto indeks.")

    ids = list(gallery)
    vectors = np.array([encoder.encode(root / gallery[key])["vector"] for key in ids])
    hits = misses = false_matches = 0
    object_totals = Counter(query["expected"] for query in positives)
    object_hits = Counter()

    for query in queries:
        expected = query["expected"]
        if expected is not None and expected not in gallery:
            raise ValueError(f"Kandidat {expected} tidak ada dalam galeri.")
        scores = vectors @ np.array(encoder.encode(root / query["photo"])["vector"])
        ranked = sorted(zip(ids, scores.tolist()), key=lambda item: -item[1])
        accepted = [key for key, score in ranked if score > threshold]
        rank = accepted.index(expected) + 1 if expected in accepted else None
        if expected is None:
            false_matches += bool(accepted)
        else:
            if rank is not None and rank <= 5:
                hits += 1
                object_hits[expected] += 1
            misses += rank is None
        expected_score = f"{dict(ranked)[expected]:.3f}" if expected is not None else "—"
        print(
            f'{query["photo"]}: peringkat={rank}, skor pasangan={expected_score}, '
            f'skor tertinggi={ranked[0][1]:.3f}, diterima={len(accepted)}'
        )

    print(f'Top 5: {hits}/{len(positives)} · pasangan di luar ambang: {misses}/{len(positives)}')
    print(f'Pencarian tanpa pasangan yang memunculkan hasil: {false_matches}/{len(negatives)}')
    for key, total in object_totals.items():
        print(f'Objek {key}, Top 5: {object_hits[key]}/{total}')
    return hits / len(positives) >= 0.80 and all(
        object_hits[key] / total >= 0.80 for key, total in object_totals.items() if total >= 5
    )


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("manifest", type=Path)
    parser.add_argument("--models", type=Path, default=Path("storage/app/private/matching-models"))
    parser.add_argument("--threshold", type=float, default=0.58)
    args = parser.parse_args()
    raise SystemExit(0 if evaluate(args.manifest, PhotoEncoder(args.models), args.threshold) else 1)
