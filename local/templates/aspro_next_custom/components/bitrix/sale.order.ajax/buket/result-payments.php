<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<?php foreach ($paymentRows as [$payment, $system, $failed, $payUrl]): ?>
    <?php if ($failed || (($system['NEW_WINDOW'] ?? '') === 'Y' && ($system['IS_CASH'] ?? '') !== 'Y')): ?>
        <p><a class="button beige" href="<?= $escape($payUrl) ?>"<?= ($system['NEW_WINDOW'] ?? '') === 'Y' ? ' target="_blank" rel="noopener"' : '' ?>><?= $failed ? 'Оплатить ещё раз' : 'Перейти к оплате' ?></a></p>
    <?php endif; ?>
    <?php if (!$failed): ?>
        <?= $system['BUFFERED_OUTPUT'] ?? '' ?>
        <?php if (!empty($system['IS_AFFORD_PDF']) && CSalePdf::isPdfAvailable()): ?>
            <p><a class="und ui m" href="<?= $escape($payUrl . '&pdf=1&DOWNLOAD=Y') ?>">Скачать счёт</a></p>
        <?php endif; ?>
    <?php endif; ?>
<?php endforeach; ?>
