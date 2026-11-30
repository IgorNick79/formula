<?php

namespace FormulaBuketa;

final class AccountAuthNavigation
{
    public static function redirectPublicNavigation(): void
    {
        global $USER;

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET'
            || strcasecmp($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '', 'XMLHttpRequest') === 0
            || in_array(strtolower((string)(is_scalar($_GET['ajax'] ?? null) ? $_GET['ajax'] : '')), ['y', 'yes', '1'], true)) {
            return;
        }

        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $path = rtrim((string)parse_url($requestUri, PHP_URL_PATH), '/') . '/';
        if ($path === SITE_DIR . 'basket/' && $_GET === []) {
            LocalRedirect(SITE_DIR . '?basket_panel=1');
        }

        $mode = self::authMode($path);
        if ($mode !== null && ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') !== 'iframe'
            && self::isPublicAuthRequest($mode)) {
            if ($USER->IsAuthorized()) {
                LocalRedirect(SITE_DIR);
            }
            $target = self::accountPath($_GET['backurl'] ?? null);
            $params = ['auth_popup' => $mode];
            if ($target !== null) {
                $params['account_return'] = $target;
            }
            LocalRedirect(SITE_DIR . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986));
        }

        $target = !$USER->IsAuthorized() ? self::accountPath($requestUri) : null;
        if ($target !== null) {
            LocalRedirect(SITE_DIR . '?' . http_build_query(['auth_popup' => 'login', 'account_return' => $target], '', '&', PHP_QUERY_RFC3986));
        }
    }

    public static function homePopupMode(): ?string
    {
        if (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) !== SITE_DIR) {
            return null;
        }

        $mode = $_GET['auth_popup'] ?? null;
        return in_array($mode, ['login', 'registration', 'recovery'], true) ? $mode : null;
    }

    private static function authMode(string $path): ?string
    {
        return match ($path) {
            SITE_DIR . 'auth/' => 'login',
            SITE_DIR . 'auth/registration/' => 'registration',
            SITE_DIR . 'auth/forgot-password/' => 'recovery',
            default => null,
        };
    }

    private static function isPublicAuthRequest(string $mode): bool
    {
        $action = ['registration' => 'register', 'recovery' => 'forgot_password'][$mode] ?? null;
        foreach ($_GET as $name => $value) {
            if ($name === $action && is_string($value) && strcasecmp($value, 'yes') === 0) {
                continue;
            }
            if ($name === 'backurl' && ($value === SITE_DIR . 'auth/' || self::accountPath($value) !== null)) {
                continue;
            }

            // POST continuations, callback parameters, tokens and the embedded form stay on Bitrix routes.
            return false;
        }
        return true;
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
