<div class="bu-room">
	<div class="exw-screen is-active" data-screen="sort">
		<p class="exw-lead">Выпиши то, что крутится в голове, и реши для каждой мысли: она может подождать до утра — или ей нужна одна минута прямо сейчас.</p>
		<label class="exw-sr" for="bu-in">Мысль</label>
		<textarea id="bu-in" class="exw-field" rows="2" maxlength="100" placeholder="Например: не забыть про звонок"></textarea>
		<div class="exw-actions">
			<button type="button" class="exw-btn" data-act="morning">🌙 До утра</button>
			<button type="button" class="exw-btn exw-btn--ghost" data-act="now">⚡ Нужна минута</button>
		</div>

		<div class="bu-buckets">
			<div class="bu-bucket" data-bucket="morning"><b>🌙 До утра</b><ul></ul></div>
			<div class="bu-bucket" data-bucket="now"><b>⚡ На минуту</b><ul></ul></div>
		</div>

		<div class="exw-actions bu-final">
			<button type="button" class="exw-btn exw-btn--block" data-act="lights">Готово, гашу свет</button>
		</div>
	</div>

	<div class="exw-screen" data-screen="done">
		<div class="bu-moon"></div>
		<h3 class="exw-title">Мысли разложены</h3>
		<p class="exw-lead">Утро само разберётся с тем, что подождёт. А то, что было срочным на минуту — уже решено или подождёт совсем немного.</p>
		<p class="bu-breath" aria-live="polite">Вдох…</p>
		<div class="exw-actions">
			<button type="button" class="exw-btn exw-btn--ghost" data-act="back">Добавить ещё мысль</button>
		</div>
	</div>
</div>
