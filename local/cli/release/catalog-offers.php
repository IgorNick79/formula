<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

final class CatalogOffers
{
    private $db;
    private $block;
    private $schema;

    public function __construct($db, array $block)
    {
        $this->db = $db;
        $this->block = $block;
        $catalogId = (int)$block['ID'];
        $sku = CCatalogSku::GetInfoByProductIBlock($catalogId);
        $base = CCatalogGroup::GetBaseGroup();
        if (!$sku || (int)$sku['PRODUCT_IBLOCK_ID'] !== $catalogId || !$base) {
            throw new RuntimeException('Main catalog, offers relation or base price type is missing');
        }
        $offerBlock = CIBlock::GetArrayByID((int)$sku['IBLOCK_ID']);
        $link = CIBlockProperty::GetByID((int)$sku['SKU_PROPERTY_ID'], (int)$sku['IBLOCK_ID'])->Fetch();
        $sizing = CIBlockProperty::GetList([], ['IBLOCK_ID' => (int)$sku['IBLOCK_ID'], 'CODE' => 'SIZES']);
        $sizes = $sizing->Fetch();
        if (!$offerBlock || $offerBlock['ACTIVE'] !== 'Y'
            || !$link || $link['CODE'] !== 'CML2_LINK' || $link['PROPERTY_TYPE'] !== 'E'
            || $link['MULTIPLE'] !== 'N' || (int)$link['LINK_IBLOCK_ID'] !== $catalogId
            || !$sizes || $sizing->Fetch() || $sizes['ACTIVE'] !== 'Y'
            || $sizes['PROPERTY_TYPE'] !== 'L' || $sizes['MULTIPLE'] !== 'N') {
            throw new RuntimeException('Expected linked offers catalog with a single-value SIZES property');
        }
        $enum = [];
        $rows = CIBlockPropertyEnum::GetList(['ID' => 'ASC'], ['PROPERTY_ID' => (int)$sizes['ID']]);
        while ($row = $rows->Fetch()) {
            $label = trim($row['VALUE']);
            if (isset($enum[$label])) throw new RuntimeException('Duplicate SIZES enum label');
            $enum[$label] = (int)$row['ID'];
        }
        foreach (['S', 'M', 'L', 'XL'] as $label) {
            if (!isset($enum[$label])) throw new RuntimeException("Missing configured size $label");
        }
        ksort($enum, SORT_STRING);
        $this->schema = ['parent' => $catalogId, 'offers' => (int)$sku['IBLOCK_ID'],
            'offers_version' => (int)$offerBlock['VERSION'], 'link' => (int)$link['ID'],
            'sizes' => (int)$sizes['ID'], 'enum' => $enum, 'base' => (int)$base['ID'],
            'store_control' => \Bitrix\Catalog\Config\State::isEnabledInventoryManagement() ? 'Y' : 'N',
            'quantity_trace_default' => \Bitrix\Main\Config\Option::get('catalog', 'default_quantity_trace') === 'Y' ? 'Y' : 'N',
            'buy_zero_default' => \Bitrix\Main\Config\Option::get('catalog', 'default_can_buy_zero') === 'Y' ? 'Y' : 'N'];
    }

    public function schema(): array
    {
        return $this->schema;
    }

    private function listByXml(string $xmlId, int $block, bool $public): array
    {
        $filter = ['IBLOCK_ID' => $block, '=XML_ID' => $xmlId, 'SHOW_HISTORY' => 'N'];
        if ($public) $filter += ['ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', 'SECTION_GLOBAL_ACTIVE' => 'Y'];
        $res = CIBlockElement::GetList(['ID' => 'ASC'], $filter, false, ['nTopCount' => 2],
            ['ID','NAME','XML_ID','CODE','ACTIVE','IBLOCK_SECTION_ID','PREVIEW_PICTURE','DETAIL_PICTURE','TIMESTAMP_X']);
        $rows = [];
        while ($item = $res->Fetch()) $rows[] = $item;
        return $rows;
    }

    public function parent(string $xmlId): ?array
    {
        $all = $this->listByXml($xmlId, $this->schema['parent'], false);
        if (count($all) !== 1 || $all[0]['XML_ID'] !== $xmlId) return null;
        return $this->listByXml($xmlId, $this->schema['parent'], true)[0] ?? null;
    }

    public function parentKeyBySourceId(int $id, string $name): ?string
    {
        $catalog = $this->schema['parent'];
        $row = $this->db->query("SELECT NAME,XML_ID FROM b_iblock_element WHERE IBLOCK_ID=$catalog AND ID=$id")->fetch();
        $key = (string)($row['XML_ID'] ?? '');
        if ($key === '' || $key !== trim($key) || !sameOfferName($name, $row['NAME'])) return null;
        $parent = $this->parent($key);
        return (int)($parent['ID'] ?? 0) === $id ? $key : null;
    }

    public function product(int $id): ?array
    {
        $fields = 'ID,TYPE,AVAILABLE,QUANTITY,QUANTITY_RESERVED,QUANTITY_TRACE,CAN_BUY_ZERO,MEASURE,VAT_ID,VAT_INCLUDED';
        $row = $this->db->query("SELECT $fields FROM b_catalog_product WHERE ID=$id")->fetch();
        return $row ?: null;
    }

    public function prices(int $id): array
    {
        $rows = [];
        $res = $this->db->query("SELECT ID,CATALOG_GROUP_ID,PRICE,CURRENCY,QUANTITY_FROM,QUANTITY_TO FROM b_catalog_price WHERE PRODUCT_ID=$id ORDER BY ID");
        while ($row = $res->fetch()) $rows[] = $row;
        return $rows;
    }

    public function basePrice(array $prices): ?array
    {
        $base = array_values(array_filter($prices, function (array $row): bool {
            return (int)$row['CATALOG_GROUP_ID'] === $this->schema['base'];
        }));
        if (count($base) !== 1 || $base[0]['CURRENCY'] !== 'RUB'
            || $base[0]['QUANTITY_FROM'] !== null || $base[0]['QUANTITY_TO'] !== null) return null;
        return $base[0];
    }

    public function referenced(int $id, bool $historical = true): bool
    {
        $where = $historical ? '' : ' AND (ORDER_ID IS NULL OR ORDER_ID=0)';
        return (bool)$this->db->query("SELECT ID FROM b_sale_basket WHERE PRODUCT_ID=$id$where LIMIT 1")->fetch();
    }

    public function traceOff(array $product): bool
    {
        return $this->schema['store_control'] === 'N'
            && ($product['QUANTITY_TRACE'] === 'D' ? $this->schema['quantity_trace_default'] : $product['QUANTITY_TRACE']) === 'N'
            && (float)$product['QUANTITY'] === 0.0 && (float)$product['QUANTITY_RESERVED'] === 0.0;
    }

    private function property(int $id, int $property): array
    {
        $res = CIBlockElement::GetProperty($this->schema['offers'], $id, ['sort' => 'asc'], ['ID' => $property]);
        $values = [];
        while ($row = $res->Fetch()) {
            if ((int)$row['VALUE'] > 0) $values[] = (int)$row['VALUE'];
        }
        return $values;
    }

    public function offers(int $parent): array
    {
        $rows = CIBlockElement::GetList(['ID' => 'ASC'],
            ['IBLOCK_ID' => $this->schema['offers'], 'PROPERTY_' . $this->schema['link'] => $parent, 'SHOW_HISTORY' => 'N'],
            false, false, ['ID','NAME','XML_ID','ACTIVE','ACTIVE_FROM','ACTIVE_TO','IBLOCK_SECTION_ID','CODE','PREVIEW_PICTURE','DETAIL_PICTURE','PREVIEW_TEXT','DETAIL_TEXT']);
        $offers = [];
        while ($row = $rows->Fetch()) {
            $id = (int)$row['ID'];
            $row['links'] = $this->property($id, $this->schema['link']);
            $row['sizes'] = $this->property($id, $this->schema['sizes']);
            $row['product'] = $this->product($id);
            $row['prices'] = $this->prices($id);
            $offers[$id] = $row;
        }
        return $offers;
    }

    public function freeKey(string $key): bool
    {
        return !$this->listByXml($key, $this->schema['offers'], false);
    }

    public function storage(): array
    {
        $tables = ['b_iblock_element', 'b_catalog_product', 'b_catalog_price', 'b_iblock_section_element'];
        if ($this->schema['offers_version'] === 2) {
            $tables[] = 'b_iblock_element_prop_m' . $this->schema['offers'];
            $tables[] = 'b_iblock_element_prop_s' . $this->schema['offers'];
        } else {
            $tables[] = 'b_iblock_element_property';
        }
        $rows = $this->db->query("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('"
            . implode("','", $tables) . "')");
        $engines = array_fill_keys($tables, null);
        while ($row = $rows->fetch()) {
            $engines[$row['TABLE_NAME']] = $row['ENGINE'];
        }
        return $engines;
    }

    public function begin(): void
    {
        foreach ($this->storage() as $name => $engine) {
            if (strcasecmp((string)$engine, 'InnoDB') !== 0) throw new RuntimeException("Non-transactional or missing offer table: $name");
        }
        $this->db->startTransaction();
    }

    public function finish(bool $commit): void
    {
        if ($commit) $this->db->commitTransaction();
        else $this->db->rollbackTransaction();
    }

    public function lockParent(int $id): void
    {
        $this->db->query("SELECT ID FROM b_iblock_element WHERE ID=$id FOR UPDATE")->fetch();
    }

    public function addOffer(array $parent, array $change): int
    {
        $id = $this->addOfferElement($parent, $change);
        $this->saveOfferProduct($id, $parent);
        $this->addOfferPrice($id, $change['price']);
        return $id;
    }

    public function addOfferElement(array $parent, array $change): int
    {
        $element = new CIBlockElement();
        $id = (int)$element->Add([
            'IBLOCK_ID' => $this->schema['offers'], 'NAME' => $parent['element']['NAME'],
            'XML_ID' => $change['key'], 'CODE' => $change['key'], 'ACTIVE' => 'Y',
            'PROPERTY_VALUES' => [$this->schema['link'] => (int)$parent['element']['ID'], $this->schema['sizes'] => $change['enum']],
        ], false, false, false);
        if (!$id) throw new RuntimeException('Offer creation failed: ' . $element->LAST_ERROR);
        return $id;
    }

    public function saveOfferProduct(int $id, array $parent): void
    {
        $fields = ['ID' => $id, 'TYPE' => CCatalogProduct::TYPE_OFFER, 'QUANTITY' => 0,
            'QUANTITY_TRACE' => 'N', 'CAN_BUY_ZERO' => $parent['product']['CAN_BUY_ZERO'],
            'VAT_INCLUDED' => $parent['product']['VAT_INCLUDED']];
        if ((int)$parent['product']['MEASURE'] > 0) $fields['MEASURE'] = (int)$parent['product']['MEASURE'];
        if ((int)$parent['product']['VAT_ID'] > 0) $fields['VAT_ID'] = (int)$parent['product']['VAT_ID'];
        if (!CCatalogProduct::Add($fields)) throw new RuntimeException("Could not save product for offer $id");
    }

    public function addOfferPrice(int $id, string $price): void
    {
        if (!CPrice::Add([
            'PRODUCT_ID' => $id, 'CATALOG_GROUP_ID' => $this->schema['base'],
            'PRICE' => $price, 'CURRENCY' => 'RUB',
        ], false)) throw new RuntimeException("Could not save base price for offer $id");
    }

    public function pilotOffer(string $key): ?array
    {
        $rows = $this->listByXml($key, $this->schema['offers'], false);
        if (!$rows) return null;
        if (count($rows) !== 1 || $rows[0]['XML_ID'] !== $key) {
            throw new RuntimeException('Duplicate pilot key');
        }
        $row = $rows[0];
        $id = (int)$row['ID'];
        $row['links'] = $this->property($id, $this->schema['link']);
        $row['sizes'] = $this->property($id, $this->schema['sizes']);
        $row['product'] = $this->product($id);
        $row['prices'] = $this->prices($id);
        $fields = CIBlockElement::GetByID($id)->Fetch();
        $row['has_extra_content'] = !$fields || !empty($fields['PREVIEW_TEXT']) || !empty($fields['DETAIL_TEXT']);
        return $row;
    }

    public function changePrice(int $priceId, string $price): void
    {
        if (!CPrice::Update($priceId, ['PRICE' => $price], false)) {
            throw new RuntimeException("Could not update base price $priceId");
        }
    }

    public function removeOffer(int $id): void
    {
        if ($this->referenced($id) || !CIBlockElement::Delete($id)) {
            throw new RuntimeException("Cannot safely delete created offer $id");
        }
    }

    public function restoreParent(array $parent): void
    {
        if (!CCatalogProduct::Update((int)$parent['element']['ID'], array_intersect_key($parent['product'], array_flip([
            'TYPE','AVAILABLE','QUANTITY','QUANTITY_TRACE','CAN_BUY_ZERO',
        ])))) throw new RuntimeException('Cannot restore simple product attributes');
    }

    public function restoreSimplePrice(array $row): void
    {
        $id = (int)$row['element']['ID'];
        $before = $row['parent_prices'];
        $current = $this->prices($id);
        if (sameParentPrices($current, $before)) return;
        if ($current || count($before) !== 1 || !$this->basePrice($before)) {
            throw new RuntimeException('Cannot safely restore the original simple price');
        }
        $fields = $before[0];
        unset($fields['ID']);
        if (!CPrice::Add(['PRODUCT_ID' => $id] + $fields, false)
            || !sameParentPrices($this->prices($id), $before)) {
            throw new RuntimeException('Original simple price was not restored');
        }
    }

    public function clearCache(): void
    {
        CIBlock::clearIblockTagCache($this->schema['parent']);
        CIBlock::clearIblockTagCache($this->schema['offers']);
    }
}

function sameParentPrices(array $actual, array $expected): bool
{
    $normalize = static function (array $prices): array {
        return array_map(static function (array $price): array {
            unset($price['ID']);
            return $price;
        }, $prices);
    };
    return $normalize($actual) === $normalize($expected);
}

function sameParentContent(?array $actual, array $expected): bool
{
    if (!$actual) return false;
    unset($actual['TIMESTAMP_X'], $expected['TIMESTAMP_X']);
    return $actual === $expected;
}

function validDerivedParentPrice($store, array $prices, array $offers): bool
{
    if (!$prices) return true;
    $base = count($prices) === 1 ? $store->basePrice($prices) : null;
    if (!$base) return false;
    $values = [];
    foreach ($offers as $offer) {
        if ($offer['ACTIVE'] !== 'Y' || ($offer['product']['AVAILABLE'] ?? '') !== 'Y') continue;
        $offerPrice = $store->basePrice($offer['prices']);
        if ($offerPrice) $values[] = (float)$offerPrice['PRICE'];
    }
    return $values && offerPriceEquals($base['PRICE'], number_format(min($values), 2, '.', ''));
}

function sameOfferName(string $left, string $right): bool
{
    $normalize = static function (string $name): string {
        return mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $name)), 'UTF-8');
    };
    return $normalize($left) === $normalize($right);
}

function offerPriceEquals($raw, string $value): bool
{
    return is_numeric($raw) && number_format((float)$raw, 2, '.', '') === $value;
}

function readClientCatalog(string $path): array
{
    if (!is_file($path) || !is_readable($path) || filesize($path) > 25 * 1024 * 1024) {
        throw new RuntimeException('Provide a readable client-catalog.json from csv-parse.php');
    }
    $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    if (($data['version'] ?? null) !== 1 || empty($data['products']) || ($data['bad_rows'] ?? null) !== []) {
        throw new RuntimeException('Client JSON missing, malformed or contains rejected input rows');
    }
    return $data['products'];
}

function offerPlan($store, string $identity, array $source, array $map, string $policy): array
{
    $schema = $store->schema();
    $plan = ['version' => 1, 'target' => $identity, 'policy' => $policy, 'schema' => $schema,
        'rows' => [], 'issues' => [], 'unchanged' => 0];
    $seen = [];
    foreach ($map as $sourceId => [, $key]) {
        $matches = $source[$sourceId] ?? [];
        if (count($matches) !== 1 || !$key) {
            $plan['issues'][] = [$sourceId, 'Absent, duplicate or unmapped source'];
            continue;
        }
        $row = $matches[0];
        if ($row['issues']) {
            $plan['issues'][] = [$sourceId, $row['issues']];
            continue;
        }
        if (!$row['prices']) {
            ++$plan['unchanged'];
            continue;
        }
        $element = $store->parent($key);
        $id = (int)($element['ID'] ?? 0);
        if (!$id || isset($seen[$id]) || !sameOfferName($element['NAME'], $row['name'])) {
            $plan['issues'][] = [$sourceId, 'Ambiguous, missing, inactive or different parent name'];
            continue;
        }
        $seen[$id] = true;
        $product = $store->product($id);
        $offers = $store->offers($id);
        $parentPrices = $store->prices($id);
        $simple = $product && (int)$product['TYPE'] === CCatalogProduct::TYPE_PRODUCT;
        $hasSku = $product && (int)$product['TYPE'] === CCatalogProduct::TYPE_SKU;
        if ((!$simple && !$hasSku) || ($simple && $offers) || ($hasSku && !$offers)) {
            $plan['issues'][] = [$sourceId, 'Inconsistent product type / offers'];
            continue;
        }
        $changes = [];
        $bySize = [];
        $familyHasInventory = false;
        foreach ($offers as $offer) {
            if ($offer['links'] !== [$id] || count($offer['sizes']) !== 1 || isset($bySize[$offer['sizes'][0]])
                || (int)($offer['product']['TYPE'] ?? 0) !== CCatalogProduct::TYPE_OFFER) {
                $plan['issues'][] = [$sourceId, 'Existing offers have ambiguous size or invalid relation'];
                continue 2;
            }
            $bySize[$offer['sizes'][0]] = $offer;
            $familyHasInventory = $familyHasInventory || !$store->traceOff($offer['product']);
        }
        foreach ($row['prices'] as $label => $price) {
            if (!in_array($label, ['S', 'M', 'L', 'XL'], true) || !isset($schema['enum'][$label])
                || !is_string($price) || !preg_match('/^[0-9]{1,9}\.\d{2}$/D', $price) || (float)$price <= 0) {
                $plan['issues'][] = [$sourceId, 'Invalid size or price'];
                continue 2;
            }
            $enum = $schema['enum'][$label];
            if (isset($bySize[$enum])) {
                $offer = $bySize[$enum];
                $base = $store->basePrice($offer['prices']);
                if (!$base || !in_array($offer['product']['AVAILABLE'], ['Y','N'], true)) {
                    $plan['issues'][] = [$sourceId, "No unique un-tiered RUB base price for $label"];
                } elseif (!offerPriceEquals($base['PRICE'], $price)) {
                    if ($policy !== 'allow-base-price-update' || $store->referenced((int)$offer['ID'], false)) {
                        $plan['issues'][] = [$sourceId, "Review existing price or open basket for $label", $base['PRICE'], $price];
                    } else {
                        $changes[$label] = ['operation' => 'price', 'offer' => (int)$offer['ID'], 'before' => $base, 'price' => $price];
                    }
                }
                continue;
            }

            $offerKey = 'formula-size-' . substr(hash('sha256', $key . '|' . $label), 0, 32);
            if (!$row['active'] || !$row['available'] || $product['AVAILABLE'] !== 'Y'
                || !$store->traceOff($product) || $familyHasInventory || !$store->freeKey($offerKey)
                || ($simple && ($store->referenced($id) || count($parentPrices) !== 1 || !$store->basePrice($parentPrices)))) {
                $plan['issues'][] = [$sourceId, "Creation blocked for $label: availability, inventory, SKU key, price or basket/order references"];
            } else {
                $changes[$label] = ['operation' => 'create', 'key' => $offerKey, 'enum' => $enum, 'price' => $price];
            }
        }
        if ($changes) {
            $plan['rows'][$sourceId] = ['element' => $element, 'product' => $product,
                'parent_prices' => $parentPrices, 'offers' => $offers, 'changes' => $changes];
        } else {
            ++$plan['unchanged'];
        }
    }
    return $plan;
}

function prepareOfferMap(CatalogOffers $store, string $identity, array $source, string $out): void
{
    $matched = [];
    $review = [];
    foreach ($source as $id => $rows) {
        if (!array_filter(array_column($rows, 'prices')) && !array_filter(array_column($rows, 'issues'))) continue;
        $name = $rows[0]['name'];
        if (count($rows) !== 1) {
            $review[$id] = ['name' => $name, 'reasons' => ['Duplicate source ID']];
            continue;
        }
        if ($rows[0]['issues']) {
            $review[$id] = ['name' => $name, 'reasons' => $rows[0]['issues']];
            continue;
        }
        $key = $store->parentKeyBySourceId((int)$id, $name);
        if ($key === null) {
            $review[$id] = ['name' => $name, 'reasons' => ['Unconfirmed active parent by ID, name and unique XML_ID']];
            continue;
        }
        $matched[$id] = [(string)$id, $key];
    }

    $plan = offerPlan($store, $identity, $source, $matched, 'create-only');
    foreach ($plan['issues'] as $issue) {
        [$id, $reason] = $issue;
        $review[$id]['name'] = $source[$id][0]['name'];
        $review[$id]['reasons'][] = $reason;
    }
    $ready = array_diff_key(array_intersect_key($matched, $plan['rows']), $review);
    ksort($review, SORT_NUMERIC);
    writeNewJson($out . '/offer-map-review.json', [
        'ready' => array_keys($ready),
        'unchanged' => array_keys(array_diff_key($matched, $ready, $review)),
        'review' => $review,
    ]);
    $file = fopen($out . '/offer-map.csv', 'xb');
    if (!$file) throw new RuntimeException('Refusing to overwrite offer-map.csv');
    try {
        foreach (array_merge([['SOURCE_ID', 'XML_ID']], array_values($ready)) as $row) {
            if (fputcsv($file, $row, ';', '"', '') === false) throw new RuntimeException('Could not write offer-map.csv');
        }
    } finally {
        fclose($file);
    }
    echo 'Ready: ' . count($ready) . '; manual review: ' . count($review) . PHP_EOL;
}

function applyOffers($store, array $plan, string $postFile): array
{
    $after = [];
    $store->begin();
    try {
        foreach ($plan['rows'] as $sourceId => $row) {
            $id = (int)$row['element']['ID'];
            $store->lockParent($id);
            if ($store->parent($row['element']['XML_ID']) !== $row['element']
                || $store->product($id) !== $row['product'] || $store->prices($id) !== $row['parent_prices']
                || $store->offers($id) !== $row['offers']) {
                throw new RuntimeException("Parent or offers changed for $sourceId");
            }
            $simple = (int)$row['product']['TYPE'] === CCatalogProduct::TYPE_PRODUCT;
            if ($simple && $store->referenced($id)) throw new RuntimeException("Parent $id is now referenced");
            $changed = [];
            foreach ($row['changes'] as $size => $change) {
                if ($change['operation'] === 'create') {
                    if (!$store->freeKey($change['key'])) throw new RuntimeException('Offer key already exists');
                    $changed[$size] = $store->addOffer($row, $change);
                } else {
                    if ($store->referenced($change['offer'], false)) throw new RuntimeException('Open basket uses this offer');
                    $store->changePrice((int)$change['before']['ID'], $change['price']);
                    $changed[$size] = $change['offer'];
                }
            }
            $state = ['element' => $store->parent($row['element']['XML_ID']), 'product' => $store->product($id),
                'prices' => $store->prices($id), 'offers' => $store->offers($id), 'changed' => $changed];
            if (!$state['element'] || (int)$state['product']['TYPE'] !== CCatalogProduct::TYPE_SKU
                || ($state['prices'] !== $row['parent_prices']
                    && !($simple && validDerivedParentPrice($store, $state['prices'], $state['offers'])))
                || !sameParentContent($state['element'], $row['element'])
                || ($simple && $state['product']['AVAILABLE'] !== 'Y')) {
                throw new RuntimeException("Parent $id conversion or preservation check failed");
            }
            foreach ($changed as $size => $offerId) {
                $offer = $state['offers'][$offerId] ?? null;
                $expected = $row['changes'][$size];
                $base = $offer ? $store->basePrice($offer['prices']) : null;
                if (!$base || !offerPriceEquals($base['PRICE'], $expected['price'])
                    || ($expected['operation'] === 'create' &&
                        ($offer['XML_ID'] !== $expected['key'] || $offer['links'] !== [$id]
                        || $offer['sizes'] !== [$expected['enum']] || $offer['product']['AVAILABLE'] !== 'Y'))) {
                    throw new RuntimeException("Offer verification failed: $id/$size");
                }
            }
            $after[$sourceId] = $state;
        }
        // Persist both states before committing so an interrupted run can be reconciled.
        writeNewJson($postFile, $after);
        $store->finish(true);
    } catch (Throwable $e) {
        $store->finish(false);
        $store->clearCache();
        throw $e;
    }
    $store->clearCache();
    return $after;
}

function rollbackOffers($store, array $plan, array $after): void
{
    if (array_keys($plan['rows']) !== array_keys($after)) throw new RuntimeException('Incomplete offer post-state');
    $store->begin();
    try {
        foreach ($plan['rows'] as $sourceId => $row) {
            $id = (int)$row['element']['ID'];
            $state = $after[$sourceId];
            $store->lockParent($id);
            $product = $store->product($id);
            $offers = $store->offers($id);
            $element = $store->parent($row['element']['XML_ID']);
            if (sameParentContent($element, $row['element']) && $product === $row['product']
                && $offers === $row['offers'] && sameParentPrices($store->prices($id), $row['parent_prices'])) continue;

            $simple = (int)$row['product']['TYPE'] === CCatalogProduct::TYPE_PRODUCT;
            if ($element !== $state['element'] || $product !== $state['product'] || $offers !== $state['offers']
                || $store->prices($id) !== $state['prices'] || ($simple && $store->referenced($id))) {
                throw new RuntimeException("Could not reconcile current data for $id");
            }
            foreach ($row['changes'] as $size => $change) {
                $offerId = (int)$state['changed'][$size];
                if ($change['operation'] === 'create') {
                    $store->removeOffer($offerId);
                } else {
                    if ($store->referenced($offerId, false)) throw new RuntimeException('Open basket uses this offer');
                    $store->changePrice((int)$change['before']['ID'], (string)$change['before']['PRICE']);
                }
            }
            if ($simple) {
                $store->restoreParent($row);
                $store->restoreSimplePrice($row);
            }
            if ($store->product($id) !== $row['product'] || $store->offers($id) !== $row['offers']
                || !sameParentPrices($store->prices($id), $row['parent_prices'])) {
                throw new RuntimeException("Rollback verification failed for $id");
            }
        }
        $store->finish(true);
    } catch (Throwable $e) {
        $store->finish(false);
        $store->clearCache();
        throw $e;
    }
    $store->clearCache();
}

function runOfferScope(array $args, string $mode, string $root, $db, array $iblock, string $identity, string $out): void
{
    $store = new CatalogOffers($db, $iblock);
    $lock = $mode === 'dry-run' ? null : releaseLock($root);
    try {
        if ($mode === 'rollback') {
            $journal = $args['journal'] ?? '';
            $postState = $args['post-state'] ?? '';
            if (!is_file($journal) || !is_file($postState)
                || hash_file('sha256', $journal) !== ($args['approve'] ?? '')
                || hash_file('sha256', $postState) !== ($args['approve-post-state'] ?? '')) {
                throw new RuntimeException('Provide both retained offer journals and their reviewed SHA-256 values');
            }
            $plan = json_decode(file_get_contents($journal), true, 512, JSON_THROW_ON_ERROR);
            $after = json_decode(file_get_contents($postState), true, 512, JSON_THROW_ON_ERROR);
            if (($plan['version'] ?? null) !== 1 || ($plan['target'] ?? '') !== $identity
                || ($plan['schema'] ?? []) !== $store->schema() || !empty($plan['issues'])) {
                throw new RuntimeException('Offer journal does not match the live environment');
            }
            writeNewJson($out . '/offer-rollback-start.json', ['plan' => $args['approve'], 'post' => $args['approve-post-state']]);
            rollbackOffers($store, $plan, $after);
            writeNewJson($out . '/offer-rollback-result.json', ['status' => 'committed', 'rows' => count($plan['rows'])]);
            echo "Offer rollback verified\n";
            return;
        }
        if (!isset($args['client'], $args['map'])) throw new RuntimeException('Provide --client and a reviewed --map for offers');
        $policy = $args['offer-policy'] ?? 'create-only';
        if (!in_array($policy, ['create-only', 'allow-base-price-update'], true)) throw new RuntimeException('Invalid offer policy');
        $plan = offerPlan($store, $identity, readClientCatalog($args['client']), keyedCsv($args['map'], ['SOURCE_ID', 'XML_ID']), $policy);
        $plan['storage'] = $store->storage();
        $digest = hash('sha256', jsonText($plan));
        $changes = ['create' => 0, 'price' => 0];
        foreach ($plan['rows'] as $row) foreach ($row['changes'] as $change) ++$changes[$change['operation']];
        echo 'Parents: ' . count($plan['rows']) . '; create: ' . $changes['create'] . '; price: ' . $changes['price']
            . '; issues: ' . count($plan['issues']) . '; SHA-256: ' . $digest . PHP_EOL;
        if ($mode === 'dry-run') {
            writeNewJson($out . '/offer-plan.json', $plan);
            foreach ($plan['storage'] as $name => $engine) {
                if (strcasecmp((string)$engine, 'InnoDB') !== 0) {
                    echo "Write blocked: $name has engine " . ($engine ?? 'missing') . PHP_EOL;
                }
            }
            if ($plan['issues']) throw new RuntimeException('Resolve or exclude issues before approval');
            return;
        }
        if ($plan['issues'] || $digest !== ($args['approve'] ?? '')) {
            throw new RuntimeException('Offer plan differs from the reviewed plan or contains unresolved issues');
        }
        writeNewJson($out . '/offer-apply-journal.json', $plan);
        $after = applyOffers($store, $plan, $out . '/offer-post-state.json');
        writeNewJson($out . '/offer-result.json', ['status' => 'committed', 'rows' => count($after), 'plan' => $digest]);
        echo "Offer apply verified\n";
    } finally {
        if ($lock !== null) fclose($lock);
    }
}
