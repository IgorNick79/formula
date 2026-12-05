<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';

run(function () use ($argv): void {
    $args = options($argv, ['root', 'iblock', 'iblock-code', 'mode', 'approve', 'out']);
    $mode = $args['mode'] ?? 'dry-run';
    if (!in_array($mode, ['dry-run', 'apply'], true) || !isset($args['out'])) {
        throw new RuntimeException('Provide --out=PRIVATE_DIR and optionally --mode=dry-run|apply');
    }
    [$root, $db, $iblock, $identity] = catalogContext($args);
    $id = (int)$iblock['ID'];
    $out = privateDirectory($args['out'], $root);
    $lock = $mode === 'apply' ? releaseLock($root) : null;
    try {
        $manager = \Bitrix\Iblock\PropertyIndex\Manager::class;
        $catalog = CCatalog::GetByID($id);
        $offers = CCatalogSKU::GetInfoByProductIBlock($id);
        $plan = ['target' => $identity, 'catalog' => $id, 'offers' => (int)($offers['IBLOCK_ID'] ?? 0),
            'index_state' => $iblock['PROPERTY_INDEX'], 'sku_property' => (int)($offers['SKU_PROPERTY_ID'] ?? 0),
            'action' => 'rebuild-facets'];
        if (!$catalog || !class_exists($manager)) throw new RuntimeException('Facet indexer unavailable');
        $digest = hash('sha256', jsonText($plan));
        echo "Catalog $id; index status {$plan['index_state']}; SHA-256: $digest\n";
        if ($mode === 'dry-run') {
            writeNewJson($out . '/facet-plan.json', $plan);
            return;
        }
        if (($args['approve'] ?? '') !== $digest) throw new RuntimeException('Reindex requires the current reviewed SHA-256');
        $indexer = $manager::createIndexer($id);
        if (!$indexer) throw new RuntimeException('No indexer for the catalog');
        writeNewJson($out . '/facet-start.json', $plan);
        $manager::markAsInvalid($id);
        if (!$indexer->startIndex()) throw new RuntimeException('Could not start facet rebuild');
        $indexed = 0;
        do {
            $step = $indexer->continueIndex(2);
            if (!is_int($step) || $step < 0) throw new RuntimeException('Facet rebuild step failed');
            $indexed += $step;
        } while ($step > 0);
        if (!$indexer->endIndex()) throw new RuntimeException('Could not finish facet rebuild');
        CBitrixComponent::clearComponentCache('bitrix:catalog.smart.filter');
        CIBlock::clearIblockTagCache($id);
        $row = $db->query('SELECT PROPERTY_INDEX FROM b_iblock WHERE ID=' . $id)->fetch();
        if (($row['PROPERTY_INDEX'] ?? '') !== 'Y') throw new RuntimeException('Indexer did not report a valid index');
        writeNewJson($out . '/facet-result.json', ['status' => 'valid', 'catalog' => $id, 'indexed' => $indexed]);
        echo "Facet index valid\n";
    } finally {
        if ($lock !== null) fclose($lock);
    }
});
