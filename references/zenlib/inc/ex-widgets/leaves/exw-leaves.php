<div class="lv-box">
	<div class="lv-river" aria-hidden="true">
		<svg class="lv-water" viewBox="0 0 800 320" preserveAspectRatio="none"><path d="M-400 55q80-22 160 0t160 0 160 0 160 0 160 0 160 0 160 0 160 0"/><path d="M-400 125q80 22 160 0t160 0 160 0 160 0 160 0 160 0 160 0 160 0"/><path d="M-400 205q80-22 160 0t160 0 160 0 160 0 160 0 160 0 160 0 160 0"/><path d="M-400 280q80 22 160 0t160 0 160 0 160 0 160 0 160 0 160 0 160 0"/></svg>
		<div class="lv-leaves" data-lv-leaves></div>
	</div>
	<section data-lv-start>
		<p class="exw-lead">Появилась мысль — положи её на лист и посмотри, как он плывёт по реке. Можно писать словами или добавлять листья без слов.</p>
		<p class="lv-hint">Не нужно спорить с мыслью или добиваться пустой головы. Если внимание ушло за ней, мягко вернись к реке.</p>
		<label class="lv-choice"><input type="checkbox" data-lv-retain><span>Сохранить тексты мыслей в истории</span></label>
		<p class="exw-note" data-lv-privacy>В историю попадут время и количество листьев. Тексты мыслей не сохраняются.</p>
		<button type="button" class="exw-btn exw-btn--block" data-lv-begin>Начать</button>
	</section>
	<section data-lv-run hidden>
		<p class="lv-hint" data-lv-hint aria-live="polite">Появилась мысль — положи её на лист.</p>
		<label class="exw-sr" for="lv-input">Мысль</label>
		<textarea id="lv-input" class="exw-field lv-input" rows="2" maxlength="200" placeholder="Мысль, которая сейчас появилась…" data-lv-input></textarea>
		<div class="exw-actions">
			<button type="button" class="exw-btn" data-lv-put>Положить на лист</button>
			<button type="button" class="exw-btn exw-btn--link" data-lv-empty>Лист без слов</button>
		</div>
		<p class="exw-note" data-lv-count>Листьев: 0</p>
		<p class="exw-note" data-lv-input-status role="status"></p>
		<div class="exw-actions">
			<button type="button" class="exw-btn exw-btn--ghost" data-lv-pause>Пауза</button>
			<button type="button" class="exw-btn" data-lv-end>К результату</button>
		</div>
	</section>
	<section data-lv-result hidden>
		<h3 class="lv-title" tabindex="-1" data-lv-result-title>Что изменилось?</h3>
		<p data-lv-detail></p>
		<div class="lv-options" role="group" aria-label="Что изменилось">
			<button type="button" class="exw-btn exw-btn--ghost" data-lv-change="easier" aria-pressed="false">Стало легче</button>
			<button type="button" class="exw-btn exw-btn--ghost" data-lv-change="same" aria-pressed="false">Без изменений</button>
			<button type="button" class="exw-btn exw-btn--ghost" data-lv-change="harder" aria-pressed="false">Стало труднее</button>
		</div>
		<details class="lv-note"><summary>Своими словами</summary><label class="exw-sr" for="lv-note">Что изменилось — своими словами</label><textarea id="lv-note" class="exw-field" rows="3" maxlength="1000" data-lv-note></textarea></details>
		<div class="exw-actions"><button type="button" class="exw-btn" data-lv-save>Завершить</button><button type="button" class="exw-btn exw-btn--link" data-lv-again>Начать заново</button></div>
		<p class="exw-note" role="status" data-lv-status>Оценку можно пропустить.</p>
	</section>
	<section class="lv-past" data-lv-past hidden>
		<h3 class="lv-title" tabindex="-1" data-lv-past-title>Прошлое прохождение</h3>
		<p data-lv-past-detail></p>
		<p data-lv-past-note></p>
		<p class="exw-note" data-lv-past-privacy></p>
		<ul class="lv-texts" data-lv-past-texts></ul>
		<button type="button" class="exw-btn exw-btn--ghost" data-lv-close>Вернуться</button>
	</section>
	<noscript><p>Представь реку и клади появляющиеся мысли на листья. Если отвлеклась, мягко верни внимание к течению. Сохранение истории работает с JavaScript.</p></noscript>
</div>
