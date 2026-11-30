<?php
// Временные данные. Потом сюда придёт $arResult от bitrix:menu
$arResult = [
  ["TEXT" => "Как оформить заказ",                     "LINK" => "text_how.php"],
  ["TEXT" => "Доставка",                               "LINK" => "delivery.php"],
  ["TEXT" => "Оплата",                                 "LINK" => "payment.php"],
  ["TEXT" => "Отмена и возрат", "LINK" => "return.php"],
  ["TEXT" => "Программа лояльности", "LINK" => "loyality.php"],
    ["TEXT" => "FAQ", "LINK" => "faq.php"],
  ["TEXT" => "Согласие на обработку персональных данных", "LINK" => "soglasie.php"],
  ["TEXT" => "Политика конфиденциальности",            "LINK" => "policy.php"],
  ["TEXT" => "Публичная оферта",                       "LINK" => "oferta.php"],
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