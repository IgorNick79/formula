<?
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc;
Loc::loadMessages(__FILE__);

if (!empty($arResult['ERRORS']['FATAL'])) {
	foreach ($arResult['ERRORS']['FATAL'] as $error) ShowError($error);
	return;
}
if (!empty($arResult['ERRORS']['NONFATAL'])) {
	foreach ($arResult['ERRORS']['NONFATAL'] as $error) ShowError($error);
}

$filterHistory = ($_REQUEST['filter_history'] ?? '');
$orders = $arResult['ORDERS'] ?? [];

$tabs = [
	'' => 'Активные',
	'Y' => 'История',
];
?>
122321321
<div class="orders">
	<ul class="tags">
		<?foreach ($tabs as $value => $label):
			$isActive = ($filterHistory === $value) || (empty($filterHistory) && empty($value));
			$url = $APPLICATION->GetCurPageParam(
				$value ? "filter_history=Y" : "",
				["filter_history", "show_canceled", "filter_status", "show_all"]
			);
			?>
			<li<?if($isActive):?> class="active"<?endif?>>
				<?if($isActive):?>
					<a><?=htmlspecialcharsbx($label)?></a>
				<?else:?>
					<a href="<?=$url?>"><?=htmlspecialcharsbx($label)?></a>
				<?endif?>
			</li>
		<?endforeach?>
	</ul>

	<?if (empty($orders)):?>
		<p class="body m">У вас пока нет заказов в этом разделе. <a href="<?=htmlspecialcharsbx($arParams['PATH_TO_CATALOG'] ?? '/catalog/')?>" class="link-slide">Перейти в каталог</a></p>
	<?else:?>
		<?if ($filterHistory !== 'Y'):?>
			<?/* ---------- АКТИВНЫЕ: развёрнутая карточка ---------- */?>
			<?foreach ($orders as $order):
				$ord = $order['ORDER'];
				$basket = $order['BASKET_ITEMS'] ?? [];
				$shipments = $order['SHIPMENT'] ?? [];
				?>
				<div class="order-active section">
					<div class="order-hd flex">
						<div class="heading s">Заказ №<?=htmlspecialcharsbx($ord['ACCOUNT_NUMBER'])?></div>
						<div class="body m flex-grow">Оформлен <?=$ord['DATE_INSERT_FORMATED']?></div>
						<div class="price s"><?=$ord['FORMATED_PRICE']?></div>
					</div>

					<div class="order-items ar-portrait">
						<?foreach ($basket as $item):
							$img = '';
							if (!empty($item['DETAIL_PICTURE'])) {
								$img = CFile::GetPath($item['DETAIL_PICTURE']);
							} elseif (!empty($item['PREVIEW_PICTURE'])) {
								$img = CFile::GetPath($item['PREVIEW_PICTURE']);
							}
							?>
							<div class="item">
								<?if ($img):?>
									<div class="im cover round-clip"><img src="<?=$img?>" alt=""></div>
								<?endif?>
								<div class="heading card">
									<a href="<?=htmlspecialcharsbx($item['DETAIL_PAGE_URL'] ?? '#')?>">
										<?=htmlspecialcharsbx($item['NAME'])?>
									</a>
								</div>
								<div class="data price-s"><?=$item['FORMATED_PRICE'] ?? $item['PRICE']?></div>
							</div>
						<?endforeach?>
					</div>

					<div class="order-details">
						<?foreach ($shipments as $sh):
							if (empty($sh)) continue;
							$deliveryName = $arResult['INFO']['DELIVERY'][$sh['DELIVERY_ID']]['NAME'] ?? '';
							?>
							<div class="detail-item">
								<div class="heading card beige">Доставка</div>
								<div class="body m">
									<?=htmlspecialcharsbx($deliveryName)?>
									<?if (!empty($sh['FORMATED_DELIVERY_PRICE'])):?>,
										стоимость – <?=$sh['FORMATED_DELIVERY_PRICE']?>
									<?endif?>
								</div>
							</div>
						<?endforeach?>
						<div class="detail-item">
							<a href="<?=htmlspecialcharsbx($ord['URL_TO_DETAIL'])?>" class="link-slide">Подробнее о заказе</a>
						</div>
					</div>
				</div>
			<?endforeach?>
		<?else:?>
			<?/* ---------- ИСТОРИЯ: компактные карточки ---------- */?>
			<?foreach ($orders as $order):
				$ord = $order['ORDER'];
				$basket = $order['BASKET_ITEMS'] ?? [];
				?>
				<div class="order-item">
					<div class="order-hd flex">
						<div class="heading s">Заказ №<?=htmlspecialcharsbx($ord['ACCOUNT_NUMBER'])?></div>
						<div class="body m flex-grow">
							<?=htmlspecialcharsbx($arResult['INFO']['STATUS'][$ord['STATUS_ID']]['NAME'] ?? '')?>
							<?if (!empty($ord['DATE_STATUS_FORMATED'])):?>, <?=$ord['DATE_STATUS_FORMATED']?><?endif?>
						</div>
						<div class="price s"><?=$ord['FORMATED_PRICE']?></div>
					</div>

					<div class="order-items ar-items">
						<?$shown = 0; foreach ($basket as $item):
							if ($shown >= 3) break;
							$shown++;
							$img = '';
							if (!empty($item['DETAIL_PICTURE'])) {
								$img = CFile::GetPath($item['DETAIL_PICTURE']);
							} elseif (!empty($item['PREVIEW_PICTURE'])) {
								$img = CFile::GetPath($item['PREVIEW_PICTURE']);
							}
							?>
							<?if ($img):?>
								<div class="im cover round-clip"><img src="<?=$img?>" alt=""></div>
							<?endif?>
						<?endforeach?>
					</div>

					<div class="order-bt flex space-between">
						<div class="repeat">
							<a href="<?=htmlspecialcharsbx($ord['URL_TO_COPY'])?>" class="link-slide">Повторить заказ</a>
						</div>
						<a href="<?=htmlspecialcharsbx($ord['URL_TO_DETAIL'])?>" class="more flex">
							<span class="link-slide underline dashed">подробнее</span>
							<svg class="icon s" viewBox="0 0 16 16" fill="none">
								<path d="M13 6L8 11L3 6" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
							</svg>
						</a>
					</div>
				</div>
			<?endforeach?>
		<?endif?>
	<?endif?>

	<?= $arResult["NAV_STRING"] ?? ''?>
</div>