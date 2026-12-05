<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<div class="gift-certificate-accordion">
    <?php foreach ($giftAccordion as $question => $answer): ?>
        <details>
            <summary class="heading s beige flex space-between">
                <span><?=htmlspecialcharsbx($question)?></span>
                <svg class="icon s open" aria-hidden="true"><use href="#icon-plus"></use></svg>
                <svg class="icon s close" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M3 8h10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </summary>
            <div class="body m answer"><?=$answer?></div>
        </details>
    <?php endforeach; ?>
</div>
