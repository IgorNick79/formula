<?include("header.php");?>

<main class="content">
	<section class="section-head indent-s">
		<div class="wrap">
			<a href="#" class="label">Личный кабинет</a>
			<div class="block display page">
				<h1>Заказы</h1>
			</div>
		</div>
	</section>

	<section class="section-text-item" id="personal">
		<div class="wrap">
			<div class="container grid-gap col-3-8">
				<div class="col-3 column-contents">

<?php
$arResult = [
  ["TEXT" => "Заказы",                     "LINK" => "1"],
  ["TEXT" => "Избранное",                               "LINK" => "1"],
  ["TEXT" => "Мои баллы",                                 "LINK" => "1"],
  ["TEXT" => "Мои адреса", "LINK" => "1"],
  ["TEXT" => "Настройки", "LINK" => "1"],
    ["TEXT" => "Выход и все такое", "LINK" => "1"],
];

// Автоопределение активного пункта по текущему URL
$currentPage = basename(parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH));
foreach ($arResult as &$item) {
  $item["SELECTED"] = (basename(parse_url($item["LINK"], PHP_URL_PATH)) === $currentPage);
}
unset($item);
?>
<ul class="block-sticky heading s">
  <?php foreach ($arResult as $item): ?>
    <li<?php if ($item["SELECTED"]): ?> class="active"<?php endif; ?>>
      <?php if ($item["SELECTED"]): ?>
        <span><?= htmlspecialchars($item["TEXT"]) ?></span>
      <?php else: ?>
        <a href="<?= htmlspecialchars($item["LINK"]) ?>"><?= htmlspecialchars($item["TEXT"]) ?></a>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
</ul>

				</div>
				<div class="col-8 column-main">
					<div class="orders">
						<div class="order-active section">
							<div class="order-hd flex">
								<div class="heading s">Заказ №4821</div>
								<div class="body m flex-grow">Оформлен 16 июня 2026</div>
								<div class="price s">51 195 ₽</div>
								<div class="balls">+ 1 840</div>
							</div>
							<div class="order-items ar-portrait">
								<div class="item">
									<div class="im cover round-clip"><img src="/local/templates/aspro_next_custom/images/4.webp" alt=""></div>
									<div class="heading card"><a href="product.php">Букет «Ягодный зефир»</a></div>
									<div class="label beige"><a href="collection.php">Зефирная коллекция</a></div>
									<div class="data price-s">29 740 &#8381;</div>
								</div>
								<div class="item">
									<div class="im cover round-clip"><img src="/local/templates/aspro_next_custom/images/5.webp" alt=""></div>
									<div class="heading card"><a href="product.php">Букет «Ягодный зефир»</a></div>
									<div class="label beige"><a href="collection.php">Зефирная коллекция</a></div>
									<div class="data price-s">29 740 &#8381;</div>
								</div>
							</div>
							<div class="order-details">
								<div class="detail-item">
									<div class="heading card beige">Доставка сегодня, курьером</div>
									<div class="body m">с 13:00 до 16:00, доставка – бесплатно</div>
								</div>
								<div class="detail-item">
									<div class="heading card beige">Адрес доставки</div>
									<div class="body m">Московский проспект, 137Б</div>
								</div>
								<div class="detail-item">
									<a href="#" class="link-slide">Нужна помощь с заказом?</a>
								</div>
							</div>
						</div>

						<div class="personal-hd heading l">История заказов</div>
						<ul class="tags">
							<li class="active"><a>Все</a></li>
							<li><a>За три месяца</a></li>
							<li><a href="#">2026 год</a></li>
						</ul>

						<div class="order-item">
							<div class="order-hd flex">
								<div class="heading s">Заказ №4821</div>
								<div class="body m flex-grow">Доставлен 12 июня 2026</div>
								<div class="price s">51 195 ₽</div>
								<div class="balls">+ 1 840</div>
							</div>
							<div class="order-items ar-items">
								<div class="im cover round-clip"><img src="/local/templates/aspro_next_custom/images/4.webp" alt=""></div>
								<div class="im cover round-clip"><img src="/local/templates/aspro_next_custom/images/5.webp" alt=""></div>
							</div>
							<div class="order-bt flex space-between">
								<div class="repeat"><a href="#" class="link-slide">Повторить заказ</a></div>
								<a href="#" class="more flex">
									<span class="link-slide underline dashed">подробнее</span>
									<svg class="icon s" viewBox="0 0 16 16" fill="none">
										<path d="M13 6L8 11L3 6" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
									</svg>
								</a>
							</div>
						</div>

						<div class="order-item">
							<div class="order-hd flex">
								<div class="heading s">Заказ №4821</div>
								<div class="body m flex-grow">Доставлен 12 июня 2026</div>
								<div class="price s">51 195 ₽</div>
								<div class="balls">+ 1 840</div>
							</div>
							<div class="order-items ar-items">
								<div class="im cover round-clip"><img src="/local/templates/aspro_next_custom/images/4.webp" alt=""></div>
								<div class="im cover round-clip"><img src="/local/templates/aspro_next_custom/images/5.webp" alt=""></div>
							</div>
							<div class="order-bt flex space-between">
								<div class="repeat"><a href="#" class="link-slide">Повторить заказ</a></div>
								<a href="#" class="more flex">
									<span class="link-slide underline dashed">подробнее</span>
									<svg class="icon s" viewBox="0 0 16 16" fill="none">
										<path d="M13 6L8 11L3 6" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
									</svg>
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>

</main>

<?include("footer.php");?>