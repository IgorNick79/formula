<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
?>
<?php if ($selectedTag !== ''): ?>
    <a class="blog-tags__reset" href="<?= htmlspecialcharsbx(formulaBlogTagUrl($tagBaseUrl)) ?>">Все статьи</a>
<?php elseif ($tagIndex): ?>
    <nav aria-label="Теги блога">
        <ul class="tags blog-tags ui l">
            <li class="active">
                <a class="blog-tags__reset blog-tag--active"
                   href="<?= htmlspecialcharsbx(formulaBlogTagUrl($tagBaseUrl)) ?>" aria-current="true">Все статьи</a>
            </li>
            <?php foreach ($tagIndex as $key => $tag): ?>
                <li>
                    <a class="blog-tag"
                       href="<?= htmlspecialcharsbx(formulaBlogTagUrl($tagBaseUrl, (string)$key)) ?>"><?= htmlspecialcharsbx($tag['label']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
<?php endif; ?>
