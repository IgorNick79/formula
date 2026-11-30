	<section class="section-subscribe indent-null">
		<div class="container grid-gap">
			<div class="flex col-7 display s beige">Подпишитесь на нашу рассылку, чтобы <br>быть в курсе наших новинок и акций!</div>
            <form action="/api/subscribe" method="post" class="form col-5">
                <div class="flex">
                	<label class="hidden" for="email">Email для подписки</label>
                    <div class="inputbox"><input type="email" id="email" name="email" class="input body m" placeholder="Ваш email" autocomplete="email"></div>
                    <button type="submit" class="button beige">Подписаться</button>
                </div>
                <label class="checkbox">
                    <input type="checkbox" name="agree">
                    <span class="box top"></span>
                    <p class="body xs">Нажимая кнопку «Подписаться», я подтверждаю ознакомление и согласие с Политикой конфиденциальности, а также даю Cогласие на обработку персональных данных и получение информационно-рекламных рассылок.</p>
                </label>
            </form>
		</div>
	</section>