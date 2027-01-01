"""Create embeddings locally without sending report or search data to a network service."""

import argparse
import base64
import io
import json
from pathlib import Path
import sys
import warnings

import numpy as np
import onnxruntime as ort
from PIL import Image, ImageOps

Image.MAX_IMAGE_PIXELS = 45_000_000
warnings.simplefilter("error", Image.DecompressionBombWarning)


def cpu_model(path):
    options = ort.SessionOptions()
    options.intra_op_num_threads = 2
    options.inter_op_num_threads = 1
    return ort.InferenceSession(str(path), options, providers=["CPUExecutionProvider"])


def unit_vector(vector):
    norm = np.linalg.norm(vector)
    if not np.isfinite(norm) or norm == 0 or vector.shape != (384,):
        raise ValueError("Invalid model vector")
    return (vector / norm).tolist()


class PhotoEncoder:
    def __init__(self, directory):
        self.model = cpu_model(directory / "dinov2-small.onnx")

    def encode(self, path, preview=False):
        with Image.open(path) as source:
            if source.format not in {"JPEG", "PNG", "WEBP"}:
                raise ValueError("Unsupported photo format")
            source.draft("RGB", (640, 640))
            image = ImageOps.exif_transpose(source).convert("RGB")

        width, height = image.size
        edge = min(width, height) * (224 / 256)
        box = ((width - edge) / 2, (height - edge) / 2, (width + edge) / 2, (height + edge) / 2)
        crop = image.resize((224, 224), Image.Resampling.BICUBIC, box=box)
        pixels = np.asarray(crop, dtype=np.float32) / 255.0
        mean = np.array([0.485, 0.456, 0.406], dtype=np.float32)
        std = np.array([0.229, 0.224, 0.225], dtype=np.float32)
        pixels = ((pixels - mean) / std).transpose(2, 0, 1)[None, ...]
        hidden = self.model.run(["last_hidden_state"], {"pixel_values": pixels})[0]
        result = {"vector": unit_vector(hidden[0, 0])}

        if preview:
            image.thumbnail((96, 96), Image.Resampling.LANCZOS)
            buffer = io.BytesIO()
            image.save(buffer, format="JPEG", quality=70)
            result["preview"] = base64.b64encode(buffer.getvalue()).decode("ascii")
        return result


class TextEncoder:
    def __init__(self, directory):
        from tokenizers import Tokenizer

        self.model = cpu_model(directory / "multilingual-e5-small.onnx")
        self.tokenizer = Tokenizer.from_file(str(directory / "multilingual-e5-tokenizer.json"))
        self.tokenizer.no_padding()
        self.tokenizer.enable_truncation(max_length=192)

    def encode(self, text):
        encoded = self.tokenizer.encode("query: " + text)
        inputs = {
            "input_ids": np.array([encoded.ids], dtype=np.int64),
            "attention_mask": np.array([encoded.attention_mask], dtype=np.int64),
            "token_type_ids": np.array([encoded.type_ids], dtype=np.int64),
        }
        feeds = {node.name: inputs[node.name] for node in self.model.get_inputs()}
        hidden = self.model.run(["last_hidden_state"], feeds)[0][0]
        pooled = np.average(hidden, axis=0, weights=inputs["attention_mask"][0])
        return {"vector": unit_vector(pooled)}


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("mode", choices=["photo", "photos", "text"])
    parser.add_argument("directory", type=Path)
    args = parser.parse_args()
    payload = json.load(sys.stdin.buffer)
    if args.mode == "photo":
        result = PhotoEncoder(args.directory).encode(payload["path"], payload.get("preview", False))
    elif args.mode == "photos":
        encoder = PhotoEncoder(args.directory)
        result = [encoder.encode(path, preview=index == 0) for index, path in enumerate(payload["paths"])]
    else:
        result = TextEncoder(args.directory).encode(payload["text"])
    json.dump(result, sys.stdout, allow_nan=False, separators=(",", ":"))
