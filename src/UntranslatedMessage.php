<?php

declare(strict_types=1);

namespace Lsr\Lg\Results;

/**
 * Message resolution used by the `lang()` fallback when the host application does not provide its own `lang()`.
 *
 * There is no translation catalogue here: the message ID (or its plural form) is returned as is, with the
 * placeholders replaced. `$context` and `$domain` select a catalogue entry, so they have no effect without one.
 */
final class UntranslatedMessage
{
    /**
     * @param array<int|string, bool|float|int|string|null> $format Integer keys use sprintf; string keys use
     *     vue-gettext `%{name}` placeholders.
     */
    public static function resolve(
        ?string $msg,
        ?string $plural,
        int     $num,
        ?string $context,
        ?string $domain,
        array   $format,
    ): string {
        $message = $plural !== null && $num !== 1 ? $plural : ($msg ?? '');
        if ($format === []) {
            return $message;
        }

        $positional = [];
        $named = [];
        foreach ($format as $key => $value) {
            if (is_int($key)) {
                $positional[] = $value;
                continue;
            }
            $named['%{' . $key . '}'] = (string)$value;
        }

        if ($named !== []) {
            $message = strtr($message, $named);
        }
        if ($positional !== []) {
            $message = vsprintf($message, $positional);
        }
        return $message;
    }
}
