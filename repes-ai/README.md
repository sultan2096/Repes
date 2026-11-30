# REPES AI — service Python/FastAPI

Service indépendant du portail Laravel. RAG TF-IDF (CPU) sur corpus public exporté par Laravel.

## Moteurs (`REPES_AI_ENGINE`)
- `extractive` (défaut) : réponses composées des passages sources — toujours disponible, aucun LLM requis
- `ollama` : nécessite un service Ollama (`OLLAMA_URL`, `OLLAMA_MODEL` — ex. qwen2.5:1.5b, ~2 Go RAM)
- `external` : API compatible OpenAI (`AI_EXTERNAL_URL/KEY/MODEL`) — la clé reste côté serveur, jamais exposée

## Sécurité
Le service n'est pas publié sur Internet : pas de port exposé dans docker-compose.
Laravel fait proxy (`RepeAiController`) avec secret partagé `X-RepeS-AI-Key` + throttle 10 req/min/IP.
Le corpus ne contient que des contenus publics publiés (voir `CorpusExporter`).

## Déploiement
```
docker compose up -d --build repes-ai
# puis dans le conteneur app ou l'admin : relancer l'indexation
```
Variables : `REPES_AI_SECRET` (à changer en production), `REPES_AI_ENGINE`, `STT_ENABLED` (whisper tiny, optionnel).
