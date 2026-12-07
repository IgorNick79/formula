<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<div class="gift-certificate-accordion">
    <?php foreach ($giftAccordion as $question => $answer): ?>
        <?php $panelId = 'gift-answer-' . md5($question); ?>
        <div class="gift-certificate-accordion__item">
            <button type="button" class="heading s beige flex space-between"
                    aria-expanded="false" aria-controls="<?=$panelId?>">
                <span><?=htmlspecialcharsbx($question)?></span>
                <svg class="icon s open" aria-hidden="true"><use href="#icon-plus"></use></svg>
                <svg class="icon s close" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M3 8h10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </button>
            <div class="gift-certificate-accordion__panel" id="<?=$panelId?>" inert>
                <div class="gift-certificate-accordion__inner grid grid-gap">
                    <div class="text editorial <?=$giftAnswerSize?> answer col-8"><?=$answer?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
