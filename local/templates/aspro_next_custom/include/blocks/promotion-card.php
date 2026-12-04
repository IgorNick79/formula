<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<?php $description = formulaPromotionDescription($item); ?>
<a href="<?= htmlspecialcharsbx($item['DETAIL_PAGE_URL']) ?>" class="item round-clip ar">
    <div class="im fill cover"><img src="<?= htmlspecialcharsbx(formulaPromotionImage($item, false)) ?>" alt="" loading="lazy"></div>
    <div class="flex-column">
        <?php if ($date = formulaPromotionPeriod($item)): ?>
            <div class="action-date label strong"><span><?= htmlspecialcharsbx($date) ?></span></div>
        <?php endif; ?>
        <div class="display m"><?= htmlspecialcharsbx($item['~NAME']) ?></div>
        <?php if ($description !== ''): ?>
            <div class="body legal muted"><?= nl2br(htmlspecialcharsbx($description)) ?></div>
        <?php endif; ?>
    </div>
</a>
