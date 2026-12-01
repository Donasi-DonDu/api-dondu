from __future__ import annotations

import os
import re
import tempfile
from contextlib import asynccontextmanager
from pathlib import Path
from typing import Any

import cv2
import numpy as np
from fastapi import FastAPI, File, HTTPException, UploadFile
from paddleocr import PaddleOCR
from insightface.app import FaceAnalysis


OCR_CONFIDENCE_THRESHOLD = float(os.getenv("OCR_CONFIDENCE_THRESHOLD", "0.70"))
FACE_MATCH_THRESHOLD = float(os.getenv("FACE_MATCH_THRESHOLD", "0.40"))
LIVENESS_MODE = os.getenv("LIVENESS_MODE", "basic")
FACE_MODEL_NAME = os.getenv("FACE_MODEL_NAME", "buffalo_sc")
MAX_UPLOAD_BYTES = int(os.getenv("MAX_UPLOAD_MB", "5")) * 1024 * 1024
IDENTITY_FIELD_NAMES = (
    "province", "regency", "nik", "name", "birth_info", "gender",
    "blood_type", "address", "rt_rw", "village", "district", "religion",
    "marital_status", "occupation", "citizenship", "valid_until",
)

ocr_engine: PaddleOCR | None = None
face_engine: FaceAnalysis | None = None


@asynccontextmanager
async def lifespan(_: FastAPI):
    global ocr_engine, face_engine

    ocr_engine = PaddleOCR(
        use_doc_orientation_classify=False,
        use_doc_unwarping=False,
        use_textline_orientation=False,
    )
    face_engine = FaceAnalysis(name=FACE_MODEL_NAME, providers=["CPUExecutionProvider"])
    face_engine.prepare(ctx_id=0, det_size=(640, 640))
    yield


app = FastAPI(title="DonDu Identity Service", lifespan=lifespan)


@app.get("/health")
def health() -> dict[str, Any]:
    return {
        "status": "ok",
        "ocr_loaded": ocr_engine is not None,
        "face_loaded": face_engine is not None,
        "liveness_mode": LIVENESS_MODE,
    }


@app.post("/ocr")
async def extract_identity(file: UploadFile = File(...)) -> dict[str, Any]:
    content = await read_upload(file)
    suffix = Path(file.filename or "document.jpg").suffix or ".jpg"

    temporary_path: str | None = None

    with tempfile.NamedTemporaryFile(suffix=suffix, delete=False) as temporary_file:
        temporary_file.write(content)
        temporary_file.flush()
        temporary_path = temporary_file.name

    try:
        fields, confidence = run_ocr(temporary_path)
    finally:
        Path(temporary_path).unlink(missing_ok=True)

    nik = normalize_nik(fields.get("nik", ""))
    name = clean_text(fields.get("name", ""))

    if len(nik) != 16 or not name or confidence < OCR_CONFIDENCE_THRESHOLD:
        raise HTTPException(status_code=422, detail="KTP OCR confidence is too low or required fields are missing.")

    return {
        "data": {
            **fields,
            "nik": nik,
            "name": name,
            "confidence": confidence,
        }
    }


@app.post("/verify")
async def verify_face(
    document: UploadFile = File(...),
    selfie: UploadFile = File(...),
) -> dict[str, Any]:
    document_bytes = await read_upload(document)
    selfie_bytes = await read_upload(selfie)
    document_image = decode_image(document_bytes)
    selfie_image = decode_image(selfie_bytes)

    if face_engine is None:
        raise HTTPException(status_code=503, detail="Face model is not loaded.")

    document_faces = face_engine.get(document_image)
    selfie_faces = face_engine.get(selfie_image)

    if len(document_faces) != 1 or len(selfie_faces) != 1:
        raise HTTPException(status_code=422, detail="Exactly one face must be visible in each image.")

    match_score = cosine_similarity(document_faces[0].embedding, selfie_faces[0].embedding)
    liveness_score = basic_liveness_score(selfie_image)
    liveness_passed = liveness_score >= 0.50 if LIVENESS_MODE == "basic" else False

    return {
        "data": {
            "matched": match_score >= FACE_MATCH_THRESHOLD,
            "liveness_passed": liveness_passed,
            "match_score": round(match_score, 4),
            "liveness_score": round(liveness_score, 4),
        }
    }


async def read_upload(file: UploadFile) -> bytes:
    content = await file.read()

    if not content or len(content) > MAX_UPLOAD_BYTES:
        raise HTTPException(status_code=422, detail="Uploaded file is empty or too large.")

    return content


def decode_image(content: bytes) -> np.ndarray:
    image = cv2.imdecode(np.frombuffer(content, dtype=np.uint8), cv2.IMREAD_COLOR)

    if image is None:
        raise HTTPException(status_code=422, detail="Uploaded file is not a readable image.")

    return image


def run_ocr(path: str) -> tuple[dict[str, str], float]:
    if ocr_engine is None:
        raise HTTPException(status_code=503, detail="OCR model is not loaded.")

    image = cv2.imread(path)
    if image is None:
        raise HTTPException(status_code=422, detail="Uploaded file is not a readable image.")

    height, width = image.shape[:2]
    scale = min(2.0, max(1.0, 900.0 / max(height, width)))
    if scale > 1.0:
        image = cv2.resize(image, None, fx=scale, fy=scale, interpolation=cv2.INTER_CUBIC)
        cv2.imwrite(path, image)

    result = ocr_engine.predict(path)
    lines: list[tuple[str, float]] = []

    for page in result:
        page_data = getattr(page, "json", None)
        if callable(page_data):
            page_data = page_data()

        if isinstance(page_data, dict) and isinstance(page_data.get("res"), dict):
            page_data = page_data["res"]

        if not isinstance(page_data, dict):
            try:
                page_data = page["res"]
            except (KeyError, TypeError, IndexError):
                page_data = {}

        texts = page_data.get("rec_texts", [])
        scores = page_data.get("rec_scores", [])
        lines.extend((str(text), float(scores[index]) if index < len(scores) else 0.0) for index, text in enumerate(texts))

    fields = parse_identity_fields([text for text, _ in lines])
    confidence = sum((score for _, score in lines), 0.0) / len(lines) if lines else 0.0

    return {name: fields.get(name, "") for name in IDENTITY_FIELD_NAMES}, confidence


def parse_identity_fields(lines: list[str]) -> dict[str, str]:
    normalized_lines = [clean_text(line) for line in lines if clean_text(line)]
    fields: dict[str, str] = {}

    for index, line in enumerate(normalized_lines):
        lower_line = line.lower()
        label_line = re.sub(r"[^a-z0-9]+", " ", lower_line).strip()
        next_line = normalized_lines[index + 1] if index + 1 < len(normalized_lines) else ""

        if re.search(r"\bnik\b", label_line):
            fields["nik"] = normalize_nik(line) or normalize_nik(next_line)
        elif "nama" in label_line:
            fields["name"] = value_after_label(line, "nama") or next_line
        elif "alamat" in label_line:
            fields["address"] = value_after_label(line, "alamat") or next_line
        elif "provinsi" in label_line:
            fields["province"] = value_after_label(line, "provinsi") or next_line
        elif "kabupaten" in label_line or "kota" in label_line:
            fields["regency"] = value_after_label(line, "kabupaten|kota") or next_line
        elif "tempat tgl lahir" in label_line:
            fields["birth_info"] = value_after_label(line, "lahir") or next_line
        elif "jenis kelamin" in label_line:
            fields["gender"] = value_after_label(line, "jenis kelamin") or next_line
        elif "gol darah" in label_line or "golongan darah" in label_line:
            fields["blood_type"] = value_after_label(line, "darah") or next_line
        elif "rt rw" in label_line:
            fields["rt_rw"] = value_after_label(line, "rt/rw") or next_line
        elif "kel desa" in label_line or "kelurahan" in label_line:
            fields["village"] = value_after_label(line, "kel/desa") or next_line
        elif "kecamatan" in label_line:
            fields["district"] = value_after_label(line, "kecamatan") or next_line
        elif "agama" in label_line:
            fields["religion"] = value_after_label(line, "agama") or next_line
        elif "status perkawinan" in label_line:
            fields["marital_status"] = value_after_label(line, "status perkawinan") or next_line
        elif "pekerjaan" in label_line:
            fields["occupation"] = value_after_label(line, "pekerjaan") or next_line
        elif "kewarganegaraan" in label_line:
            fields["citizenship"] = value_after_label(line, "kewarganegaraan") or next_line
        elif "berlaku hingga" in label_line:
            fields["valid_until"] = value_after_label(line, "berlaku hingga") or next_line

    return fields


def value_after_label(line: str, label: str) -> str:
    label_pattern = label if "|" in label else re.escape(label)
    value = re.split(rf"(?:{label_pattern})\s*:?\s*", line, maxsplit=1, flags=re.IGNORECASE)
    return clean_text(value[1]) if len(value) == 2 else ""


def normalize_nik(value: str) -> str:
    return re.sub(r"\D+", "", value)[:16]


def clean_text(value: str) -> str:
    return re.sub(r"\s+", " ", value).strip(" :;|\t\n")


def cosine_similarity(left: np.ndarray, right: np.ndarray) -> float:
    denominator = np.linalg.norm(left) * np.linalg.norm(right)

    if denominator == 0:
        return 0.0

    return float(np.dot(left, right) / denominator)


def basic_liveness_score(image: np.ndarray) -> float:
    grayscale = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    sharpness = min(cv2.Laplacian(grayscale, cv2.CV_64F).var() / 300.0, 1.0)
    brightness = float(np.mean(grayscale) / 255.0)

    return max(0.0, min((sharpness + brightness) / 2.0, 1.0))
