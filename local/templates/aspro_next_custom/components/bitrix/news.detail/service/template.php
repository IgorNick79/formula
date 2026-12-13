<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$servicePath = $arParams['SERVICE_CONTENT_PATH'];
$service = require $_SERVER['DOCUMENT_ROOT'] . $servicePath . '/content.php';
$collage = $service['collage'] ?? [];
$intro = isset($service['intro']) ? htmlspecialcharsbx($service['intro']) : (trim($arResult['PREVIEW_TEXT'] ?? '') !== ''
    ? $arResult['PREVIEW_TEXT']
    : htmlspecialcharsbx($service['intro_fallback'] ?? ''));
$serviceImage = static fn(string $image): string => htmlspecialcharsbx($image[0] === '/'
    ? SITE_TEMPLATE_PATH . $image
    : $servicePath . '/images/' . $image);
?>
<div class="service-detail">
<section class="section-head">
		<div class="container grid-gap">
			<div class="block flex-column">
				<div class="subhead label beige"><a class="link-slide" href="<?=SITE_DIR?>services/"><span>Услуги</span></a></div>
				<h1 class="display page"><?= htmlspecialcharsbx($arResult['~NAME']) ?></h1>
				<?php if ($intro !== ''): ?>
					<div class="anons editorial l"><?= $intro ?></div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php if (!empty($service['advantages'])): ?>
	<section class="section-advantages">
		<div class="container">
			<div class="items grid per3">
				<?php foreach ($service['advantages'] as [$image, $label]): ?>
				<div class="item">
					<div class="im ar cover round-clip"><img src="<?= $serviceImage($image) ?>" alt=""></div>
					<div class="display s beige"><?= $label ?></div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if (!empty($service['steps'])): ?>
	<section class="section-step">
		<div class="container">
			<div class="block-head flex">
				<div class="heading l flex-grow">Что входит в услугу</div>
			</div>
			<div class="items grid per6">
				<?php foreach ($service['steps'] as [$image, $label]): ?>
				<div class="item">
					<div class="im gradient tone ar cover round-clip"><img src="<?= $serviceImage($image) ?>" alt=""></div>
					<div class="heading card"><?= $label ?></div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ($collage): ?>
	<section class="section-promo<?= ($collage['layout'] ?? '') === 'portfolio' ? ' service-portfolio' : '' ?>"<?= isset($collage['variant']) ? ' data-portfolio="' . htmlspecialcharsbx($collage['variant']) . '"' : '' ?>>
		<div class="container">
			<div class="collage collage-top">
				<div class="block grid-gap">
					<div class="text flex-column">
						<?php if (!empty($collage['description'])): ?>
							<div class="editorial l"><?= htmlspecialcharsbx($collage['description']) ?></div>
						<?php endif; ?>
						<div class="ui l"><a href="#service-request" class="link-slide underline">Обсудить детали</a></div>
					</div>
				</div>
				<div class="img-left">
					<?php foreach ($collage['top_left'] ?? [] as $index => $image): ?>
					<div class="<?= $index === 0 ? 'img' : 'img2' ?> round-clip im cover"><img src="<?= htmlspecialcharsbx($servicePath . '/images/' . $image) ?>" alt=""></div>
					<?php endforeach; ?>
				</div>
				<div class="img-right">
					<?php foreach ($collage['top_right'] ?? [] as $index => $image): ?>
					<div class="<?= $index === 0 ? 'img' : 'img2' ?> round-clip im cover"><img src="<?= htmlspecialcharsbx($servicePath . '/images/' . $image) ?>" alt=""></div>
					<?php endforeach; ?>
				</div>
			</div>
			<?php if (!empty($collage['bottom_left']) || !empty($collage['bottom_right'])): ?>
			<div class="collage collage-bottom">
				<div class="img-left">
					<?php foreach ($collage['bottom_left'] ?? [] as $index => $image): ?>
					<div class="<?= $index === 0 ? 'img' : 'img2' ?> round-clip im cover"><img src="<?= htmlspecialcharsbx($servicePath . '/images/' . $image) ?>" alt=""></div>
					<?php endforeach; ?>
				</div>
				<div class="img-right">
					<?php foreach ($collage['bottom_right'] ?? [] as $index => $image): ?>
					<div class="<?= $index === 0 ? 'img' : 'img2' ?> round-clip im cover"><img src="<?= htmlspecialcharsbx($servicePath . '/images/' . $image) ?>" alt=""></div>
					<?php endforeach; ?>
				</div>
			</div>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>

<?php $APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/blocks/reviews.php',
    isset($service['reviews_background'])
        ? ['BG_IMAGE' => $servicePath . '/images/' . $service['reviews_background']]
        : [],
    ['MODE' => 'php', 'NAME' => 'Отзывы']
); ?>

	<?php if (!empty($service['faq'])): ?>
	<section class="section-faq">
		<div class="container">
			<div class="faq accordeon">
				<div class="head-title heading l">FAQ</div>
				<?php foreach ($service['faq'] as $index => $entry):
					[$question, $answer, $link] = $entry + [2 => null];
					$answerId = 'service-faq-answer-' . $index;
				?>
				<div class="tab-item">
					<button type="button" class="flex space-between pointer heading m beige"
							aria-expanded="false" aria-controls="<?= $answerId ?>">
						<span><?= htmlspecialcharsbx($question) ?></span>
						<svg class="icon s open" viewBox="0 0 16 16" fill="none">
							<use href="#icon-plus"></use>
						</svg>
						<svg class="icon s close" viewBox="0 0 16 16" fill="none">
							<path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</button>
					<div class="block" id="<?= $answerId ?>"><div class="inner">
						<div class="text editorial m">
							<?= htmlspecialcharsbx($answer) ?>
							<?php if ($link): ?>
								<a class="link-slide underline" href="<?= htmlspecialcharsbx($link[1]) ?>"><?= htmlspecialcharsbx($link[0]) ?></a>
							<?php endif; ?>
						</div>
					</div></div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<section class="section-help" id="service-request">
		<div class="container grid-gap">
			<div class="col-3">
				<div class="item flex-column first">
					<?php if (!empty($service['request'])): ?>
						<div class="heading l beige">Отправить заявку</div>
						<div class="body s"><?= htmlspecialcharsbx($service['request']) ?></div>
					<?php else: ?>
						<div class="heading l beige">Нужна помощь?</div>
						<div class="body s">Просто свяжитесь с нами и мы <br>с радостью поможем решить ваш вопрос.</div>
					<?php endif; ?>
				</div>
				<div class="item flex-column">
					<div class="heading m">Справочная служба:</div>
					<a class="ui l" href="tel:+78123170800">+7 (812) 317-08-00</a>
				</div>
				<div class="item flex-column">
					<div class="heading m">E-mail:</div>
					<a class="editorial m" href="mailto:info@formulabuketa.ru">info@formulabuketa.ru</a>
				</div>
				<?php if (!empty($service['request'])): ?>
					<div class="item editorial m">или будем рады вас видеть в любом из <a class="link-slide underline editorial m" href="/contacts/">наших салонов</a></div>
				<?php endif; ?>
			</div>
			<div class="col-4">
				<div data-feedback-inline="/local/ajax/feedback.php?kind=services&amp;service=<?=rawurlencode(basename($servicePath))?>"></div>
			</div>
		</div>
		<div class="wrap fill"></div>
	</section>
</div>
