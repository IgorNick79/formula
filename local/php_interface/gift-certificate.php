<?php

namespace FormulaBuketa;

final class GiftCertificate
{
    public const CATALOG_ID = 18;
    public const SECTION_CODE = 'podarochnye_karty';
    public const PRODUCT_CODE = 'podarochnyi_sertifikat_5000';

    public static function redirectLegacyCatalog(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            return;
        }

        $landing = SITE_DIR . 'gift-card/';
        $catalogPath = SITE_DIR . 'catalog/' . self::SECTION_CODE . '/';
        if (str_starts_with($path, $catalogPath)) {
            LocalRedirect($landing, false, '302 Found');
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
