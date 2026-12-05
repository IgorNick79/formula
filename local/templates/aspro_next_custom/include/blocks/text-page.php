    <section class="section-head indent-s">
        <div class="wrap">
            <div class="block display page">
                <h1><?=htmlspecialcharsbx($APPLICATION->GetTitle())?></h1>
            </div>
        </div>
    </section>

    <section class="section-text-item">
        <div class="wrap">
            <div class="container grid-gap col-3-8">
                <div class="col-3 column-contents">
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
                </div>
                <div class="col-8 column-main">
                    <div class="block-item text editorial m">
                        <div class="item detail-text">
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
