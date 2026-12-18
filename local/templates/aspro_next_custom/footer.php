<?IncludeTemplateLangFile(__FILE__);?>
<?php
if (!empty($aboutBodyBufferLevel) && ob_get_level() === $aboutBodyBufferLevel) {
    ob_end_clean();
    require __DIR__ . '/include/about/template.php';
}
if (!empty($legalBodyBufferLevel) && ob_get_level() === $legalBodyBufferLevel) {
    $legalBody = ob_get_clean();
    require __DIR__ . '/include/blocks/text-page.php';
}
?>

</main>

<?if (!isset($_GET['sort_ajax']) || $_GET['sort_ajax'] !== 'Y'):?>
    <?CNext::checkRestartBuffer();?>
<?endif;?>
<div class="floating-actions" hidden>
    <a href="https://wa.me/79219089400" target="_blank" rel="noopener" aria-label="Написать в WhatsApp">
        <img class="floating-whatsapp" src="<?=SITE_TEMPLATE_PATH?>/images/svg/social/Whatsapp.svg" width="24" height="24" alt="">
    </a>
    <a href="https://t.me/Formulabuketa26" target="_blank" rel="noopener" aria-label="Написать в Telegram">
        <img src="<?=SITE_TEMPLATE_PATH?>/images/floating-telegram.svg" width="32" height="32" alt="">
    </a>
    <button type="button" aria-label="Наверх">
        <img src="<?=SITE_TEMPLATE_PATH?>/images/floating-up.svg" width="24" height="24" alt="">
    </button>
</div>

<?php $renderFooterGiftLinks = static function (): void { ?>
	<li><a href="<?=SITE_DIR?>gift-card/">Подарочная карта</a></li>
	<li><a href="/catalog/vozdushnye_shary/">Воздушные шары</a></li>
	<li><a href="/catalog/vazy/">Вазы</a></li>
<?php }; ?>
<footer class="footer<?= $isCheckoutPage ? ' checkout-footer' : '' ?>">
    <div class="container">
    	<div class="columns space-between">
			<div class="col-left">
				<div class="flex-grow">
					<div class="logo cover"><a href="/"><img src="<?=SITE_TEMPLATE_PATH?>/images/logo_foot.svg" alt=""></a></div>
				</div>

				<div class="footer-help mobile-only">
					<div class="column">
						<div class="heading s">Нужна помощь?</div>
						<p class="body s">Свяжитесь с нами и дайте нам знать, <br>чем мы можем вам помочь</p>
					</div>
					<div class="column">
						<div class="heading s">Позвоните нам по телефону</div>
						<ul class="ui m">
							<li><a href="tel:+78123170800" class="ui l">+7 (812) 317-08-00</a></li>
							<li><a href="tel:+78123170800" class="link-slide underline" data-popup="callback"><span>Обратный звонок</span></a></li>
						</ul>
					</div>
					<div class="column">
						<div class="heading s beige">Напишите нам</div>
						<ul class="ui m">
							<li><a href="mailto:info@formulabuketa.ru" class="ui l">info@formulabuketa.ru</a></li>
							<li><a href="/contacts/#feedback-contact" class="link-slide underline"><span>Задать вопрос</span></a></li>
						</ul>
					</div>
				</div>

				<ul class="social">
					<li><a href="https://t.me/formulabuketa_online" target="_blank" rel="nofollow"><svg class="icon"><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#telegram"></use></svg></a></li>
					<li><a href="https://vk.ru/formulabuketaspb" target="_blank" rel="nofollow"><svg class="icon"><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#vk"></use></svg></a></li>
					<li><a href="#"><svg class="icon"><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#pinterest"></use></svg></a></li>
					<li><a href="#"><svg class="icon"><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#max"></use></svg></a></li>
				</ul>

				<div class="mobile-only">
					<div class="accordeon">
						<div class="tab-item active">
							<div class="flex space-between pointer heading s beige">
					            <span>Формула букета</span>
					            <svg class="icon s open"><use href="#tab-open"></use></svg>
					            <svg class="icon s close"><use href="#tab-close"></use></svg>
					        </div>
							<div class="block"><div class="inner">
								<ul class="ui m links-slides underline">
									<li><a href="#" class="link-slide"><span>О нас</span></a></li>
									<li><a href="/company/#about-history">История</a></li>
									<li><a href="/company/#about-florists">Наши флористы</a></li>
									<li><a href="#">Вакансии</a></li>
									<li><a href="/contacts/">Наши салоны</a></li>
									<li><a href="/catalog/all/">Каталог цветов</a></li>
								</ul>
							</div></div>
						</div>
						<div class="tab-item">
							<div class="flex space-between pointer heading s beige">
					            <span>Услуги</span>
					            <svg class="icon s open"><use href="#tab-open"></use></svg>
					            <svg class="icon s close"><use href="#tab-close"></use></svg>
					        </div>
							<div class="block"><div class="inner">
								<ul class="ui m links-slides underline">
								<li><a href="/services/svadebnye-bukety-i-oformlenie/">Свадебное оформление под ключ</a></li>
								<li><a href="/services/Oformlenie_meropriyati/">Оформление мероприятий</a></li>
								<li><a href="/services/tsvety-v-dom/">Цветы для дома</a></li>
								<li><a href="#">Для бизнеса</a></li>
								<li><a href="#">Индивидуальный букет</a></li>
								<li><a href="/#newsletter">Подписка</a></li>
								</ul>
							</div></div>
						</div>
						<div class="tab-item">
							<button type="button" class="flex space-between pointer heading s beige" style="width: 100%" aria-expanded="false" aria-controls="footer-gifts">
								<span>Подарок</span>
								<svg class="icon s open"><use href="#tab-open"></use></svg>
								<svg class="icon s close"><use href="#tab-close"></use></svg>
							</button>
							<div class="block" id="footer-gifts"><div class="inner">
								<ul class="ui m links-slides underline">
									<?php $renderFooterGiftLinks(); ?>
								</ul>
							</div></div>
						</div>
					</div>
				</div>

				<ul class="payment">
					<li><a href="#"><svg><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#mir"></use></svg></a></li>
					<li><a href="#"><svg><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#yookassa"></use></svg></a></li>
					<li><a href="#"><svg><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#alpha"></use></svg></a></li>
					<li><a href="#"><svg><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#sber"></use></svg></a></li>
					<li><a href="#"><svg><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#yandex"></use></svg></a></li>
				</ul>
			</div>
			<nav class="col-main grid desktop-only">
				<div class="column">
					<div class="heading s">Нужна помощь?</div>
					<p class="body s">Свяжитесь с нами и дайте нам знать, <br>чем мы можем вам помочь</p>
				</div>
				<div class="column">
					<div class="heading s">Позвоните нам по телефону</div>
					<ul class="ui m">
						<li><a href="tel:+78123170800" class="ui l">+7 (812) 317-08-00</a></li>
						<li><a href="tel:+78123170800" class="link-slide underline" data-popup="callback"><span>Обратный звонок</span></a></li>
					</ul>
				</div>
				<div class="column">
					<div class="heading s beige">Напишите нам</div>
					<ul class="ui m">
						<li><a href="mailto:info@formulabuketa.ru" class="ui l">info@formulabuketa.ru</a></li>
						<li><a href="/contacts/#feedback-contact" class="link-slide underline"><span>Задать вопрос</span></a></li>
					</ul>
				</div>
                <?php if (!$isCheckoutPage): ?>
				<div class="column">
					<div class="heading s">Формула букета</div>
					<ul class="ui m links-slides underline">
						<li><a href="#" class="link-slide"><span>О нас</span></a></li>
						<li><a href="/company/#about-history">История</a></li>
						<li><a href="/company/#about-florists">Наши флористы</a></li>
						<li><a href="/company/vacancy/">Вакансии</a></li>
						<li><a href="/contacts/">Наши салоны</a></li>
						<li><a href="/catalog/all/">Каталог цветов</a></li>
					</ul>
				</div>
				<div class="column">
					<div class="heading s">Услуги</div>
					<ul class="ui m links-slides underline">
						<li><a href="/services/svadebnye-bukety-i-oformlenie/">Свадебное оформление под ключ</a></li>
						<li><a href="/services/Oformlenie_meropriyati/">Оформление мероприятий</a></li>
						<li><a href="/services/tsvety-v-dom/">Цветы для дома</a></li>
						<li><a href="#">Для бизнеса</a></li>
						<li><a href="#">Индивидуальный букет</a></li>
						<li><a href="/#newsletter">Подписка</a></li>
					</ul>
				</div>
				<div class="column">
					<div class="heading s">Коллекции</div>
					<ul class="ui m links-slides underline">
						<li><a href="/catalog/zefirnaya-kollekciya/">Зефирная коллекция</a></li>
						<li><a href="/catalog/kollektsiya_light/">Коллекция Лайт</a></li>
						<li><a href="/catalog/avtorskie_bukety/">Авторские букеты</a></li>
						<li><a href="/catalog/lukovichnye/">Луковичные в воске</a></li>
						<li><a href="#">Монобукеты</a></li>
					</ul>
				</div>
				<div class="column">
					<div class="heading s">Композиции</div>
					<ul class="ui m links-slides underline">
						<li><a href="/catalog/cvetochnye-kompozicii/"><span>Цветочные композиции</span></a></li>
						<li><a href="/catalog/stabilizirovannaya_garmoniya/">Интерьерные композиции</a></li>
						<li><a href="/catalog/komnata_tsvetov/">Комната цветов</a></li>
					</ul>
				</div>
				<div class="column links-slides underline">
					<div class="heading s">Подарок</div>
					<ul class="ui m">
						<?php $renderFooterGiftLinks(); ?>
					</ul>
				</div>
				<div class="column links-slides underline">
					<div class="heading s">Информация</div>
					<ul class="ui m">
						<li><a href="/help/"><span>Оформление и отмена заказа</span></a></li>
						<li><a href="/help/delivery/">Доставка</a> и <a href="/help/payment/">оплата</a></a></li>
						<li><a href="/help/loyality/"><span>Программа лояльности</span></a></li>
						<li><a href="/blog/"><span>Журнал</span></a></li>
						<li><a href="/help/faq/">FAQ</a></li>
					</ul>
				</div>
                <?php endif; ?>
			</nav>
		</div>
	</div>
	<div class="footline body legal und">
    	<div class="container">
            <div class="grid-gap">
            	<div class="col-4 copy">© 2020-<?=date('Y')?> Формула букета. Все права защищены</div>
                <div class="col-6">
	                <ul class="policy mb-column">
	                    <li><a href="/soglasie/">Согласие на обработку ПД</a></li>
	                    <li><a href="/politika_konfidencialnosti/">Политика конфиденциальности</a></li>
	                    <li><a href="/oferta/">Публичная оферта</a></li>
	                </ul>
	           	</div>
				<div class="col-2">
					<ul class="madeby">
						<li><a href="https://100pixel.ru" target="_blank">Дизайн и разработка сайта</a></li>
					</ul>
				</div>
			</div>
			<div class="jur-info">
				<p>ИП Фарманова Елена Фармановна · ОГРНИП 304781335100082 · ИНН 781300155110 · 197374, Санкт-Петербург, ул. Савушкина, д. 133, корп. 1 · <a href="https://www.consultant.ru/document/cons_doc_LAW_373622/" target="_blank" rel="nofollow">Правила продажи товаров</a></p>
				<p>Персональные данные флористов, сотрудников и клиентов размещены на сайте с их согласия. Посетителям разрешено только ознакомление, копирование и дальнейшее использование запрещены.</p>
			</div>
        </div>

    </div>
</footer>

<div class="overlay"></div>

<?// === Cookie agreement ===?>
<?if (!isset($_COOKIE["cookie-agreement"]) && (stripos($_SERVER['HTTP_USER_AGENT'], 'Chrome-Lighthouse') === false)):?>
    <script>
    function setCookieAgreement() {
        document.cookie = 'cookie-agreement=' + Date.now() + '; max-age=' + (3600*24*365) + '; path=/';
        var el = document.getElementById("cookie-agree");
        if (el) el.remove();
    }
    </script>
    <div id="cookie-agree">
        <div class="wrap">
            <div class="block">
                <div class="spacer" aria-hidden="true"></div>
                <div class="text">
                    <p>Мы используем cookie для корректной работы сайта и персонализации. Продолжая, вы принимаете <a href="/soglasie/" class="und">условия</a> их использования.</p>
                </div>
                <div class="buttons flex center">
                    <div><a href="/politika_konfidencialnosti/" class="link-slide underline"><span>Подробнее</span></a></div>
                    <button type="button" class="button beige sm" onclick="setCookieAgreement();">Принять условия</button>
                </div>
            </div>
        </div>
    </div>
<?endif?>

<?php require __DIR__ . '/include/feedback/dialog.php'; ?>

<?// === Мета: title, og:*, twitter:* ===?>
<?CNext::setFooterTitle();?>

<?// === Счётчики и корзина Аспро (пока заглушка, чтобы не падало) ===?>
<?
// CNext::showFooterBasket();  // ← закомментировано, main.js вырезан
?>

<script src="<?=SITE_TEMPLATE_PATH?>/js/slick.min.js"></script>
<script src="<?=SITE_TEMPLATE_PATH?>/js/common.js" defer></script>

</body>
</html>
