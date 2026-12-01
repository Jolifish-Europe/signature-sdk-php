# Publier une version

1. Mettre à jour `CHANGELOG.md` (et `Client::VERSION` dans `src/Client.php`).
2. Vérifier : `composer install && composer test`.
3. Commit, puis tag : `git tag v1.x.y && git push origin main --tags`.
4. Packagist publie automatiquement la version grâce au webhook GitHub.

**Première publication** : sur <https://packagist.org/packages/submit>, soumettre `https://github.com/Jolifish-Europe/signature-sdk-php` avec un compte membre de l'organisation, puis vérifier que la mise à jour automatique est activée (GitHub Hook).
