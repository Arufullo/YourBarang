"""Prepare a reproducible multi-angle benchmark from the official COIL-20 archive."""

import json
from pathlib import Path
import sys
from zipfile import ZipFile

archive, destination = map(Path, sys.argv[1:])
destination.mkdir(parents=True, exist_ok=True)
groups = {
    "manifest": ((1, 16), (2, 7, 12), (5, 12, 21, 33, 55), (16, 17, 18, 19, 20), 12),
    "additional": ((4, 19), (5, 10, 15), (8, 17, 26, 39, 61), (1, 2, 3, 19, 20), 23),
}

with ZipFile(archive) as source:
    paths = {Path(name).name: name for name in source.namelist() if name.endswith(".png")}
    for name, (gallery_range, targets, views, absent, negative_view) in groups.items():
        gallery = {str(number): f"obj{number}__0.png" for number in range(*gallery_range)}
        queries = [
            {"photo": f"obj{number}__{view}.png", "expected": str(number)}
            for number in targets
            for view in views
        ]
        queries += [
            {"photo": f"obj{number}__{negative_view}.png", "expected": None}
            for number in absent
        ]

        for photo in {*gallery.values(), *(query["photo"] for query in queries)}:
            (destination / photo).write_bytes(source.read(paths[photo]))
        (destination / f"{name}.json").write_text(
            json.dumps({"gallery": gallery, "queries": queries}, indent=2),
            encoding="utf-8",
        )
