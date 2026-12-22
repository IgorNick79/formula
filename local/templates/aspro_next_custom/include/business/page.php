<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$businessImages = SITE_TEMPLATE_PATH . '/include/business/images/';
$advantages = ["Персональный\nменеджер", "Работаем\nпо договору", "Фирменная\nупаковка"];
$services = ["Букеты партнёрам\nи клиентам", "Подарки сотрудникам\nк праздникам", "Цветы в офис\nи на ресепшн",
    "Оформление\nмероприятий", "Новогоднее оформление\nи ёлки", "Подарочные карты\nдля команды"];
$steps = [
    'Заявка' => 'Оставьте заявку на сайте или позвоните, расскажите о поводе, количестве и бюджете',
    'Предложение' => 'Менеджер подберёт варианты и пришлёт коммерческое предложение',
    'Договор' => 'Согласуем состав, сроки и адреса, заключим договор и выставим счёт',
    'Доставка' => 'Привезём в указанное время по Петербургу и передадим закрывающие документы',
];
$clients = [
    'pmef.svg' => 'Петербургский международный экономический форум',
    'baltika.svg' => 'Балтика',
    'transneft.svg' => 'Транснефть',
    'vtb24.svg' => 'ВТБ 24',
    'gazpromneft@2x.png' => 'Газпром нефть',
    'mamaroma@2x.png' => 'Мама Рома',
];
$faq = [
    'Работаете ли вы с юридическими лицами по договору?' => 'Да. Согласуем состав заказа, сроки и адреса, заключим договор и передадим закрывающие документы.',
    'Можно ли оплатить заказ по счёту?' => 'Да. После согласования заказа менеджер выставит счёт.',
    'Есть ли минимальная сумма заказа?' => 'Укажите в заявке количество и бюджет. Менеджер уточнит условия для вашей задачи.',
    'Можете доставить букеты по нескольким адресам в один день?' => 'Пришлите адреса и нужные интервалы. Менеджер проверит возможность доставки по вашему списку.',
    'Можно ли добавить логотип компании на упаковку или открытку?' => 'Пришлите логотип и пожелания при обсуждении заказа. Менеджер уточнит, какой вариант оформления доступен.',
    'Как быстро вы подготовите предложение?' => 'Укажите дату, количество и бюджет. Менеджер подскажет срок подготовки после знакомства с задачей.',
    'Можно ли заказать регулярное обновление цветов в офисе?' => 'Расскажите о вашем офисе и желаемой частоте обновления. Менеджер предложит подходящий формат.',
];
?>
<div class="business-page">
    <section class="section-head container">
        <div class="business-intro center">
            <div class="label beige"><a class="link-slide" href="<?=SITE_DIR?>services/"><span>Услуги</span></a></div>
            <h1 class="display page">Для бизнеса</h1>
            <p class="editorial l">Букеты партнёрам и клиентам, подарки сотрудникам, цветы в офис и оформление корпоративных событий. Работаем по договору, персональный менеджер подготовит предложение под ваш бюджет.</p>
        </div>
    </section>

    <section class="section-advantages">
        <div class="container">
            <div class="items grid per3 mb-column">
                <?php foreach ($advantages as $i => $label): ?>
                    <div class="item round-clip">
                        <div class="im ar cover round-clip"><img src="<?=$businessImages?>business-adv-<?=$i + 1?>.jpg" alt="" width="304" height="304"></div>
                        <div class="display s beige"><?=nl2br(htmlspecialcharsbx($label), false)?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section-step business-services">
        <div class="container">
            <h2 class="heading l">С чем мы поможем</h2>
            <div class="items grid per6 business-track" tabindex="0" aria-label="Услуги для бизнеса">
                <?php foreach ($services as $i => $label): ?>
                    <article class="item">
                        <div class="im gradient ar cover round-clip"><img src="<?=$businessImages?>business-usluga-<?=$i + 1?>.jpg" alt="" width="546" height="546" loading="lazy"></div>
                        <h3 class="heading card"><?=nl2br(htmlspecialcharsbx($label), false)?></h3>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="business-process wrap">
        <div class="grid-gap">
            <h2 class="heading l col-3">Как мы работаем</h2>
            <img class="business-process-photo round-clip" src="<?=$businessImages?>business-shagi.jpg" alt="Цветочные композиции в деловом интерьере" loading="lazy">
            <dl class="col-3">
                <?php foreach ($steps as $title => $description): ?>
                    <div><dt class="heading m beige"><?=htmlspecialcharsbx($title)?></dt><dd class="body m"><?=htmlspecialcharsbx($description)?></dd></div>
                <?php endforeach; ?>
            </dl>
        </div>
    </section>

    <section class="business-clients container">
        <h2 class="heading l">Нам доверяют</h2>
        <ul class="grid per6 business-track" tabindex="0" aria-label="Наши клиенты">
            <?php foreach ($clients as $file => $label): ?>
                <li><img src="<?=$businessImages?>business-logo-<?=$file?>" alt="<?=htmlspecialcharsbx($label)?>" loading="lazy"></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="business-manager container grid-gap">
        <h2 class="heading l col-4">Ваш персональный менеджер</h2>
        <img class="round-clip col-4" src="<?=$businessImages?>business-manager.jpg" alt="Елизавета Чистая" width="1108" height="1108" loading="lazy">
        <div class="business-manager-info col-4">
            <div><div class="heading m">Елизавета Чистая</div><div class="label beige">Администратор, шеф-дизайнер</div></div>
            <address class="ui l">
                <a href="tel:+78123170800">+7 (812) 317-08-00</a>
                <a href="mailto:info@formulabuketa.ru">info@formulabuketa.ru</a>
                <a href="https://t.me/formulabuketa"><img src="<?=$businessImages?>telegram.svg" alt="" width="16" height="16"><span class="link-slide underline">Написать в Telegram</span></a>
                <a href="#business-request"><img src="<?=$businessImages?>mail.svg" alt="" width="16" height="16"><span class="link-slide underline">Отправить заявку</span></a>
            </address>
        </div>
    </section>

    <?php include __DIR__ . '/examples.php'; ?>

    <?php $APPLICATION->IncludeFile(
        SITE_TEMPLATE_PATH . '/include/blocks/reviews.php',
        ['BG_IMAGE' => $businessImages . 'business-reviews-fon.jpg'],
        ['MODE' => 'php', 'NAME' => 'Отзывы']
    ); ?>

    <section class="business-faq container accordeon">
        <h2 class="heading l">Вопросы и ответы</h2>
        <?php $faqIndex = 0; ?>
        <?php foreach ($faq as $question => $answer): ?>
            <?php $answerId = 'business-faq-answer-' . ++$faqIndex; ?>
            <div class="tab-item">
                <button type="button" class="heading s beige" aria-expanded="false" aria-controls="<?=$answerId?>">
                    <span><?=htmlspecialcharsbx($question)?></span>
                    <svg class="icon s open" aria-hidden="true"><use href="#icon-plus"></use></svg>
                    <svg class="icon s close" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M3 8H13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </button>
                <div class="block" id="<?=$answerId?>">
                    <div class="inner">
                        <p class="text editorial m"><?=htmlspecialcharsbx($answer)?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="section-help business-request wrap" id="business-request">
        <div class="container grid-gap">
            <div class="col-3">
                <div class="item first flex-column">
                    <h2 class="heading l beige">Запросить коммерческое предложение</h2>
                    <p class="body s">Расскажите о вашей задаче: повод, количество букетов или подарков, сроки и бюджет. Менеджер свяжется с вами, ответит на вопросы и подготовит коммерческое предложение.</p>
                </div>
                <div class="item flex-column"><div class="heading m">Справочная служба:</div><a class="ui l" href="tel:+78123170800">+7 (812) 317-08-00</a></div>
                <div class="item flex-column"><div class="heading m">E-mail:</div><a class="editorial m" href="mailto:info@formulabuketa.ru">info@formulabuketa.ru</a></div>
                <p class="item editorial m">или будем рады вас видеть в любом из <a class="link-slide underline" href="/contacts/">наших салонов</a></p>
            </div>
            <div class="col-4" data-feedback-inline="/local/ajax/feedback.php?kind=business"></div>
        </div>
    </section>
</div>
