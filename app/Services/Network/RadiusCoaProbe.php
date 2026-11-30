<?php

namespace App\Services\Network;

use App\Models\TenantNas;

class RadiusCoaProbe
{
    public function check(TenantNas $nas): string
    {
        $secret = $nas->decrypted_secret;
        $ip = $nas->nasname;
        if (!$secret || !filter_var($ip, FILTER_VALIDATE_IP) || $nas->coa_port < 1 || $nas->coa_port > 65535) {
            return 'invalid_config';
        }
        $host = str_contains($ip, ':') ? "[$ip]" : $ip;
        $socket = @stream_socket_client("udp://{$host}:{$nas->coa_port}", $errno, $error, 2);
        if (!$socket) {
            return 'socket_error';
        }
        try {
            stream_set_timeout($socket, 2);
            // RFC 5176. A synthetic session ID, with no attributes requesting a change.
            $session = bin2hex(random_bytes(16));
            $attributes = pack('CC', 44, strlen($session) + 2).$session.pack('CCN', 55, 6, time());
            $identifier = random_int(0, 255);
            $zeros = str_repeat("\0", 16);
            $header = pack('CCn', 43, $identifier, 20 + strlen($attributes) + 18);
            $attributes .= pack('CC', 80, 18);
            $attributes .= hash_hmac('md5', $header.$zeros.$attributes.$zeros, $secret, true);
            $authenticator = md5($header.$zeros.$attributes.$secret, true);
            $packet = $header.$authenticator.$attributes;
            if (@fwrite($socket, $packet) !== strlen($packet)) {
                return 'socket_error';
            }
            $reply = @fread($socket, 4096);
            if ($reply === false || $reply === '') {
                return stream_get_meta_data($socket)['timed_out'] ? 'timeout' : 'socket_error';
            }
            return $this->verify($reply, $identifier, $authenticator, $secret);
        } finally {
            fclose($socket);
        }
    }

    private function verify(string $reply, int $identifier, string $authenticator, string $secret): string
    {
        if (strlen($reply) < 20) {
            return 'invalid_response';
        }
        $header = unpack('Ccode/Cid/nlength', $reply);
        $length = $header['length'];
        if (!in_array($header['code'], [44, 45], true) || $identifier !== $header['id']
            || $length < 20 || strlen($reply) < $length) {
            return 'invalid_response';
        }
        $signed = substr($reply, 0, 4).$authenticator.substr($reply, 20, $length - 20);
        if (!hash_equals(md5($signed.$secret, true), substr($reply, 4, 16))) {
            return 'invalid_response';
        }
        $seenMac = false;
        for ($offset = 20; $offset < $length; $offset += $size) {
            $size = ord($reply[$offset + 1] ?? "\0");
            if ($size < 2 || $offset + $size > $length) {
                return 'invalid_response';
            }
            if (ord($reply[$offset]) === 80) {
                if ($seenMac || $size !== 18) {
                    return 'invalid_response';
                }
                $seenMac = true;
                $zeroed = substr_replace($signed, str_repeat("\0", 16), $offset + 2, 16);
                if (!hash_equals(hash_hmac('md5', $zeroed, $secret, true), substr($reply, $offset + 2, 16))) {
                    return 'invalid_response';
                }
            }
        }
        return $header['code'] === 44 ? 'ack' : 'nak';
    }
}
