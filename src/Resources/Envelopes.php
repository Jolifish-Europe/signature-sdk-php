<?php

declare(strict_types=1);

namespace Jolifish\Signature\Resources;

use InvalidArgumentException;
use Jolifish\Signature\Client;

/**
 * Demandes de signature.
 */
final class Envelopes
{
    public function __construct(private readonly Client $client) {}

    /**
     * Crée une demande. Les PDF sont passés soit dans $data['documents'] (base64, voir self::document()),
     * soit en chemins de fichiers dans $files (envoi multipart).
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $files  Chemins de fichiers PDF locaux
     * @return array<string, mixed>
     */
    public function create(array $data, array $files = [], ?string $idempotencyKey = null): array
    {
        $headers = $idempotencyKey ? ['Idempotency-Key' => $idempotencyKey] : [];

        if ($files === []) {
            return $this->client->json('POST', 'envelopes', ['json' => $data, 'headers' => $headers])['data'];
        }

        $multipart = self::flatten($data);
        foreach ($files as $path) {
            if (! is_readable($path)) {
                throw new InvalidArgumentException("Fichier illisible : {$path}");
            }
            $multipart[] = ['name' => 'files[]', 'contents' => fopen($path, 'rb'), 'filename' => basename($path), 'headers' => ['Content-Type' => 'application/pdf']];
        }

        return $this->client->json('POST', 'envelopes', ['multipart' => $multipart, 'headers' => $headers])['data'];
    }

    /**
     * Document prêt à être placé dans $data['documents'] (encodage base64).
     *
     * @return array{name: string, content: string}
     */
    public static function document(string $path, ?string $name = null): array
    {
        $content = @file_get_contents($path);
        if ($content === false) {
            throw new InvalidArgumentException("Fichier illisible : {$path}");
        }

        return ['name' => $name ?? basename($path), 'content' => base64_encode($content)];
    }

    /**
     * @param  array{status?: string, external_reference?: string, created_after?: string, created_before?: string, per_page?: int, page?: int}  $filters
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>, links: array<string, mixed>}
     */
    public function list(array $filters = []): array
    {
        return $this->client->json('GET', 'envelopes', ['query' => $filters]);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->client->json('GET', "envelopes/{$id}")['data'];
    }

    /**
     * @return array<string, mixed>
     */
    public function send(string $id): array
    {
        return $this->client->json('POST', "envelopes/{$id}/send")['data'];
    }

    /**
     * @return array<string, mixed>
     */
    public function cancel(string $id, ?string $reason = null): array
    {
        return $this->client->json('POST', "envelopes/{$id}/cancel", ['json' => ['reason' => $reason]])['data'];
    }

    /**
     * @return list<array<string, mixed>> Signataires relancés
     */
    public function remind(string $id): array
    {
        return $this->client->json('POST', "envelopes/{$id}/remind")['reminded'];
    }

    public function delete(string $id): void
    {
        $this->client->raw('DELETE', "envelopes/{$id}");
    }

    /**
     * Champs et valeurs saisies par les signataires.
     *
     * @return list<array<string, mixed>>
     */
    public function fields(string $id): array
    {
        return $this->client->json('GET', "envelopes/{$id}/fields")['data'];
    }

    /**
     * Valeurs saisies indexées par clé (ex. ['iban' => 'FR76…', 'cgv' => '1']).
     *
     * @return array<string, ?string>
     */
    public function values(string $id): array
    {
        $values = [];
        foreach ($this->fields($id) as $field) {
            if (($field['key'] ?? null) !== null) {
                $values[$field['key']] = $field['value'];
            }
        }

        return $values;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function events(string $id): array
    {
        return $this->client->json('GET', "envelopes/{$id}/events")['data'];
    }

    /**
     * Contenu PDF d'un document (signé par défaut). Avec $saveTo, écrit le fichier et renvoie son chemin.
     */
    public function downloadDocument(string $id, string $documentId, string $version = 'signed', ?string $saveTo = null): string
    {
        $pdf = $this->client->raw('GET', "envelopes/{$id}/documents/{$documentId}/download", ['query' => ['version' => $version]]);

        return $saveTo === null ? $pdf : self::write($saveTo, $pdf);
    }

    public function downloadProof(string $id, ?string $saveTo = null): string
    {
        $pdf = $this->client->raw('GET', "envelopes/{$id}/proof");

        return $saveTo === null ? $pdf : self::write($saveTo, $pdf);
    }

    private static function write(string $path, string $content): string
    {
        if (file_put_contents($path, $content) === false) {
            throw new InvalidArgumentException("Écriture impossible : {$path}");
        }

        return $path;
    }

    /**
     * Tableau imbriqué → champs multipart (signers[0][name]…).
     *
     * @param  array<string, mixed>  $data
     * @return list<array{name: string, contents: string}>
     */
    private static function flatten(array $data, string $prefix = ''): array
    {
        $parts = [];
        foreach ($data as $key => $value) {
            $name = $prefix === '' ? (string) $key : "{$prefix}[{$key}]";
            if (is_array($value)) {
                $parts = array_merge($parts, self::flatten($value, $name));
            } elseif ($value !== null) {
                $parts[] = ['name' => $name, 'contents' => is_bool($value) ? ($value ? '1' : '0') : (string) $value];
            }
        }

        return $parts;
    }
}
