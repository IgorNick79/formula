    <section class="section-head indent-s<?=isset($legalBody) ? ' legal-page-heading' : ''?>">
        <div class="wrap">
            <div class="block display page">
                <h1><?=htmlspecialcharsbx($APPLICATION->GetTitle())?></h1>
            </div>
        </div>
    </section>

    <section class="section-text-item section-text-page<?=isset($legalBody) ? ' legal-page-content' : ''?>">
        <div class="wrap">
            <div class="container grid-gap col-3-8">
                <div class="col-3 column-contents">
                    <?if (isset($legalBody)):?>
                    <?(static function (array $pages, string $currentPage): void {
                        $arResult = [];
                        foreach ($pages as $link => $text) {
                            $arResult[] = ['TEXT' => $text, 'LINK' => $link, 'SELECTED' => $link === $currentPage];
                        }
                        require __DIR__ . '/../../components/bitrix/menu/help/template.php';
                    })($legalPages, $legalPage);?>
                    <?else:?>
                    <?$APPLICATION->IncludeComponent(
                        'bitrix:menu',
                        'help',
                        [
                            'ROOT_MENU_TYPE'          => 'left',
                            'MAX_LEVEL'               => 1,
                            'CHILD_MENU_TYPE'         => 'left',
                            'USE_EXT'                 => 'N',
                            'DELAY'                   => 'N',
                            'ALLOW_MULTI_SELECT'      => 'N',
                            'MENU_CACHE_TYPE'         => 'A',
                            'MENU_CACHE_TIME'         => 3600,
                            'MENU_CACHE_USE_GROUPS'   => 'N',
                            'MENU_CACHE_GET_VARS'     => [],
                        ],
                        false
                    );?>
                    <?endif;?>
                </div>
                <div class="col-8 column-main">
                    <div class="block-item text editorial m">
                        <div class="item detail-text">
                        <?if (isset($legalBody) && $legalPage === SITE_DIR . 'soglasie/'
                            && trim(strip_tags($legalBody)) === 'Текст согласия пока не опубликован.'):?>
                            <p>Я даю магазину «Формула букета» согласие на обработку персональных данных, которые указываю на сайте. Это могут быть моё имя, номер телефона, электронная почта, адрес доставки и сведения из моего сообщения.</p>
                            <p>В зависимости от того, какую форму я заполняю, магазин использует эти данные, чтобы ответить на вопрос, перезвонить мне, оформить заказ или организовать доставку. Для этого магазин может собирать, хранить, уточнять и использовать мои данные, а также передавать курьеру сведения, необходимые для доставки.</p>
                            <p>Согласие действует до выполнения моей заявки или до его отзыва. Я могу отозвать согласие в любое время, написав на <a href="mailto:info@formulabuketa.ru">info@formulabuketa.ru</a>.</p>
                            <p>Подробнее об обработке данных — в <a href="<?=SITE_DIR?>politika_konfidencialnosti/">политике конфиденциальности</a>.</p>
                        <?elseif (isset($legalBody)):?>
                            <?=$legalBody?>
                        <?else:?>
                        <?
                        $contentFile = $_SERVER['DOCUMENT_ROOT'] . '/help/text/' . $HELP_CODE . '.php';
                        if (file_exists($contentFile)) {
                            ob_start();
                            include $contentFile;
                            $html = ob_get_clean();

                            if ($HELP_CODE === 'loyality') {
                                $html = strtr($html, [
                                    'src="images/7.webp"' => 'src="' . SITE_TEMPLATE_PATH . '/images/7.webp"',
                                    'src="images/2.webp"' => 'src="' . SITE_TEMPLATE_PATH . '/images/2.webp"',
                                ]);
                            }

                            $html = addHeadingClasses($html, 'h2', 'heading l');
                            $html = addHeadingClasses($html, 'h3', 'heading m');
                            echo $html;
                        } else {
                            echo '<p>Контент пока не добавлен.</p>';
                        }
                        ?>
                        <?endif;?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
