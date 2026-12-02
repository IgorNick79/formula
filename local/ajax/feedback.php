<?php
define('PUBLIC_AJAX_MODE', true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

header('Cache-Control: no-store');
$kind = $_GET['kind'] ?? '';
$forms = ['callback' => 'CALLBACK', 'contacts' => 'FEEDBACK', 'resume' => 'RESUME'];
if (!is_string($kind) || !isset($forms[$kind]) || !\Bitrix\Main\Loader::includeModule('form')) {
    http_response_code(404);
    exit;
}

$by = 'id';
$order = 'asc';
$filtered = false;
$form = CForm::GetList($by, $order, [
    'ACTIVE' => 'Y', 'SID' => $forms[$kind], 'SID_EXACT_MATCH' => 'Y', 'SITE' => [SITE_ID],
], $filtered)->Fetch();
if (!$form) {
    http_response_code(503);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!check_bitrix_sessid() || ($_POST['agree'] ?? null) !== 'Y') {
        http_response_code(422);
        echo '<p data-feedback-status role="alert">Подтвердите согласие или обновите страницу и повторите попытку.</p>';
        exit;
    }
    $questions = $answers = $dropdowns = $multiselects = [];
    CForm::GetDataByID($form['ID'], $form, $questions, $answers, $dropdowns, $multiselects, 'N', 'Y');
    $phoneAnswers = $answers['PHONE'] ?? [];
    $phoneAnswer = reset($phoneAnswers);
    if (!$phoneAnswer) {
        http_response_code(503);
        exit;
    }
    $phone = $_POST['form_' . $phoneAnswer['FIELD_TYPE'] . '_' . $phoneAnswer['ID']] ?? '';
    if (!is_string($phone) || !preg_match('/^\+?[\d\s().-]+$/u', $phone) || !preg_match('/^\d{10,15}$/', preg_replace('/\D/', '', $phone))) {
        http_response_code(422);
        echo '<p data-feedback-status role="alert">Укажите корректный номер телефона.</p>';
        exit;
    }
}

$APPLICATION->IncludeComponent('bitrix:form.result.new', 'formula_feedback', [
    'WEB_FORM_ID' => (int)$form['ID'],
    'FORMULA_KIND' => $kind,
    'SEF_MODE' => 'N',
    'CACHE_TYPE' => 'N',
    'USE_EXTENDED_ERRORS' => 'Y',
    'IGNORE_CUSTOM_TEMPLATE' => 'Y',
]);
