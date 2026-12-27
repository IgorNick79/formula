<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

global $APPLICATION;
CHTTP::SetStatus('404 Not Found');
$APPLICATION->SetTitle('Страница не найдена');
$APPLICATION->SetPageProperty('title', 'Страница не найдена');
$APPLICATION->SetPageProperty('HAS_HERO', 'N');
require_once dirname(__DIR__) . '/collections-data.php';

$notFoundCards = [];
foreach (collectionsMenuSections()['collections'] as $collection) {
    if (trim($collection['CODE']) === '') continue;
    $notFoundCards[$collection['URL']] = $collection;
}
shuffle($notFoundCards);
$notFoundCards = array_slice($notFoundCards, 0, 3);
?>
<link rel="stylesheet" href="<?=SITE_TEMPLATE_PATH?>/include/not-found/style.css?v=<?=filemtime(__DIR__ . '/style.css')?>">
<div class="not-found container">
    <div class="not-found-intro">
        <div class="display not-found-code">404</div>
        <h1 class="display m">Не нашли страницу? Найдём букет.</h1>
        <p class="body m">Попробуйте поискать по названию, поводу или цвету</p>
    </div>
    <form class="not-found-search" role="search" action="<?=SITE_DIR?>catalog/" method="get">
        <div class="not-found-field">
            <label for="not-found-query">
                <svg width="16" height="16" aria-hidden="true"><use href="#icon-search"></use></svg>
            </label>
            <input id="not-found-query" class="body m" type="search" name="q" maxlength="100" required aria-label="Поиск по каталогу" placeholder="Что ищете?">
            <button type="reset" class="not-found-clear" aria-label="Очистить поиск">
                <svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg>
            </button>
        </div>
        <button class="button beige" type="submit">Искать в каталоге</button>
        <a class="not-found-back ui l" href="<?=SITE_DIR?>">
            <svg width="16" height="16" aria-hidden="true"><use href="#icon-arrs"></use></svg>
            <span class="link-slide underline">Вернуться назад</span>
        </a>
    </form>
    <?php if ($notFoundCards): ?>
        <div class="not-found-links">
            <h2 class="heading l">Наши коллекции</h2>
            <a class="ui l link-slide underline" href="<?=SITE_DIR?>catalog/all/">Смотреть все букеты</a>
        </div>
        <div class="not-found-cards">
            <?php foreach ($notFoundCards as $card):
                $caption = trim(strip_tags($card['ANONS']));
                $photo = $card['PICTURE'] ?: $card['BIG_PICTURE'];
                if ($photo === SITE_TEMPLATE_PATH . '/images/no-photo.webp') {
                    $photo = $card['BIG_PICTURE'];
                }
            ?>
                <a class="round-clip cover" href="<?=htmlspecialcharsbx($card['URL'])?>">
                    <?php if ($photo): ?><img src="<?=htmlspecialcharsbx($photo)?>" alt="" loading="lazy"><?php endif ?>
                    <span class="display compact"><?=htmlspecialcharsbx(typographQuotes($card['NAME']))?></span>
                    <?php if ($caption !== ''): ?><span class="body m"><?=htmlspecialcharsbx($caption)?></span><?php endif ?>
                </a>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>
<script>
document.body.classList.remove('has-hero');
document.querySelector('.not-found-search').addEventListener('reset', function () {
    this.elements.q.focus();
});
document.querySelector('.not-found-back').addEventListener('click', function (event) {
    if (history.length > 1 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
        event.preventDefault();
        history.back();
    }
});
</script>
<?php require dirname(__DIR__) . '/blocks/subscribe.php'; ?>
