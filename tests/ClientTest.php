<?php

declare(strict_types=1);

namespace Jolifish\Signature\Tests;

use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Jolifish\Signature\Client;
use Jolifish\Signature\Exceptions\ApiException;
use Jolifish\Signature\Exceptions\SignatureVerificationException;
use Jolifish\Signature\Resources\Envelopes;
use Jolifish\Signature\Webhook;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    /** @var list<array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    private function client(Response ...$responses): Client
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new Client('jfs_test', 'https://signature.exemple.fr/', new Guzzle(['handler' => $stack]));
    }

    private function json(array $data, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($data));
    }

    public function testCreateWithJsonAndIdempotency(): void
    {
        $client = $this->client($this->json(['data' => ['id' => 'abc', 'status' => 'pending']], 201));
        $pdf = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($pdf, '%PDF-1.4 test');

        $envelope = $client->envelopes()->create([
            'title' => 'Contrat',
            'signers' => [['name' => 'Jean', 'email' => 'jean@exemple.fr']],
            'documents' => [Envelopes::document($pdf, 'contrat.pdf')],
        ], idempotencyKey: 'cmd-0001');

        $this->assertSame('abc', $envelope['id']);
        $request = $this->history[0]['request'];
        $this->assertSame('https://signature.exemple.fr/api/v1/envelopes', (string) $request->getUri());
        $this->assertSame('Bearer jfs_test', $request->getHeaderLine('Authorization'));
        $this->assertSame('cmd-0001', $request->getHeaderLine('Idempotency-Key'));
        $body = json_decode((string) $request->getBody(), true);
        $this->assertSame(base64_encode('%PDF-1.4 test'), $body['documents'][0]['content']);
    }

    public function testCreateWithMultipartFiles(): void
    {
        $client = $this->client($this->json(['data' => ['id' => 'abc']], 201));
        $pdf = tempnam(sys_get_temp_dir(), 'pdf').'.pdf';
        file_put_contents($pdf, '%PDF-1.4 test');

        $client->envelopes()->create(['title' => 'Contrat', 'send' => false, 'signers' => [['name' => 'Jean', 'email' => 'jean@exemple.fr']]], [$pdf]);

        $request = $this->history[0]['request'];
        $body = (string) $request->getBody();
        $this->assertStringContainsString('multipart/form-data', $request->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('name="signers[0][email]"', $body);
        $this->assertStringContainsString('name="send"', $body);
        $this->assertStringContainsString('name="files[]"; filename="'.basename($pdf).'"', $body);
    }

    public function testApiErrorsAreTyped(): void
    {
        $client = $this->client($this->json(['error' => ['code' => 'validation_error', 'message' => 'Données invalides.', 'errors' => ['title' => ['Obligatoire.']]]], 422));

        try {
            $client->envelopes()->create(['title' => '']);
            $this->fail('Exception attendue');
        } catch (ApiException $e) {
            $this->assertSame(422, $e->status);
            $this->assertSame('validation_error', $e->errorCode);
            $this->assertSame(['Obligatoire.'], $e->errors['title']);
        }
    }

    public function testValuesAndDownloads(): void
    {
        $client = $this->client(
            $this->json(['data' => [['key' => 'iban', 'value' => 'FR76'], ['key' => null, 'value' => null], ['key' => 'cgv', 'value' => '1']]]),
            new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-signé'),
        );

        $this->assertSame(['iban' => 'FR76', 'cgv' => '1'], $client->envelopes()->values('abc'));

        $path = sys_get_temp_dir().'/sdk-test-signed.pdf';
        $client->envelopes()->downloadDocument('abc', 'doc', saveTo: $path);
        $this->assertSame('%PDF-signé', file_get_contents($path));
        $this->assertStringContainsString('version=signed', (string) $this->history[1]['request']->getUri());
    }

    public function testWebhookVerification(): void
    {
        $payload = '{"event":"envelope.completed"}';
        $t = time();
        $header = 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$payload, 'whsec_x');

        $this->assertTrue(Webhook::verify($payload, $header, 'whsec_x'));
        $this->assertFalse(Webhook::verify($payload, $header, 'whsec_autre'));
        $this->assertFalse(Webhook::verify($payload.' ', $header, 'whsec_x'));
        $this->assertFalse(Webhook::verify($payload, $header, 'whsec_x', 300, $t + 600));
        $this->assertSame('envelope.completed', Webhook::constructEvent($payload, $header, 'whsec_x')['event']);

        $this->expectException(SignatureVerificationException::class);
        Webhook::constructEvent($payload, 't=1,v1=00', 'whsec_x');
    }
}
