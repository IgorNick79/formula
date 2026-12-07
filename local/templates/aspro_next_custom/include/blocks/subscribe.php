	<section class="section-subscribe indent-null" id="newsletter">
		<div class="container grid-gap mb-column">
			<div class="flex col-7 display s beige">Подпишитесь на нашу рассылку, чтобы <br>быть в курсе наших новинок и акций!</div>
            <form action="/local/ajax/newsletter.php" method="post" class="form col-5" data-feedback-form data-feedback-consent>
                <?= bitrix_sessid_post() ?>
                <div class="flex mb-column">
                	<label class="hidden" for="email">Email для подписки</label>
                    <div class="inputbox floating-label-field">
                        <input type="email" id="email" name="EMAIL" class="input body m" placeholder="Ваш email" autocomplete="email" maxlength="255" required>
                        <span class="form-label" aria-hidden="true">Ваш email</span>
                    </div>
                    <button type="submit" class="button beige" disabled>Подписаться</button>
                </div>
                <label class="checkbox">
                    <input type="checkbox" name="agree" value="Y" required>
                    <span class="box top"></span>
                    <p class="body xs">
                        Даю <a href="/soglasie/" class="und" target="_blank">согласие на обработку персональных данных</a> и на получение рекламных рассылок в соответствии с <a href="/politika_konfidencialnosti/" class="und" target="_blank">Политикой конфиденциальности</a>
                    </p>
                </label>
                <p data-feedback-status role="status" hidden></p>
            </form>
		</div>
	</section>
