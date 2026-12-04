"""Prepare a reproducible multi-angle benchmark from the official COIL-20 archive."""

import json
from pathlib import Path
import sys
from zipfile import ZipFile

archive, destination = map(Path, sys.argv[1:])
destination.mkdir(parents=True, exist_ok=True)
groups = {
    "manifest": (range(1, 16), (2, 7, 12), (5, 12, 21, 33, 55), (16, 17, 18, 19, 20), 12),
    "additional": (range(4, 19), (5, 10, 15), (8, 17, 26, 39, 61), (1, 2, 3, 19, 20), 23),
    "holdout": (
        tuple(number for number in range(1, 21) if number not in (4, 8, 9, 11, 17)),
        (6, 13, 14), (3, 14, 25, 37, 57), (4, 8, 9, 11, 17), 32,
    ),
}

with ZipFile(archive) as source:
    paths = {Path(name).name: name for name in source.namelist() if name.endswith(".png")}
    for name, (inventory, targets, views, absent, negative_view) in groups.items():
        gallery = {str(number): f"obj{number}__0.png" for number in inventory}
        queries = [
            {
                "photo": f"obj{number}__{view}.png",
                "additional_photos": [
                    f"obj{number}__{angle}.png"
                    for angle in ((view + 9) % 72, (view + 61) % 72)
                ],
                "expected": str(number),
            }
            for number in targets
            for view in views
        ]
        queries += [
            {
                "photo": f"obj{number}__{negative_view}.png",
                "additional_photos": [
                    f"obj{number}__{angle}.png"
                    for angle in ((negative_view + 9) % 72, (negative_view + 61) % 72)
                ],
                "expected": None,
            }
            for number in absent
        ]

        photos = set(gallery.values())
        for query in queries:
            photos.update([query["photo"], *query["additional_photos"]])
        for photo in photos:
            (destination / photo).write_bytes(source.read(paths[photo]))
        (destination / f"{name}.json").write_text(
            json.dumps({"gallery": gallery, "queries": queries}, indent=2),
            encoding="utf-8",
        )
