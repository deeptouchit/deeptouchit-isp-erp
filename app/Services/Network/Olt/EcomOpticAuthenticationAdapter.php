<?php

namespace App\Services\Network\Olt;

use InvalidArgumentException;

/** Evidence-based, transport-neutral ECOM authentication contract. */
final class EcomOpticAuthenticationAdapter
{
    public const LOGIN_MODULE = 'sys_login';
    public const TOKEN_HEADER = 'Token';

    /** Password must already be in the device-approved representation. */
    public static function loginRequest(string $username, string $password): array
    {
        if (trim($username) === '' || $password === '') throw new InvalidArgumentException('ECOM credentials are required.');
        return ['method' => 'POST', 'module' => self::LOGIN_MODULE, 'headers' => ['Accept' => 'application/json, text/plain, */*', 'Content-Type' => 'application/json'], 'json' => ['Usrname' => $username, 'Password' => $password, 'LoginType' => 1]];
    }

    public static function authenticatedHeaders(string $token): array
    {
        if ($token === '') throw new InvalidArgumentException('ECOM token is required.');
        return ['Accept' => 'application/json, text/plain, */*', self::TOKEN_HEADER => $token];
    }
}
