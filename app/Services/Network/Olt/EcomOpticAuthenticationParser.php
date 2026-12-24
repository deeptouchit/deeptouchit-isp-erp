<?php

namespace App\Services\Network\Olt;

use InvalidArgumentException;

/** Parses ECOM login responses without constructing requests or exposing tokens. */
final class EcomOpticAuthenticationParser
{
    /** @return array{application_code:int, description:?string, token:string, first_login:bool, level:?int, permissions:array, metadata:array} */
    public static function parse(array|string $payload): array
    {
        $response = is_string($payload) ? json_decode($payload, true) : $payload;
        if (!is_array($response)) throw new InvalidArgumentException('ECOM login response must be valid JSON.');
        if (($response['code'] ?? null) !== 0) throw new InvalidArgumentException('ECOM authentication failed.');
        if (!is_array($response['data'] ?? null)) throw new InvalidArgumentException('ECOM login response is missing data.');

        $data = $response['data'];
        if (!is_string($data['token'] ?? null) || trim($data['token']) === '') throw new InvalidArgumentException('ECOM login response is missing a token.');
        if (isset($data['FristLogin']) && !is_bool($data['FristLogin'])) throw new InvalidArgumentException('ECOM FristLogin flag is invalid.');
        if (($data['FristLogin'] ?? false) === true) throw new InvalidArgumentException('ECOM account requires first-login completion.');
        if (isset($data['Level']) && (!is_int($data['Level']) && !ctype_digit((string) $data['Level']))) throw new InvalidArgumentException('ECOM permission level is invalid.');
        if (isset($data['permissions']) && !is_array($data['permissions'])) throw new InvalidArgumentException('ECOM permission matrix is invalid.');

        return [
            'application_code' => 0,
            'description' => is_scalar($response['description'] ?? null) ? (string) $response['description'] : null,
            // Deliberately never return the token; callers must keep it in a protected transport boundary.
            'token' => '[REDACTED]',
            'first_login' => (bool) ($data['FristLogin'] ?? false),
            'level' => isset($data['Level']) ? (int) $data['Level'] : null,
            'permissions' => $data['permissions'] ?? [],
            'metadata' => array_diff_key($data, array_flip(['token', 'FristLogin', 'Level', 'permissions'])),
        ];
    }
}
