<div class="exw-screen is-active" data-screen="thought">
	<p class="exw-lead">Запиши мысль, которая сейчас цепляет. Потом пролистай карточки с когнитивными искажениями и отметь, какие на неё похожи.</p>
	<label class="exw-sr" for="dt-thought">Мысль</label>
	<textarea id="dt-thought" class="exw-field dt-thought" rows="3" maxlength="200" placeholder="Например: «я всё испортила»"></textarea>
	<div class="exw-chips dt-examples">
		<button type="button" class="exw-chip" data-example>Я всё испортила</button>
		<button type="button" class="exw-chip" data-example>Они думают, что я глупая</button>
		<button type="button" class="exw-chip" data-example>Если ошибусь — это конец</button>
	</div>
	<label class="exw-range">
		<span class="exw-range__row"><span>Насколько веришь этой мысли?</span><span class="exw-range__val" data-out="before">70%</span></span>
		<input type="range" min="0" max="100" step="5" value="70" data-range="before">
	</label>
	<div class="exw-actions">
		<button type="button" class="exw-btn exw-btn--block" data-act="start">Проверить мысль</button>
	</div>
</div>

<div class="exw-screen" data-screen="cards">
	<div class="exw-quote dt-q"></div>
	<div class="exw-progress"><i></i></div>
	<div class="dt-deck"></div>
	<div class="dt-controls">
		<button type="button" class="exw-btn exw-btn--ghost" data-act="no">Не про это</button>
		<button type="button" class="exw-btn" data-act="yes">Похоже</button>
	</div>
	<p class="exw-note dt-tip">Можно свайпать: вправо — похоже, влево — нет.</p>
</div>

<div class="exw-screen" data-screen="result">
	<div class="exw-quote dt-q"></div>
	<div class="dt-found"></div>
	<label class="exw-sr" for="dt-alt">Другая мысль</label>
	<textarea id="dt-alt" class="exw-field dt-alt" rows="3" placeholder="Как можно сказать это иначе — честно, но мягче?"></textarea>
	<label class="exw-range">
		<span class="exw-range__row"><span>А теперь насколько веришь первой мысли?</span><span class="exw-range__val" data-out="after">70%</span></span>
		<input type="range" min="0" max="100" step="5" value="70" data-range="after">
	</label>
	<div class="exw-compare" hidden>
		<div class="exw-compare__bar"><span>До</span><i class="is-before" data-bar="before"></i><b data-val="before"></b></div>
		<div class="exw-compare__bar"><span>После</span><i data-bar="after"></i><b data-val="after"></b></div>
		<p class="exw-compare__text"></p>
	</div>
	<div class="exw-actions">
		<button type="button" class="exw-btn" data-act="compare">Сравнить</button>
		<button type="button" class="exw-btn exw-btn--ghost" data-act="again">Другая мысль</button>
	</div>
</div>
