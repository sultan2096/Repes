"""
REPES AI — service FastAPI indépendant (OpenJarvis-inspired, local-first).

Architecture :
- RAG TF-IDF léger (scikit-learn, CPU-only) sur un corpus public exporté par Laravel.
- Moteurs LLM interchangeables : 'ollama' (local), 'external' (API compatible OpenAI),
  'extractive' (repli sans LLM : réponse composée des passages sources).
- Jamais exposé directement à Internet : Laravel fait proxy avec secret partagé.
"""
import os
import time
import json
import threading
from typing import Optional

import httpx
import numpy as np
from fastapi import FastAPI, Header, HTTPException, UploadFile
from fastapi.responses import JSONResponse
from pydantic import BaseModel
from sklearn.feature_extraction.text import TfidfVectorizer

APP_SECRET = os.environ.get("REPES_AI_SECRET", "")
ENGINE = os.environ.get("REPES_AI_ENGINE", "extractive")  # ollama | external | extractive
OLLAMA_URL = os.environ.get("OLLAMA_URL", "http://ollama:11434")
OLLAMA_MODEL = os.environ.get("OLLAMA_MODEL", "qwen2.5:1.5b")
EXTERNAL_URL = os.environ.get("AI_EXTERNAL_URL", "")
EXTERNAL_KEY = os.environ.get("AI_EXTERNAL_KEY", "")
EXTERNAL_MODEL = os.environ.get("AI_EXTERNAL_MODEL", "")
CORPUS_PATH = os.environ.get("CORPUS_PATH", "/data/corpus.json")
STT_ENABLED = os.environ.get("STT_ENABLED", "false").lower() == "true"

SYSTEM_PROMPT = """Tu es REPES AI, l'assistant documentaire de la plateforme REPES DIGITAL.
Tu réponds en français par défaut (ou en anglais si la question est en anglais), de manière professionnelle et pédagogique,
avec le vocabulaire de la gouvernance des pêches. Tu réponds UNIQUEMENT à partir des extraits documentaires fournis.
Si l'information est absente des extraits, tu dis clairement que tu n'as pas cette information dans la base documentaire —
tu n'inventes jamais. Tu ne te présentes jamais comme un responsable officiel du REPES. Réponses concises (5-8 lignes max)."""

app = FastAPI(title="REPES AI", version="1.0.0")


class Corpus:
    """Index TF-IDF du corpus public, rechargé à chaud après réindexation."""

    def __init__(self):
        self.lock = threading.Lock()
        self.vectorizer: Optional[TfidfVectorizer] = None
        self.matrix = None
        self.chunks: list[dict] = []
        self.indexed_at: Optional[float] = None
        self.load()

    def load(self):
        try:
            with open(CORPUS_PATH, encoding="utf-8") as fh:
                self.chunks = json.load(fh)
        except (FileNotFoundError, json.JSONDecodeError):
            self.chunks = []
        if self.chunks:
            texts = [c["text"] for c in self.chunks]
            self.vectorizer = TfidfVectorizer(max_features=20000, ngram_range=(1, 2), sublinear_tf=True)
            self.matrix = self.vectorizer.fit_transform(texts)
        else:
            self.vectorizer, self.matrix = None, None
        self.indexed_at = time.time()

    def search(self, query: str, k: int = 5) -> list[dict]:
        if not self.vectorizer or not self.chunks:
            return []
        q = self.vectorizer.transform([query])
        scores = (self.matrix @ q.T).toarray().ravel()
        if scores.max() <= 0:
            return []
        top = np.argsort(scores)[::-1][:k]
        return [
            {**self.chunks[i], "score": float(scores[i])}
            for i in top if scores[i] > 0.05
        ]


corpus = Corpus()

stats = {"queries": 0, "answers": 0, "no_answer": 0, "errors": 0, "started_at": time.time()}


def check_secret(x_repes_ai_key: Optional[str]):
    if not APP_SECRET or x_repes_ai_key != APP_SECRET:
        raise HTTPException(status_code=401, detail="unauthorized")


class ChatRequest(BaseModel):
    question: str
    lang: str = "fr"
    history: list[dict] = []


async def generate_with_ollama(prompt: str) -> str:
    async with httpx.AsyncClient(timeout=60) as client:
        r = await client.post(f"{OLLAMA_URL}/api/generate", json={
            "model": OLLAMA_MODEL, "prompt": prompt, "stream": False,
            "options": {"temperature": 0.2, "num_predict": 350},
        })
        r.raise_for_status()
        return r.json().get("response", "").strip()


async def generate_with_external(messages: list[dict]) -> str:
    async with httpx.AsyncClient(timeout=60) as client:
        r = await client.post(EXTERNAL_URL, headers={"Authorization": f"Bearer {EXTERNAL_KEY}"},
                              json={"model": EXTERNAL_MODEL, "messages": messages, "temperature": 0.2, "max_tokens": 400})
        r.raise_for_status()
        return r.json()["choices"][0]["message"]["content"].strip()


def extractive_answer(passages: list[dict], lang: str) -> str:
    """Repli sans LLM : compose une réponse à partir des meilleurs passages."""
    intro = ("Voici ce que la base documentaire publique du REPES indique :"
             if lang == "fr" else "Here is what the REPES public knowledge base states:")
    parts = []
    for p in passages[:3]:
        text = p["text"].strip()
        parts.append(text if len(text) < 600 else text[:600].rsplit(" ", 1)[0] + "…")
    return intro + "\n\n" + "\n\n".join(f"— {t}" for t in parts)


NO_ANSWER = {
    "fr": "Je n'ai pas trouvé cette information dans la base documentaire publique du REPES. Vous pouvez reformuler votre question ou consulter les pages Actualités, Publications et Agenda du portail.",
    "en": "I could not find this information in the REPES public knowledge base. You may rephrase your question or browse the News, Publications and Agenda pages of the portal.",
}


@app.get("/health")
async def health():
    return {
        "status": "ok",
        "engine": ENGINE,
        "chunks": len(corpus.chunks),
        "indexed_at": corpus.indexed_at,
        "stt": STT_ENABLED,
    }


@app.post("/reindex")
async def reindex(x_repes_ai_key: Optional[str] = Header(None)):
    check_secret(x_repes_ai_key)
    with corpus.lock:
        corpus.load()
    return {"chunks": len(corpus.chunks)}


@app.post("/chat")
async def chat(req: ChatRequest, x_repes_ai_key: Optional[str] = Header(None)):
    check_secret(x_repes_ai_key)
    stats["queries"] += 1
    question = req.question.strip()
    if not question:
        raise HTTPException(status_code=422, detail="empty question")
    lang = req.lang if req.lang in ("fr", "en") else "fr"

    passages = corpus.search(question, k=5)
    sources = [
        {"title": p.get("title", ""), "url": p.get("url", ""), "type": p.get("type", "document")}
        for p in passages[:3]
    ]
    if not passages:
        stats["no_answer"] += 1
        return {"answer": NO_ANSWER[lang], "sources": [], "engine": "none"}

    engine_used = ENGINE
    context = "\n\n".join(f"[{p.get('title','')}]\n{p['text']}" for p in passages[:4])

    if ENGINE == "extractive":
        answer = extractive_answer(passages, lang)
    else:
        user_prompt = f"Extraits documentaires :\n{context}\n\nQuestion : {question}"
        try:
            if ENGINE == "ollama":
                answer = await generate_with_ollama(f"{SYSTEM_PROMPT}\n\n{user_prompt}")
            elif ENGINE == "external":
                answer = await generate_with_external([
                    {"role": "system", "content": SYSTEM_PROMPT},
                    {"role": "user", "content": user_prompt},
                ])
            else:
                answer = extractive_answer(passages, lang)
                engine_used = "extractive"
        except Exception:
            stats["errors"] += 1
            # Repli gracieux : le moteur est en panne, on sert l'extractif
            answer = extractive_answer(passages, lang)
            engine_used = "extractive-fallback"

    stats["answers"] += 1
    return {"answer": answer, "sources": sources, "engine": engine_used}


@app.post("/stt")
async def stt(file: UploadFile, x_repes_ai_key: Optional[str] = Header(None)):
    check_secret(x_repes_ai_key)
    if not STT_ENABLED:
        return JSONResponse({"error": "stt_disabled"}, status_code=501)
    try:
        from faster_whisper import WhisperModel
    except ImportError:
        return JSONResponse({"error": "stt_unavailable"}, status_code=501)
    audio = await file.read()
    tmp = "/tmp/stt-input"
    with open(tmp, "wb") as fh:
        fh.write(audio)
    model = WhisperModel("tiny", device="cpu", compute_type="int8")
    segments, info = model.transcribe(tmp, language=None)
    text = " ".join(s.text for s in segments).strip()
    os.remove(tmp)
    return {"text": text, "language": info.language}


@app.get("/stats")
async def get_stats(x_repes_ai_key: Optional[str] = Header(None)):
    check_secret(x_repes_ai_key)
    return {**stats, "chunks": len(corpus.chunks), "engine": ENGINE}
