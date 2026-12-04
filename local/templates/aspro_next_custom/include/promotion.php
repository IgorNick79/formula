<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

function formulaPromotionImage(array $item, bool $isBanner): string
{
    $fields = $isBanner ? ['DETAIL_PICTURE', 'PREVIEW_PICTURE'] : ['PREVIEW_PICTURE', 'DETAIL_PICTURE'];
    foreach ($fields as $field) {
        $src = $item[$field]['SRC'] ?? '';
        if ($src !== '' && (strncmp($src, '/upload/', 8) !== 0 || is_file($_SERVER['DOCUMENT_ROOT'] . $src))) {
            return $src;
        }
    }
    return SITE_TEMPLATE_PATH . '/images/' . ($isBanner ? 'promo.webp' : 'image-3.webp');
}
function formulaPromotionPeriod(array $item): string
{
    $label = $item['PROPERTIES']['PERIOD']['~VALUE'] ?? '';
    if (is_string($label) && trim($label) !== '') return trim($label);
    $end = MakeTimeStamp($item['DATE_ACTIVE_TO'] ?? $item['ACTIVE_TO'] ?? '');
    if ($end) return 'До ' . FormatDate('j F', $end);

    $start = MakeTimeStamp($item['DATE_ACTIVE_FROM'] ?? $item['ACTIVE_FROM'] ?? '');
    return $start ? 'С ' . FormatDate('j F Y', $start) : '';
}

function formulaPromotionDescription(array $item): string
{
    $description = trim((string)($item['~PREVIEW_TEXT'] ?? ''));
    if (($item['PREVIEW_TEXT_TYPE'] ?? '') === 'html') {
        return trim(html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
    return $description;
}
