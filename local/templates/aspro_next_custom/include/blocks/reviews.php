<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

if (!\Bitrix\Main\Loader::includeModule('iblock')) return;

/* ── ID инфоблока отзывов Aspro ── */
$reviewsIblockId = 31;

/* ── Параметры ── */
$limit        = (int)($arParams['LIMIT'] ?? 6);
if ($limit <= 0) $limit = 6;

$sectionClass = (string)($arParams['CLASS'] ?? '');
$bgImage      = (string)($arParams['BG_IMAGE'] ?? SITE_TEMPLATE_PATH . '/images/reviews.jpg');

/* ── Кеш ── */
$obCache = new CPHPCache();
$cacheTime = 3600;
$groups = $GLOBALS['USER']->GetUserGroupArray();
sort($groups, SORT_NUMERIC);
$cacheId = implode('_', ['reviews_v3', SITE_ID, LANGUAGE_ID, $reviewsIblockId, $limit, implode('-', $groups)]);
$cachePath = '/formula/reviews/';
$tag = 'iblock_id_' . $reviewsIblockId;
$taggedCache = $GLOBALS['CACHE_MANAGER'];

// Invalidate the parent component too when this block is embedded in a cached page.
$taggedCache->RegisterTag($tag);

$reviews = [];

if ($obCache->InitCache($cacheTime, $cacheId, $cachePath)) {
    $vars    = $obCache->GetVars();
    $reviews = $vars['reviews'];
} elseif ($obCache->StartDataCache()) {
    $taggedCache->StartTagCache($cachePath);
    $taggedCache->RegisterTag($tag);

    $rs = CIBlockElement::GetList(
        ['SORT' => 'ASC', 'ACTIVE_FROM' => 'DESC', 'ID' => 'DESC'],
        [
            'IBLOCK_ID' => $reviewsIblockId,
            'ACTIVE'    => 'Y',
            'ACTIVE_DATE' => 'Y',
            'IBLOCK_LID' => SITE_ID,
            'CHECK_PERMISSIONS' => 'Y',
        ],
        false,
        ['nTopCount' => $limit],
        ['*']
    );

    while ($ob = $rs->GetNextElement()) {
        $fields = $ob->GetFields();
        $props  = $ob->GetProperties();

        $profileLink = '';
        if (!empty($props['USER_PROFILE_LINK']['VALUE'])) {
            $profileLink = trim((string)$props['USER_PROFILE_LINK']['VALUE']);
        }

        $reviews[] = [
            'NAME'         => (string)$fields['NAME'],
            'QUOTE'        => trim((string)$fields['PREVIEW_TEXT']),
            'TEXT'         => trim((string)$fields['DETAIL_TEXT']),
            'PROFILE_LINK' => $profileLink,
        ];
    }

    if (!$reviews) {
        $taggedCache->AbortTagCache();
        $obCache->AbortDataCache();
        return;
    }

    $taggedCache->EndTagCache();
    $obCache->EndDataCache(['reviews' => $reviews]);
}

if (!$reviews) return;
?>

<section class="section-reviews<?=$sectionClass ? ' ' . htmlspecialcharsbx($sectionClass) : ''?>">

    <?if ($bgImage):?>
        <div class="fill im cover"><img src="<?=htmlspecialcharsbx($bgImage)?>" alt=""></div>
    <?endif?>

    <div class="container grid-gap">
        <div class="reviews-box flex center">
            <div class="slider dots">

                <div class="flex space-between heading l">
                    <div>Отзывы о нас</div>
                    <div class="arrows">
                        <button type="button" class="arr flex center prev" aria-label="Предыдущий слайд">
                            <svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
                        </button>
                        <button type="button" class="arr flex center next" aria-label="Следующий слайд">
                            <svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
                        </button>
                    </div>
                </div>

                <div class="items">
                    <?foreach ($reviews as $review):?>
                        <div class="item">

                            <?if ($review['QUOTE'] !== ''):?>
                                <div class="editorial quote beige">
                                    <svg width="18" height="14" viewBox="0 0 18 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M17.487 10.586C17.487 11.6133 17.152 12.4397 16.482 13.065C15.812 13.6457 14.9633 13.936 13.936 13.936C12.73 13.936 11.725 13.534 10.921 12.73C10.1617 11.926 9.782 10.7423 9.782 9.179C9.782 7.705 9.983 6.45434 10.385 5.427C10.8317 4.355 11.3453 3.46167 11.926 2.747C12.5513 1.98767 13.1767 1.38467 13.802 0.938001C14.472 0.491334 15.0527 0.178667 15.544 0L17.219 2.345C16.2363 2.83633 15.4323 3.50633 14.807 4.355C14.2263 5.159 13.936 6.18633 13.936 7.437C14.1147 7.39233 14.3603 7.37 14.673 7.37C15.5663 7.37 16.2587 7.68267 16.75 8.308C17.2413 8.93333 17.487 9.69267 17.487 10.586ZM7.705 10.586C7.705 11.6133 7.37 12.4397 6.7 13.065C6.03 13.6457 5.18133 13.936 4.154 13.936C2.948 13.936 1.943 13.534 1.139 12.73C0.379667 11.926 0 10.7423 0 9.179C0 7.705 0.201 6.45434 0.603 5.427C1.04967 4.355 1.56333 3.46167 2.144 2.747C2.76933 1.98767 3.39467 1.38467 4.02 0.938001C4.69 0.491334 5.27067 0.178667 5.762 0L7.437 2.345C6.45433 2.83633 5.65033 3.50633 5.025 4.355C4.44433 5.159 4.154 6.18633 4.154 7.437C4.33267 7.39233 4.57833 7.37 4.891 7.37C5.78433 7.37 6.47667 7.68267 6.968 8.308C7.45933 8.93333 7.705 9.69267 7.705 10.586Z" fill="#C59D76"/>
                                    </svg>
                                    <p><?=nl2br(htmlspecialcharsbx($review['QUOTE']))?></p>
                                </div>
                            <?endif?>

                            <div class="column-text">

                                <?if ($review['TEXT'] !== ''):?>
                                    <div class="body l">
                                        <p><?=$review['TEXT']?></p>
                                    </div>
                                <?endif?>

                                <?
                                $vkIcon = '<svg class="icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
                                    . '<path fill-rule="evenodd" clip-rule="evenodd" d="M24 12.0002C24 18.6269 18.6269 24 11.9998 24C5.37315 24 0 18.6269 0 12.0002C0 5.37315 5.37315 0 11.9998 0C18.6269 0 24 5.37315 24 12.0002Z" fill="#FB3F1C"/>'
                                    . '<path fill-rule="evenodd" clip-rule="evenodd" d="M13.8642 19.3605H16.4897V4.36816H12.6849C8.85708 4.36816 6.8483 6.3282 6.8483 9.223C6.84656 11.5055 7.96496 12.9068 9.91543 14.2898L6.49493 19.3605H9.33142L13.1379 13.6797L11.8124 12.7993C10.214 11.7218 9.43107 10.8845 9.43107 9.06852C9.43107 7.47185 10.5556 6.39479 12.6945 6.39479H13.8642V19.3605Z" fill="white"/>'
                                    . '</svg>';
                                ?>

                                <?if ($review['PROFILE_LINK'] !== ''):?>
                                    <a href="<?=htmlspecialcharsbx($review['PROFILE_LINK'])?>"
                                       class="body caption flex"
                                       target="_blank"
                                       rel="nofollow noopener">
                                        <?=$vkIcon?>
                                        <p><?=htmlspecialcharsbx($review['NAME'])?></p>
                                    </a>
                                <?else:?>
                                    <span class="body caption flex">
                                        <?=$vkIcon?>
                                        <p><?=htmlspecialcharsbx($review['NAME'])?></p>
                                    </span>
                                <?endif?>
                            </div>
                        </div>
                    <?endforeach?>
                </div>

            </div>
        </div>
    </div>
</section>
