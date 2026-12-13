<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$panels = require dirname(__DIR__, 2) . '/navigation/panels.php';
$serviceLinks = $panels['services']['items'];
$cards = [
    'wedding' => ["Свадебное оформление под ключ", 'От букета невесты до оформления банкетного зала'],
    'individual' => ["Подобрать\nиндивидуальный букет", 'Соберём букет под ваш повод, стиль и бюджет'],
    'home' => ["Цветы\nдля дома", 'Композиции под ваш интерьер с доставкой домой'],
    'events' => ["Оформление\nмероприятий", 'Декор под ключ для праздника, презентации или выставки'],
    'business' => ["Цветы\nдля бизнеса", 'Букеты партнёрам, подарки сотрудникам, цветы в офис'],
];
?>
<section class="section-head services-title">
    <div class="container">
        <div class="block display page"><h1>Услуги</h1></div>
    </div>
</section>

<section class="services-cards container" aria-label="Все услуги">
    <?php foreach ($cards as $key => [$title, $description]): ?>
        <?php $url = $serviceLinks[$key][1]; ?>
        <?php if ($url): ?>
            <a class="services-card round-clip cover" href="<?=htmlspecialcharsbx($url)?>">
        <?php else: ?>
            <div class="services-card round-clip cover" aria-disabled="true">
        <?php endif; ?>
            <img src="<?=SITE_TEMPLATE_PATH?>/images/navigation/<?=$key?>.webp" alt=""
                 width="<?=$key === 'wedding' ? 1680 : 836?>" height="<?=$key === 'wedding' ? 772 : 836?>"
                 <?=$key === 'wedding' ? 'fetchpriority="high"' : 'loading="lazy"'?>>
            <div class="services-card-copy">
                <h2 class="display l"><?=nl2br(htmlspecialcharsbx($title), false)?></h2>
                <p class="body m"><?=htmlspecialcharsbx($description)?></p>
            </div>
        <?php if ($url): ?>
            </a>
        <?php else: ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</section>

<section class="services-description container center editorial l">
    <h2>Цветочные услуги в Санкт-Петербурге от Формулы букета</h2>
    <p>Формула букета работает в Санкт-Петербурге уже 20 лет. Мы делаем не только букеты: оформляем свадьбы и события, подбираем цветы для дома и работаем с компаниями.</p>
    <details>
        <summary class="ui l"><span class="link-slide underline services-read-more">Читать далее</span><span class="link-slide underline services-read-less">Свернуть</span></summary>
        <p>На свадьбу возьмём на себя всё, от букета невесты до оформления банкетного зала. Индивидуальный букет соберём под ваш повод, стиль и бюджет. Для дома подберём композицию под интерьер, а для мероприятия продумаем декор под формат и площадку.</p>
        <p>Компаниям предложим букеты партнёрам и клиентам, подарки сотрудникам и цветы в офис. Работаем по договору, а на связи с вами будет персональный менеджер.</p>
    </details>
</section>

<?php
$requestId = 'services-request';
$requestSalonsUrl = SITE_DIR . 'contacts/';
require dirname(__DIR__, 2) . '/form/request-section.php';
?>
