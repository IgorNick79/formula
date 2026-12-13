<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';

$step = 'arguments';
$configure = static function () use ($argv, &$step): void {
    $args = options($argv, ['root', 'site', 'mode']);
    $root = realpath($args['root'] ?? '');
    $site = $args['site'] ?? 's1';
    $mode = $args['mode'] ?? 'dry-run';
    if (!$root || $root !== realpath(dirname(__DIR__, 3)) || !in_array($mode, ['dry-run', 'apply'], true)) {
        throw new RuntimeException('Use --root=<webroot> --site=s1 --mode=dry-run or --mode=apply');
    }

    $_SERVER['DOCUMENT_ROOT'] = str_replace('\\', '/', $root);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/';
    define('NO_AGENT_CHECK', true);
    define('NO_KEEP_STATISTIC', true);
    define('STOP_STATISTICS', true);
    define('DisableEventsCheck', true);
    $step = 'Bitrix bootstrap';
    // Bitrix creates local variables such as $site while loading the prolog.
    (static function (): void {
        require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
    })();

    $step = "site $site and web forms module";
    $sites = new CSite();
    $siteResult = $sites->GetByID($site);
    $siteRow = $siteResult ? $siteResult->Fetch() : false;
    if (!$siteRow || !\Bitrix\Main\Loader::includeModule('form')) {
        throw new RuntimeException('Site or web forms module unavailable');
    }

    $recipient = 'inikanorov@gmail.com';
    $plans = [];
    $forms = new CForm();
    $mail = new CEventMessage();
    foreach (['CALLBACK', 'FEEDBACK', 'RESUME', 'SERVICES'] as $sid) {
        $step = "form $sid";
        $formResult = $forms->GetByID($sid, 'Y');
        $form = $formResult ? $formResult->Fetch() : false;
        $id = (int)($form['ID'] ?? 0);
        if (!$id || !in_array($site, $forms->GetSiteArray($id) ?: [], true)) {
            throw new RuntimeException("$sid is missing on site $site");
        }

        $event = 'FORM_FILLING_' . $sid;
        if (!empty($form['MAIL_EVENT_TYPE']) && $form['MAIL_EVENT_TYPE'] !== $event) {
            throw new RuntimeException("$sid uses a custom mail event; review its templates in Bitrix");
        }
        $step = "mail templates for $sid";
        $linked = array_map('intval', $forms->GetMailTemplateArray($id) ?: []);
        $by = 'id';
        $order = 'asc';
        $active = $mail->GetList($by, $order, ['ACTIVE' => 'Y', 'SITE_ID' => $site, 'EVENT_NAME' => $event]);
        if (!$active) throw new RuntimeException("Cannot list mail templates for $sid");
        $available = [];
        while ($row = $active->Fetch()) {
            $available[(int)$row['ID']] = $row;
        }
        $templates = array_intersect_key($available, array_flip($linked));
        if (!$templates && $available) {
            $templates = array_slice($available, 0, 1, true);
        }
        $updates = array_keys(array_filter($templates, static fn(array $row): bool => trim($row['EMAIL_TO'] ?? '') !== $recipient));
        $plans[$sid] = compact('id', 'form', 'event', 'linked', 'templates', 'updates');
    }

    $report = [];
    foreach ($plans as $sid => $plan) {
        ['id' => $id, 'form' => $form, 'event' => $event, 'linked' => $linked, 'templates' => $templates, 'updates' => $updates] = $plan;
        $templateIds = array_keys($templates);
        $entry = [
            'form' => $sid, 'form_id' => $id, 'event' => $event,
            'update_recipient' => $updates, 'link' => array_values(array_diff($templateIds, $linked)),
            'create_template' => !$templateIds,
        ];
        if ($mode === 'apply') {
            $step = "apply mail settings for $sid";
            if (!$templateIds) {
                $language = $siteRow['LANGUAGE_ID'];
                if (!CEventType::GetList(['TYPE_ID' => $event, 'LID' => $language])->Fetch()) {
                    $type = new CEventType();
                    if (!$type->Add(['LID' => $language, 'EVENT_NAME' => $event, 'NAME' => 'Заявка: ' . $form['NAME']])) {
                        throw new RuntimeException("$sid: cannot create mail event type");
                    }
                }
                $body = ["Новая заявка: #RS_FORM_NAME#", "Номер: #RS_RESULT_ID#", "Дата: #RS_DATE_CREATE#", ''];
                $fields = CFormField::GetList($id, 'ALL');
                while ($field = $fields->Fetch()) {
                    $body[] = strip_tags($field['TITLE']) . ': #' . $field['SID'] . '#';
                }
                $body[] = 'Результат в Битриксе: https://#SERVER_NAME#/bitrix/admin/form_result_view.php?lang='
                    . $language . '&WEB_FORM_ID=#RS_FORM_ID#&RESULT_ID=#RS_RESULT_ID#';
                $templateId = (int)$mail->Add([
                    'ACTIVE' => 'Y', 'EVENT_NAME' => $event, 'LID' => [$site],
                    'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#', 'EMAIL_TO' => $recipient,
                    'SUBJECT' => '#RS_FORM_NAME# — заявка №#RS_RESULT_ID#',
                    'BODY_TYPE' => 'text', 'MESSAGE' => implode("\n", $body),
                ]);
                if (!$templateId) throw new RuntimeException("$sid: cannot create mail template: " . $mail->LAST_ERROR);
                $templateIds[] = $templateId;
                $entry['created_template_id'] = $templateId;
            }
            foreach ($updates as $templateId) {
                if (!$mail->Update($templateId, ['EMAIL_TO' => $recipient])) {
                    throw new RuntimeException("$sid: cannot update template $templateId: " . $mail->LAST_ERROR);
                }
            }
            if (array_diff($templateIds, $linked) && !CForm::Set([
                'SID' => $sid, 'NAME' => $form['NAME'],
                'arMAIL_TEMPLATE' => array_values(array_unique(array_merge($linked, $templateIds))),
            ], $id, 'N')) {
                throw new RuntimeException("$sid: cannot link mail template");
            }
            $verifiedLinks = array_map('intval', CForm::GetMailTemplateArray($id) ?: []);
            foreach ($templateIds as $templateId) {
                $templateResult = $mail->GetByID($templateId);
                $row = $templateResult ? $templateResult->Fetch() : false;
                if (!in_array($templateId, $verifiedLinks, true) || trim($row['EMAIL_TO'] ?? '') !== $recipient) {
                    throw new RuntimeException("$sid: verification failed for template $templateId");
                }
            }
            $entry['verified_templates'] = $templateIds;
        }
        $report[] = $entry;
    }
    echo jsonText(['mode' => $mode, 'site' => $site, 'recipient' => $recipient, 'forms' => $report]);
};

try {
    $configure();
} catch (Throwable $error) {
    $detail = ($error instanceof Error || get_class($error) === RuntimeException::class)
        ? ' ' . $error->getMessage()
        : '';
    fwrite(STDERR, sprintf(
        "feedback-mail: %s failed (%s, %s:%d).%s\n",
        $step,
        get_class($error),
        basename($error->getFile()),
        $error->getLine(),
        $detail
    ));
    exit(1);
}
