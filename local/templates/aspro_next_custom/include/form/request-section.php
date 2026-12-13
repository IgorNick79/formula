<section class="about-request" id="<?=htmlspecialcharsbx($requestId)?>">
    <div class="about-wrap grid-gap about-request-grid">
        <div class="col-3">
            <h2 class="heading l beige">Отправить заявку</h2>
            <p class="body s">Расскажите, что вы задумали: букет, оформление события или подарок, даже если пока это только настроение. Мы перезвоним, ответим на вопросы и вместе продумаем все детали.</p>
            <h3 class="heading m">Справочная служба:</h3>
            <a class="ui l" href="tel:+78123170800">+7 (812) 317-08-00</a>
            <h3 class="heading m">E-mail:</h3>
            <a class="editorial m" href="mailto:info@formulabuketa.ru">info@formulabuketa.ru</a>
            <p class="editorial m">или будем рады вас видеть в любом из <a class="link-slide underline editorial m" href="<?=htmlspecialcharsbx($requestSalonsUrl)?>">наших салонов</a></p>
        </div>
        <div data-feedback-inline="<?=SITE_DIR?>local/ajax/feedback.php?kind=about" class="about-request-form"></div>
    </div>
</section>
