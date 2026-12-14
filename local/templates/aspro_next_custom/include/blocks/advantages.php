<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$slider  = $arParams['SLIDER'] ?? false;
$class = '';
if ($slider) $class = ' slider dots edges desktop-deny';
$cards = $arParams['CARDS'] ?? null;
?>
	<section class="section-advantages">
		<div class="container<?=$class?>">
			<div class="items grid per4 mb-column">
                <?if ($cards):?>
                    <?foreach ($cards as $card):?>
                        <div class="item round-clip">
                            <div class="image">
                                <div class="im ar round-clip cover"><img src="<?=htmlspecialcharsbx($card['image'])?>" alt="" loading="lazy"></div>
                            </div>
                            <div class="text">
                                <div class="display s beige"><?=nl2br(htmlspecialcharsbx($card['title']))?></div>
                                <div class="label"><?=htmlspecialcharsbx($card['description'])?></div>
                            </div>
                        </div>
                    <?endforeach;?>
                <?else:?>
				<div class="item round-clip">
					<div class="image">
						<div class="im ar round-clip cover"><img src="<?=SITE_TEMPLATE_PATH?>/images/advantages/adv_60-min.jpg" alt=""></div>
					</div>
					<div class="text">
						<div class="display s beige">Бережная доставка <br>от 60 минут</div>
						<div class="label">Привезём букет по Санкт-Петербургу за час или к&nbsp;точному времени — без опозданий и лишних звонков</div>
					</div>
				</div>
				<div class="item round-clip">
					<div class="image">
						<div class="im ar round-clip cover"><img src="<?=SITE_TEMPLATE_PATH?>/images/advantages/adv_photo.jpg" alt=""></div>
					</div>
					<div class="text">
						<div class="display s beige">Фото перед <br>отправкой</div>
						<div class="label">Вы всегда можете предварительно оценить внешний вид композиции и качество оформления</div>
					</div>
				</div>
				<div class="item round-clip">
					<div class="image">
						<div class="im ar round-clip cover"><img src="<?=SITE_TEMPLATE_PATH?>/images/advantages/adv_care.jpg" alt=""></div>
					</div>
					<div class="text">
						<div class="display s beige">Забота в каждом <br>заказе</div>
						<div class="label">Вложим в букет памятку по уходу и средство для воды, чтобы цветы радовали вас как можно дольше</div>
					</div>
				</div>
				<div class="item round-clip">
					<div class="image">
						<div class="im ar round-clip cover"><img src="<?=SITE_TEMPLATE_PATH?>/include/business/images/business-adv-3.jpg" alt=""></div>
					</div>
					<div class="text">
						<div class="display s beige">Фирменная <br>упаковка</div>
						<div class="label">ОТПРАВЛЯЕМ БУКЕТЫ В АКВАБОКСЕ И ФИРМЕННОЙ КОРОБКЕ. ЦВЕТЫ СОХРАНЯЮТ ПРИРОДНУЮ СВЕЖЕСТЬ И НАДЕЖНО ЗАЩИЩЕНЫ ОТ КАПРИЗОВ ПОГОДЫ</div>
					</div>
				</div>
                <?endif;?>
			</div>
		</div>
	</section>
