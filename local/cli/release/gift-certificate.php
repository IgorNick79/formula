<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';

use Bitrix\Catalog\Model\Price;
use Bitrix\Catalog\Model\Product;
use Bitrix\Catalog\PriceTable;
use Bitrix\Catalog\ProductTable;
use FormulaBuketa\GiftCertificate;

run(static function () use ($argv): void {
    $args = options($argv, ['root', 'mode']);
    $mode = $args['mode'] ?? 'dry-run';
    if (!in_array($mode, ['dry-run', 'apply'], true)) {
        throw new RuntimeException('Use --mode=dry-run or --mode=apply');
    }

    $args['iblock'] = '18';
    $args['iblock-code'] = 'aspro_next_catalog';
    [$root, , $iblock] = catalogContext($args);
    $iblockId = (int)$iblock['ID'];
    $sectionName = 'Подарочные карты';
    $productName = 'Подарочный сертификат';
    $xmlId = 'formula-gift-certificate-5000';
    $image = $root . '/local/templates/aspro_next_custom/include/product/gift-card/images/certificate.png';
    if (!is_file($image) || !getimagesize($image)) {
        throw new RuntimeException('Certificate image is missing or invalid');
    }

    $lock = $mode === 'apply' ? releaseLock($root) : null;
    try {
        $section = CIBlockSection::GetList([], ['IBLOCK_ID' => $iblockId, '=CODE' => GiftCertificate::SECTION_CODE])->Fetch();
        $element = CIBlockElement::GetList([], ['IBLOCK_ID' => $iblockId, '=CODE' => GiftCertificate::PRODUCT_CODE], false, false,
            ['ID', 'XML_ID', 'IBLOCK_SECTION_ID', 'ACTIVE', 'DETAIL_PICTURE'])->Fetch();
        $priceType = CCatalogGroup::GetBaseGroup();
        if (empty($priceType['ID'])) throw new RuntimeException('The base price type is missing');
        if ($section && ($section['NAME'] !== $sectionName || (int)$section['IBLOCK_SECTION_ID'] !== 0 || $section['ACTIVE'] !== 'Y')) {
            throw new RuntimeException('The section code already belongs to a different or inactive section');
        }
        if ($element && (!$section || $element['XML_ID'] !== $xmlId || (int)$element['IBLOCK_SECTION_ID'] !== (int)$section['ID'])) {
            throw new RuntimeException('The product code already belongs to a different element');
        }
        if ($mode === 'dry-run') {
            echo jsonText(['mode' => $mode, 'section_id' => $section['ID'] ?? null, 'product_id' => $element['ID'] ?? null, 'price' => '5000 RUB']);
            return;
        }

        if (!$section) {
            $sectionApi = new CIBlockSection();
            $sectionId = (int)$sectionApi->Add([
                'IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'SORT' => 9990,
                'NAME' => $sectionName, 'CODE' => GiftCertificate::SECTION_CODE, 'XML_ID' => 'formula-gift-cards',
            ]);
            if (!$sectionId) throw new RuntimeException($sectionApi->LAST_ERROR);
        } else {
            $sectionId = (int)$section['ID'];
        }

        $elementApi = new CIBlockElement();
        if (!$element) {
            $associated = [];
            foreach (['Ягодный зефир', 'ЧУВСТВА', 'вальс цветов', 'малиновый каприз', 'Объятия утра'] as $name) {
                $match = CIBlockElement::GetList(['ID' => 'ASC'], [
                    'IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', '%NAME' => $name,
                ], false, ['nTopCount' => 1], ['ID'])->Fetch();
                if ($match) $associated[] = (int)$match['ID'];
            }
            $productId = (int)$elementApi->Add([
                'IBLOCK_ID' => $iblockId, 'IBLOCK_SECTION_ID' => $sectionId, 'ACTIVE' => 'N',
                'NAME' => $productName, 'CODE' => GiftCertificate::PRODUCT_CODE, 'XML_ID' => $xmlId,
                'PREVIEW_TEXT' => 'Печатный, в фирменном конверте', 'PREVIEW_TEXT_TYPE' => 'text',
                'DETAIL_PICTURE' => CFile::MakeFileArray($image),
                'PROPERTY_VALUES' => ['CML2_ARTICLE' => 'GC-5000', 'ASSOCIATED' => array_unique($associated)],
            ], false, false);
            if (!$productId) throw new RuntimeException($elementApi->LAST_ERROR);
        } else {
            $productId = (int)$element['ID'];
        }

        $product = ProductTable::getByPrimary($productId)->fetch();
        if (!$product) {
            $result = Product::add([
                'ID' => $productId, 'TYPE' => ProductTable::TYPE_PRODUCT,
                'QUANTITY_TRACE' => 'N', 'CAN_BUY_ZERO' => 'Y',
            ]);
            if (!$result->isSuccess()) throw new RuntimeException(implode('; ', $result->getErrorMessages()));
        } elseif ((int)$product['TYPE'] !== ProductTable::TYPE_PRODUCT) {
            throw new RuntimeException('The certificate must be a simple catalog product');
        }

        $priceFilter = ['=PRODUCT_ID' => $productId, '=CATALOG_GROUP_ID' => (int)$priceType['ID']];
        $prices = PriceTable::getList(['filter' => $priceFilter])->fetchAll();
        if (!$prices) {
            $result = Price::add([
                'PRODUCT_ID' => $productId, 'CATALOG_GROUP_ID' => (int)$priceType['ID'],
                'PRICE' => 5000, 'CURRENCY' => 'RUB',
            ]);
            if (!$result->isSuccess()) throw new RuntimeException(implode('; ', $result->getErrorMessages()));
        } elseif (count($prices) !== 1 || (float)$prices[0]['PRICE'] !== 5000.0 || $prices[0]['CURRENCY'] !== 'RUB') {
            throw new RuntimeException('The existing base price differs from 5000 RUB');
        }

        if (($element['ACTIVE'] ?? 'N') !== 'Y' && !$elementApi->Update($productId, ['ACTIVE' => 'Y'], false, true)) {
            throw new RuntimeException($elementApi->LAST_ERROR);
        }
        echo jsonText([
            'mode' => $mode, 'section_id' => $sectionId, 'product_id' => $productId, 'price' => '5000 RUB',
            'path' => '/catalog/' . GiftCertificate::SECTION_CODE . '/' . $productId . '/',
        ]);
    } finally {
        if (is_resource($lock)) fclose($lock);
    }
});
