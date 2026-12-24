<?php

namespace App\Services\Network\Olt;

use InvalidArgumentException;

/** Evidence-based, transport-neutral ECOM authentication contract. */
final class EcomOpticAuthenticationAdapter
{
    public const LOGIN_MODULE = 'sys_login';
    public const TOKEN_HEADER = 'Token';

    /** Exact port of the verified JavaScript module 42325 jX/te function. */
    public static function transformPassword(string $password, ?int $capacity = null): string
    {
        $utf16 = mb_convert_encoding($password, 'UTF-16LE', 'UTF-8');
        $codeUnits = [];
        for ($i = 0, $length = strlen($utf16); $i < $length; $i += 2) {
            $codeUnits[] = unpack('v', substr($utf16, $i, 2))[1];
        }

        if ($capacity !== null && $capacity < count($codeUnits) + 4) {
            throw new InvalidArgumentException('ECOM password transformation buffer is too small.');
        }

        $bytes = [42, 47, 42];
        foreach ($codeUnits as $codeUnit) {
            $lowNibble = 15 & $codeUnit;
            $rotated = 15 & (($lowNibble << 2) | ($lowNibble >> 2));
            $bytes[] = (240 & $codeUnit) | $rotated;
        }

        return rtrim(pack('C*', ...$bytes), "\0");
    }

    /** The stored password is transformed exactly once at request construction. */
    public static function loginRequest(string $username, string $password): array
    {
        if (trim($username) === '' || $password === '') throw new InvalidArgumentException('ECOM credentials are required.');
        return ['method' => 'POST', 'module' => self::LOGIN_MODULE, 'headers' => ['Accept' => 'application/json, text/plain, */*', 'Content-Type' => 'application/json', 'Origin' => 'https://103.74.11.64:1237', 'Referer' => 'https://103.74.11.64:1237/'], 'json' => ['Usrname' => $username, 'Password' => self::transformPassword($password), 'LoginType' => 1]];
    }

    public static function authenticatedHeaders(string $token): array
    {
        if ($token === '') throw new InvalidArgumentException('ECOM token is required.');
        return ['Accept' => 'application/json, text/plain, */*', 'Origin' => 'https://103.74.11.64:1237', 'Referer' => 'https://103.74.11.64:1237/', self::TOKEN_HEADER => $token];
    }
}
