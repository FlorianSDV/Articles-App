<?php

namespace App\Support;

use InvalidArgumentException;

class LocalPorts
{
    public const API_DEFAULT = 8000;

    public const WEB_DEFAULT = 5173;

    public static function port(mixed $value, int $default): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === null || $value === '') {
            return $default;
        }

        if (! self::canonicalPort($value)) {
            throw new InvalidArgumentException('The port must be an integer from 1 to 65535.');
        }

        $port = (int) $value;

        if ($port < 1 || $port > 65535) {
            throw new InvalidArgumentException('The port must be an integer from 1 to 65535.');
        }

        return $port;
    }

    public static function apiUrl(string $appUrl, mixed $apiPort): string
    {
        $base = rtrim($appUrl, '/');

        if (self::missing($apiPort)) {
            return $base;
        }

        $parts = parse_url($base);
        $scheme = is_array($parts) ? ($parts['scheme'] ?? 'http') : 'http';
        $host = is_array($parts) ? ($parts['host'] ?? 'localhost') : 'localhost';

        return $scheme.'://'.$host.':'.self::port($apiPort, self::API_DEFAULT);
    }

    /**
     * @param  array<int, string>  $domains
     * @return list<string>
     */
    public static function stateful(array $domains, mixed $apiPort, mixed $webPort): array
    {
        $hosts = array_values(array_filter(array_map(trim(...), $domains)));

        foreach ([$apiPort, $webPort] as $value) {
            if (self::missing($value)) {
                continue;
            }

            $port = self::port($value, self::API_DEFAULT);

            foreach (['localhost', '127.0.0.1'] as $host) {
                $hosts[] = $host.':'.$port;
            }
        }

        return array_values(array_unique($hosts));
    }

    private static function missing(mixed $value): bool
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        return $value === null || $value === '';
    }

    private static function canonicalPort(mixed $value): bool
    {
        if (is_int($value)) {
            return true;
        }

        return is_string($value)
            && preg_match('/^\d+$/', $value) === 1
            && (string) (int) $value === $value;
    }
}
