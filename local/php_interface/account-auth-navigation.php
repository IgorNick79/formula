<?php

namespace FormulaBuketa;

final class AccountAuthNavigation
{
    public static function redirectGuest(): void
    {
        global $USER;

        if ($USER->IsAuthorized() || !in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)
            || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            return;
        }

        $target = self::accountPath($_SERVER['REQUEST_URI'] ?? null);
        if ($target !== null) {
            LocalRedirect(SITE_DIR . '?' . http_build_query(['account_return' => $target], '', '&', PHP_QUERY_RFC3986));
        }
    }

    public static function homeReturnTarget(): ?string
    {
        if (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) !== SITE_DIR) {
            return null;
        }

        return self::accountPath($_GET['account_return'] ?? null);
    }

    private static function accountPath($value): ?string
    {
        if (!is_string($value) || strlen($value) > 2048) {
            return null;
        }

        $prefix = SITE_DIR . 'personal';
        $pattern = '~^' . preg_quote($prefix, '~') . '(?:/[a-zA-Z0-9_-]+)*/?$~D';
        [$path, $query] = array_pad(explode('?', $value, 2), 2, '');
        if (!preg_match($pattern, $path)) {
            return null;
        }

        // Carry presentation filters only; a return link must not replay an account action.
        parse_str($query, $params);
        $readOnly = array_filter($params, static function ($parameter, string $key): bool {
            return is_string($parameter) && preg_match('/^(?:order|period|page|section|bonus_type|bonus_history|PAGEN_\d+)$/D', $key)
                && preg_match('/^[a-zA-Z0-9_-]+$/D', $parameter);
        }, ARRAY_FILTER_USE_BOTH);
        $query = http_build_query($readOnly, '', '&', PHP_QUERY_RFC3986);

        return ($path === $prefix ? $prefix . '/' : $path) . ($query !== '' ? '?' . $query : '');
    }
}
