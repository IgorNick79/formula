<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$aboutImages = SITE_TEMPLATE_PATH . '/include/about/images/';
$stats = [
    ['Радуем вас', '20 лет', 'Работаем в Петербурге с 2006 года'],
    ['Открыто', '2 салона', 'Литейный, 26 и Нахимова, 5'],
    ['Награды', '2× чемпион', 'Петербурга по флористике, бронза чемпионата России 2024'],
    ['Доставка', 'до 23:00', 'По Петербургу от 60 минут, с фото букета перед отправкой'],
];
$benefits = [
    ['flowers.webp', 'Свежие цветы <br>каждый день', 'Сами принимаем поставки и следим за каждой партией цветов'],
    ['creative.webp', 'Авторский <br>подход', 'Флорист подбирает состав, форму и настроение под ваш повод'],
    ['team-care.webp', 'Забота в каждом <br>заказе', 'Вложим в букет памятку по уходу и средство для воды, чтобы цветы радовали вас как можно дольше'],
    ['history.webp', 'Победители <br>в команде', 'Наши флористы берут награды на чемпионатах Петербурга и России'],
];
$history = [
    ['2026', 'Свадьбы и Luxury Collection', 'Собираем свадебные образы целиком, оформляем рестораны и запускаем Luxury Collection.', 'history-2026.webp'],
    ['2025', 'Платье «Сирин»', 'Ясмина становится шеф-флористом и создаёт цветочное платье «Сирин».', 'history-2025.webp'],
    ['2024', 'Чемпионы Петербурга и бронза России', 'Второй титул чемпиона Петербурга подряд и бронза чемпионата России.', 'history-2024.webp'],
    ['2023', 'Первая победа на чемпионате', 'Ясмина Халитова побеждает на чемпионате Петербурга по профессиональной флористике.', 'history-2023.webp'],
    ['2006–2022', 'Растём вместе с городом', 'Свадьбы, мероприятия, новогодние ёлки и декор под ключ. «Зефирный букет» становится нашей визитной карточкой.', 'history-growth.webp'],
    ['2006', 'Первый салон', 'Открываем первый салон цветов на Литейном проспекте.', 'history-first.webp'],
];
$awards = [
    ['2023', 'Чемпионат Санкт-Петербурга', 'по профессиональной флористике', '1 место, Ясмина Халитова'],
    ['2024', 'Чемпионат Санкт-Петербурга', 'по профессиональной флористике', '1 место, второй год подряд'],
    ['2024', 'Чемпионат России по флористике,', 'Москва', '3 место, бронза'],
];
$salons = [
    ['Литейный проспект, 26', 'м. Чернышевская', 'salon-liteyny.png', 'contact1'],
    ['Улица Нахимова, 5', 'м. Приморская', 'salon-nakhimova.png', 'contact2'],
];
$staff = [];
if (\Bitrix\Main\Loader::includeModule('iblock')) {
    $staff = CNextCache::CIblockElement_GetList([
        'SORT' => 'ASC', 'ID' => 'ASC', 'CACHE' => ['TAG' => CNextCache::GetIBlockCacheTag(9)],
    ], ['IBLOCK_ID' => 9, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', 'CHECK_PERMISSIONS' => 'Y'],
        false, ['nTopCount' => 12], ['ID', 'NAME', 'PREVIEW_PICTURE', 'PREVIEW_TEXT', 'PROPERTY_POST']);
}
?>
<div class="company-about">
    <header class="about-wrap about-title" id="about-us">
        <h1 class="display page">О нас</h1>
    </header>
    <nav class="section-anchor about-nav" aria-label="О компании">
        <div class="container about-wrap">
            <div class="block flex">
                <ul class="flex flex-grow ui l">
                    <li><a href="#about-us" aria-current="location">О нас</a></li>
                    <li><a href="#about-history">История</a></li>
                    <li><a href="#about-florists">Наши флористы</a></li>
                    <li><a href="#about-salons">Салоны</a></li>
                    <li><a href="<?= SITE_DIR ?>company/vacancy/">Вакансии</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="about-wrap about-hero">
        <p class="editorial statement beige about-statement">«Формула букета» — цветочный бутик в центре Петербурга. Уже 20 лет мы собираем букеты для тех, кто ценит детали, и&nbsp;переводим чувства на&nbsp;язык цветов.</p>
        <div class="about-hero-grid">
            <?php foreach ([
                ['hero-salon.png', 'Салон на Литейном проспекте, 26'],
                ['hero-bouquet.png', 'Авторская работа шеф-флориста Ясмины Халитовой'],
                ['hero-team.png', 'Команда «Формулы букета»'],
            ] as [$file, $caption]): ?>
                <figure><img src="<?= $aboutImages . $file ?>" alt="" loading="lazy"><figcaption class="body xs"><?= $caption ?></figcaption></figure>
            <?php endforeach; ?>
        </div>
        <p class="body l about-hero-note">Мы начинали как салон цветов на Литейном проспекте и выросли в бутик со своим почерком. Любим классику, и «Зефирный букет» остаётся нашей визитной карточкой, — но так же любим выходить за рамки: ягоды, фрукты, необычная зелень и сезонные цвета.</p>
    </div>

    <section class="about-wrap about-grid-four about-stats" aria-label="Формула букета в цифрах">
        <?php foreach ($stats as [$label, $value, $caption]): ?>
            <div><p class="label strong"><?= $label ?></p><p class="data metric-m"><?= $value ?></p><p class="body m"><?= $caption ?></p></div>
        <?php endforeach; ?>
    </section>

    <section class="about-wrap about-grid-four about-approach" aria-label="Наш подход">
        <?php foreach ($benefits as [$file, $title, $caption]): ?>
            <article>
                <div class="im ar cover round-clip"><img src="<?= $aboutImages . $file ?>" alt="" width="304" height="304" loading="lazy"></div>
                <div><h2 class="display s beige"><?= $title ?></h2><p class="label"><?= $caption ?></p></div></article>
        <?php endforeach; ?>
    </section>

    <section class="about-history" id="about-history">
        <div class="about-wrap">
            <h2 class="heading l">История</h2>
            <div class="about-section-heading">
                <div class="text"><p class="display m">20 лет в профессии</p><p class="editorial l">С 2006 года мы собираем букеты и оформляем праздники. Вот как менялась «Формула букета»: от одного небольшого салона до двух бутиков и большой команды.</p></div>
                <div class="arrows flex">
                    <button class="arr flex center prev" type="button" data-about-step="-1" aria-controls="about-timeline" aria-label="Назад" disabled><svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg></button>
                    <button class="arr flex center next" type="button" data-about-step="1" aria-controls="about-timeline" aria-label="Вперёд"><svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg></button>
                </div>
            </div>
        </div>
        <ol class="about-track about-timeline" id="about-timeline" tabindex="0" aria-label="История по годам">
            <?php foreach ($history as [$year, $title, $caption, $file]): ?>
                <li><div class="display s beige about-year"><?= $year ?></div>
                    <article><img src="<?= $aboutImages . $file ?>" alt="" loading="lazy">
                        <div><h3 class="heading l"><?= $title ?></h3><p class="body s"><?= $caption ?></p></div>
                    </article>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section class="about-wrap">
        <h2 class="heading l">Награды</h2>
        <div class="about-awards">
            <?php foreach ($awards as [$year, $title, $subtitle, $result]): ?>
                <article><p class="display s beige"><img src="<?= $aboutImages ?>laurel-left.svg" alt=""><?= $year ?><img src="<?= $aboutImages ?>laurel-right.svg" alt=""></p>
                    <p class="body m"><?= $title ?><br><?= $subtitle ?></p><p class="body m beige"><?= $result ?></p></article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="about-wrap" id="about-florists">
        <h2 class="heading l">Команда, главная составляющая нашей формулы</h2>
        <div class="about-florist">
            <img src="<?= $aboutImages ?>yasmina.png" alt="Ясмина Халитова" loading="lazy">
            <div><p class="label beige strong">Шеф-флорист</p><h3 class="display m">Ясмина Халитова</h3>
                <p class="editorial l">Дважды чемпион Санкт-Петербурга по профессиональной флористике и бронзовый призёр чемпионата России 2024. В 2025 году создала цветочное платье «Сирин» на конкурсе флористов-мастеров.</p>
                <a class="link-slide underline ui l" href="<?= SITE_DIR ?>blog/komanda/nash-florist-yasmina-vnov-vdokhnovlyaet/">Читать историю Ясмины</a></div>
        </div>
        <?php if ($staff): ?>
            <div class="about-grid-four about-staff">
                <?php foreach ($staff as $member):
                    if (str_contains(mb_strtolower($member['NAME']), 'ясмина') || !$member['PREVIEW_PICTURE']) continue;
                    $staffPhoto = CFile::GetPath($member['PREVIEW_PICTURE']);
                    if (!$staffPhoto) continue;
                    ?>
                    <article><img src="<?= htmlspecialcharsbx($staffPhoto) ?>" alt="" loading="lazy">
                        <?php if (!empty($member['PROPERTY_POST_VALUE'])): ?><p class="label beige"><?= htmlspecialcharsbx($member['PROPERTY_POST_VALUE']) ?></p><?php endif; ?>
                        <h3 class="heading l"><?= htmlspecialcharsbx($member['NAME']) ?></h3>
                        <p class="body s"><?= htmlspecialcharsbx(strip_tags((string)$member['PREVIEW_TEXT'])) ?></p></article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="about-wrap">
        <h2 class="heading l">Хотите в нашу команду?</h2>
        <div class="about-careers">
            <div class="display m about-career-formula">
                <span>Ваш опыт</span><img src="<?= $aboutImages ?>career-experience.png" alt="" loading="lazy">
                <span>×</span><span>любовь к цветам</span><img src="<?= $aboutImages ?>career-bouquet.png" alt="" loading="lazy">
                <span>=</span><span>команда «Формулы букета»</span>
            </div>
            <div class="about-career-bottom"><p class="body xs">Два салона в центре Петербурга, дружная команда и цветы каждый день.<br>Условия и требования смотрите в описании нужной вакансии.</p>
                <a class="button l beige" href="<?= SITE_DIR ?>company/vacancy/">Смотреть все вакансии</a></div>
        </div>
    </section>

    <?php $APPLICATION->IncludeFile(
        SITE_TEMPLATE_PATH . '/include/blocks/services.php',
        ['INDIVIDUAL_URL' => '#about-request'],
        ['MODE' => 'php', 'NAME' => 'Услуги']
    ); ?>

    <div class="about-places">
        <section class="about-wrap about-salons" id="about-salons">
            <div class="about-section-heading"><div><h2 class="heading l">Наши салоны</h2><p class="body l">В салонах можно увидеть цветы вживую, собрать букет<br> вместе с флористом и выбрать подарок.</p></div>
                <a class="link-slide underline ui m" href="<?= SITE_DIR ?>contacts/">все салоны</a></div>
            <div class="about-salon-grid">
                <?php foreach ($salons as [$name, $metro, $file, $anchor]): ?>
                    <article><a href="<?= SITE_DIR ?>contacts/#<?= $anchor ?>"><img src="<?= $aboutImages . $file ?>" alt="" loading="lazy"><h3 class="heading l"><?= $name ?></h3></a>
                        <p class="body xs"><?= $metro ?><br>Ежедневно 8:30–22:00</p><a class="ui l" href="tel:+78123170800">+7 (812) 317-08-00</a></article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php $APPLICATION->IncludeFile(
            SITE_TEMPLATE_PATH . '/include/blocks/reviews.php',
            ['CLASS' => 'indent-null'],
            ['MODE' => 'php', 'NAME' => 'Отзывы']
        ); ?>
    </div>

    <section class="about-request" id="about-request">
        <div class="about-wrap grid-gap about-request-grid">
            <div class="col-3"><h2 class="heading l beige">Отправить заявку</h2>
                <p class="body s">Расскажите, что вы задумали: букет, оформление события или подарок, даже если пока это только настроение. Мы перезвоним, ответим на вопросы и вместе продумаем все детали.</p>
                <h3 class="heading m">Справочная служба:</h3><a class="ui l" href="tel:+78123170800">+7 (812) 317-08-00</a>
                <h3 class="heading m">E-mail:</h3><a class="editorial m" href="mailto:info@formulabuketa.ru">info@formulabuketa.ru</a>
                <p class="editorial m">или будем рады вас видеть в любом из <a class="link-slide underline editorial m" href="#about-salons">наших салонов</a></p>
            </div>
            <div data-feedback-inline="/local/ajax/feedback.php?kind=about" class="about-request-form"></div>
        </div>
    </section>
</div>
