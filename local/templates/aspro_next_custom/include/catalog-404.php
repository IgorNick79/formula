<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

global $APPLICATION;
CHTTP::SetStatus('404 Not Found');
$APPLICATION->SetTitle('Страница не найдена');
$APPLICATION->SetPageProperty('title', 'Страница не найдена');
$APPLICATION->SetPageProperty('HAS_HERO', 'N');
?>
<section class="section-head">
    <div class="container grid-gap">
        <div class="block flex-column gap-16">
            <div class="subhead label beige">Ошибка 404</div>
            <h1 class="display page">Страница не найдена</h1>
            <div class="ui l"><a class="link-slide underline" href="<?=SITE_DIR?>catalog/all/">Перейти в каталог</a></div>
        </div>
    </div>
</section>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php'; ?>
