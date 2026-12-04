<?php

namespace App\Support;

final class ContactChannels
{
    private const NETWORKS = [
        'instagram' => 'https://www.instagram.com/',
        'telegram' => 'https://t.me/',
        'bale' => 'https://ble.ir/',
    ];

    public static function phone(?string $value): ?string
    {
        $number = self::phoneDigits($value);

        return preg_match('/^(?:0|\+98|0098)([1-9][0-9]{9})$/D', $number, $parts)
            ? '0'.$parts[1]
            : null;
    }

    public static function whatsapp(?string $value): ?string
    {
        $number = self::phoneDigits($value);

        return preg_match('/^\+?[0-9]+$/D', $number) ? Mobile::normalize($number) : null;
    }

    private static function phoneDigits(?string $value): string
    {
        return preg_replace('/[\s()\-]+/u', '', Digits::toEnglish($value)) ?? '';
    }

    /** @return array<string, array{label: string, value: ?string, url: ?string}> */
    public static function social(array $details): array
    {
        $links = [];

        foreach (self::NETWORKS as $network => $base) {
            $handle = trim((string) ($details[$network] ?? ''));
            if ($handle === '') {
                $handle = (string) (config("shop.social.{$network}") ?: config("shop.support.{$network}"));
            }

            $handle = preg_match('/^@?[a-zA-Z0-9._]{1,64}$/D', $handle) ? ltrim($handle, '@') : null;
            $links[$network] = [
                'label' => __("site.social_{$network}"),
                'value' => $handle !== null ? '@'.$handle : null,
                'url' => $handle !== null ? $base.rawurlencode($handle) : null,
            ];
        }

        return $links;
    }
}
