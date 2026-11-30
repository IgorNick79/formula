<?php
define('NO_KEEP_STATISTIC', 'Y');
define('NO_AGENT_STATISTIC', 'Y');
define('NO_AGENT_CHECK', true);
define('PUBLIC_AJAX_MODE', true);

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

header('Content-Type: application/json; charset=UTF-8');

if (!check_bitrix_sessid()) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Bad sessid']);
    die;
}

$action = $_POST['action'] ?? 'TOGGLE';
$itemId = (int)($_POST['id'] ?? 0);

if ($itemId <= 0) {
    echo json_encode(['STATUS' => 'ERROR', 'MESSAGE' => 'Bad ID']);
    die;
}

/* ── Чтение текущего списка из cookie ─────────────────── */
$wishlist = [];
if (!empty($_COOKIE['WISHLIST'])) {
    $decoded = json_decode($_COOKIE['WISHLIST'], true);
    if (is_array($decoded)) {
        $wishlist = array_values(array_filter(array_map('intval', $decoded)));
    }
}

/* ── Операция ─────────────────────────────────────────── */
$inList = in_array($itemId, $wishlist, true);

switch ($action) {
    case 'ADD':
        if (!$inList) $wishlist[] = $itemId;
        $added = true;
        break;

    case 'DELETE':
        $wishlist = array_values(array_diff($wishlist, [$itemId]));
        $added = false;
        break;

    case 'TOGGLE':
    default:
        if ($inList) {
            $wishlist = array_values(array_diff($wishlist, [$itemId]));
            $added = false;
        } else {
            $wishlist[] = $itemId;
            $added = true;
        }
        break;
}

/* ── Сохраняем cookie (1 год) ─────────────────────────── */
setcookie('WISHLIST', json_encode($wishlist), [
    'expires'  => time() + 60 * 60 * 24 * 365,
    'path'     => '/',
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => false,   // false — чтобы JS мог читать (нужно для мгновенного счётчика)
]);

echo json_encode([
    'STATUS' => 'OK',
    'ADDED'  => $added,
    'COUNT'  => count($wishlist),
    'IDS'    => $wishlist,
]);