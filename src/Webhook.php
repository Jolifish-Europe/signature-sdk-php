<?php

declare(strict_types=1);

namespace Jolifish\Signature;

use Jolifish\Signature\Exceptions\SignatureVerificationException;

/**
 * Vérification des webhooks reçus (en-tête « Jolifish-Signature: t=<timestamp>,v1=<hmac> »).
 *
 *     $event = Webhook::constructEvent(file_get_contents('php://input'), $_SERVER['HTTP_JOLIFISH_SIGNATURE'], $secret);
 */
final class Webhook
{
    public const DEFAULT_TOLERANCE = 300;

    /**
     * @return array<string, mixed> L'événement décodé
     *
     * @throws SignatureVerificationException
     */
    public static function constructEvent(string $payload, string $signatureHeader, string $secret, int $tolerance = self::DEFAULT_TOLERANCE): array
    {
        if (! self::verify($payload, $signatureHeader, $secret, $tolerance)) {
            throw new SignatureVerificationException('Signature de webhook invalide ou expirée.');
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            throw new SignatureVerificationException('Corps de webhook illisible.');
        }

        return $event;
    }

    public static function verify(string $payload, string $signatureHeader, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): bool
    {
        if (! preg_match('/t=(\d+)/', $signatureHeader, $t) || ! preg_match_all('/v1=([a-f0-9]{64})/', $signatureHeader, $v1)) {
            return false;
        }

        $timestamp = (int) $t[1];
        if ($tolerance > 0 && abs(($now ?? time()) - $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        foreach ($v1[1] as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }

        return false;
    }
}
