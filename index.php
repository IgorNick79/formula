<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");
$APPLICATION->SetPageProperty("HAS_HERO", "Y");

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetPageProperty("description", "Формула Букета - красивые букеты цветов по демократичным ценам с доставкой по Санкт-Петербургу. Свежие цветы на дом, оформление свадеб и многое другое!");
$APPLICATION->SetPageProperty("title", "Формула букета - доставка букетов по Санкт-Петербургу");
$APPLICATION->SetPageProperty("viewed_show", "Y");
$APPLICATION->SetTitle("Формула букета - доставка букетов по Санкт-Петербургу");
?>

<?require($_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/slider-data.php');?>

	<section class="section-hero">
		<div class="wrap flex-column">
			<?php require $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/home/hero.php'; ?>

			<?$APPLICATION->IncludeFile(
			    SITE_TEMPLATE_PATH . '/include/blocks/finder.php',
			    [],
			    ['MODE' => 'php', 'NAME' => 'Найти букет']
			);?>

		</div>
	</section>

	<?$data = getShowcaseItems(163, 12);?>
	<?if ($data['ITEMS']):?>
	    <?$APPLICATION->IncludeFile(
	        SITE_TEMPLATE_PATH . '/include/blocks/index-slider.php',
	        [
	            'ITEMS'     => $data['ITEMS'],
	            'TITLE'     => 'Витрина',
	            'LINK'      => '/catalog/all/filter/hit-is-showcase/apply/',
	            'LINK_TEXT' => 'все букеты на витрине',
	            'CLASS' 	=> 'mb-grid'
	        ],
	        ['MODE' => 'php', 'NAME' => 'Витрина']
	    );?>
	<?endif?>

<?
$arIndexBlocks = collections()['INDEX_BLOCKS'];
?>
<?if ($arIndexBlocks[1]):?>
    <?$APPLICATION->IncludeFile(
        SITE_TEMPLATE_PATH . '/include/blocks/collections-list.php',
        [
            'ITEMS' => $arIndexBlocks[1],
            'BLOCK' => 1,
        ],
        ['MODE' => 'php', 'NAME' => 'Коллекции блок 1']
    );?>
<?endif;?>

	<?$data = getShowcaseItems(67, 12);?>
	<?if ($data['ITEMS']):?>
	    <?$APPLICATION->IncludeFile(
	        SITE_TEMPLATE_PATH . '/include/blocks/index-slider.php',
	        [
	            'ITEMS'     => $data['ITEMS'],
	            'TITLE'     => 'Новинки',
	            'LINK'      => '/catalog/all/filter/hit-is-new/apply/',
	            'LINK_TEXT' => 'все новинки',
	            'CLASS' 	=> 'mb-slider'
	        ],
	        ['MODE' => 'php', 'NAME' => 'Новинки']
	    );?>
	<?endif?>

<?if ($arIndexBlocks[2]):?>
    <?$APPLICATION->IncludeFile(
        SITE_TEMPLATE_PATH . '/include/blocks/collections-list.php',
        [
            'ITEMS' => $arIndexBlocks[2],
            'BLOCK' => 2,
        ],
        ['MODE' => 'php', 'NAME' => 'Коллекции блок 2']
    );?>
<?endif;?>

	<?$data = getShowcaseItems(65, 12);?>
	<?if ($data['ITEMS']):?>
	    <?$APPLICATION->IncludeFile(
	        SITE_TEMPLATE_PATH . '/include/blocks/index-slider.php',
	        [
	            'ITEMS'     => $data['ITEMS'],
	            'TITLE'     => 'Популярные букеты',
	            'LINK'      => '/catalog/all/filter/hit-is-hit/apply/',
	            'LINK_TEXT' => 'все популярные <span class="desktop-only">букеты</span>',
	            'CLASS' 	=> 'mb-slider'
	        ],
	        ['MODE' => 'php', 'NAME' => 'Популярные букеты']
	    );?>
	<?endif?>

	<?if ($arIndexBlocks[3]):?>
	    <?$APPLICATION->IncludeFile(
	        SITE_TEMPLATE_PATH . '/include/blocks/collections-list.php',
	        [
	            'ITEMS' => $arIndexBlocks[3],
	            'BLOCK' => 3,
	        ],
	        ['MODE' => 'php', 'NAME' => 'Коллекции блок 3']
	    );?>
	<?endif;?>

	<?$APPLICATION->IncludeFile(
        SITE_TEMPLATE_PATH . '/include/blocks/advantages.php',
        [],
        ['MODE' => 'php', 'NAME' => 'Преимущества']
    );?>

	<?$APPLICATION->IncludeFile(
        SITE_TEMPLATE_PATH . '/include/blocks/services.php',
        [],
        ['MODE' => 'php', 'NAME' => 'Услуги']
    );?>

	<?$APPLICATION->IncludeFile(
        SITE_TEMPLATE_PATH . '/include/blocks/about.php',
        [],
        ['MODE' => 'php', 'NAME' => 'О компании']
    );?>

    <?$APPLICATION->IncludeFile(
        SITE_TEMPLATE_PATH . '/include/blocks/blog-main.php',
        [],
        ['MODE' => 'php', 'NAME' => 'Блог - главная']
    );?>

	<?$APPLICATION->IncludeFile(
	    SITE_TEMPLATE_PATH . '/include/blocks/reviews.php',
	    [
			'CLASS' => 'indent-null'
	    ],
	    ['MODE' => 'php', 'NAME' => 'Отзывы']
	);?>

	<?$APPLICATION->IncludeFile(
	    SITE_TEMPLATE_PATH . '/include/blocks/subscribe.php',
	    [],
	    ['MODE' => 'php', 'NAME' => 'Подписка']
	);?>


<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>
