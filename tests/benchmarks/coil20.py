"""Prepare a reproducible multi-angle benchmark from the official COIL-20 archive."""

import json
from pathlib import Path
import sys
from zipfile import ZipFile

archive, destination = map(Path, sys.argv[1:])
destination.mkdir(parents=True, exist_ok=True)
gallery = {str(number): f"obj{number}__0.png" for number in range(1, 16)}
queries = [
    {"photo": f"obj{number}__{angle}.png", "expected": str(number)}
    for number in (2, 7, 12)
    for angle in (5, 12, 21, 33, 55)
]
queries += [{"photo": f"obj{number}__12.png", "expected": None} for number in range(16, 21)]

with ZipFile(archive) as source:
    paths = {Path(name).name: name for name in source.namelist() if name.endswith(".png")}
    for name in {*gallery.values(), *(query["photo"] for query in queries)}:
        (destination / name).write_bytes(source.read(paths[name]))

(destination / "manifest.json").write_text(
    json.dumps({"gallery": gallery, "queries": queries}, indent=2),
    encoding="utf-8",
)
