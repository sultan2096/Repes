# Recette institutionnelle REPES DIGITAL

Scenarios de recette navigateur reel (Playwright + Chrome) rejouables avant chaque mise en production.

## Prerequis
- Application accessible sur http://localhost:8090 (conteneurs Docker actifs)
- `pip install playwright pyotp` et Chrome installe
- Comptes demo seedes (mot de passe `Demo-Repes-123!`)

## Execution (depuis la racine du projet)
```
python tests/recette/recette_profils.py       # les 9 espaces metier
python tests/recette/recette_transversal.py   # workflows inter-profils
python tests/recette/recette_public_ai.py     # contenus publics + REPES AI
python tests/recette/recette_responsive.py    # ordinateur / tablette / telephone
```

Resultats JSON dans `docs/captures/recette/resultats-*.json`, captures PNG au meme endroit.
Les scripts transversaux creent des donnees horodatees de test — nettoyer les artefacts
avant toute bascule production.
