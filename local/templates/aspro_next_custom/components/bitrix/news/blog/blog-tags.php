<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

function formulaBlogTagLabel(string $value): string
{
    return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
}

function formulaBlogTagKey(string $value): string
{
    return mb_strtolower(formulaBlogTagLabel($value), 'UTF-8');
}

function formulaBlogParseTags(string $value): array
{
    $tags = [];
    foreach (explode(',', $value) as $part) {
        $label = formulaBlogTagLabel($part);
        $key = formulaBlogTagKey($label);
        if ($key !== '') $tags[$key] ??= $label;
    }
    return $tags;
}

function formulaBlogTagUrl(string $base, string $key = ''): string
{
    return $base . ($key === '' ? '' : '?' . http_build_query(['tag' => $key], '', '&', PHP_QUERY_RFC3986));
}

function formulaBlogTagHeading(array $tagIndex, string $selectedTag, string $defaultHeading): string
{
    if ($selectedTag === '') return $defaultHeading;
    return isset($tagIndex[$selectedTag]) ? 'Тег «' . $tagIndex[$selectedTag]['label'] . '»' : 'Тег не найден';
}

function formulaBlogPublicationFilter(int $iblockId): array
{
    return ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y',
        'SECTION_GLOBAL_ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'Y', 'MIN_PERMISSION' => 'R'];
}

function formulaBlogTagIndex(array $filter): array
{
    global $USER;

    $cache = \Bitrix\Main\Data\Cache::createInstance();
    $directory = '/formula/blog-tags/' . (int)$filter['IBLOCK_ID'] . '/';
    $cacheKey = hash('sha256', serialize([SITE_ID, LANGUAGE_ID, $filter, $USER->GetUserGroupArray()]));
    $useCache = defined('BX_COMP_MANAGED_CACHE') && !$USER->IsAuthorized();

    if ($useCache && $cache->initCache(3600, $cacheKey, $directory)) {
        $entries = $cache->getVars();
    } else {
        $writing = $useCache && $cache->startDataCache(3600, $cacheKey, $directory);
        if ($writing) {
            $tagged = \Bitrix\Main\Application::getInstance()->getTaggedCache();
            $tagged->startTagCache($directory);
            $tagged->registerTag('iblock_id_' . (int)$filter['IBLOCK_ID']);
        }
        unset($filter['ACTIVE_DATE']);
        $entries = [];
        $result = CIBlockElement::GetList(['ID' => 'ASC'], $filter, false, false,
            ['ID', 'TAGS', 'DATE_ACTIVE_FROM', 'DATE_ACTIVE_TO']);
        while ($row = $result->Fetch()) {
            $tags = formulaBlogParseTags((string)$row['TAGS']);
            if (!$tags) continue;
            $entries[] = [
                'id' => (int)$row['ID'], 'tags' => $tags,
                'from' => $row['DATE_ACTIVE_FROM'] ? MakeTimeStamp($row['DATE_ACTIVE_FROM']) : null,
                'to' => $row['DATE_ACTIVE_TO'] ? MakeTimeStamp($row['DATE_ACTIVE_TO']) : null,
            ];
        }
        if ($writing) {
            $tagged->endTagCache();
            $cache->endDataCache($entries);
        }
    }

    $now = time();
    $index = [];
    foreach ($entries as $entry) {
        if (($entry['from'] !== null && $entry['from'] > $now) || ($entry['to'] !== null && $entry['to'] < $now)) continue;
        foreach ($entry['tags'] as $key => $label) {
            $index[$key]['label'] ??= $label;
            $index[$key]['ids'][] = $entry['id'];
        }
    }
    ksort($index, SORT_STRING);
    return $index;
}

function formulaBlogSelectedTag(): string
{
    $tag = \Bitrix\Main\Context::getCurrent()->getRequest()->getQuery('tag');
    return is_string($tag) ? formulaBlogTagKey($tag) : '';
}
