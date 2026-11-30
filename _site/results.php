<?include("header.php");?>

<main class="content">
	<section class="section-head">
		<div class="container">
			<div class="block">
				<h1 class="display page">Вы искали «Белые пионы» </h1>
			</div>
		</div>
	</section>

	<section class="section-catalog">
		<div class="wrap">
			<div class="catalog-options">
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
			</div>
			<div class="catalog grid per3 items">
<?include("goods.php");?>
			</div>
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