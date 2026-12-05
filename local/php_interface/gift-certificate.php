<?php

namespace FormulaBuketa;

final class GiftCertificate
{
    public const CATALOG_ID = 18;
    public const SECTION_CODE = 'podarochnye_karty';
    public const PRODUCT_CODE = 'podarochnyi_sertifikat_5000';

    public static function redirectFromMenu(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        if (!in_array($method, ['GET', 'HEAD'], true) || rtrim($path, '/') . '/' !== SITE_DIR . 'gift-card/') {
            return;
        }

        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            return;
        }

        $section = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => self::CATALOG_ID, '=CODE' => self::SECTION_CODE, 'GLOBAL_ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'Y', 'MIN_PERMISSION' => 'R',
        ], false, ['ID'])->Fetch();
        if (!$section) {
            return;
        }

        $item = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => self::CATALOG_ID, '=CODE' => self::PRODUCT_CODE,
            '=IBLOCK_SECTION_ID' => (int)$section['ID'], 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y',
            'CHECK_PERMISSIONS' => 'Y', 'MIN_PERMISSION' => 'R',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if ($item) {
            LocalRedirect(SITE_DIR . 'catalog/' . self::SECTION_CODE . '/' . (int)$item['ID'] . '/', false, '302 Found');
        }
    }

    public static function excludeFromSearch(array $fields): array
    {
        if (($fields['MODULE_ID'] ?? '') !== 'iblock' || (int)($fields['PARAM2'] ?? 0) !== self::CATALOG_ID) {
            return $fields;
        }

        $url = (string)($fields['URL'] ?? '');
        if (str_starts_with($url, '=')) {
            parse_str(substr($url, 1), $parameters);
            $code = $parameters['CODE'] ?? '';
            $hidden = $code === self::PRODUCT_CODE || $code === self::SECTION_CODE;
        } else {
            $hidden = str_contains($url, '/catalog/' . self::SECTION_CODE . '/')
                || str_starts_with($url, '#SITE_DIR#catalog/' . self::SECTION_CODE . '/');
        }

        if ($hidden) {
            $fields['TITLE'] = '';
            $fields['BODY'] = '';
        }

        return $fields;
    }
}
