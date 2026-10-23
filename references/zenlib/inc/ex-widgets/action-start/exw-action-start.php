<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div data-as-current>
	<div class="as-path" aria-hidden="true"><svg viewBox="0 0 320 60"><path d="M12 40Q80 5 160 36T308 28"/><circle cx="12" cy="40" r="7"/><circle cx="85" cy="22" r="7"/><circle cx="160" cy="36" r="7"/><circle cx="235" cy="49.6" r="7"/><circle cx="308" cy="28" r="7"/><g class="as-walker"><circle class="as-walker-halo" r="13"/><circle class="as-walker-dot" r="7"/></g></svg></div>
	<div data-as-plant hidden><div class="fp-plant-wrap">
	<svg class="fp-plant" viewBox="0 0 200 260" aria-hidden="true">
		<ellipse class="fp-shadow" cx="100" cy="252" rx="52" ry="6"/>
		<g class="fp-green">
			<path class="fp-stem" d="M100 206 C 95 180, 106 158, 100 132 S 96 92, 100 66"/>
			<g class="fp-leaf" data-at="0.15" style="transform-origin:99px 186px"><path d="M99 186 C 88 172, 66 170, 56 178 C 68 190, 88 192, 99 186Z"/></g>
			<g class="fp-leaf" data-at="0.32" style="transform-origin:103px 162px"><path d="M103 162 C 114 148, 136 146, 146 154 C 134 166, 114 168, 103 162Z"/></g>
			<g class="fp-leaf" data-at="0.5" style="transform-origin:99px 136px"><path d="M99 136 C 90 122, 70 118, 60 124 C 70 138, 88 142, 99 136Z"/></g>
			<g class="fp-leaf" data-at="0.68" style="transform-origin:100px 108px"><path d="M100 108 C 110 96, 128 94, 136 100 C 126 112, 110 114, 100 108Z"/></g>
			<g class="fp-bud" data-at="0.86" style="transform-origin:100px 64px"><ellipse cx="100" cy="58" rx="8" ry="11"/></g>
			<g class="fp-flower" style="transform-origin:100px 60px">
				<ellipse cx="100" cy="42" rx="9" ry="16"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(60 100 60)"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(120 100 60)"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(180 100 60)"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(240 100 60)"/>
				<ellipse cx="100" cy="42" rx="9" ry="16" transform="rotate(300 100 60)"/>
				<circle class="fp-core" cx="100" cy="60" r="9"/>
			</g>
		</g>
		<ellipse class="fp-soil" cx="100" cy="206" rx="40" ry="7"/>
		<path class="fp-pot" d="M58 204 L142 204 L134 250 L66 250 Z"/>
		<rect class="fp-rim" x="54" y="198" width="92" height="14" rx="5"/>
	</svg>
	<div class="fp-petals" aria-hidden="true"></div>
</div>

</div>
	<div data-as-screen="choose">
		<div class="as-modes as-choice-grid" role="group" aria-label="Режим практики">
			<?php foreach ( array(
				'focus' => array( 'Фокус-сессия', 'Выбери время для работы над одной задачей. Пока ты работаешь, растение растёт.', 'plant' ),
				'start' => array( 'Начать дело', 'Когда трудно приступить: выбери маленький шаг, десять минут или отсчёт до старта.', 'steps' ),
			) as $key => $card ) : ?>
				<button type="button" class="as-choice" data-as-mode="<?php echo esc_attr( $key ); ?>">
					<span class="as-choice__art"><?php echo zl_ex_illustration( $card[2], 64 ); ?></span>
					<span class="as-choice__title"><?php echo esc_html( $card[0] ); ?></span>
					<span class="as-choice__text"><?php echo esc_html( $card[1] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
	<p class="as-task" data-as-task-label hidden></p>
	<p class="as-step" data-as-step-label hidden></p>
	<div data-as-screen="task" hidden>
		<button type="button" class="as-link" data-as-act="choose-mode">Выбрать режим</button>
		<label class="as-label" for="as-task">Какое дело хочешь начать?</label>
		<input id="as-task" class="exw-field" maxlength="500" placeholder="Например: написать статью" autocomplete="off">
		<div data-as-focus-settings hidden>
			<p class="as-label">Сколько минут?</p><div class="as-options">
			<?php foreach ( array( 2, 5, 10, 15, 25, 45 ) as $minutes ) : ?>
				<button type="button" class="exw-chip<?php echo 25 === $minutes ? ' is-on' : ''; ?>" data-as-min="<?php echo esc_attr( $minutes ); ?>" aria-pressed="<?php echo 25 === $minutes ? 'true' : 'false'; ?>"><?php echo esc_html( $minutes ); ?></button>
			<?php endforeach; ?>
			</div><label class="as-check"><input type="checkbox" data-as-sound checked> Звук в конце</label>
		</div>
		<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-as-act="task-next">Дальше</button></div>
	</div>
	<div data-as-screen="reason" hidden>
		<h3 class="exw-title">Для чего мне это сделать?</h3>
		<p class="exw-note">Можно выбрать несколько вариантов или пропустить шаг.</p>
		<div class="as-options">
		<?php foreach ( exw_action_start_reasons() as $key => $label ) : ?>
			<button type="button" class="exw-chip" data-as-reason="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
		<?php endforeach; ?>
		<button type="button" class="exw-chip" data-as-act="own" aria-expanded="false">＋ Свой вариант</button>
		</div>
		<label class="as-label" for="as-own" data-as-own-label hidden>Свой вариант</label><input id="as-own" class="exw-field" maxlength="200" hidden autocomplete="off">
		<div class="exw-actions"><button type="button" class="exw-btn" data-as-act="reason-next">Дальше</button><button type="button" class="exw-btn exw-btn--ghost" data-as-act="reason-skip">Пропустить</button><button type="button" class="as-link" data-as-act="back-task">Назад</button></div>
	</div>
	<div data-as-screen="method" hidden>
		<h3 class="exw-title">Как начнём?</h3><div class="as-methods">
		<?php foreach ( array(
			'tiny' => array( 'Маленький шаг', 'Задай одно простое действие. Сделай его за две минуты или без таймера.', 'steps' ),
			'ten' => array( 'Всего 10 минут', 'Начни дело с таймером на десять минут. После сигнала можно остановиться.', 'pause' ),
			'count' => array( '5–4–3–2–1 — старт', 'Короткий отсчёт поможет перейти к действию. Дальше работай без таймера.', 'release' ),
		) as $key => $card ) : ?>
			<button type="button" class="as-choice" data-as-method="<?php echo esc_attr( $key ); ?>">
				<span class="as-choice__art"><?php echo zl_ex_illustration( $card[2], 64 ); ?></span>
				<span class="as-choice__title"><?php echo esc_html( $card[0] ); ?></span>
				<span class="as-choice__text"><?php echo esc_html( $card[1] ); ?></span>
			</button>
		<?php endforeach; ?>
		</div><button type="button" class="as-link" data-as-act="back-reason">Назад</button>
	</div>
	<div data-as-screen="tiny" hidden>
		<label class="as-label" for="as-step">Какой самый маленький шаг ты можешь сделать?</label><input id="as-step" class="exw-field" maxlength="500" placeholder="Например: открыть файл и написать заголовок" autocomplete="off">
		<div class="exw-actions"><button type="button" class="exw-btn" data-as-act="tiny-timer">Начать на 2 минуты</button><button type="button" class="exw-btn exw-btn--ghost" data-as-act="tiny-free">Без таймера</button><button type="button" class="as-link" data-as-act="back-method">Назад</button></div>
	</div>
	<div data-as-screen="run" hidden>
		<div class="as-clock"><svg viewBox="0 0 200 200" aria-hidden="true"><circle class="as-guide" cx="100" cy="100" r="88"/><circle class="as-progress" cx="100" cy="100" r="88"/></svg><span data-as-time></span></div>
		<p class="as-message" data-as-message>Сейчас только этот шаг. Можно сделать немного.</p>
		<div class="exw-actions"><button type="button" class="exw-btn" data-as-act="pause">Пауза</button><button type="button" class="exw-btn exw-btn--ghost" data-as-act="finish-run">К итогу</button><button type="button" class="as-link" data-as-act="edit">Изменить ответы</button></div>
	</div>
	<div data-as-screen="result" hidden>
		<h3 class="exw-title">Что получилось?</h3><p data-as-detail></p>
		<div class="as-options"><button type="button" class="exw-chip" data-as-outcome="begun" aria-pressed="false">Начала</button><button type="button" class="exw-chip" data-as-outcome="done" aria-pressed="false">Сделала намеченное</button><button type="button" class="exw-chip" data-as-outcome="notyet" aria-pressed="false">Пока не получилось</button></div>
		<label class="as-label" for="as-note">Что получилось или помешало? <span>Необязательно</span></label><textarea id="as-note" class="exw-field" maxlength="1000" rows="3"></textarea>
		<div class="exw-actions"><button type="button" class="exw-btn" data-as-act="save">Завершить</button><button type="button" class="as-link" data-as-act="edit-result">Изменить ответы</button></div>
	</div>
	<div data-as-screen="saved" hidden>
		<h3 class="exw-title">Результат записан</h3><p data-as-saved-detail></p>
		<div class="exw-actions"><button type="button" class="exw-btn" data-as-act="again">Ещё одно дело</button><button type="button" class="exw-btn exw-btn--ghost" data-as-act="break">Перерыв 5 минут</button></div>
	</div>
	<div data-as-screen="break" hidden><h3 class="exw-title">Перерыв</h3><div class="as-break-time" data-as-break-time>5:00</div><p>Можно встать, выпить воды или посмотреть вдаль.</p><div class="exw-actions"><button type="button" class="exw-btn" data-as-act="break-pause">Пауза</button><button type="button" class="exw-btn exw-btn--ghost" data-as-act="break-end">Закончить перерыв</button></div></div>
</div>
<div data-as-past hidden><h3 class="exw-title">Прошлое прохождение</h3><div data-as-past-content></div><button type="button" class="exw-btn exw-btn--ghost" data-as-act="close-past">Вернуться</button></div>
<p class="exw-note" data-as-status role="status"></p>
