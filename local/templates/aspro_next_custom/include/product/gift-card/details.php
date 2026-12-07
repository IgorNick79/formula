<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<section class="section-gift-certificate-steps">
    <div class="wrap">
        <div class="gift-certificate-steps">
            <div class="gift-certificate-steps__text">
                <h2 class="heading l">Как это работает</h2>
                <ol>
                    <?php $step = 0; ?>
                    <?php foreach ($giftSteps as $title => $description): ?>
                        <li>
                            <h3 class="heading m beige">Шаг <?=++$step?>. <?=htmlspecialcharsbx($title)?></h3>
                            <p class="body m"><?=nl2br(htmlspecialcharsbx($description), false)?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <figure class="im cover round-clip">
                <img src="<?=htmlspecialcharsbx($giftImages)?>how-it-works.jpg"
                     alt="Печатный сертификат в фирменном конверте" loading="lazy">
            </figure>
        </div>
    </div>
</section>

<section class="section-gift-certificate-faq">
    <div class="container">
        <h2 class="heading l">Вопросы и ответы</h2>
        <?php $giftAccordion = $giftQuestions; $giftAnswerSize = 'm'; include __DIR__ . '/accordion.php'; ?>
    </div>
</section>
