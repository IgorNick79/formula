<?php
define('PUBLIC_AJAX_MODE', true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

header('Cache-Control: no-store');
$kind = $_GET['kind'] ?? '';
$serviceLabels = [
    'svadebnye-bukety-i-oformlenie' => 'Свадебное оформление под ключ',
    'tsvety-v-dom' => 'Цветы для дома',
    'Oformlenie_meropriyati' => 'Оформление мероприятий',
];
$serviceCode = $_GET['service'] ?? '';
$serviceCode = is_string($serviceCode) && isset($serviceLabels[$serviceCode]) ? $serviceCode : 'svadebnye-bukety-i-oformlenie';
$forms = ['callback' => 'CALLBACK', 'contacts' => 'FEEDBACK', 'resume' => 'RESUME', 'about' => 'FEEDBACK', 'services' => 'SERVICES', 'business' => 'SERVICES'];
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
    if (!check_bitrix_sessid()) {
        http_response_code(422);
        echo '<p data-feedback-status role="alert">Обновите страницу и повторите попытку.</p>';
        exit;
    }
    if (($_POST['agree'] ?? null) !== 'Y') {
        http_response_code(422);
        echo '<p data-feedback-status role="alert">Подтвердите согласие на обработку персональных данных.</p>';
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
    if ($kind === 'services' || $kind === 'business') {
        $serviceAnswers = $answers['SERVICE'] ?? [];
        $serviceAnswer = reset($serviceAnswers);
        if (!$serviceAnswer) {
            http_response_code(503);
            exit;
        }
        $serviceName = 'form_' . $serviceAnswer['FIELD_TYPE'] . '_' . $serviceAnswer['ID'];
        $_POST[$serviceName] = $_REQUEST[$serviceName] = $kind === 'business' ? 'Для бизнеса' : $serviceLabels[$serviceCode];
        if ($kind === 'business' && is_string($_POST['company'] ?? null)) {
            $company = trim($_POST['company']);
            $messageAnswers = $answers['QUESTION'] ?? [];
            $messageAnswer = reset($messageAnswers);
            if ($company !== '' && $messageAnswer) {
                $messageName = 'form_' . $messageAnswer['FIELD_TYPE'] . '_' . $messageAnswer['ID'];
                $message = $_POST[$messageName] ?? '';
                if (is_string($message)) {
                    $_POST[$messageName] = $_REQUEST[$messageName] = $message . "\nКомпания: " . mb_substr($company, 0, 150);
                }
            }
        }
    }
    if ($kind === 'about' && ($_POST['event_date'] ?? '') !== '') {
        $date = $_POST['event_date'];
        $validDate = is_string($date) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
        if (!$validDate) {
            http_response_code(422);
            echo '<p data-feedback-status role="alert">Проверьте дату события.</p>';
            exit;
        }
        $messageAnswers = $answers['POST'] ?? [];
        $messageAnswer = reset($messageAnswers);
        if ($messageAnswer) {
            $messageName = 'form_' . $messageAnswer['FIELD_TYPE'] . '_' . $messageAnswer['ID'];
            $message = $_POST[$messageName] ?? '';
            if (is_string($message) && trim($message) !== '') {
                $_POST[$messageName] = $_REQUEST[$messageName] = $message . "\nДата события: " . $parts[3] . '.' . $parts[2] . '.' . $parts[1];
            }
        }
    }
    // Bitrix forwards $_REQUEST to the Aspro form consent handler.
    $asproConsentField = in_array($kind, ['callback', 'resume'], true) ? 'licenses_popup' : 'licenses_inline';
    $_POST[$asproConsentField] = $_REQUEST[$asproConsentField] = 'Y';

    if ($kind === 'callback') {
        // Сохраняем данные запроса до постановки письма в очередь Битрикса.
        AddEventHandler('main', 'OnBeforeEventAdd', static function ($event, $site, &$fields) use ($form) {
            if ($event !== 'FORM_FILLING_CALLBACK' || (int)($fields['RS_FORM_ID'] ?? 0) !== (int)$form['ID']) {
                return;
            }
            $fields['FB_IP'] = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: 'не определён';
            $page = $_POST['feedback_page'] ?? parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH);
            $fields['FB_PAGE'] = is_string($page) && preg_match('~^/(?!/)[^?#\\\\\x00-\x20]{0,2048}$~D', $page)
                ? 'https://formulabuketa.ru' . $page : 'не определена';
        });
    }

    // The form component redirects after saving. Return its success block to the AJAX caller.
    AddEventHandler('main', 'OnBeforeLocalRedirect', static function ($url) use ($kind, $form) {
        parse_str((string)parse_url($url, PHP_URL_QUERY), $result);
        $resultId = $result['RESULT_ID'] ?? null;
        if (($result['formresult'] ?? null) !== 'addok'
            || ($result['WEB_FORM_ID'] ?? null) !== (string)$form['ID']
            || !is_string($resultId) || !ctype_digit($resultId)) {
            return;
        }
        ob_start();
        require $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/form/success.php';
        $response = new \Bitrix\Main\HttpResponse();
        $response->addHeader('Content-Type', 'text/html; charset=UTF-8');
        $response->addHeader('Cache-Control', 'no-store');
        $response->setContent(ob_get_clean());
        \Bitrix\Main\Application::getInstance()->end(0, $response);
    });
}

$APPLICATION->IncludeComponent('bitrix:form.result.new', 'formula_feedback', [
    'WEB_FORM_ID' => (int)$form['ID'],
    'FORMULA_KIND' => $kind,
    'FORMULA_SERVICE' => $kind === 'services' ? $serviceCode : '',
    'SEF_MODE' => 'N',
    'CACHE_TYPE' => 'N',
    'USE_EXTENDED_ERRORS' => 'Y',
    'IGNORE_CUSTOM_TEMPLATE' => 'Y',
]);
