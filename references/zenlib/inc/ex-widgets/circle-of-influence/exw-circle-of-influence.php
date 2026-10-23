<div class="exw-screen is-active" data-screen="sort">
	<p class="exw-lead">Выпиши то, что тревожит, и честно раздели: это в твоей власти изменить — или нет. Тревога любит держать в фокусе именно то, на что мы не можем повлиять.</p>

	<label class="exw-sr" for="ci-in">Мысль</label>
	<textarea id="ci-in" class="exw-field" rows="2" maxlength="100" placeholder="Например: что подумают коллеги"></textarea>
	<div class="exw-chips ci-buttons">
		<button type="button" class="exw-chip" data-zone="change">Могу изменить</button>
		<button type="button" class="exw-chip" data-zone="influence">Могу повлиять</button>
		<button type="button" class="exw-chip" data-zone="none">Не в моей власти</button>
	</div>

	<div class="ci-target" aria-hidden="true">
		<div class="ci-ring ci-ring--none" data-ring="none"><i class="ci-ring-label">Вне контроля</i></div>
		<div class="ci-ring ci-ring--influence" data-ring="influence"><i class="ci-ring-label">Могу повлиять</i></div>
		<div class="ci-ring ci-ring--change" data-ring="change"><i class="ci-ring-label">Могу изменить</i></div>
	</div>

	<div class="ci-buckets">
		<div class="ci-bucket" data-zone="change"><b>Могу изменить</b><ul></ul></div>
		<div class="ci-bucket" data-zone="influence"><b>Могу повлиять</b><ul></ul></div>
		<div class="ci-bucket" data-zone="none"><b>Вне контроля</b><ul></ul></div>
	</div>

	<div class="exw-actions">
		<button type="button" class="exw-btn exw-btn--block" data-act="next" disabled>Дальше</button>
	</div>
</div>

<div class="exw-screen" data-screen="pick">
	<p class="exw-lead">Вот что оказалось в твоей власти. Выбери одну мысль, с которой хочется начать.</p>
	<div class="ci-pick-list"></div>
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--ghost" data-act="skip">В этой зоне ничего нет</button></div>
</div>

<div class="exw-screen" data-screen="step">
	<div class="exw-quote ci-quote"></div>
	<p class="exw-label">Какой первый маленький шаг здесь возможен?</p>
	<label class="exw-sr" for="ci-step">Первый шаг</label>
	<textarea id="ci-step" class="exw-field" rows="2" maxlength="120" placeholder="Например: написать одно сообщение"></textarea>
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--block" data-act="commit">Готово</button></div>
</div>

<div class="exw-screen" data-screen="done">
	<h3 class="exw-title">Первый шаг</h3>
	<p class="exw-lead ci-final"></p>
	<p class="exw-note">Всё остальное — то, что вне контроля — можно осознанно отложить. Держать в голове сразу всё не обязательно.</p>
	<div class="exw-actions"><button type="button" class="exw-btn exw-btn--ghost" data-act="restart">Начать заново</button></div>
</div>
