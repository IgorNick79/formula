<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';

try {
    $args = options($argv, ['mode', 'site']);
    $mode = $args['mode'] ?? 'dry-run';
    $siteId = $args['site'] ?? 's1';
    if (!in_array($mode, ['dry-run', 'apply'], true)) {
        throw new RuntimeException('Use --mode=dry-run or --mode=apply');
    }
    $_SERVER['DOCUMENT_ROOT'] = str_replace('\\', '/', dirname(__DIR__, 3));
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/';
    define('NO_AGENT_CHECK', true);
    define('NO_KEEP_STATISTIC', true);
    define('STOP_STATISTICS', true);
    define('DisableEventsCheck', true);
    (static function () {
        require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
    })();
    if (!\Bitrix\Main\Loader::includeModule('form')) {
        throw new RuntimeException('Модуль веб-форм недоступен');
    }
    $by = 'id';
    $order = 'asc';
    $filtered = false;
    $form = CForm::GetList($by, $order, [
        'ACTIVE' => 'Y', 'SID' => 'CALLBACK', 'SID_EXACT_MATCH' => 'Y', 'SITE' => [$siteId],
    ], $filtered)->Fetch();
    if (!$form || $form['MAIL_EVENT_TYPE'] !== 'FORM_FILLING_CALLBACK') {
        throw new RuntimeException('Активная форма CALLBACK с ожидаемым событием не найдена');
    }
    $linked = array_map('intval', CForm::GetMailTemplateArray($form['ID']) ?: []);
    $mail = new CEventMessage();
    $rows = $mail->GetList($by, $order, [
        'ACTIVE' => 'Y', 'SITE_ID' => $siteId, 'EVENT_NAME' => $form['MAIL_EVENT_TYPE'],
    ]);
    $ids = [];
    while ($row = $rows->Fetch()) {
        $id = (int)$row['ID'];
        if ($row['EVENT_NAME'] === $form['MAIL_EVENT_TYPE'] && in_array($id, $linked, true)) {
            $ids[$id] = $id;
        }
    }
    if (count($ids) !== 1) {
        throw new RuntimeException('Ожидается один активный привязанный шаблон CALLBACK. Найдено ' . count($ids));
    }
    $id = reset($ids);
    $content = [
        'SUBJECT' => 'Обратный звонок — заявка №#RS_RESULT_ID#',
        'BODY_TYPE' => 'text',
        'MESSAGE' => implode("\n", [
            'Имя: #CLIENT_NAME_RAW#',
            'Телефон: #PHONE_RAW#',
            '',
            'Дата: #RS_DATE_CREATE#',
            'Страница: #FB_PAGE#',
            'IP: #FB_IP#',
        ]),
    ];
    $changes = static function () use ($mail, $id, $content) {
        $row = $mail->GetByID($id)->Fetch();
        if (!$row) throw new RuntimeException('Не удалось прочитать шаблон');
        $row['MESSAGE'] = str_replace("\r\n", "\n", $row['MESSAGE']);
        return array_diff_assoc($content, $row);
    };
    $diff = $changes();
    echo "$siteId CALLBACK #{$form['ID']} / template #$id / $mode\n";
    if (!$diff) {
        echo "OK — изменений не требуется\n";
    } else {
        echo implode(', ', array_keys($diff)) . PHP_EOL;
        if ($mode === 'apply') {
            if (!$mail->Update($id, $diff) || $changes()) {
                throw new RuntimeException('Не удалось подтвердить обновление шаблона');
            }
            echo "OK — шаблон обновлён и проверен\n";
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, ($e instanceof RuntimeException ? $e->getMessage() : get_class($e) . ' at ' . basename($e->getFile()) . ':' . $e->getLine()) . PHP_EOL);
    exit(1);
}
