<?php

declare(strict_types=1);

namespace Jolifish\Signature\Resources;

use Jolifish\Signature\Client;

final class Webhooks
{
    public function __construct(private readonly Client $client) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->client->json('GET', 'webhooks')['data'];
    }

    /**
     * Le secret de signature n'est présent que dans la réponse de création.
     *
     * @param  list<string>  $events  Ex. ['envelope.completed'] ou ['*']
     * @return array<string, mixed>
     */
    public function create(string $url, array $events = ['*'], ?string $description = null): array
    {
        return $this->client->json('POST', 'webhooks', ['json' => array_filter([
            'url' => $url,
            'events' => $events,
            'description' => $description,
        ], fn ($v) => $v !== null)])['data'];
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->client->json('GET', "webhooks/{$id}")['data'];
    }

    /**
     * @param  array{url?: string, events?: list<string>, description?: string, is_active?: bool}  $changes
     * @return array<string, mixed>
     */
    public function update(string $id, array $changes): array
    {
        return $this->client->json('PATCH', "webhooks/{$id}", ['json' => $changes])['data'];
    }

    public function delete(string $id): void
    {
        $this->client->raw('DELETE', "webhooks/{$id}");
    }

    /**
     * @return array{delivery_id: string, status: string}
     */
    public function test(string $id): array
    {
        return $this->client->json('POST', "webhooks/{$id}/test");
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function deliveries(string $id): array
    {
        return $this->client->json('GET', "webhooks/{$id}/deliveries")['data'];
    }
}
