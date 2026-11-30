<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

if (($arResult['NavPageCount'] ?? 0) <= 1) return;

$navNum      = (int)$arResult['NavNum'];
$pageCount   = (int)$arResult['NavPageCount'];
$pageNomer   = (int)$arResult['NavPageNomer'];
$pageSize    = (int)$arResult['NavPageSize'];
$recordCount = (int)$arResult['NavRecordCount'];

$shownCount = min($pageNomer * $pageSize, $recordCount);
$hasPrev    = $pageNomer > 1;
$hasNext    = $pageNomer < $pageCount;

/* ── Чистим NavQueryString от технических параметров ── */
$query = (string)($arResult['NavQueryString'] ?? '');
if ($query !== '') {
    parse_str($query, $params);
    /* убираем только технические — фильтры/сортировки остаются */
    unset(
        $params['ajax_get'],
        $params['_'],
        $params['bxajaxid']
    );
    $query = $params ? http_build_query($params) . '&' : '';
}

$urlTpl = $arResult['sUrlPath'] . '?' . $query . ($query !== '' ? '&' : '') . 'PAGEN_' . $navNum . '=#PAGE#';

$makeUrl = static fn(int $p): string => str_replace('#PAGE#', $p, $urlTpl);

/* Диапазон страниц с многоточием */
$visible = 5;
$start   = max(1, $pageNomer - 2);
$end     = min($pageCount, $start + $visible - 1);
$start   = max(1, $end - $visible + 1);
?>

<div class="pagination">
    <div class="pageline flex space-between">

        <a href="<?=$hasPrev ? htmlspecialcharsbx($makeUrl($pageNomer - 1)) : '#'?>"
           class="page-prev flex ui l<?=!$hasPrev ? ' is-disabled' : ''?>">
            <svg class="icon s" viewBox="0 0 16 16" fill="none">
                <path d="M10 13L5 8L10 3" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Назад</span>
        </a>

        <?if ($hasNext):?>
            <button type="button"
                    class="pagemore heading s"
                    data-pagenav-more
                    data-next-url="<?=htmlspecialcharsbx($makeUrl($pageNomer + 1))?>"
                    data-page-size="<?=$pageSize?>"
                    data-record-count="<?=$recordCount?>"
                    data-current-page="<?=$pageNomer?>">
                Показать еще <?=$shownCount?> из <?=$recordCount?>
            </button>
        <?else:?>
            <span class="pagemore heading s is-disabled flex center">
                Показано <?=$recordCount?> из <?=$recordCount?>
            </span>
        <?endif?>

        <a href="<?=$hasNext ? htmlspecialcharsbx($makeUrl($pageNomer + 1)) : '#'?>"
           class="page-next flex ui l<?=!$hasNext ? ' is-disabled' : ''?>">
            <span>Вперед</span>
            <svg class="icon s" viewBox="0 0 16 16" fill="none">
                <path d="M10 13L5 8L10 3" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    </div>

    <ul class="ui l">
        <?if ($start > 1):?>
            <li><a href="<?=htmlspecialcharsbx($makeUrl(1))?>">1</a></li>
            <?if ($start > 2):?><li><span class="dots">...</span></li><?endif?>
        <?endif?>

        <?for ($p = $start; $p <= $end; $p++):?>
            <?if ($p === $pageNomer):?>
                <li class="active"><span><?=$p?></span></li>
            <?else:?>
                <li><a href="<?=htmlspecialcharsbx($makeUrl($p))?>"><?=$p?></a></li>
            <?endif?>
        <?endfor?>

        <?if ($end < $pageCount):?>
            <?if ($end < $pageCount - 1):?><li><span class="dots">...</span></li><?endif?>
            <li><a href="<?=htmlspecialcharsbx($makeUrl($pageCount))?>"><?=$pageCount?></a></li>
        <?endif?>
    </ul>
</div>