<?php

namespace FormulaBuketa;

use Bitrix\Main\Application;
use Bitrix\Main\Config\Configuration;
use Bitrix\Main\Config\Option;

final class PasswordRecoveryLimiter
{
    private const ACCOUNT_COOLDOWN_SECONDS = 120;
    private const IP_MAX_REQUESTS = 10;
    private const IP_WINDOW_SECONDS = 15 * 60;

    public static function beforeSend(array &$params): bool
    {
        // Short codes are a separate Bitrix flow. The public recovery form never selects it.
        if (!empty($params['SHORT_CODE'])) {
            return true;
        }

        try {
            $phone = $params['PHONE_NUMBER'] ?? '';
            if (!is_string($phone)) {
                return false;
            }
            if ($phone !== '') {
                return Option::get('main', 'new_user_phone_auth', 'N') === 'Y';
            }

            $ip = inet_pton($_SERVER['REMOTE_ADDR'] ?? '');
            $key = Configuration::getValue('crypto')['crypto_key'] ?? '';
            if ($ip === false || !is_string($key) || $key === '') {
                return false;
            }
            // Treat mapped IPv4 and the equivalent IPv4 address as the same source.
            if (strlen($ip) === 16 && substr($ip, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
                $ip = substr($ip, 12);
            }

            $account = self::findAccount($params);
            $root = realpath(Application::getDocumentRoot());
            if ($root === false) {
                return false;
            }

            $directory = getenv('FORMULA_RECOVERY_STORAGE') ?: dirname($root) . '/.formula-recovery';
            if (!self::reserve($directory, $root, $key, bin2hex($ip), $account ? (int)$account['ID'] : null, time())) {
                return false;
            }

            // Limit to a single active account and keep the core's generic OK response.
            // In particular, the recovery form must not trigger the distinct registration resend response.
            $params['LOGIN'] = $account['LOGIN'];
            $params['EMAIL'] = '';
            return true;
        } catch (\Throwable $error) {
            // Preserve the public response and suppress delivery if protection cannot run.
            error_log('FormulaBuketa password recovery: protection unavailable.');
            return false;
        }
    }

    private static function findAccount(array $params): ?array
    {
        $login = $params['LOGIN'] ?? '';
        $email = $params['EMAIL'] ?? '';
        if (!is_string($login) || !is_string($email) || ($login === '' && $email === '')) {
            return null;
        }
        $connection = Application::getConnection();
        $sql = $connection->getSqlHelper();
        $where = [];
        if ($login !== '') {
            $escaped = $sql->forSql($login);
            $where[] = "LOGIN = '$escaped'";
            $where[] = "EMAIL = '$escaped'";
        }
        if ($email !== '') {
            $where[] = "EMAIL = '" . $sql->forSql($email) . "'";
        }
        $external = $params['EXTERNAL_AUTH_ID'] ?? '';
        if (!is_string($external)) {
            return null;
        }
        $auth = $external === '' ? "(EXTERNAL_AUTH_ID IS NULL OR EXTERNAL_AUTH_ID = '')"
            : "EXTERNAL_AUTH_ID = '" . $sql->forSql($external) . "'";
        $rows = $connection->query(
            "SELECT ID, LOGIN, ACTIVE, BLOCKED FROM b_user WHERE $auth AND (" . implode(' OR ', $where) . ')',
            0,
            2
        )->fetchAll();

        if (count($rows) !== 1 || $rows[0]['ACTIVE'] !== 'Y' || $rows[0]['BLOCKED'] === 'Y') {
            return null;
        }
        return $rows[0];
    }

    public static function reserve(string $directory, string $root, string $key, string $ip, ?int $account, int $now): bool
    {
        // Create only a private leaf directory and verify its resolved location before using it.
        $parent = realpath(dirname($directory));
        if ($parent === false) {
            throw new \RuntimeException('Recovery storage parent is not available.');
        }
        self::assertPrivatePath($parent . DIRECTORY_SEPARATOR . basename($directory), $root);
        if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) {
            throw new \RuntimeException('Recovery storage is not writable.');
        }
        $directory = realpath($directory);
        if ($directory === false) {
            throw new \RuntimeException('Recovery storage is not available.');
        }
        self::assertPrivatePath($directory, $root);

        $lock = @fopen($directory . '/state.lock', 'c');
        if (!$lock) {
            throw new \RuntimeException('Recovery lock is not writable.');
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new \RuntimeException('Recovery lock failed.');
            }

            $file = $directory . '/state.json';
            clearstatcache(true, $file);
            $state = ['ips' => [], 'accounts' => []];
            if (is_file($file)) {
                $data = @file_get_contents($file);
                if ($data === false) {
                    throw new \RuntimeException('Recovery state is not readable.');
                }
                $state = json_decode($data, true, 16, JSON_THROW_ON_ERROR);
            }

            foreach ($state['ips'] as $id => $hits) {
                $active = array_values(array_filter($hits, static fn(int $hit) => $hit > $now - self::IP_WINDOW_SECONDS));
                if ($active) {
                    $state['ips'][$id] = $active;
                } else {
                    unset($state['ips'][$id]);
                }
            }
            $state['accounts'] = array_filter($state['accounts'], static fn(int $until) => $until > $now);

            $ipId = hash_hmac('sha256', 'recovery-ip:' . $ip, $key);
            $accountId = $account === null ? null : hash_hmac('sha256', 'recovery-account:' . $account, $key);
            $hits = $state['ips'][$ipId] ?? [];
            $allowed = false;
            if (count($hits) < self::IP_MAX_REQUESTS) {
                $state['ips'][$ipId][] = $now;
                if ($accountId !== null && !isset($state['accounts'][$accountId])) {
                    $state['accounts'][$accountId] = $now + self::ACCOUNT_COOLDOWN_SECONDS;
                    $allowed = true;
                }
            }

            $tmp = $directory . '/state.pending';
            $data = json_encode($state, JSON_THROW_ON_ERROR);
            if (@file_put_contents($tmp, $data) !== strlen($data) || !@rename($tmp, $file)) {
                @unlink($tmp);
                throw new \RuntimeException('Recovery state could not be replaced.');
            }
            return $allowed;
        } finally {
            fclose($lock);
        }
    }

    private static function assertPrivatePath(string $path, string $root): void
    {
        $normalize = static fn(string $value) => rtrim(str_replace('\\', '/', $value), '/') . '/';
        $path = $normalize($path);
        $root = $normalize($root);
        if (DIRECTORY_SEPARATOR === '\\') {
            $path = strtolower($path);
            $root = strtolower($root);
        }
        if (str_starts_with($path, $root)) {
            throw new \RuntimeException('Recovery storage must be outside the document root.');
        }
    }
}
