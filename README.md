# Jolifish Signature — SDK PHP

[![Tests](https://github.com/Jolifish-Europe/signature-sdk-php/actions/workflows/tests.yml/badge.svg)](https://github.com/Jolifish-Europe/signature-sdk-php/actions/workflows/tests.yml)
[![Packagist](https://img.shields.io/packagist/v/jolifish/signature-sdk)](https://packagist.org/packages/jolifish/signature-sdk)
[![Licence MIT](https://img.shields.io/badge/licence-MIT-blue)](LICENSE)

SDK officiel de l'API de signature électronique Jolifish Signature.
- Compatible avec l'API **v1**.
- Nécessite PHP 8.1 ou plus.
- Documentation de l'API : `https://<votre-domaine-de-signature>/docs`.

```bash
composer require jolifish/signature-sdk
```

## Démarrage

```php
use Jolifish\Signature\Client;
use Jolifish\Signature\Resources\Envelopes;

$client = new Client('jfs_…', 'https://signature.votre-domaine.fr');

// Création et envoi immédiat (les ancres {{signature:1}}… du PDF placent les champs).
$envelope = $client->envelopes()->create([
    'title' => 'Contrat de prestation',
    'external_reference' => 'CRM-2026-0042',
    'signers' => [
        ['name' => 'Jean Dupont', 'email' => 'jean@exemple.fr', 'phone' => '06 12 34 56 78'],
    ],
    'options' => ['otp_channel' => 'email', 'reminder_days' => [2, 5]],
], files: ['/chemin/contrat.pdf'], idempotencyKey: 'CRM-2026-0042');

// Variante JSON (base64) : 'documents' => [Envelopes::document('/chemin/contrat.pdf')]

echo $envelope['id'], ' ', $envelope['status']; // … pending
```

## Suivre et récupérer

```php
$envelope = $client->envelopes()->get($id);
$values = $client->envelopes()->values($id);            // ['iban' => 'FR76…', 'cgv' => '1']

foreach ($envelope['documents'] as $document) {
    $client->envelopes()->downloadDocument($id, $document['id'], saveTo: "/archives/{$document['name']}");
}
$client->envelopes()->downloadProof($id, saveTo: '/archives/preuve.pdf');

$client->envelopes()->remind($id);
$client->envelopes()->cancel($id, 'Doublon');
$client->envelopes()->list(['status' => 'pending', 'per_page' => 50]);
```

## Webhooks

```php
$webhook = $client->webhooks()->create('https://crm.exemple.fr/webhooks/signature', ['envelope.completed', 'envelope.refused']);
$secret = $webhook['secret']; // à conserver : renvoyé une seule fois

// Dans votre contrôleur de réception :
use Jolifish\Signature\Webhook;

$event = Webhook::constructEvent(
    file_get_contents('php://input'),
    $_SERVER['HTTP_JOLIFISH_SIGNATURE'] ?? '',
    $secret,
); // lève SignatureVerificationException si la signature est invalide ou trop ancienne

if ($event['event'] === 'envelope.completed') {
    $envelopeId = $event['data']['envelope']['id'];
}
```

## Erreurs

Toutes les erreurs de l'API lèvent `Jolifish\Signature\Exceptions\ApiException`, qui expose :
- `$status` : le code HTTP ;
- `$errorCode` : par exemple `validation_error` ou `smtp_not_configured` ;
- `$errors` : les détails par champ.

## Tests

```bash
composer install && composer test
```

## Licence

MIT — voir [LICENSE](LICENSE). Pour signaler une faille de sécurité, voir [SECURITY.md](SECURITY.md).
