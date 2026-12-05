<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
?>
<?php if ($tagIndex || $selectedTag !== ''): ?>
    <nav aria-label="Теги блога">
        <ul class="tags blog-tags ui l">
            <li<?= $selectedTag === '' ? ' class="active"' : '' ?>>
                <a class="blog-tags__reset<?= $selectedTag === '' ? ' blog-tag--active' : '' ?>"
                   href="<?= htmlspecialcharsbx(formulaBlogTagUrl($tagBaseUrl)) ?>"<?= $selectedTag === '' ? ' aria-current="true"' : '' ?>>Все статьи</a>
            </li>
            <?php foreach ($tagIndex as $key => $tag): ?>
                <?php $active = (string)$key === $selectedTag; ?>
                <li<?= $active ? ' class="active"' : '' ?>>
                    <a class="blog-tag<?= $active ? ' blog-tag--active' : '' ?>"
                       href="<?= htmlspecialcharsbx(formulaBlogTagUrl($tagBaseUrl, (string)$key)) ?>"<?= $active ? ' aria-current="true"' : '' ?>><?= htmlspecialcharsbx($tag['label']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
<?php endif; ?>
