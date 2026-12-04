<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Classes;

use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\GiftCardCartDraft;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCardCodeGenerator
{
    private const string ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public static function generateCardCode(?string $prefix = null): string
    {
        $prefix = $prefix !== null ? preg_replace('/[^A-Z0-9]/', '', strtoupper($prefix)) : Settings::codePrefix();
        $prefix = $prefix !== '' ? $prefix : 'GC';

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $segments = [
                $prefix,
                self::randomSegment(4),
                self::randomSegment(4),
                self::randomSegment(4),
            ];
            $code = implode('-', $segments);
            $normalized = GiftCard::normalizeCode($code);

            if (!GiftCard::query()->where('code_normalized', $normalized)->exists()) {
                return $code;
            }
        }

        return $prefix . '-' . self::randomSegment(6) . '-' . self::randomSegment(6);
    }

    public static function generateViewToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    public static function generateClaimToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    public static function generateDraftToken(): string
    {
        for ($attempt = 0; $attempt < 15; $attempt++) {
            $token = 'GC' . self::randomSegment(8);
            if (!GiftCardCartDraft::query()->where('token', $token)->exists()) {
                return $token;
            }
        }

        return 'GC' . strtoupper(bin2hex(random_bytes(5)));
    }

    public static function randomSegment(int $length): string
    {
        $alphabet = self::ALPHABET;
        $max = strlen($alphabet) - 1;
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }

        return $out;
    }
}
