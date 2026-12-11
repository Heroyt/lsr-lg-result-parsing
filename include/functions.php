<?php

declare(strict_types=1);

use Lsr\Lg\Results\UntranslatedMessage;

if ( ! function_exists('lang')) {
    /**
     * Fallback used when the host application does not define its own `lang()`; returns the untranslated message.
     *
     * @param string|null $msg
     * @param string|null $plural
     * @param int $num
     * @param string|null $context
     * @param string|null $domain
     * @param array<int|string, bool|float|int|string|null> $format Integer keys use sprintf; string keys use
     *     vue-gettext placeholders.
     * @return string
     */
    function lang(
        ?string $msg = null,
        ?string $plural = null,
        int     $num = 1,
        ?string $context = null,
        ?string $domain = null,
        array   $format = [],
    ): string {
        return UntranslatedMessage::resolve($msg, $plural, $num, $context, $domain, $format);
    }
}
