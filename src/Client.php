<?php

declare(strict_types=1);

namespace Jolifish\Signature;

use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Jolifish\Signature\Exceptions\ApiException;
use Jolifish\Signature\Resources\Envelopes;
use Jolifish\Signature\Resources\Webhooks;
use Psr\Http\Message\ResponseInterface;

/**
 * Client de l'API Jolifish Signature.
 *
 *     $client = new Client('jfs_…', 'https://signature.votre-domaine.fr');
 *     $envelope = $client->envelopes()->create([...]);
 */
final class Client
{
    public const VERSION = '1.0.0';

    private ClientInterface $http;

    private Envelopes $envelopes;

    private Webhooks $webhooks;

    /**
     * @param  string  $token  Jeton d'API « jfs_… »
     * @param  string  $baseUrl  Domaine de votre plateforme de signature (sans /api)
     */
    public function __construct(
        private readonly string $token,
        private readonly string $baseUrl,
        ?ClientInterface $http = null,
        float $timeout = 60.0,
    ) {
        $this->http = $http ?? new Guzzle(['timeout' => $timeout, 'connect_timeout' => 10]);
        $this->envelopes = new Envelopes($this);
        $this->webhooks = new Webhooks($this);
    }

    public function envelopes(): Envelopes
    {
        return $this->envelopes;
    }

    public function webhooks(): Webhooks
    {
        return $this->webhooks;
    }

    /**
     * Jeton et entité courants.
     *
     * @return array<string, mixed>
     */
    public function me(): array
    {
        return $this->json('GET', 'me');
    }

    /**
     * @param  array<string, mixed>  $options  Options Guzzle (json, multipart, query, headers…)
     * @return array<string, mixed>
     */
    public function json(string $method, string $path, array $options = []): array
    {
        $response = $this->send($method, $path, $options);
        $body = (string) $response->getBody();

        return $body === '' ? [] : (array) json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function raw(string $method, string $path, array $options = []): string
    {
        return (string) $this->send($method, $path, $options)->getBody();
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function send(string $method, string $path, array $options): ResponseInterface
    {
        $options['headers'] = array_merge([
            'Authorization' => 'Bearer '.$this->token,
            'Accept' => 'application/json',
            'User-Agent' => 'jolifish-signature-php/'.self::VERSION,
        ], $options['headers'] ?? []);
        $options['http_errors'] = false;

        $url = rtrim($this->baseUrl, '/').'/api/v1/'.ltrim($path, '/');

        try {
            $response = $this->http->request($method, $url, $options);
        } catch (GuzzleException $e) {
            throw new ApiException('Erreur réseau : '.$e->getMessage(), 0, 'network_error', [], $e);
        }

        if ($response->getStatusCode() >= 400) {
            throw ApiException::fromResponse($response);
        }

        return $response;
    }
}
