"""Measure photo retrieval on a labelled gallery and separate query photographs."""

import argparse
from collections import Counter
from functools import lru_cache
import json
from pathlib import Path

import numpy as np

from embed import PhotoEncoder


def evaluate(manifest, encoder, threshold, multi_threshold=None):
    labels = json.loads(manifest.read_text(encoding="utf-8"))
    root = manifest.parent
    gallery = labels["gallery"]
    queries = labels["queries"]
    positives = [query for query in queries if query["expected"] is not None]
    negatives = [query for query in queries if query["expected"] is None]
    if len(gallery) < 6 or len(positives) < 5 or not negatives:
        raise ValueError("Gunakan minimal 6 kandidat, 5 foto pencarian yang memiliki pasangan, dan 1 foto tanpa pasangan.")

    for query in queries:
        photos = [query["photo"], *query.get("additional_photos", [])]
        if len(photos) > 3 or len(set(photos)) != len(photos) or set(photos).intersection(gallery.values()):
            raise ValueError("Gunakan satu hingga tiga foto pencarian unik yang terpisah dari foto indeks.")

    @lru_cache(maxsize=256)
    def vector(photo):
        return np.asarray(encoder.encode(root / photo)["vector"])

    ids = list(gallery)
    vectors = np.array([vector(gallery[key]) for key in ids])
    hits = misses = first = false_matches = wrong = 0
    baseline = Counter()
    object_totals = Counter(query["expected"] for query in positives)
    object_hits = Counter()

    for query in queries:
        expected = query["expected"]
        if expected is not None and expected not in gallery:
            raise ValueError(f"Kandidat {expected} tidak ada dalam galeri.")
        original = vectors @ vector(query["photo"])
        scores = original
        applied_threshold = threshold
        if multi_threshold is not None:
            angles = np.array([original, *(vectors @ vector(photo) for photo in query.get("additional_photos", []))])
            if len(angles) > 1:
                scores = 0.65 * angles.max(axis=0) + 0.35 * angles.mean(axis=0)
                applied_threshold = multi_threshold
            original_order = np.argsort(-original, kind="stable")
            original_hits = [ids[index] for index in original_order if original[index] > threshold]
            baseline["first"] += expected is not None and expected in original_hits[:1]
            baseline["top5"] += expected is not None and expected in original_hits[:5]
            baseline["false"] += expected is None and bool(original_hits)
            baseline["wrong"] += sum(key != expected for key in original_hits[:5])
        ranked = sorted(zip(ids, scores.tolist()), key=lambda item: -item[1])
        accepted = [key for key, score in ranked if score > applied_threshold]
        rank = accepted.index(expected) + 1 if expected in accepted else None
        first += rank == 1
        wrong += sum(key != expected for key in accepted[:5])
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

    if multi_threshold is not None:
        print(
            f'Satu foto (ambang {threshold:g}): Top 1 {baseline["first"]}/{len(positives)}, Top 5 {baseline["top5"]}/{len(positives)}, '
            f'tanpa pasangan yang memunculkan hasil {baseline["false"]}/{len(negatives)}, '
            f'kandidat keliru di lima teratas {baseline["wrong"]}'
        )
        print(f'Beberapa foto (ambang {multi_threshold:g})')
    print(f'Top 1: {first}/{len(positives)} · Top 5: {hits}/{len(positives)} · pasangan di luar ambang: {misses}/{len(positives)}')
    print(f'Pencarian tanpa pasangan yang memunculkan hasil: {false_matches}/{len(negatives)}')
    print(f'Kandidat keliru di lima teratas: {wrong}')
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
    parser.add_argument("--compare-views", action="store_true")
    parser.add_argument("--multi-threshold", type=float, default=0.71)
    args = parser.parse_args()
    multi_threshold = args.multi_threshold if args.compare_views else None
    raise SystemExit(0 if evaluate(args.manifest, PhotoEncoder(args.models), args.threshold, multi_threshold) else 1)
