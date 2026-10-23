<?php $pleasant_id = wp_unique_id( 'pleasant-plan-' ); ?>
<div class="pp-box">
	<div class="pp-calendar" aria-hidden="true"><span class="pp-calendar__rings"></span><span class="pp-calendar__label">Ближайшая неделя</span><div class="pp-calendar__tiles"><i>1</i><i>2</i><i>3</i></div></div>
	<p class="exw-lead">Немного приятного, полезного или важного для тебя. Выбери посильные дела — от одного до трёх.</p>
	<section data-pp-current hidden aria-label="Твой последний план"><h3>Твой план</h3><div data-pp-current-items></div></section>
	<button class="exw-btn exw-btn--ghost" type="button" data-pp-new hidden>Составить ещё один план</button>
	<form data-pp-form>
		<section data-pp-screen="choose">
			<h3 tabindex="-1">Что добавить в неделю?</h3>
			<p class="exw-note">Можно выбрать идеи или добавить свои. Не обязательно заполнять все три места.</p>
			<div class="pp-ideas">
				<?php foreach ( array( array( 'Прогулка', 'Побыть там, где красиво', 'pleasant', '☀' ), array( 'Связаться с близким', 'Звонок, сообщение или встреча', 'meaningful', '♡' ), array( 'Фильм и чай', 'Немного спокойного отдыха', 'pleasant', '☕' ), array( 'Приготовить вкусное', 'Простое блюдо для себя', 'pleasant', '♧' ), array( 'Музыка', 'Послушать или немного потанцевать', 'pleasant', '♫' ), array( 'Хобби', 'Небольшое время любимому занятию', 'meaningful', '✦' ), array( 'Один ящик', 'Навести порядок в маленьком месте', 'useful', '▤' ), array( 'Новое место', 'Зайти туда, где ещё не была', 'pleasant', '⌂' ) ) as $idea ) : ?>
					<button class="pp-idea" type="button" data-pp-idea data-title="<?php echo esc_attr( $idea[0] ); ?>" data-kind="<?php echo esc_attr( $idea[2] ); ?>" aria-pressed="false"><span class="pp-idea__icon" aria-hidden="true"><?php echo esc_html( $idea[3] ); ?></span><strong><?php echo esc_html( $idea[0] ); ?></strong><small><?php echo esc_html( $idea[1] ); ?></small></button>
				<?php endforeach; ?>
			</div>
			<label class="pp-field" for="<?php echo esc_attr( $pleasant_id ); ?>-own">Своё дело</label>
			<div class="pp-own"><input class="exw-field" id="<?php echo esc_attr( $pleasant_id ); ?>-own" maxlength="200" data-pp-own placeholder="Например, полить цветы"><button class="exw-btn exw-btn--ghost" type="button" data-pp-add aria-label="Добавить своё дело">＋</button></div>
			<ul class="pp-selected" data-pp-selected></ul>
			<button class="exw-btn exw-btn--block" type="button" data-pp-next disabled>Продолжить</button>
		</section>
		<section data-pp-screen="details" hidden>
			<h3 tabindex="-1">Сделаем план посильным</h3>
			<p class="exw-note">Когда и с чего начать — по желанию. Даже небольшой шаг считается.</p>
			<div data-pp-details></div>
			<div class="exw-actions"><button class="exw-btn exw-btn--link" type="button" data-pp-back>Назад</button><button class="exw-btn" type="submit" data-pp-save disabled>Сохранить план</button></div>
		</section>
	</form>
	<p class="pp-message" data-pp-message role="status">Проверяем доступ к твоим планам…</p>
	<section data-pp-reading hidden aria-label="План из истории"><div class="pp-head"><h3 tabindex="-1">План из истории</h3><button class="exw-btn exw-btn--link" type="button" data-pp-close>Закрыть</button></div><p class="exw-note" data-pp-read-date></p><div data-pp-read-items></div></section>
	<section data-pp-rating hidden aria-labelledby="<?php echo esc_attr( $pleasant_id ); ?>-rating">
		<div class="pp-head"><h3 id="<?php echo esc_attr( $pleasant_id ); ?>-rating" tabindex="-1" data-pp-rating-title></h3><button class="exw-btn exw-btn--link" type="button" data-pp-rating-close>Отмена</button></div>
		<p data-pp-rating-task></p>
		<form data-pp-rating-form>
			<p class="exw-note">Оценки необязательны, от 0 до 10. Настроение: 0 — очень плохое, 10 — отличное. Удовольствие и достижение: 0 — совсем нет, 10 — очень сильное.</p>
			<div class="pp-ratings">
				<?php foreach ( array( 'before' => 'Настроение до', 'after' => 'Настроение после', 'pleasure' => 'Удовольствие', 'achievement' => 'Чувство достижения' ) as $key => $label ) : ?>
					<label class="pp-field" data-pp-scale-wrap="<?php echo esc_attr( $key ); ?>" for="<?php echo esc_attr( $pleasant_id . '-' . $key ); ?>"><?php echo esc_html( $label ); ?><input class="exw-field" id="<?php echo esc_attr( $pleasant_id . '-' . $key ); ?>" type="number" min="0" max="10" step="1" inputmode="numeric" data-pp-scale="<?php echo esc_attr( $key ); ?>" placeholder="Без оценки"></label>
				<?php endforeach; ?>
			</div>
			<div data-pp-note-wrap><label class="pp-field" for="<?php echo esc_attr( $pleasant_id ); ?>-note">Что приятного или интересного я заметила?</label><textarea class="exw-field" id="<?php echo esc_attr( $pleasant_id ); ?>-note" rows="3" maxlength="500" data-pp-note placeholder="По желанию: ощущение, деталь или маленький момент"></textarea></div>
			<button class="exw-btn" type="submit" data-pp-rating-save>Сохранить</button>
		</form>
	</section>
	<noscript><p>Для составления плана и просмотра истории включи JavaScript.</p></noscript>
</div>
