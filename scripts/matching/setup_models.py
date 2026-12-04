"""Download and verify the published ONNX weights used by YourBarang."""

import argparse
import hashlib
from pathlib import Path
from tempfile import NamedTemporaryFile
from urllib.request import urlopen


PHOTO_MODEL = (
    "dinov2-small.onnx",
    "Xenova/dinov2-small/resolve/main/onnx/model_quantized.onnx",
    "3afdc8bc63b50558d6e5770f5b799bb82455c2311183a2de43803f343a29d917",
)
TEXT_MODELS = [
    (
        "multilingual-e5-small.onnx",
        "Xenova/multilingual-e5-small/resolve/main/onnx/model_quantized.onnx",
        "f80102d3f2a1229f387d3c81909990d8945513e347b0eab049f7de3c6f98c193",
    ),
    (
        "multilingual-e5-tokenizer.json",
        "Xenova/multilingual-e5-small/resolve/main/tokenizer.json",
        "0b44a9d7b51c3c62626640cda0e2c2f70fdacdc25bbbd68038369d14ebdf4c39",
    ),
]


def install(directory, name, source, expected):
    target = directory / name
    if target.exists():
        with target.open("rb") as existing:
            if hashlib.file_digest(existing, "sha256").hexdigest() == expected:
                print(f"{name}: tersedia", flush=True)
                return

    print(f"{name}: mengunduh", flush=True)
    with NamedTemporaryFile(dir=directory, delete=False) as output:
        temporary = Path(output.name)
    try:
        with urlopen(f"https://huggingface.co/{source}", timeout=45) as response, temporary.open("wb") as output:
            sha = hashlib.sha256()
            while block := response.read(1024 * 1024):
                sha.update(block)
                output.write(block)
        if sha.hexdigest() != expected:
            raise ValueError(f"SHA-256 tidak cocok untuk {name}")
        temporary.replace(target)
    finally:
        temporary.unlink(missing_ok=True)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    default = Path(__file__).resolve().parents[2] / "storage/app/private/matching-models"
    parser.add_argument("--directory", type=Path, default=default)
    parser.add_argument("--photo-only", action="store_true")
    args = parser.parse_args()
    args.directory.mkdir(parents=True, exist_ok=True)
    chosen_models = [PHOTO_MODEL] if args.photo_only else [PHOTO_MODEL, *TEXT_MODELS]
    for model in chosen_models:
        install(args.directory, *model)
