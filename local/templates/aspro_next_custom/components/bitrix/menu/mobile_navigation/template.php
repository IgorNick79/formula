<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$panels = [SITE_DIR . 'catalog/all/' => 'catalog', SITE_DIR . 'catalog/' => 'collections'];
?>
<ul class="mobile-navigation-list heading l">
    <?php foreach ($arResult as $item):
        $url = $item['LINK'];
        // These desktop menu destinations have no working page in the current release.
        if (in_array($url, [SITE_DIR . 'gift-card/', SITE_DIR . 'corporative/'], true)) continue;
        if ($url === SITE_DIR . 'actions/') $url = SITE_DIR . 'sale/';
        $label = htmlspecialcharsbx($item['TEXT']);
        $panel = $panels[$url] ?? null;
    ?>
        <li>
            <?php if ($panel): ?>
                <button type="button" data-mobile-level="<?= $panel ?>" aria-controls="mobile-level-<?= $panel ?>">
                    <span><?= $label ?></span><span aria-hidden="true">›</span>
                </button>
            <?php else: ?>
                <a href="<?= htmlspecialcharsbx($url) ?>"<?= !empty($item['SELECTED']) ? ' aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endif ?>
        </li>
    <?php endforeach ?>
</ul>
