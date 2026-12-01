<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<section class="section-head indent-s<?= !empty($isSettingsPage) ? ' personal-settings-head' : '' ?>">
	<div class="wrap">
		<div class="block display page">
			<div class="subhead"><a href="/personal/" class="label">Личный кабинет</a></div>
			<h1><?=htmlspecialcharsbx($APPLICATION->GetTitle(false))?></h1>
		</div>
	</div>
</section>

<section class="section-text-item<?= !empty($isSettingsPage) ? ' personal-settings-page' : '' ?>" id="personal">
	<div class="wrap">
		<div class="container grid-gap col-3-8">
			<div class="col-3 column-contents">
				<?if (!empty($isSettingsPage)):?>
					<details class="personal-settings-nav" open>
						<summary class="body s">Настройки<svg class="icon s" aria-hidden="true"><use href="#arr-down"></use></svg></summary>
						<?include(__DIR__.'/_sidebar.php');?>
					</details>
				<?else:?>
					<?include(__DIR__.'/_sidebar.php');?>
				<?endif;?>
			</div>
			<div class="col-8 column-main">
