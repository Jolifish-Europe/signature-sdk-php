# Changelog

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · versions : [SemVer](https://semver.org/lang/fr/).

## [1.0.0] — 2026-12-01

Première version publique, compatible avec l'API Jolifish Signature **v1**.

- Demandes : création (fichiers ou base64, ancres et champs par coordonnées), liste filtrée, consultation, envoi, relance, annulation, suppression de brouillon.
- Valeurs saisies par les signataires, journal d'audit, téléchargement des PDF signés et du dossier de preuve.
- Webhooks : gestion des abonnements et vérification de la signature HMAC des événements reçus.
- Idempotence (`Idempotency-Key`) et erreurs typées.
