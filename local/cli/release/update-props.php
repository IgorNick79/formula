<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';
require __DIR__ . '/catalog-properties.php';

run(function () use ($argv): void {
    $args = options($argv, ['root', 'iblock', 'iblock-code', 'mode', 'csv', 'map', 'out', 'approve', 'journal',
        'scope', 'client', 'offer-policy', 'post-state', 'approve-post-state', 'pilot-stop-after']);
    $mode = $args['mode'] ?? 'dry-run';
    if (!in_array($mode, ['dry-run', 'apply', 'rollback'], true) || !isset($args['out'])) {
        throw new RuntimeException('Provide --out=PRIVATE_DIR and optionally --mode=dry-run|apply|rollback');
    }
    if ($mode !== 'dry-run' && !preg_match('/^[0-9a-f]{64}$/D', $args['approve'] ?? '')) {
        throw new RuntimeException('Write mode requires --approve=reviewed_sha256');
    }
    [$root, $db, $iblock, $identity] = catalogContext($args);
    $out = privateDirectory($args['out'], $root);
    $scope = $args['scope'] ?? 'properties';
    if ($scope === 'offers-map') {
        if ($mode !== 'dry-run' || !isset($args['client'])) {
            throw new RuntimeException('Offer mapping requires --client and is dry-run only');
        }
        require __DIR__ . '/catalog-offers.php';
        prepareOfferMap(new CatalogOffers($db, $iblock), $identity, readClientCatalog($args['client']), $out);
        return;
    }
    if ($scope === 'offers-pilot') {
        require __DIR__ . '/catalog-offers.php';
        require __DIR__ . '/catalog-offers-pilot.php';
        runMyisamOfferPilot($args, $mode, $root, $db, $iblock, $identity, $out);
        return;
    }
    if ($scope === 'offers-myisam') {
        require __DIR__ . '/catalog-offers.php';
        require __DIR__ . '/catalog-offers-pilot.php';
        require __DIR__ . '/catalog-offers-myisam.php';
        runMyisamOfferBatch($args, $mode, $root, $db, $iblock, $identity, $out);
        return;
    }
    if ($scope === 'offers') {
        require __DIR__ . '/catalog-offers.php';
        runOfferScope($args, $mode, $root, $db, $iblock, $identity, $out);
        return;
    }
    if ($scope === 'characteristics-review') {
        if ($mode !== 'dry-run' || !isset($args['client'], $args['map'])) {
            throw new RuntimeException('Characteristics review requires --client and --map and is dry-run only');
        }
        require __DIR__ . '/catalog-offers.php';
        $store = new CatalogProperties($db, $iblock);
        $report = reviewClientProperties($store, readClientCatalog($args['client']), keyedCsv($args['map'], ['SOURCE_ID', 'XML_ID']));
        writeNewJson($out . '/client-property-review.json', $report);
        echo jsonText($report['totals']);
        return;
    }
    if ($scope !== 'properties') throw new RuntimeException('Unsupported scope');
    $store = new CatalogProperties($db, $iblock);
    $lock = $mode === 'dry-run' ? null : releaseLock($root);

    try {
        if ($mode === 'rollback') {
            $journal = $args['journal'] ?? '';
            if (!is_file($journal) || hash_file('sha256', $journal) !== $args['approve']) {
                throw new RuntimeException('Provide the reviewed apply journal and its SHA-256');
            }
            $plan = json_decode(file_get_contents($journal), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($plan) || ($plan['version'] ?? null) !== 1 || ($plan['policy'] ?? '') !== 'fill-empty'
                || !is_array($plan['rows'] ?? null) || !is_array($plan['issues'] ?? null)) {
                throw new RuntimeException('Invalid journal format');
            }
        } else {
            if (!isset($args['csv'], $args['map'])) throw new RuntimeException('Provide --csv and --map');
            $plan = catalogPlan($store, $identity, $args['csv'], $args['map']);
        }

        $digest = hash('sha256', jsonText($plan));
        echo 'Changed rows: ' . count($plan['rows']) . '; unchanged rows: ' . $plan['unchanged']
            . '; issues: ' . count($plan['issues']) . '; SHA-256: ' . $digest . PHP_EOL;
        if ($mode === 'dry-run') {
            writeNewJson($out . '/property-plan.json', $plan);
            if ($plan['issues']) throw new RuntimeException('Resolve or exclude issues before approval');
            return;
        }
        if ($plan['target'] !== $identity || $plan['schema'] !== $store->schema() || $plan['issues']
            || $digest !== $args['approve']) {
            throw new RuntimeException('Plan, catalog metadata or live data differ from the approved payload');
        }
        $prefix = $mode === 'rollback' ? 'rollback' : 'apply';
        writeNewJson($out . '/' . $prefix . '-journal.json', $plan);
        $count = applyCatalogPlan($store, $plan, $mode === 'rollback');
        writeNewJson($out . '/' . $prefix . '-result.json', ['status' => 'committed', 'rows' => $count, 'plan_sha256' => $digest]);
        echo "Committed rows: $count\n";
    } finally {
        if ($lock !== null) fclose($lock);
    }
});
