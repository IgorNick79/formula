<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// This deliberately cannot be used as the production MyISAM writer.
function verifyPilotDatabase(string $root, $db): void
{
    $marker = dirname($root) . '/run/isolated-sku-pilot.json';
    if (!is_file($marker)) throw new RuntimeException('An isolated pilot marker is required');
    $expected = json_decode(file_get_contents($marker), true, 512, JSON_THROW_ON_ERROR);
    $actual = $db->query('SELECT DATABASE() AS db_name, @@port AS port, @@bind_address AS host')->fetch();
    if (($actual['host'] ?? '') !== '127.0.0.1' || (int)$actual['port'] < 1024 || (int)$actual['port'] === 3306
        || !preg_match('/^formula_sku_pilot_[a-z0-9_]+$/D', $actual['db_name'] ?? '')
        || ($expected['database'] ?? '') !== $actual['db_name'] || (int)($expected['port'] ?? 0) !== (int)$actual['port']) {
        throw new RuntimeException('The connection is not the marked loopback pilot database');
    }
}

function pilotParentState(CatalogOffers $store, array $row): array
{
    $id = (int)$row['element']['ID'];
    $element = $store->parent($row['element']['XML_ID']);
    $prices = $store->prices($id);
    $product = $store->product($id);
    if (!sameParentContent($element, $row['element']) || !$product
        || (!sameParentPrices($prices, $row['parent_prices']) && !validDerivedParentPrice($store, $prices, $store->offers($id)))
        || $store->referenced($id)) {
        throw new RuntimeException('Parent metadata, price or basket references differ from the pilot plan');
    }
    foreach (['QUANTITY_RESERVED','MEASURE','VAT_ID','VAT_INCLUDED'] as $field) {
        if ($product[$field] !== $row['product'][$field]) throw new RuntimeException("Unexpected change to parent $field");
    }
    return $product;
}

function pilotExpectedOffer(CatalogOffers $store, array $row, array $change, bool $complete): ?array
{
    $offer = $store->pilotOffer($change['key']);
    if (!$offer) return null;
    $id = (int)$row['element']['ID'];
    $link = [$id];
    $size = [$change['enum']];
    if ($offer['NAME'] !== $row['element']['NAME'] || $offer['CODE'] !== $change['key']
        || $offer['ACTIVE'] !== 'Y' || !empty($offer['IBLOCK_SECTION_ID'])
        || !empty($offer['PREVIEW_PICTURE']) || !empty($offer['DETAIL_PICTURE']) || $offer['has_extra_content']
        || ($offer['links'] && $offer['links'] !== $link) || ($offer['sizes'] && $offer['sizes'] !== $size)) {
        throw new RuntimeException('Unexpected data on pilot offer ' . $offer['ID']);
    }
    if ($offer['product'] && (!in_array((int)$offer['product']['TYPE'], [CCatalogProduct::TYPE_OFFER, CCatalogProduct::TYPE_FREE_OFFER], true)
        || (float)$offer['product']['QUANTITY'] !== 0.0 || (float)$offer['product']['QUANTITY_RESERVED'] !== 0.0)) {
        throw new RuntimeException('Unexpected product attributes on pilot offer ' . $offer['ID']);
    }
    $price = $store->basePrice($offer['prices']);
    if ($offer['prices'] && (count($offer['prices']) !== 1 || !$price || !offerPriceEquals($price['PRICE'], $change['price']))) {
        throw new RuntimeException('Unexpected price on pilot offer ' . $offer['ID']);
    }
    if ($complete && ($offer['links'] !== $link || $offer['sizes'] !== $size || !$price
        || (int)($offer['product']['TYPE'] ?? 0) !== CCatalogProduct::TYPE_OFFER || $offer['product']['AVAILABLE'] !== 'Y')) {
        throw new RuntimeException('Pilot offer is incomplete after creation');
    }
    return $offer;
}

function preflightMyisamRecovery(CatalogOffers $store, array $row): array
{
    $product = pilotParentState($store, $row);
    $id = (int)$row['element']['ID'];
    $created = [];
    // Preflight ALL candidates and their live references before removing any.
    foreach ($row['changes'] as $change) {
        $offer = pilotExpectedOffer($store, $row, $change, false);
        if (!$offer) continue;
        $offerId = (int)$offer['ID'];
        if ($store->referenced($offerId)) throw new RuntimeException("Pilot offer $offerId is referenced");
        $created[$offerId] = $change['key'];
    }
    if (array_diff_key($store->offers($id), $created)) throw new RuntimeException('Unreviewed offers under the pilot parent');
    return [$product, $created];
}

function recoverMyisamPilot(CatalogOffers $store, array $row): void
{
    [$product, $created] = preflightMyisamRecovery($store, $row);
    $id = (int)$row['element']['ID'];
    foreach ($created as $offerId => $key) {
        $store->removeOffer($offerId);
        if ($store->pilotOffer($key) || $store->product($offerId) || $store->prices($offerId)) {
            throw new RuntimeException("Incomplete removal of pilot offer $offerId");
        }
    }
    if ($created || $product !== $row['product']) $store->restoreParent($row);
    $store->restoreSimplePrice($row);
    if (pilotParentState($store, $row) !== $row['product'] || $store->offers($id)
        || !sameParentPrices($store->prices($id), $row['parent_prices'])) {
        throw new RuntimeException('Simple parent was not restored exactly');
    }
    $store->clearCache();
}

function applyMyisamParent(CatalogOffers $store, array $row, callable $checkpoint): array
{
    $parentId = (int)$row['element']['ID'];
    if (pilotParentState($store, $row) !== $row['product']
        || $store->offers($parentId)
        || !sameParentPrices($store->prices($parentId), $row['parent_prices'])) {
        throw new RuntimeException("Parent $parentId differs from the original simple product");
    }
    $ids = [];
    foreach ($row['changes'] as $size => $change) {
        if (!$store->freeKey($change['key'])) throw new RuntimeException('Pilot key is already in use');
        $id = $store->addOfferElement($row, $change);
        $offer = pilotExpectedOffer($store, $row, $change, false);
        if (!$offer || $offer['links'] !== [(int)$row['element']['ID']] || $offer['sizes'] !== [$change['enum']]) {
            throw new RuntimeException('Pilot element registration was incomplete');
        }
        $checkpoint($size, 'element', ['id' => $id]);
        $store->saveOfferProduct($id, $row);
        $offer = pilotExpectedOffer($store, $row, $change, false);
        if ((int)($offer['product']['TYPE'] ?? 0) !== CCatalogProduct::TYPE_OFFER) {
            throw new RuntimeException('Pilot product registration was incomplete');
        }
        $checkpoint($size, 'product', ['id' => $id]);
        $store->addOfferPrice($id, $change['price']);
        pilotExpectedOffer($store, $row, $change, true);
        $checkpoint($size, 'price', ['id' => $id, 'price' => $change['price']]);
        $ids[$size] = $id;
    }
    $product = pilotParentState($store, $row);
    if ((int)$product['TYPE'] !== CCatalogProduct::TYPE_SKU || $product['AVAILABLE'] !== 'Y') {
        throw new RuntimeException('Core did not make parent a purchasable SKU');
    }
    return $ids;
}

function runMyisamOfferPilot(array $args, string $mode, string $root, $db, array $iblock, string $identity, string $out): void
{
    verifyPilotDatabase($root, $db);
    $store = new CatalogOffers($db, $iblock);
    $lock = $mode === 'dry-run' ? null : releaseLock($root);
    try {
        if ($mode === 'rollback') {
            $journal = $args['journal'] ?? '';
            if (!is_file($journal) || hash_file('sha256', $journal) !== ($args['approve'] ?? '')) {
                throw new RuntimeException('Provide the reviewed pilot intent journal SHA-256');
            }
            $plan = json_decode(file_get_contents($journal), true, 512, JSON_THROW_ON_ERROR);
        } else {
            if (!isset($args['client'], $args['map'])) throw new RuntimeException('Provide pilot input and mapping');
            $plan = offerPlan($store, $identity, readClientCatalog($args['client']),
                keyedCsv($args['map'], ['SOURCE_ID', 'XML_ID']), 'create-only');
            $plan['scope'] = 'isolated-myisam-pilot';
            $plan['storage'] = $store->storage();
        }
        $digest = hash('sha256', jsonText($plan));
        echo 'Pilot parent count: ' . count($plan['rows']) . '; SHA-256: ' . $digest . PHP_EOL;
        if ($mode === 'dry-run') {
            writeNewJson($out . '/pilot-plan.json', $plan);
            if ($plan['issues']) throw new RuntimeException('Pilot plan has issues');
            return;
        }
        if ($digest !== ($args['approve'] ?? '') || $plan['scope'] !== 'isolated-myisam-pilot'
            || $plan['target'] !== $identity || $plan['schema'] !== $store->schema()
            || $plan['storage'] !== $store->storage() || $plan['issues'] || count($plan['rows']) !== 1) {
            throw new RuntimeException('Only a reviewed, one-parent pilot plan is permitted');
        }
        $row = reset($plan['rows']);
        if ((int)$row['product']['TYPE'] !== CCatalogProduct::TYPE_PRODUCT || $row['offers']
            || array_unique(array_column($row['changes'], 'operation')) !== ['create']) {
            throw new RuntimeException('Pilot supports only a fresh simple parent with new offers');
        }
        if ($mode === 'rollback') {
            recoverMyisamPilot($store, $row);
            writeNewJson($out . '/pilot-recovery-result.json', ['status' => 'restored', 'plan' => $digest]);
            return;
        }
        $stop = $args['pilot-stop-after'] ?? '';
        if (!in_array($stop, ['', 'element', 'product', 'price'], true)) throw new RuntimeException('Invalid pilot checkpoint');
        if (pilotParentState($store, $row) !== $row['product']) throw new RuntimeException('Pilot parent changed before apply');
        writeNewJson($out . '/pilot-intent.json', $plan);
        try {
            $ids = applyMyisamParent($store, $row, static function ($size, $phase, $data) use ($out, $stop): void {
                writeNewJson($out . "/pilot-$size-$phase.json", $data);
                if ($stop === $phase) exit(75);
            });
            $store->clearCache();
            writeNewJson($out . '/pilot-result.json', ['status' => 'verified', 'parent' => $row['element']['ID'], 'offers' => $ids]);
        } catch (Throwable $e) {
            recoverMyisamPilot($store, $row);
            writeNewJson($out . '/pilot-recovery-result.json', ['status' => 'restored after error', 'plan' => $digest]);
            throw $e;
        }
    } finally {
        if ($lock !== null) fclose($lock);
    }
}
