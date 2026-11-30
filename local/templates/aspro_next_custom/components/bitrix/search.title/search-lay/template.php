<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$assets = $templateFolder . '/assets';
?>
<dialog class="search-lay" id="catalog-search" aria-label="Поиск по каталогу">
    <div class="search-layout">
        <form class="search-entry" method="get" action="<?= $arResult['FORM_ACTION'] ?>" role="search">
            <button type="submit" aria-label="Искать"><picture><source media="(max-width: 999px)" srcset="<?= $assets ?>/search-mobile.svg"><img src="<?= $assets ?>/search.svg" alt=""></picture></button>
            <div class="search-field">
                <input class="body l" id="catalog-search-query" type="search" name="q" maxlength="100"
                       autocomplete="off" aria-label="Поисковый запрос" placeholder="Поиск по букетам, цветам и поводам...">
            </div>
            <button type="button" data-search-close aria-label="Закрыть поиск"><picture><source media="(max-width: 999px)" srcset="<?= $assets ?>/close-mobile.svg"><img src="<?= $assets ?>/close.svg" alt=""></picture></button>
        </form>
        <div class="search-context">
            <p class="body s" data-search-status role="status" hidden></p>
            <div data-search-default>
                <section data-search-history hidden>
                    <div class="search-history-head flex space-between">
                        <h2 class="search-caption ui l beige">Вы недавно искали</h2>
                        <button type="button" data-search-clear-history>
                            <span>очистить историю</span><img src="<?= $assets ?>/history-close.svg" alt="">
                        </button>
                    </div>
                    <div class="search-links links-slides underline" data-search-history-links></div>
                </section>
                <section>
                    <h2 class="search-caption ui l beige">Популярные запросы</h2>
                    <div class="search-links links-slides underline">
                        <?php foreach (['Авторский букет от флориста', 'Букет невесты премиум', 'Монобукет', 'Пионы необычной окраски', 'Шляпная коробка', 'Бизнес-подарок'] as $term): ?>
                            <a href="<?= $arResult['FORM_ACTION'] ?>?q=<?= rawurlencode($term) ?>" data-search-term><span><?= htmlspecialcharsbx($term) ?></span></a>
                        <?php endforeach ?>
                    </div>
                </section>
                <section data-search-popular hidden>
                    <h2 class="search-caption ui l beige">Популярные товары</h2>
                    <div data-search-recommendations></div>
                    <a class="link-slide underline" href="<?= SITE_DIR ?>catalog/all/"><span>посмотреть все букеты</span></a>
                </section>
                <nav class="search-links search-categories links-slides underline" aria-label="Поиск по категориям">
                    <?php foreach (['Авторский букет', 'Роза', 'Пион', 'Подарочная карта'] as $term): ?>
                        <a href="<?= $arResult['FORM_ACTION'] ?>?q=<?= rawurlencode($term) ?>" data-search-term><span><?= htmlspecialcharsbx($term) ?></span></a>
                    <?php endforeach ?>
                </nav>
            </div>
            <section data-search-results hidden>
                <h2 class="search-caption ui l beige">Цветы для вас</h2>
                <div data-search-matches></div>
                <a class="link-slide underline" data-search-all href="<?= $arResult['FORM_ACTION'] ?>"><span>посмотреть все букеты</span></a>
                <section class="search-related" data-search-related hidden>
                    <h2 class="search-caption ui l beige">Часто ищут</h2>
                    <div class="search-links links-slides underline">
                        <?php foreach (['роза одна', 'одна роза', 'роза', 'розы', 'синие розы 15 роз'] as $term): ?>
                            <a href="<?= $arResult['FORM_ACTION'] ?>?q=<?= rawurlencode($term) ?>" data-search-term><span><?= htmlspecialcharsbx($term) ?></span></a>
                        <?php endforeach ?>
                    </div>
                </section>
            </section>
            <div data-search-empty hidden>
                <p class="heading s" data-search-empty-text></p>
                <div class="search-help-grid">
                    <section class="search-help-card">
                        <h2 class="heading l beige">Нужна помощь с выбором?</h2>
                        <p class="body s">Просто свяжитесь с нами и мы с радостью поможем найти ваш идеальный букет</p>
                        <div class="search-help-links ui m">
                            <div class="search-help-contact">
                                <img src="<?= $assets ?>/phone.svg" alt="">
                                <a href="tel:+78123170800">+7 (812) 317-08-00</a>
                                <div><a class="link-slide underline" href="tel:+78123170800" data-popup="callback"><span>Обратный звонок</span></a></div>
                            </div>
                            <div class="search-help-contact">
                                <img src="<?= $assets ?>/mail.svg" alt="">
                                <a href="mailto:info@formulabuketa.ru">info@formulabuketa.ru</a>
                                <div><a class="link-slide underline" href="<?= SITE_DIR ?>contacts/#feedback-contact"><span>Задать вопрос</span></a></div>
                            </div>
                        </div>
                    </section>
                    <section class="search-help-card search-individual">
                        <img src="<?= $assets ?>/individual.png" alt="">
                        <div class="flex-column space-between">
                            <h2 class="heading l beige">Индивидуальный букет по вашим пожеланиям</h2>
                            <div><a class="link-slide underline" href="<?= SITE_DIR ?>contacts/"><span>Составить букет</span></a></div>
                        </div>
                    </section>
                </div>
                <section data-search-fallback hidden>
                    <h2 class="search-caption ui l beige">Возможно, вам понравится</h2>
                    <div data-search-recommendations></div>
                    <a class="link-slide underline" href="<?= SITE_DIR ?>catalog/all/"><span>посмотреть все букеты</span></a>
                </section>
            </div>
        </div>
    </div>
</dialog>

