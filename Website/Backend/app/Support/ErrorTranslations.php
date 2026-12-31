<?php

namespace App\Support;

/**
 * The reasons for a refusal are written in English where they are thrown; lang/ar.json holds their
 * Arabic. A line with a :name in it stands for whatever the message carries at that place.
 */
final class ErrorTranslations
{
    /** @var array<string, array{lines: array<string, string>, patterns: array<string, string>}> */
    private static array $loaded = [];

    /**
     * An error reply's `message` and `errors`, in the given language. Anything without a line
     * stays as it was.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public static function reply(array $body, string $locale): array
    {
        if (is_string($body['message'] ?? null)) {
            $body['message'] = self::message($body['message'], $locale);
        }
        if (is_array($body['errors'] ?? null)) {
            array_walk_recursive($body['errors'], function (&$value) use ($locale) {
                if (is_string($value)) {
                    $value = self::message($value, $locale);
                }
            });
        }

        return $body;
    }

    public static function message(string $message, string $locale): string
    {
        // Laravel adds how many more errors there are to the first one.
        if (preg_match('/^(.*) \(and (\d+) more errors?\)$/su', $message, $more)) {
            $first = self::message($more[1], $locale);

            // The first one may come from Laravel already in Arabic.
            $translated = $first !== $more[1] || ($locale === 'ar' && preg_match('/\p{Arabic}/u', $first));

            return $translated ? "{$first} (+{$more[2]})" : $message;
        }

        ['lines' => $lines, 'patterns' => $patterns] = self::load($locale);
        if (isset($lines[$message])) {
            return $lines[$message];
        }

        foreach ($patterns as $pattern => $line) {
            if (preg_match($pattern, $message, $found)) {
                return preg_replace_callback('/:([a-z]+)/', fn ($name) => $found[$name[1]] ?? $name[0], $line);
            }
        }

        return $message;
    }

    /** @return array{lines: array<string, string>, patterns: array<string, string>} */
    private static function load(string $locale): array
    {
        if (! isset(self::$loaded[$locale])) {
            $lines = app('translator')->getLoader()->load($locale, '*', '*');
            $patterns = [];
            foreach ($lines as $english => $line) {
                if (preg_match('/:[a-z]+/', $english)) {
                    $pattern = preg_replace('/\\\\:([a-z]+)/', '(?<$1>.+?)', preg_quote($english, '/'));
                    $patterns['/^'.$pattern.'$/su'] = $line;
                }
            }
            self::$loaded[$locale] = ['lines' => $lines, 'patterns' => $patterns];
        }

        return self::$loaded[$locale];
    }
}
