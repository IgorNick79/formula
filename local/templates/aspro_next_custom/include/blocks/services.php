	<section class="section-services">
		<div class="container">
			<div class="slider" data-settings='{"slidesToShow":3,"infinite":false}' data-mobile='{"slidesToShow":1,"infinite":false}'>
				<div class="block-head flex">
					<div class="heading l flex-grow">Наш сервис для вас</div>
					<div class="all-link ui l">
						<a href="/services/" class="link-slide underline">
							<span>все <span class="desktop-only">наши</span> услуги</span>
						</a>
					</div>
					<div class="arr flex center prev"><svg class="icon"><use href="#icon-arr"></use></svg></div>
					<div class="arr flex center next"><svg class="icon"><use href="#icon-arr"></use></svg></div>
				</div>
				<div class="items gap beige ar-portrait">
					<a href="<?=htmlspecialcharsbx($arParams['INDIVIDUAL_URL'] ?? 'service_item.php')?>" class="item">
						<div class="im gradient cover round-clip"><img src="<?=SITE_TEMPLATE_PATH?>/images/services/service_individual.webp" alt=""></div>
						<div class="heading l">Подобрать индивидуальный букет</div>
					</a>
					<a href="/services/svadebnye-bukety-i-oformlenie/" class="item">
						<div class="im gradient cover round-clip"><img src="<?=SITE_TEMPLATE_PATH?>/images/services/service_wedding.webp" alt=""></div>
						<div class="heading l">Свадебное оформление под ключ</div>
					</a>
					<a href="/services/tsvety-v-dom/" class="item">
						<div class="im gradient cover round-clip"><img src="<?=SITE_TEMPLATE_PATH?>/images/services/service_home.webp" alt=""></div>
						<div class="heading l">Цветы для дома</div>
					</a>
					<a href="/services/Oformlenie_meropriyati/" class="item">
						<div class="im gradient cover round-clip"><img src="<?=SITE_TEMPLATE_PATH?>/images/services/service_events.webp" alt=""></div>
						<div class="heading l">Оформление мероприятий</div>
					</a>
				</div>
				<div style="clear:both;"></div>
			</div>
		</div>
	</section>
