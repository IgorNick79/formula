<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$servicePath = $arParams['SERVICE_CONTENT_PATH'];
$service = require $_SERVER['DOCUMENT_ROOT'] . $servicePath . '/content.php';
$collage = $service['collage'] ?? [];
$intro = trim($arResult['PREVIEW_TEXT'] ?? '') !== ''
    ? $arResult['PREVIEW_TEXT']
    : htmlspecialcharsbx($service['intro'] ?? '');
?>
<div class="service-detail">
<section class="section-head">
		<div class="container grid-gap">
			<div class="block flex-column">
				<div class="subhead label beige">Услуги</div>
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
					<div class="im cover"><img src="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH . $image) ?>" alt=""></div>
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
					<div class="im gradient ar cover round-clip"><img src="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH . $image) ?>" alt=""></div>
					<div class="heading card"><?= $label ?></div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ($collage): ?>
	<section class="section-promo">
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
    [],
    ['MODE' => 'php', 'NAME' => 'Отзывы']
); ?>

	<?php if (!empty($service['faq'])): ?>
	<section class="section-faq">
		<div class="container">
			<div class="faq accordeon">
				<div class="head-title heading l">FAQ</div>
				<?php foreach ($service['faq'] as $index => [$question, $answer]): ?>
				<div class="tab-item<?= $index === 0 ? ' active' : '' ?>">
					<div class="flex space-between pointer heading m beige">
						<span><?= htmlspecialcharsbx($question) ?></span>
						<svg class="icon s open" viewBox="0 0 16 16" fill="none">
							<path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="#282828"/>
						</svg>
						<svg class="icon s close" viewBox="0 0 16 16" fill="none">
							<path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</div>
					<div class="block"><div class="inner">
						<div class="text editorial m<?= $index === 0 ? ' light' : '' ?>">
							<?= htmlspecialcharsbx($answer) ?>
						</div>
					</div></div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<section class="section-help" id="service-request">
		<div class="container grid-gap col-4-8">
			<div class="col-4">
				<div class="item flex-column first">
					<div class="heading l beige">Нужна помощь?</div>
					<div class="body s">Просто свяжитесь с нами и мы <br>с радостью поможем решить ваш вопрос.</div>
				</div>
				<div class="item flex-column">
					<div class="heading m">Справочная служба:</div>
					<div class="ui l">+7 (812) 317-08-00</div>
				</div>
				<div class="item flex-column">
					<div class="heading m">E-mail:</div>
					<div class="editorial m">info@formulabuketa.ru</div>
				</div>
			</div>
			<div class="col-4">
				<div data-feedback-inline="/local/ajax/feedback.php?kind=services"></div>
			</div>
		</div>
		<div class="wrap fill"></div>
	</section>
</div>
