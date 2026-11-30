<?php
define('PUBLIC_AJAX_MODE', true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

header('Cache-Control: no-store');
if (!\Bitrix\Main\Loader::includeModule('subscribe')) {
    http_response_code(503);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['EMAIL'] ?? '';
    if (!check_bitrix_sessid() || ($_POST['agree'] ?? null) !== 'Y' || !is_string($email)
        || mb_strlen(trim($email)) > 255 || !check_email(trim($email), true)) {
        http_response_code(422);
        echo '<p data-feedback-status role="alert">Проверьте email и согласие на получение рассылки.</p>';
        exit;
    }
    $rubric = CRubric::GetList([], ['ACTIVE' => 'Y', 'VISIBLE' => 'Y', 'LID' => SITE_ID]);
    $ids = [];
    while ($row = $rubric->Fetch()) {
        $ids[] = (int)$row['ID'];
    }
    if (!$ids) {
        http_response_code(503);
        exit;
    }
    // Accept only a new subscription to the site's public rubrics.
    $_REQUEST = $_POST = [
        'sessid' => $_POST['sessid'],
        'EMAIL' => trim($email),
        'RUB_ID' => $ids,
        'PostAction' => 'Add',
        'FORMAT' => 'html',
        'ID' => 0,
    ];
} else {
    $id = max(0, (int)($_GET['ID'] ?? 0));
    if ($id && ($_GET['mess_code'] ?? '') === 'SENT' && CSubscription::IsAuthorized($id)) {
        $_REQUEST = $_GET = ['ID' => $id, 'mess_code' => 'SENT'];
    } else {
        $_REQUEST = $_GET = [];
    }
}

$APPLICATION->IncludeComponent('bitrix:subscribe.edit', 'formula_newsletter', [
    'ALLOW_ANONYMOUS' => 'Y',
    'SHOW_HIDDEN' => 'N',
    'SHOW_AUTH_LINKS' => 'N',
    'SET_TITLE' => 'N',
    'CACHE_TYPE' => 'N',
]);
