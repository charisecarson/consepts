<?php $purchase_id = wp_unique_id( 'purchase-' ); ?>
<div class="pc-box">
	<p class="exw-lead">Дай желанию немного времени. Запиши покупку, посмотри на неё со стороны и вернись к решению через 48 часов.</p>
	<section class="pc-personal" data-pc-personal hidden aria-label="Твои отложенные покупки">
		<div class="pc-heading"><h3>Ждут решения <span data-pc-count></span></h3><button type="button" class="exw-btn exw-btn--link" data-pc-refresh>Обновить</button></div>
		<ul class="pc-waiting" data-pc-waiting></ul>
		<p class="exw-note" data-pc-empty>Пока нет отложенных покупок.</p>
		<button type="button" class="exw-btn exw-btn--ghost" data-pc-more hidden>Показать ещё</button>
		<details class="pc-fund"><summary>Фонд Непотраченного</summary><p data-pc-fund>Пока нет покупок, от которых ты отказалась.</p><p class="exw-note">Стоимость покупок с решением «Отказываюсь». Это ориентир по записанным ценам. Валюты считаются отдельно.</p></details>
	</section>
	<div class="pc-scene" aria-hidden="true"><svg viewBox="0 0 180 130" fill="none"><ellipse cx="90" cy="116" rx="49" ry="5"/><g class="pc-bag"><path d="M52 39h76l9 71H43z"/><path d="M72 43V29a18 18 0 0 1 36 0v14"/><rect x="69" y="62" width="67" height="33" rx="8"/><text x="102" y="84" text-anchor="middle">48 ч</text></g></svg></div>
	<form data-pc-form novalidate>
		<div class="exw-progress" aria-hidden="true"><i data-pc-progress></i></div>
		<p class="exw-note" data-pc-step>Шаг 1 из 3</p>
		<section data-pc-stage="0" aria-label="Записать желание">
			<label class="pc-label" for="<?php echo esc_attr( $purchase_id ); ?>-what">Что хочется купить?</label>
			<textarea class="exw-field" id="<?php echo esc_attr( $purchase_id ); ?>-what" rows="2" maxlength="200" required data-pc-what></textarea>
			<div class="pc-price">
				<div><label class="pc-label" for="<?php echo esc_attr( $purchase_id ); ?>-price">Цена — по желанию</label><input class="exw-field" id="<?php echo esc_attr( $purchase_id ); ?>-price" inputmode="decimal" maxlength="12" placeholder="Не указана" aria-describedby="<?php echo esc_attr( $purchase_id ); ?>-price-error" data-pc-price></div>
				<div><label class="pc-label" for="<?php echo esc_attr( $purchase_id ); ?>-currency">Валюта</label><select class="exw-field" id="<?php echo esc_attr( $purchase_id ); ?>-currency" data-pc-currency><option value="RUB">RUB · ₽</option><option value="SGD">SGD · S$</option><option value="USD">USD · $</option><option value="EUR">EUR · €</option></select></div>
			</div>
			<p class="exw-note" id="<?php echo esc_attr( $purchase_id ); ?>-price-error" data-pc-price-error hidden>Укажи цену числом от 0 до 999 999 999,99, до двух знаков после запятой.</p>
			<details class="pc-drawing"><summary>Нарисовать желание — по желанию</summary>
				<p class="exw-note">Набросай предмет пальцем или мышью. Как ты представляешь себя с ним?</p>
				<div class="pc-tools" aria-label="Инструменты рисования">
					<div class="exw-chips" role="group" aria-label="Цвет кисти">
						<?php foreach ( array( 'ink' => 'Тёмный', 'blue' => 'Синий', 'pink' => 'Розовый', 'green' => 'Зелёный' ) as $color => $label ) : ?><button type="button" class="pc-color" data-pc-color="<?php echo esc_attr( $color ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" aria-pressed="<?php echo 'ink' === $color ? 'true' : 'false'; ?>"></button><?php endforeach; ?>
					</div>
					<label class="pc-brush">Кисть <select class="exw-field" data-pc-width><option value="6">Тонкая</option><option value="12" selected>Средняя</option><option value="20">Толстая</option></select></label>
				</div>
				<svg class="pc-canvas" viewBox="0 0 1000 600" preserveAspectRatio="none" role="img" aria-label="Холст для рисунка желания" data-pc-canvas></svg>
				<div class="exw-actions"><button type="button" class="exw-btn exw-btn--link" data-pc-undo disabled>Отменить линию</button><button type="button" class="exw-btn exw-btn--link" data-pc-clear disabled>Очистить</button></div>
				<p class="exw-note" data-pc-draw-note>Рисунок сохранится вместе с покупкой.</p>
			</details>
			<button type="button" class="exw-btn exw-btn--block" data-pc-next disabled>Посмотреть со стороны</button>
		</section>
		<section data-pc-stage="1" hidden aria-label="Посмотреть со стороны">
			<p>Ответь без оценки себя. Здесь нет правильных ответов.</p>
			<?php foreach ( array(
				'need' => array( 'Через месяц это будет нужно?', array( 'Да, точно', 'Сложно сказать', 'Скорее нет' ) ),
				'similar' => array( 'Есть ли уже что-то похожее?', array( 'Нет', 'Есть, но хочется новое', 'Да' ) ),
				'relief' => array( 'Хочется купить, чтобы стало легче?', array( 'Нет, это просто нужно', 'Отчасти', 'Да, похоже на то' ) ),
				'budget' => array( 'Покупка вписывается в твой бюджет?', array( 'Да', 'Нужно проверить', 'Сейчас нет' ) ),
			) as $key => $question ) : ?>
				<fieldset class="pc-question"><legend><?php echo esc_html( $question[0] ); ?></legend><div class="exw-chips">
					<?php foreach ( $question[1] as $value => $label ) : ?><label class="pc-choice"><input type="radio" name="<?php echo esc_attr( $purchase_id . '-' . $key ); ?>" value="<?php echo (int) $value; ?>" data-pc-answer="<?php echo esc_attr( $key ); ?>"><span><?php echo esc_html( $label ); ?></span></label><?php endforeach; ?>
				</div></fieldset>
			<?php endforeach; ?>
			<label class="pc-label" for="<?php echo esc_attr( $purchase_id ); ?>-friend">Что бы ты посоветовала другу? — по желанию</label>
			<textarea class="exw-field" id="<?php echo esc_attr( $purchase_id ); ?>-friend" rows="3" maxlength="500" placeholder="Какая потребность за желанием? На что ещё можно потратить эти деньги?" data-pc-friend></textarea>
			<div class="exw-actions"><button type="button" class="exw-btn exw-btn--link" data-pc-back>Назад</button><button type="button" class="exw-btn" data-pc-next disabled>К паузе</button></div>
		</section>
		<section data-pc-stage="2" hidden aria-label="Пауза на 48 часов">
			<h3 tabindex="-1">Пауза на 48 часов</h3>
			<p class="pc-text" data-pc-review></p>
			<p>Запись будет ждать в начале этой карточки. Через 48 часов можно вернуться к ответам и рисунку и выбрать, что делать дальше.</p>
			<p class="exw-note">Решение остаётся за тобой. Пауза не должна мешать покупке необходимого прямо сейчас.</p>
			<div class="exw-actions"><button type="button" class="exw-btn exw-btn--link" data-pc-back>Назад</button><button type="submit" class="exw-btn" data-pc-save disabled>Отложить на 48 часов</button></div>
		</section>
	</form>
	<p class="pc-message" role="status" data-pc-message>Проверяем доступ к твоим покупкам…</p>
	<section class="pc-reading" data-pc-reading hidden aria-labelledby="<?php echo esc_attr( $purchase_id ); ?>-title">
		<div class="pc-heading"><h3 id="<?php echo esc_attr( $purchase_id ); ?>-title" tabindex="-1">Твоя покупка</h3><button type="button" class="exw-btn exw-btn--link" data-pc-close>Закрыть</button></div>
		<p class="exw-note" data-pc-date></p><p class="pc-text" data-pc-read-what></p><p data-pc-read-price></p>
		<svg class="pc-saved-drawing" viewBox="0 0 1000 600" preserveAspectRatio="none" role="img" aria-label="Твой сохранённый рисунок" data-pc-read-drawing hidden></svg>
		<dl class="pc-answers" data-pc-read-answers></dl><p class="pc-text" data-pc-read-friend></p>
		<p class="exw-note" data-pc-state></p>
		<div class="exw-actions"><button type="button" class="exw-btn exw-btn--ghost" data-pc-status="bought">Куплено</button><button type="button" class="exw-btn" data-pc-status="refused">Отказываюсь</button><button type="button" class="exw-btn exw-btn--link" data-pc-status="later">Ещё 48 часов</button></div>
		<p class="exw-note">Решение можно изменить. Ответы и рисунок останутся в истории.</p>
	</section>
	<noscript><p>Для сохранения и просмотра покупок включи JavaScript.</p></noscript>
</div>
