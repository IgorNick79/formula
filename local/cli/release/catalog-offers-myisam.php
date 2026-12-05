<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

function runMyisamOfferBatch(array $args, string $mode, string $root, $db, array $iblock, string $identity, string $out): void
{
    $store = new CatalogOffers($db, $iblock);
    $storage = $store->storage();
    $lock = $mode === 'dry-run' ? null : releaseLock($root);
    try {
        if ($mode === 'rollback') {
            $journal = $args['journal'] ?? '';
            if (!is_file($journal) || hash_file('sha256', $journal) !== ($args['approve'] ?? '')) {
                throw new RuntimeException('Provide the original MyISAM intent journal and its SHA-256');
            }
            $plan = json_decode(file_get_contents($journal), true, 512, JSON_THROW_ON_ERROR);
        } else {
            if (!isset($args['client'], $args['map'])) throw new RuntimeException('Provide client input and mapping');
            $plan = offerPlan($store, $identity, readClientCatalog($args['client']),
                keyedCsv($args['map'], ['SOURCE_ID', 'XML_ID']), 'create-only');
            $plan['scope'] = 'offers-myisam';
            $plan['storage'] = $storage;
            foreach ($plan['rows'] as $sourceId => $row) {
                if ((int)$row['product']['TYPE'] !== CCatalogProduct::TYPE_PRODUCT || $row['offers']
                    || array_unique(array_column($row['changes'], 'operation')) !== ['create']) {
                    $plan['issues'][] = [$sourceId, 'MyISAM batch only converts simple products without existing offers'];
                }
            }
        }

        $digest = hash('sha256', jsonText($plan));
        $count = array_sum(array_map(static function (array $row): int { return count($row['changes']); }, $plan['rows']));
        echo 'Parents: ' . count($plan['rows']) . "; create: $count; issues: " . count($plan['issues'])
            . "; SHA-256: $digest" . PHP_EOL;
        if ($mode === 'dry-run') writeNewJson($out . '/myisam-plan.json', $plan);
        if (!in_array('MyISAM', $storage, true) || array_diff($storage, ['MyISAM', 'InnoDB'])
            || $plan['scope'] !== 'offers-myisam' || $plan['target'] !== $identity
            || $plan['schema'] !== $store->schema() || $plan['storage'] !== $storage || $plan['issues']) {
            throw new RuntimeException('MyISAM plan, target or storage has unresolved issues');
        }
        if ($mode === 'dry-run') return;
        if ($digest !== ($args['approve'] ?? '')) throw new RuntimeException('Approve the current MyISAM plan SHA-256');

        if ($mode === 'rollback') {
            $restored = [];
            $startedRows = [];
            foreach (array_reverse($plan['rows'], true) as $sourceId => $row) {
                $marker = dirname($journal) . "/parent-$sourceId-start.json";
                if (!is_file($marker)) continue;
                $started = json_decode(file_get_contents($marker), true, 512, JSON_THROW_ON_ERROR);
                if ($started !== ['plan' => $digest, 'parent' => (int)$row['element']['ID']]) {
                    throw new RuntimeException("Invalid checkpoint for source $sourceId");
                }
                preflightMyisamRecovery($store, $row);
                $startedRows[$sourceId] = $row;
            }
            foreach ($startedRows as $sourceId => $row) {
                recoverMyisamPilot($store, $row);
                writeNewJson($out . "/parent-$sourceId-restored.json", ['parent' => (int)$row['element']['ID']]);
                $restored[] = $sourceId;
            }
            writeNewJson($out . '/myisam-rollback-result.json', ['status' => 'restored', 'sources' => $restored]);
            return;
        }
        writeNewJson($out . '/myisam-intent.json', $plan);
        $completed = [];
        foreach ($plan['rows'] as $sourceId => $row) {
            $base = $out . "/parent-$sourceId";
            $parentId = (int)$row['element']['ID'];
            writeNewJson($base . '-start.json', ['plan' => $digest, 'parent' => $parentId]);
            try {
                $ids = applyMyisamParent($store, $row, static function ($size, $phase, $data) use ($base): void {
                    writeNewJson("$base-$size-$phase.json", $data);
                });
                $store->clearCache();
                writeNewJson($base . '-done.json', ['parent' => $parentId, 'offers' => $ids]);
                $completed[] = $sourceId;
            } catch (Throwable $failure) {
                $recovery = 'restored';
                try {
                    recoverMyisamPilot($store, $row);
                } catch (Throwable $error) {
                    $recovery = 'needs review: ' . $error->getMessage();
                }
                writeNewJson($out . '/myisam-result.json', [
                    'status' => 'failed', 'completed' => $completed, 'failed' => $sourceId,
                    'error' => $failure->getMessage(), 'current_parent' => $recovery,
                ]);
                throw new RuntimeException("Stopped on source $sourceId. See myisam-result.json", 0, $failure);
            }
        }
        writeNewJson($out . '/myisam-result.json', [
            'status' => 'verified', 'plan' => $digest, 'completed' => $completed, 'offers' => $count,
        ]);
    } finally {
        if ($lock !== null) fclose($lock);
    }
}
