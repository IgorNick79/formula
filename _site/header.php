<!doctype html>

<html lang="ru">
<head>
	<meta charset="UTF-8">
	<title>Формула Букета</title>

	<meta name="description" content="" />
	<meta property="og:type" content="website"/>

	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=PT+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">

	<link rel="stylesheet" href="css/global.css">
	<link rel="stylesheet" href="css/adaptives.css" media="screen and (min-width: 1000px) and (max-width: 1840px)">
	<link rel="stylesheet" href="css/mobile.css" media="screen and (max-width: 999px)">
	
	<meta name="viewport" content="width=device-width,initial-scale=1.0">
</head>
 
<?php if (!empty($body_class)): ?>
    <body class="<?=$body_class?>">
<?php else: ?>
    <body>
<?php endif; ?>

<!--noindex-->
	<svg xmlns="http://www.w3.org/2000/svg" style="display:none;">
		<symbol id="icon-search" viewBox="0 0 24 24" fill="none">
			<path d="M21.0078 21L17.0078 17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
			<rect x="2.75" y="2.75" width="16.5" height="16.5" rx="8.25" stroke="currentColor" stroke-width="1.5"/>
		</symbol>
		<symbol id="icon-user" viewBox="0 0 24 24" fill="none">
			<rect x="2.75" y="2.75" width="18.5" height="18.5" rx="9.25" stroke="currentColor" stroke-width="1.5"/>
			<path d="M8.95557 10C8.95557 11.6568 10.2987 13 11.9556 13C13.6124 13 14.9556 11.6568 14.9556 10C14.9556 8.34314 13.6124 7 11.9556 7C10.2987 7 8.95557 8.34314 8.95557 10Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
			<path d="M17.9556 19C17.9556 17.3432 15.2693 16 11.9556 16C8.64186 16 5.95557 17.3432 5.95557 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>
		<symbol id="icon-heart" viewBox="0 0 24 24">
			<path d="M20.4879 5.50292C20.0116 5.02645 19.4462 4.64848 18.8238 4.39061C18.2015 4.13273 17.5344 4 16.8607 4C16.187 4 15.52 4.13273 14.8976 4.39061C14.2752 4.64848 13.7098 5.02645 13.2335 5.50292L12.2452 6.4913L11.2568 5.50292C10.2948 4.54094 8.99005 4.0005 7.6296 4.0005C6.26914 4.0005 4.96441 4.54094 4.00242 5.50292C3.04044 6.46491 2.5 7.76964 2.5 9.1301C2.5 10.4906 3.04044 11.7953 4.00242 12.7573L4.99081 13.7457L12.2452 21L19.4995 13.7457L20.4879 12.7573C20.9644 12.281 21.3423 11.7156 21.6002 11.0932C21.8581 10.4708 21.9908 9.80377 21.9908 9.1301C21.9908 8.45642 21.8581 7.78935 21.6002 7.16699C21.3423 6.54463 20.9644 5.97917 20.4879 5.50292V5.50292Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>
		<symbol id="icon-cart" viewBox="0 0 24 24" fill="none">
			<path d="M21 6V20C21 20.5304 20.7893 21.0391 20.4142 21.4142C20.0391 21.7893 19.5304 22 19 22H5C4.46957 22 3.96086 21.7893 3.58579 21.4142C3.21071 21.0391 3 20.5304 3 20V6L6 2H18L21 6ZM3 6H21M16 10C16 11.0609 15.5786 12.0783 14.8284 12.8284C14.0783 13.5786 13.0609 14 12 14C10.9391 14 9.92172 13.5786 9.17158 12.8284C8.42143 12.0783 8 11.0609 8 10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>
		<symbol id="icon-arr" viewBox="0 0 32 32" fill="none">
			<path d="M18.75 8.5L11.25 16L18.75 23.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>
		<symbol id="icon-flower" viewBox="0 0 24 24" fill="none">
			<path d="M12.517 10.3667L11.6003 7.93333C11.4871 7.64444 11.4306 7.34444 11.4306 7.03333C11.4306 6.34444 11.7927 6 12.517 6C13.2186 6 13.5694 6.33333 13.5694 7C13.5694 7.36667 13.5129 7.67778 13.3997 7.93333L12.517 10.3667ZM11.0571 11.1333L8.4429 10.6667C8.11471 10.6111 7.79218 10.4833 7.47531 10.2833C7.15844 10.0833 7 9.83889 7 9.55C7 9.38333 7.04527 9.21111 7.1358 9.03333C7.22634 8.84444 7.35082 8.68889 7.50926 8.56667C7.6677 8.43333 7.83745 8.36667 8.01852 8.36667C8.44856 8.36667 8.89558 8.63333 9.35957 9.16667L11.0571 11.1333ZM13.9769 11.1333L15.6744 9.16667C15.8668 8.94444 16.0818 8.75556 16.3194 8.6C16.5684 8.44444 16.7948 8.36667 16.9985 8.36667C17.1795 8.36667 17.3436 8.43333 17.4907 8.56667C17.6492 8.68889 17.7737 8.84444 17.8642 9.03333C17.9547 9.21111 18 9.38333 18 9.55C18 9.73889 17.9264 9.91667 17.7793 10.0833C17.6322 10.2389 17.4455 10.3667 17.2191 10.4667C17.0041 10.5667 16.7834 10.6333 16.5571 10.6667L13.9769 11.1333ZM12.517 13.2333C12.1662 13.2333 11.8663 13.1167 11.6173 12.8833C11.3796 12.65 11.2608 12.3556 11.2608 12C11.2608 11.6556 11.3796 11.3667 11.6173 11.1333C11.8663 10.8889 12.1662 10.7667 12.517 10.7667C12.8678 10.7667 13.162 10.8889 13.3997 11.1333C13.6487 11.3667 13.7731 11.6556 13.7731 12C13.7731 12.3444 13.6487 12.6389 13.3997 12.8833C13.162 13.1167 12.8678 13.2333 12.517 13.2333ZM8.00154 15.6333C7.80916 15.6333 7.63374 15.5722 7.47531 15.45C7.32819 15.3167 7.20936 15.1556 7.11883 14.9667C7.03961 14.7778 7 14.6056 7 14.45C7 14.1611 7.15844 13.9167 7.47531 13.7167C7.79218 13.5167 8.11471 13.3889 8.4429 13.3333L11.0571 12.8667L9.35957 14.8333C8.90689 15.3667 8.45422 15.6333 8.00154 15.6333ZM16.9815 15.6333C16.7778 15.6333 16.5571 15.5556 16.3194 15.4C16.0818 15.2333 15.8668 15.0444 15.6744 14.8333L13.9769 12.8667L16.5571 13.3333C16.8853 13.3889 17.2078 13.5167 17.5247 13.7167C17.8416 13.9167 18 14.1611 18 14.45C18 14.7056 17.9038 14.9667 17.7114 15.2333C17.5303 15.5 17.287 15.6333 16.9815 15.6333ZM12.517 18C11.7927 18 11.4306 17.6222 11.4306 16.8667C11.4306 16.7333 11.4475 16.6 11.4815 16.4667C11.5154 16.3333 11.555 16.2 11.6003 16.0667L12.517 13.6333L13.3997 16.0667C13.4563 16.2111 13.4959 16.3611 13.5185 16.5167C13.5525 16.6611 13.5694 16.8111 13.5694 16.9667C13.5694 17.6556 13.2186 18 12.517 18Z" fill="currentColor"/>
		</symbol>
		<symbol id="icon-close" viewBox="0 0 24 24" fill="none">
			<path d="M17.1903 6.11224C17.4832 5.81941 17.958 5.81938 18.2509 6.11224C18.5436 6.40513 18.5437 6.87994 18.2509 7.17279L13.2421 12.1806L18.2509 17.1894C18.5435 17.4821 18.5433 17.957 18.2509 18.2499C17.958 18.5428 17.4823 18.5428 17.1894 18.2499L12.1806 13.2411L7.17276 18.2499C6.87987 18.5428 6.4051 18.5428 6.11222 18.2499C5.81969 17.957 5.81947 17.4822 6.11222 17.1894L11.12 12.1806L6.11222 7.17279C5.81934 6.87992 5.81939 6.40514 6.11222 6.11224C6.40511 5.81936 6.87987 5.81935 7.17276 6.11224L12.1816 11.1201L17.1903 6.11224Z" fill="currentColor"/>
		</symbol>
		<symbol id="arr-down" viewBox="0 0 16 16" fill="none">
			<path d="M13 6L8 11L3 6" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
		</symbol>

		<symbol id="icon-plus" viewBox="0 0 24 24" fill="none">
			<path d="M11.9951 5.25488C12.4092 5.25495 12.7451 5.59077 12.7451 6.00488V11.25H18C18.4142 11.25 18.75 11.5858 18.75 12C18.75 12.4142 18.4142 12.75 18 12.75H12.7451V18.0049C12.7451 18.4191 12.4093 18.7548 11.9951 18.7549C11.5809 18.7549 11.2451 18.4191 11.2451 18.0049V12.75H6C5.58579 12.75 5.25 12.4142 5.25 12C5.25 11.5858 5.58579 11.25 6 11.25H11.2451V6.00488C11.2452 5.59072 11.5809 5.25488 11.9951 5.25488Z" fill="#282828"/>
		</symbol>

		<symbol id="view-grid" viewBox="0 0 24 24" fill="none">
			<rect x="2.65" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="8.15" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="13.65" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="19.15" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="2.65" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="8.15" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="13.65" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="19.15" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="2.65" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="8.15" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="13.65" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="19.15" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="2.65" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="8.15" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="13.65" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
			<rect x="19.15" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
		</symbol>
		<symbol id="view-default" viewBox="0 0 24 24" fill="none">
			<path d="M3 4C3 4.55228 3.44772 5 4 5C4.55228 5 5 4.55228 5 4C5 3.44772 4.55228 3 4 3C3.44772 3 3 3.44772 3 4Z" stroke="currentColor" stroke-width="2"/>
			<path d="M11 4C11 4.55228 11.4477 5 12 5C12.5523 5 13 4.55228 13 4C13 3.44772 12.5523 3 12 3C11.4477 3 11 3.44772 11 4Z" stroke="currentColor" stroke-width="2"/>
			<path d="M19 4C19 4.55228 19.4477 5 20 5C20.5523 5 21 4.55228 21 4C21 3.44772 20.5523 3 20 3C19.4477 3 19 3.44772 19 4Z" stroke="currentColor" stroke-width="2"/>
			<path d="M3 12C3 12.5523 3.44772 13 4 13C4.55228 13 5 12.5523 5 12C5 11.4477 4.55228 11 4 11C3.44772 11 3 11.4477 3 12Z" stroke="currentColor" stroke-width="2"/>
			<path d="M11 12C11 12.5523 11.4477 13 12 13C12.5523 13 13 12.5523 13 12C13 11.4477 12.5523 11 12 11C11.4477 11 11 11.4477 11 12Z" stroke="currentColor" stroke-width="2"/>
			<path d="M19 12C19 12.5523 19.4477 13 20 13C20.5523 13 21 12.5523 21 12C21 11.4477 20.5523 11 20 11C19.4477 11 19 11.4477 19 12Z" stroke="currentColor" stroke-width="2"/>
			<path d="M3 20C3 20.5523 3.44772 21 4 21C4.55228 21 5 20.5523 5 20C5 19.4477 4.55228 19 4 19C3.44772 19 3 19.4477 3 20Z" stroke="currentColor" stroke-width="2"/>
			<path d="M11 20C11 20.5523 11.4477 21 12 21C12.5523 21 13 20.5523 13 20C13 19.4477 12.5523 19 12 19C11.4477 19 11 19.4477 11 20Z" stroke="currentColor" stroke-width="2"/>
			<path d="M19 20C19 20.5523 19.4477 21 20 21C20.5523 21 21 20.5523 21 20C21 19.4477 20.5523 19 20 19C19.4477 19 19 19.4477 19 20Z" stroke="currentColor" stroke-width="2"/>
		</symbol>
	</svg>
<!--/noindex-->

<header class="header">
	<div class="topline">
		<div class="wrap">
			<div class="columns">
				<div class="slogan ui meta">Премиальные букеты с доставкой по Санкт-Петербургу</div>
				<div class="phone ui l"><a href="tel:88123170800">+7 (812) 317-08-00</a></div>
				<button data-popup="callback" class="button sm beige"><span>Заказать звонок</span></button>
			</div>
		</div>
	</div>
	<div class="main">
		<div class="wrap">
			<a href="/_site/" class="logo">
				<svg><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/logo.svg#logo"></use></svg>
				<svg class="compact"><use href="/local/templates/aspro_next_custom/assets/site-reference/sprites/logo.svg#logo-compact"></use></svg>
			</a>
			<nav class="menu flex center flex-grow ui">
				<ul>
					<li data-menu="menu-catalog" aria-expanded="false" aria-controls="menu-catalog"><a href="catalog.php" class="link-slide"><span>Каталог</span></a></li>
					<li data-menu="menu-collection" aria-expanded="false" aria-controls="menu-collection"><a href="collection.php" class="link-slide"><span>Коллекции</span></a></li>
					<li><a href="actions.php" class="link-slide"><span>Акции</span></a></li>
					<li><a href="#" class="link-slide"><span>Подарочная карта</span></a></li>
					<li><a href="blog.php" class="link-slide"><span>Журнал</span></a></li>
					<li><a href="#" class="link-slide"><span>Для бизнеса</span></a></li>
					<li><a href="#" class="link-slide"><span>О нас</span></a></li>
					<li><a href="contacts.php" class="link-slide"><span>Наши салоны</span></a></li>
				</ul>
			</nav>
			<div class="icons">
				<button type="button" aria-label="Поиск" class="search-trigger">
					<svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg>
				</button>
				<a href="/profile" aria-label="Профиль">
					<svg class="icon" aria-hidden="true"><use href="#icon-user"></use></svg>
				</a>
				<a href="/favorites" aria-label="Избранное">
					<svg class="icon" aria-hidden="true"><use href="#icon-heart"></use></svg>
				</a>
				<a href="/cart" aria-label="Корзина" class="cart-trigger">
					<svg class="icon" aria-hidden="true"><use href="#icon-cart"></use></svg>
				</a>
			</div>
		</div>
	</div>
</header>

<div class="mega-menu" id="menu-catalog" aria-hidden="true">
	<div class="column-main flex-column links-slides underline">
		<div class="block-head heading l">
			<div class="items columns same">
				<div class="item"><a href="#">Витрина</a></div>
				<div class="item"><a href="#">Популярные</a></div>
				<div class="item"><a href="#">Новинки</a></div>
			</div>
		</div>
		<div class="block-main border flex-grow">
			<div class="items columns same">
				<div class="item">
					<div class="ui l beige">Найти букет по поводу</div>
					<ul class="flex-column heading l">
						<li><a href="#">День рождения</a></li>
						<li><a href="#">Свадьба</a></li>
						<li><a href="#">Юбилей</a></li>
						<li><a href="#">Романтика</a></li>
						<li><a href="#">Корпоративный</a></li>
						<li><a href="#">Просто так</a></li>
					</ul>
				</div>
				<div class="item">
					<div class="ui l beige">Найти букет по цветку</div>
					<ul class="flex-column heading l">
						<li><a href="#">Роза</a></li>
						<li><a href="#">Пион</a></li>
						<li><a href="#">Тюльпан</a></li>
						<li><a href="#">Гортензия</a></li>
						<li><a href="#">Французская роза</a></li>
						<li><a href="#">Ранункулюс</a></li>
					</ul>
				</div>
				<div class="item">
					<div class="ui l beige">Аксессуары и подарки</div>
					<ul class="flex-column heading l">
						<li><a href="#"><span>Подарочная карта</span></a></li>
						<li><a href="#"><span>Воздушные шары</span></a></li>
						<li><a href="#"><span>Вазы</span></a></li>
					</ul>
				</div>
			</div>
		</div>
		<div class="block-all border">
			<div class="items ui l"><a href="catalog.php"><span>Весь каталог</span></a></div>
		</div>
	</div>
	<div class="column-goods slider dots dots-white white">
		<div class="items">
			<div class="item ar">
				<div class="im fill cover"><img src="/local/templates/aspro_next_custom/images/6.webp" alt=""></div>
				<div class="flex-column">
					<div class="display m">Букет «Малиновый каприз»</div>
					<div class="label">Зефирная коллекция</div>
					<div class="data price-s">25 597 ₽</div>
				</div>
			</div>
			<div class="item ar">
				<div class="im fill cover"><img src="/local/templates/aspro_next_custom/images/6.webp" alt=""></div>
				<div class="flex-column">
					<div class="display m">Букет «Малиновый каприз»</div>
					<div class="label">Зефирная коллекция</div>
					<div class="data price-s">25 597 ₽</div>
				</div>
			</div>
			<div class="item ar">
				<div class="im fill cover"><img src="/local/templates/aspro_next_custom/images/6.webp" alt=""></div>
				<div class="flex-column">
					<div class="display m">Букет «Малиновый каприз»</div>
					<div class="label">Зефирная коллекция</div>
					<div class="data price-s">25 597 ₽</div>
				</div>
			</div>
		</div>
		<div class="arrows">
			<button type="button" class="arr flex center prev" aria-label="Предыдущий слайд">
				<svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
			</button>
			<button type="button" class="arr flex center next" aria-label="Следующий слайд">
				<svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
			</button>
		</div>
	</div>
</div>
<div class="mega-menu" id="menu-collection" aria-hidden="true">
	<div class="column-images tone">
		<div class="items gradient">
			<div class="item ar" data-default="/local/templates/aspro_next_custom/images/6.webp">
				<div class="im item-a active fill cover">
					<img src="/local/templates/aspro_next_custom/assets/collection/collection-04-·-Коллекция-Luxury.webp" alt="">
					<div class="flex-column white">
						<div class="display compact">Лето</div>
						<div class="body m">Букет из одного любимца — простой, искренний и безупречный</div>
					</div>
				</div>
				<div class="im item-b fill cover">
					<img alt="">
					<div class="flex-column white">
						<div class="display compact"></div>
						<div class="body m">Букет из одного любимца — простой, искренний и безупречный</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="column-main flex-column links-slides underline">
		<div class="block-main flex-grow">
			<div class="items columns same">
				<div class="item">
					<div class="ui l beige">Коллекции</div>
					<ul class="flex-column heading l">
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-01-·-Лето.webp"><a href="category.php">Лето</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-02-·-1-сентября.webp"><a href="category.php">1 сентября</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-04-·-Коллекция-Luxury.webp"><a href="category.php">Коллекция Luxury</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-05-·-Коллекция-Лайт.webp"><a href="category.php">Коллекция Лайт</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-06-·-Русский-букет.webp"><a href="category.php">Русский букет</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-03-·-Букет-невесты.webp"><a href="category.php">Букет невесты</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-07-·-Зефирная-коллекция.webp"><a href="category.php">Зефирная коллекция</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-08-·-Авторские-букеты.webp"><a href="category.php">Авторские букеты</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-09-·-Монобукеты-с-розой.webp"><a href="category.php">Монобукеты с розой</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-10-·-Монобукеты-с-пионом.webp"><a href="category.php">Монобукеты с пионом</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-11-·-Луковичные-в-воске.webp"><a href="category.php">Луковичные в воске</a></li>
					</ul>
				</div>
				<div class="item">
					<div class="ui l beige">Композиции</div>
					<ul class="flex-column heading l">
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-12-·-Цветочные.webp"><a href="category.php">Цветочные</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/site-reference/assets/collection/collection-13-·-Интерьерные.webp"><a href="category.php">Интерьерные</a></li>
						<li data-src="/local/templates/aspro_next_custom/assets/collection/collection-14-·-Комната-цветов.webp"><a href="category.php">Комната цветов</a></li>
					</ul>
				</div>
				<div class="item">
				</div>
			</div>
		</div>
		<div class="block-all border">
			<div class="items ui l"><a href="collection.php">Все коллекции</a></div>
		</div>
	</div>
</div>

<div class="search-lay">
	<div class="container grid-gap">
		<div class="search-box">
			<form action="#" class="search-block search-form">
				<button type="submit" class="search-icon icon-left" aria-label="Искать">
					<svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg>
				</button>
				<div class="form-item"><input type="text" name="query" value="<?= htmlspecialchars($_GET['query'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="input body l"></div>
				<button class="search-icon icon-right search-trigger" aria-label="Закрыть поиск">
					<svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg>
				</button>
			</form>
			<?if (!empty($_GET["query"])):?>
			<div class="search-block heading s">
				<p>По запросу «<?= htmlspecialchars($_GET['query'] ?? '', ENT_QUOTES, 'UTF-8') ?>» ничего не нашлось — но мы точно найдём что-то для вас</p>
			</div>
			<div class="search-block search-help columns same">
				<div class="item">
					<div class="heading l beige">Нужна помощь с выбором?</div>
					<div class="body s">Просто свяжитесь с нами и мы с радостью поможем найти <br>ваш идеальный букет</div>
					<div class="columns same ui l">
						<div class="help-item">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M18.4595 14.0637C18.2681 13.8713 18.0407 13.7186 17.7904 13.6144C17.54 13.5102 17.2716 13.4566 17.0004 13.4566C16.7293 13.4566 16.4609 13.5102 16.2105 13.6144C15.9602 13.7186 15.7328 13.8713 15.5414 14.0637L14.5458 15.0614C13.4248 14.3485 12.3863 13.5131 11.4492 12.5707C10.5087 11.6316 9.67507 10.5909 8.96364 9.46761L9.95923 8.46995C10.1513 8.27819 10.3036 8.05032 10.4076 7.79943C10.5116 7.54853 10.5651 7.27953 10.5651 7.00787C10.5651 6.7362 10.5116 6.4672 10.4076 6.21631C10.3036 5.96541 10.1513 5.73755 9.95923 5.54578L8.01612 3.60551C7.82745 3.41244 7.60198 3.25935 7.3531 3.15533C7.10422 3.05132 6.83701 2.99851 6.56736 3.00003C6.29579 2.99937 6.02678 3.05252 5.77578 3.15643C5.52479 3.26034 5.29678 3.41296 5.10488 3.60551L4.17108 4.53436C3.726 5.0139 3.39382 5.5873 3.19895 6.2124C3.00409 6.83751 2.95149 7.49842 3.04504 8.14657C3.26475 10.7267 4.95382 13.8298 7.55608 16.4443C10.1583 19.0589 13.2893 20.7446 15.8641 20.9923C16.0562 21.0026 16.2487 21.0026 16.4409 20.9923C16.9951 21.0156 17.5484 20.9278 18.0684 20.734C18.5883 20.5403 19.0645 20.2445 19.4688 19.8639L20.3957 18.9282C20.5879 18.7359 20.7402 18.5074 20.8439 18.2559C20.9476 18.0043 21.0006 17.7348 21 17.4626C21.0015 17.1924 20.9488 16.9247 20.845 16.6753C20.7412 16.4259 20.5884 16.1999 20.3957 16.0109L18.4595 14.0637Z" stroke="#C59D76" stroke-width="1.5"/>
							</svg>
							<p>+7 (812) 317-08-00</p>
							<div>
								<a href="#" class="link-slide underline">
									<span>Обратный звонок</span>
								</a>
							</div>
						</div>
						<div class="help-item">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M18 5C20.0711 5 21.75 6.67893 21.75 8.75V15.75C21.75 17.8211 20.0711 19.5 18 19.5H6C3.92893 19.5 2.25 17.8211 2.25 15.75V8.75C2.25 6.67893 3.92893 5 6 5H18ZM12.0615 13.4316L11.75 13.5742L11.4385 13.4316L3.75 9.91602V15.75C3.75 16.9926 4.75736 18 6 18H18C19.2426 18 20.25 16.9926 20.25 15.75V9.6875L12.0615 13.4316ZM6 6.5C4.91498 6.5 4.00917 7.26798 3.79688 8.29004L11.75 11.9258L20.1494 8.08594C19.866 7.16759 19.0114 6.5 18 6.5H6Z" fill="#C59D76"/>
							</svg>
							<p>info@formulabuketa.ru</p>
							<div>
								<a href="#" class="link-slide underline">
									<span>Задать вопрос</span>
								</a>
							</div>
						</div>
					</div>
				</div>
				<div class="item individual">
					<div class="im cover"><img src="/local/templates/aspro_next_custom/images/2.webp" alt=""></div>
					<div class="flex-column flex-grow space-between">
						<div class="heading l beige">Индивидуальный букет <br>по вашим пожеланиям</div>
						<div class="ui l">
							<a href="#" class="link-slide underline">
								<span>Составить букет</span>
							</a>
						</div>
					</div>
				</div>
			</div>
			<div class="search-block search-goods">
				<div class="search-title ui l beige">Товары</div>
				<div class="catalog items grid per3">
					<div class="item">
						<div class="image ar round-clip">
							<button type="button" class="fav flex center"
							        aria-label="Добавить в избранное"
							        aria-pressed="false">
							  <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
							</button>
							<div class="im cover"><img src="/local/templates/aspro_next_custom/images/2.webp" alt=""></div>
						</div>
						<div class="text">
							<div class="heading card"><a href="#">Букет «Ягодный зефир»</a></div>
							<div class="label beige"><a href="#">Зефирная коллекция</a></div>
							<div class="size">XL</div>
							<div class="data price-s">29 740 &#8381;</div>
						</div>
					</div>
					<div class="item">
						<div class="image ar round-clip">
							<button type="button" class="fav flex center"
							        aria-label="Добавить в избранное"
							        aria-pressed="false">
							  <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
							</button>
							<div class="im cover"><img src="/local/templates/aspro_next_custom/images/2.webp" alt=""></div>
						</div>
						<div class="text">
							<div class="heading card"><a href="#">Букет «Ягодный зефир»</a></div>
							<div class="label beige"><a href="#">Зефирная коллекция</a></div>
							<div class="size">XL</div>
							<div class="data price-s">29 740 &#8381;</div>
						</div>
					</div>
					<div class="item">
						<div class="image ar round-clip">
							<button type="button" class="fav flex center"
							        aria-label="Добавить в избранное"
							        aria-pressed="false">
							  <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
							</button>
							<div class="im cover"><img src="/local/templates/aspro_next_custom/images/2.webp" alt=""></div>
						</div>
						<div class="text">
							<div class="heading card"><a href="#">Букет «Ягодный зефир»</a></div>
							<div class="label beige"><a href="#">Зефирная коллекция</a></div>
							<div class="size">XL</div>
							<div class="data price-s">29 740 &#8381;</div>
						</div>
					</div>
				</div>
				<div class="all-link ui l">
					<a href="#" class="link-slide underline">
						<span>посмотреть все букеты (124)</span>
					</a>
				</div>
			</div>
			<?else:?>
			<div class="search-block search-goods">
				<div class="search-title ui l beige">Вам могут понравиться</div>
				<div class="catalog items grid per3">
					<div class="item">
						<div class="image round-clip">
							<button type="button" class="fav flex center"
							        aria-label="Добавить в избранное"
							        aria-pressed="false">
							  <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
							</button>
							<div class="im cover"><img src="/local/templates/aspro_next_custom/images/2.webp" alt=""></div>
						</div>
						<div class="text">
							<div class="heading card"><a href="#">Букет «Ягодный зефир»</a></div>
							<div class="label beige"><a href="#">Зефирная коллекция</a></div>
							<div class="size">XL</div>
							<div class="data price-s">29 740 &#8381;</div>
						</div>
					</div>
					<div class="item">
						<div class="image round-clip">
							<button type="button" class="fav flex center"
							        aria-label="Добавить в избранное"
							        aria-pressed="false">
							  <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
							</button>
							<div class="im cover"><img src="/local/templates/aspro_next_custom/images/2.webp" alt=""></div>
						</div>
						<div class="text">
							<div class="heading card"><a href="#">Букет «Ягодный зефир»</a></div>
							<div class="label beige"><a href="#">Зефирная коллекция</a></div>
							<div class="size">XL</div>
							<div class="data price-s">29 740 &#8381;</div>
						</div>
					</div>
					<div class="item">
						<div class="image round-clip">
							<button type="button" class="fav flex center"
							        aria-label="Добавить в избранное"
							        aria-pressed="false">
							  <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
							</button>
							<div class="im cover"><img src="/local/templates/aspro_next_custom/images/2.webp" alt=""></div>
						</div>
						<div class="text">
							<div class="heading card"><a href="#">Букет «Ягодный зефир»</a></div>
							<div class="label beige"><a href="#">Зефирная коллекция</a></div>
							<div class="size">XL</div>
							<div class="data price-s">29 740 &#8381;</div>
						</div>
					</div>
				</div>
				<div class="all-link ui l">
					<a href="#" class="link-slide underline">
						<span>посмотреть все букеты (124)</span>
					</a>
				</div>
			</div>
			<div class="search-block search-often">
				<div class="search-title ui l beige">Часто ищут</div>
				<ul>
					<li><a href="#">роза одна</a></li>
					<li><a href="#">одна роза</a></li>
					<li><a href="#">роза</a></li>
					<li><a href="#">розы</a></li>
				</ul>
			</div>
			<?endif?>
		</div>
	</div>
</div>


<div class="cart-panel">
	<div class="panel-top flex space-between">
		<div class="heading l">Ваша корзина</div>
		<div class="icons flex">
			<svg  class="icon pointer cart-trigger" aria-hidden="true" viewBox="0 0 24 24" fill="none">
				<path d="M20.4697 2.46966C20.7626 2.17677 21.2373 2.17678 21.5302 2.46966C21.823 2.76256 21.8231 3.23734 21.5302 3.53021L13.0605 11.9999L21.5302 20.4697C21.8229 20.7626 21.823 21.2374 21.5302 21.5302C21.2374 21.823 20.7626 21.8229 20.4697 21.5302L11.9999 13.0605L3.53022 21.5302C3.23733 21.8229 2.7625 21.823 2.46967 21.5302C2.17685 21.2374 2.17697 20.7626 2.46967 20.4697L10.9394 11.9999L2.46967 3.53021C2.17678 3.23732 2.17678 2.76256 2.46967 2.46966C2.76256 2.17678 3.23733 2.17677 3.53022 2.46966L11.9999 10.9394L20.4697 2.46966Z" fill="#333333"/>
			</svg>
			<svg class="icon share pointer" viewBox="0 0 24 24" fill="none">
				<path d="M9 13.5L15 16.5M15 7.5L9 10.5M18 21C16.3431 21 15 19.6569 15 18C15 16.3431 16.3431 15 18 15C19.6569 15 21 16.3431 21 18C21 19.6569 19.6569 21 18 21ZM6 15C4.34315 15 3 13.6569 3 12C3 10.3431 4.34315 9 6 9C7.65685 9 9 10.3431 9 12C9 13.6569 7.65685 15 6 15ZM18 9C16.3431 9 15 7.65685 15 6C15 4.34315 16.3431 3 18 3C19.6569 3 21 4.34315 21 6C21 7.65685 19.6569 9 18 9Z" stroke="#282828" stroke-linecap="round" stroke-linejoin="round"/>
			</svg>
		</div>
	</div>
	<div class="panel-main flex-grow">
		<div class="cart-items">
			<div class="item">
				<div class="im round-clip cover ar"><img src="/local/templates/aspro_next_custom/images/6.webp" alt=""></div>
				<div class="flex-grow">
					<div class="title flex">
						<div class="heading s">Букет «Белая сакура»</div>
						<div class="size white flex center">M</div>
					</div>
					<div class="label beige">Зефирная коллекция</div>
					<div class="action flex center space-between">
						<div class="quantity flex center">
							<svg class="icon s minus" viewBox="0 0 16 16" fill="none">
								<path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="#282828"/>
							</svg>
							<input type="text" value="1" class="input body s" autocomplete="off">
							<svg class="icon s plus" viewBox="0 0 16 16" fill="none">
								<path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</div>
						<div class="flex body s">
							<span class="muted">35 240 ₽</span>
							<span>21 135 ₽</span>
						</div>
					</div>
				</div>
			</div>
			<div class="item">
				<div class="im round-clip cover ar"><img src="/local/templates/aspro_next_custom/images/6.webp" alt=""></div>
				<div class="flex-grow">
					<div class="title flex">
						<div class="heading s">Букет «Белая сакура»</div>
						<div class="size white flex center">M</div>
					</div>
					<div class="label beige">Зефирная коллекция</div>
					<div class="action flex center space-between">
						<div class="quantity flex center">
							<svg class="icon s minus" viewBox="0 0 16 16" fill="none">
								<path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="#282828"/>
							</svg>
							<input type="text" value="1" class="input body s" autocomplete="off">
							<svg class="icon s plus" viewBox="0 0 16 16" fill="none">
								<path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</div>
						<div class="flex body s">
							<span class="muted">35 240 ₽</span>
							<span>21 135 ₽</span>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="block-total flex-column">
			<div class="item flex space-between">
				<div class="label strong">доставка</div>
				<div class="body s">0 ₽</div>
			</div>
			<div class="item flex space-between beige">
				<div class="label strong">персональная скидка 5%</div>
				<div class="body s">— 2 105 ₽</div>
			</div>
			<div class="item flex space-between total">
				<div class="label strong">Итого</div>
				<div class="flex center">
					<div class="body s muted">18 240 ₽</div>
					<div class="data price-s">51 195 ₽</div>
				</div>
			</div>
		</div>
		<div class="product-set">
			<div class="tab-nav flex center space-between">
				<ul class="flex label strong beige">
					<li class="active">Добавить шары</li>
					<li>вазы</li>
				</ul>
				<div class="arrows flex center">
					<button type="button" class="arr flex center prev" aria-label="Предыдущий слайд">
						<svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
					</button>
					<div class="body legal">1 из 5</div>
					<button type="button" class="arr flex center next" aria-label="Следующий слайд">
						<svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
					</button>
				</div>
			</div>
			<div class="tab-data">
				<div class="item">
					<div class="im cover ar"><img src="/local/templates/aspro_next_custom/images/7.webp" alt=""></div>
					<div class="text flex-grow">
						<div class="heading m">Сет «Барби»</div>
						<div class="price s">1 150 ₽</div>
					</div>
					<div class="icons flex">
						<button type="button" class="fav flex center"
						        aria-label="Добавить в избранное"
						        aria-pressed="false">
						  <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
						</button>
						<button type="button" class="plus flex center"
						        aria-label="Добавить в заказ"
						        aria-pressed="false">
						  <svg class="icon" aria-hidden="true"><use href="#icon-plus"></use></svg>
						</button>
					</div>
				</div>
			</div>
		</div>
		<form action="#" method="get" class="form flex round-clip md promocode">
			<div class="flex-grow inputbox"><input type="text" name="promo" class="input" placeholder="Промокод" autocomplete="off"></div>
            <button type="submit" class="button white">Применить</button>
		</form>
	</div>
	<div class="panel-bottom">
		<a href="#" class="button long l beige">Оформить заказ</a>
	</div>
</div>