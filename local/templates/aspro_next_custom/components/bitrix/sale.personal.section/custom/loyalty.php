<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;
use Logictim\Balls\Helpers;

global $USER;
$userId = $USER->IsAuthorized() ? (int)$USER->GetID() : 0;
if ($userId <= 0) {
    return;
}

$balance = null;
$history = null;
$operations = [];
$filterType = $_GET['bonus_type'] ?? '';
$filterType = in_array($filterType, ['credit', 'debit'], true) ? $filterType : '';
$expanded = ($_GET['bonus_history'] ?? '') === 'all';
$loyaltyUrl = static function (string $type = '', bool $expand = false): string {
    $params = ['section' => 'loyalty'];
    if ($type !== '') {
        $params['bonus_type'] = $type;
    }
    if ($expand) {
        $params['bonus_history'] = 'all';
    }
    return SITE_DIR . 'personal/?' . http_build_query($params);
};

if (Loader::includeModule('logictim.balls')) {
    $balance = (float)Helpers::UserBallance($userId);
    $operationsIblock = Loader::includeModule('iblock') ? (int)Helpers::IblokOperationsId() : 0;
    if ($operationsIblock > 0) {
        $filter = ['IBLOCK_ID' => $operationsIblock, '=PROPERTY_USER' => $userId];
        if ($filterType !== '') {
            $types = Helpers::OperationsType();
            $matchingTypes = [];
            foreach ($types as $code => $id) {
                $isCredit = str_starts_with($code, 'ADD_') || str_starts_with($code, 'BACK_') || $code === 'EXIT_REFUND_BONUS';
                $isDebit = str_starts_with($code, 'MINUS_') || in_array($code, ['DEACIVATE_FROM_DATE', 'EXIT_BONUS'], true);
                if ($filterType === 'credit' ? $isCredit : $isDebit) {
                    $matchingTypes[] = (int)$id;
                }
            }
            $filter['=PROPERTY_OPERATION_TYPE'] = $matchingTypes ?: [0];
        }
        $history = CIBlockElement::GetList(
            ['DATE_CREATE' => 'DESC', 'ID' => 'DESC'],
            $filter,
            false,
            $expanded ? ['nPageSize' => 20, 'bShowAll' => false] : ['nTopCount' => 6],
            ['ID', 'IBLOCK_ID', 'NAME', 'DATE_CREATE']
        );
        while ($operation = $history->Fetch()) {
            $operations[(int)$operation['ID']] = $operation + ['PROPERTIES' => []];
        }
        if ($operations) {
            CIBlockElement::GetPropertyValuesArray($operations, $operationsIblock, [
                'ID' => array_keys($operations),
                '=PROPERTY_USER' => $userId,
            ], ['CODE' => ['OPERATION_SUM', 'BALLANCE_BEFORE', 'BALLANCE_AFTER']], ['GET_RAW_DATA' => 'Y']);
        }
    }
}

$hasMore = !$expanded && count($operations) > 5;
if ($hasMore) {
    $operations = array_slice($operations, 0, 5, true);
}
$formatPoints = static fn(float $value): string => rtrim(rtrim(number_format($value, 2, ',', ' '), '0'), ',');
?>
<div class="personal-loyalty">
    <?php if ($balance !== null): ?>
        <div class="personal-loyalty-balance">
            <p class="display page"><?= htmlspecialcharsbx($formatPoints($balance)) ?></p>
            <p class="heading l">Баллов на счёте</p>
        </div>
    <?php else: ?>
        <h2 class="heading l">Баланс баллов недоступен</h2>
    <?php endif; ?>

    <section class="personal-loyalty-history" aria-labelledby="loyalty-history" data-loyalty-history>
        <h2 class="heading l" id="loyalty-history">История начислений и списаний</h2>
        <div id="loyalty-history-operations">
        <?php if ($history): ?>
            <ul class="tags personal-loyalty-filters" aria-label="Виды операций">
                <?php foreach (['' => 'Все', 'credit' => 'Начисления', 'debit' => 'Списания'] as $type => $caption): ?>
                    <li<?= $type === $filterType ? ' class="active"' : '' ?>>
                        <a href="<?= htmlspecialcharsbx($loyaltyUrl($type, $expanded) . '#loyalty-history') ?>"<?= $type === $filterType ? ' aria-current="true"' : '' ?>><?= $caption ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($operations): ?>
                <table class="personal-loyalty-table">
                    <thead class="label beige">
                        <tr><th scope="col">Дата</th><th scope="col">Действие</th><th scope="col">Баллы</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($operations as $operation):
                            $properties = $operation['PROPERTIES'] ?? [];
                            $before = $properties['BALLANCE_BEFORE']['VALUE'] ?? null;
                            $after = $properties['BALLANCE_AFTER']['VALUE'] ?? null;
                            $amount = $properties['OPERATION_SUM']['VALUE'] ?? null;
                            $sign = is_numeric($before) && is_numeric($after) ? ((float)$after <=> (float)$before) : 0;
                            $timestamp = MakeTimeStamp($operation['DATE_CREATE']);
                            ?>
                            <tr>
                                <td class="body s personal-loyalty-date">
                                    <span><?= htmlspecialcharsbx(FormatDate('j F', $timestamp)) ?></span>
                                    <span><?= htmlspecialcharsbx(FormatDate('Y', $timestamp)) ?></span>
                                </td>
                                <td class="body s"><?= htmlspecialcharsbx($operation['NAME']) ?></td>
                                <td class="body s personal-loyalty-points">
                                    <?= is_numeric($amount) ? htmlspecialcharsbx(($sign > 0 ? '+ ' : ($sign < 0 ? '− ' : '')) . $formatPoints($sign === 0 ? (float)$amount : abs((float)$amount))) : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($expanded && $history->NavPageCount > 1):
                    $page = (int)$history->NavPageNomer;
                    $pageUrl = static fn(int $number): string => $loyaltyUrl($filterType, true) . '&PAGEN_' . (int)$history->NavNum . '=' . $number . '#loyalty-history';
                    ?>
                    <nav class="personal-loyalty-pages" aria-label="Страницы истории">
                        <?php if ($page > 1): ?><a class="link-slide underline" href="<?= htmlspecialcharsbx($pageUrl($page - 1)) ?>">Назад</a><?php endif; ?>
                        <span><?= $page ?> из <?= (int)$history->NavPageCount ?></span>
                        <?php if ($page < $history->NavPageCount): ?><a class="link-slide underline" href="<?= htmlspecialcharsbx($pageUrl($page + 1)) ?>">Вперёд</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <p class="body m"><?= $filterType === '' ? 'История операций пока пуста.' : 'Операций этого типа пока нет.' ?></p>
            <?php endif; ?>
        <?php else: ?>
            <p class="body m">История операций сейчас недоступна.</p>
        <?php endif; ?>
        </div>
        <div class="personal-loyalty-actions">
            <?php if ($hasMore || $expanded): ?>
                <a class="personal-loyalty-expand ui l" href="<?= htmlspecialcharsbx($loyaltyUrl($filterType, !$expanded) . '#loyalty-history') ?>"
                   data-loyalty-history-toggle aria-controls="loyalty-history-operations" aria-expanded="<?= $expanded ? 'true' : 'false' ?>">
                    <span class="link-slide underline dashed"><?= $expanded ? 'Свернуть историю' : 'Развернуть всю историю' ?></span>
                    <img src="<?= $templateFolder ?>/images/history-down.svg" alt="" aria-hidden="true">
                </a>
            <?php endif; ?>
            <a class="link-slide underline ui l personal-loyalty-terms" href="<?= SITE_DIR ?>help/loyality/">Подробные условия программы лояльности</a>
        </div>
    </section>
</div>
<script src="<?= $templateFolder ?>/account.js" defer></script>
