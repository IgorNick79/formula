<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

[$successTitle, $successText] = match ($kind) {
    'callback' => ['Заказ на звонок принят', 'Мы перезвоним по указанному номеру.'],
    'business' => ['Запрос отправлен', 'Менеджер свяжется с вами, чтобы обсудить детали и подготовить предложение.'],
    'services' => ['Заявка отправлена', 'Менеджер свяжется с вами, чтобы обсудить детали.'],
    'resume' => ['Отклик отправлен', 'Спасибо за интерес к работе в «Формуле букета».'],
    default => ['Сообщение отправлено', 'Мы ответим по указанным контактам.'],
};
?>
<div class="feedback-success" data-feedback-status data-feedback-success role="status" tabindex="-1">
    <p class="heading m beige"><?=htmlspecialcharsbx($successTitle)?></p>
    <p class="body m"><?=htmlspecialcharsbx($successText)?></p>
</div>
