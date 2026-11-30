<?
$body_class = "has-hero show-search";
?>
<?include("header.php");?>

<main class="content">
	<section class="section-image indent-null">
		<div class="wrap">
			<div class="block">
				<div class="im cover"><img src="/local/templates/aspro_next_custom/images/13.webp" alt=""></div>
				<div class="text">
					<h1 class="display xl">Каталог цветов</h1>
				</div>
			</div>
		</div>
	</section>
	<section class="section-breadcrumbs indent-null">
		<div class="wrap">
			<ul>
				<li><a href="#">Формула Букета</a></li>
				<li><span>Каталог цветов</span></li>
			</ul>
		</div>
	</section>

	<section class="section-catalog">
		<div class="wrap">
			<div class="block-links">
				<ul class="flex center ui xl">
					<li class="active"><span>Все букеты</span></li>
					<li><a href="#" class="link-slide underline"><span>Лето</span></a></li>
					<li><a href="#" class="link-slide underline"><span>1 сентября</span></a></li>
					<li><a href="#" class="link-slide underline"><span>Букет невесты</span></a></li>
					<li><a href="#" class="link-slide underline"><span>Коллекция Luxury</span></a></li>
					<li><a href="#" class="link-slide underline"><span>Лето</span></a></li>
					<li><a href="#" class="link-slide underline"><span>1 сентября</span></a></li>
					<li><a href="#" class="link-slide underline"><span>Букет невесты</span></a></li>
					<li><a href="#" class="link-slide underline"><span>Коллекция Luxury</span></a></li>
					<li><a href="#" class="link-slide underline"><span>Лето</span></a></li>
					<li><a href="#" class="link-slide underline"><span>1 сентября</span></a></li>
					<li><a href="#" class="link-slide underline"><span>Букет невесты</span></a></li>
					<li><a href="#" class="link-slide underline"><span>Коллекция Luxury</span></a></li>
				</ul>
			</div>
			<div class="block-filters flex">
				<div class="filters flex-grow ui l">
					<div class="item">
						<div class="title">Повод</div>
						<svg class="icon s"><use href="#arr-down"></use></svg>
					</div>
					<div class="item">
						<div class="title">Кому</div>
						<svg class="icon s"><use href="#arr-down"></use></svg>
					</div>
					<div class="item">
						<div class="title">Стоимость</div>
						<div class="circ flex center label strong">1</div>
						<svg class="icon s"><use href="#arr-down"></use></svg>
					</div>
					<div class="item">
						<div class="title">Цвет</div>
						<svg class="icon s"><use href="#arr-down"></use></svg>
					</div>
					<div class="item">
						<div class="title">Цветы</div>
						<svg class="icon s"><use href="#arr-down"></use></svg>
					</div>
					<div class="item">
						<div class="title">Размер</div>
						<svg class="icon s"><use href="#arr-down"></use></svg>
					</div>
					<div class="item">
						<div class="title">Наличие</div>
						<svg class="icon s"><use href="#arr-down"></use></svg>
					</div>
				</div>
				<div class="count label">Всего 240 букетов</div>
				<div class="sort ui l">
					<label class="flex">Сортировать по:</label>
					<div class="item">
						<div class="title">популярности</div>
						<svg class="icon s"><use href="#arr-down"></use></svg>
					</div>
				</div>
			</div>
			<div class="block-tags flex space-between">
				<ul class="tags ui l">
					<li><a href="#">8 марта</a></li>
					<li><a href="#">Свадьба</a></li>
					<li><a href="#">Акции</a></li>
					<li><a href="#">Новинки</a></li>
				</ul>
				<div class="viewtype flex">
					<div class="item" data-view="grid">
						 <svg class="icon" aria-hidden="true"><use href="#view-grid"></use></svg>
					</div>
					<div class="item active" data-view="default">
						 <svg class="icon" aria-hidden="true"><use href="#view-default"></use></svg>
					</div>
				</div>
			</div>
<?include("goods.php");?>
			<div class="pagination">
				<div class="pageline flex space-between">
					<a href="#" class="page-prev ui l">
						<svg class="icon s"><use href="#icon-arr"></use></svg>
						<span>Назад</span>
					</a>
					<div class="pagemore heading s">Показать еще 18 из 90</div>
					<a href="#" class="page-next ui l">
						<span>Вперед</span>
						<svg class="icon s"><use href="#icon-arr"></use></svg>
					</a>
				</div>
				<ul class="ui l">
					<li class="active"><a href="#">1</a></li>
					<li><a href="#">2</a></li>
					<li><a href="#">3</a></li>
					<li><span class="dots">...</span></li>
					<li><a href="#">5</a></li>
				</ul>
			</div>
		</div>
	</section>

<?include("spoiler.php");?>

</main>

<?include("footer.php");?>