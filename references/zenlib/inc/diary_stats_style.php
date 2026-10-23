<style>
.ds {
	--ds-bad: #E8A3AF;
	--ds-ok: var(--zl-ink-16, #d5dbe4);
	--ds-good: #7FC2A8;
	--ds-mania: var(--zl-warn, #A3243A);
	--ds-depr: var(--zl-ink-55, #878787);
	--ds-mens: #E8A3AF;
	margin-bottom: 30px;
}
.ds [hidden] { display: none !important; }

/* Шапка и периоды */
.ds-head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	justify-content: space-between;
	gap: 4px 16px;
	margin-bottom: 12px;
}
.ds-tabs { display: flex; gap: 20px; }
.ds-tab {
	padding: 0 0 1px;
	background: none;
	border-bottom: 1.5px solid transparent;
	color: var(--blue_2);
	font-family: var(--font_accent);
	font-weight: bold;
	font-size: 28px;
	line-height: 1;
	cursor: pointer;
}
.ds-tab[aria-selected="true"] { color: var(--blue_1); border-bottom-color: currentColor; }
.ds-tab:hover { color: var(--blue_3); }
.ds-tab:focus-visible { outline: 2px solid var(--blue_3); outline-offset: 3px; }
.ds-range { color: var(--blue_2); font-size: 12px; }
.ds-range b { color: var(--blue_1); font-weight: bold; }

/* Панели */
.ds-panel {
	position: relative;
	margin-bottom: 10px;
	padding: 12px 12px 14px;
	background: #fff;
	box-shadow: var(--shadow_card);
}
.ds .ds-panel h2 {
	margin: 0 0 8px;
	font-family: var(--font_accent);
	font-weight: bold;
	font-size: 26px;
	line-height: 1;
}
.ds-panel__head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	justify-content: space-between;
	gap: 4px 12px;
	margin-bottom: 6px;
}
.ds-panel__head h2 { margin-bottom: 0 !important; }
.ds-note { margin: -2px 0 10px; color: var(--blue_2); font-size: 10.5px; line-height: 1.3; }
.ds-note--under { margin: 8px 0 0; }
.ds-empty {
	padding: 16px;
	background: #fff;
	box-shadow: var(--shadow_card);
	font-size: 13px;
}
.ds-empty a { border-bottom: 1px solid; }

/* Легенда */
.ds-legend { display: flex; flex-wrap: wrap; gap: 3px 12px; color: var(--blue_2); font-size: 10px; }
.ds-legend span { display: inline-flex; align-items: center; gap: 5px; }
.ds-legend i { display: inline-block; flex: 0 0 auto; }
.ds-legend i.mo { width: 14px; border-top: 2px solid var(--blue_1); }
.ds-legend i.en { width: 14px; border-top: 1.5px dashed var(--blue_3); }
.ds-legend i.ma { width: 7px; height: 9px; background: var(--ds-mania); }
.ds-legend i.de { width: 7px; height: 9px; background: var(--ds-depr); }
.ds-legend i.ev { width: 6px; height: 6px; border-radius: 50%; background: var(--blue_1); }
.ds-legend i.mn { width: 10px; height: 3px; background: var(--ds-mens); }

/* График */
.ds-chart-wrap { position: relative; }
.ds-chart { position: relative; touch-action: pan-y; user-select: none; cursor: crosshair; }
.ds-chart svg { display: block; width: 100%; height: auto; overflow: visible; }
.ds-chart text { fill: var(--blue_2); font-family: var(--font_main); font-size: 9px; }
.ds-chart text.we { fill: var(--blue_3); }
.ds-g { stroke: #e7eaef; stroke-width: 1; }
.ds-g.mid { stroke: #cfd6e0; stroke-dasharray: 3 3; }
.ds-band { fill: var(--blue_4); }
.ds-mo { fill: none; stroke: var(--blue_1); stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; }
.ds-en { fill: none; stroke: var(--blue_3); stroke-width: 1.5; stroke-dasharray: 4 3; stroke-linejoin: round; opacity: .8; }
.ds-mo-dot { fill: var(--blue_1); stroke: #fff; stroke-width: 1.5; }
.ds-en-dot { fill: var(--blue_3); }
.ds-ev { fill: var(--blue_1); stroke: #fff; stroke-width: 1.2; }
.ds-cp { fill: var(--blue_2); }
.ds-mn { fill: var(--ds-mens); }
.ds-ma { fill: var(--ds-mania); }
.ds-de { fill: var(--ds-depr); }
.ds-guide { stroke: var(--blue_1); stroke-width: 1; opacity: .35; }

/* Подсказка */
.ds-tip {
	position: absolute;
	top: 0;
	z-index: 5;
	width: 200px;
	padding: 9px 11px 10px;
	background: #fff;
	box-shadow: 0 3px 16px #1d293d2e;
	font-size: 11.5px;
	line-height: 1.35;
	pointer-events: none;
}
.ds-tip.pinned { pointer-events: auto; }
.ds-tip__date {
	display: flex;
	align-items: center;
	gap: 6px;
	margin-bottom: 5px;
	font-family: var(--font_accent);
	font-weight: bold;
	font-size: 19px;
	line-height: 1;
}
.ds-tip__date i { width: 10px; height: 10px; border-radius: 50%; flex: 0 0 auto; }
.ds-tip__row { display: flex; justify-content: space-between; gap: 8px; }
.ds-tip__row span:first-child { color: var(--blue_2); }
.ds-tip__words { margin-top: 5px; color: var(--blue_3); font-size: 10px; }
.ds-tip__none { color: var(--blue_2); }
.ds-tip__ev { display: block; margin-top: 5px; }
.ds-tip__link { display: inline-block; margin-top: 7px; border-bottom: 1px solid; font-size: 11px; }

/* Сетка блоков */
.ds-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 10px; margin-bottom: 10px; }
.ds-grid .ds-panel { margin-bottom: 0; }

/* Строки показателей */
.ds-row {
	display: grid;
	grid-template-columns: 96px minmax(0, 1fr) 44px 44px;
	align-items: center;
	gap: 8px;
	padding: 6px 0;
	border-top: 1px solid var(--bg_1);
}
.ds-row:first-child { border-top: none; }
.ds-row__label { font-size: 12px; line-height: 1.1; }
.ds-row__label small { display: block; margin-top: 1px; color: var(--blue_2); font-size: 9px; }
.ds-row__val {
	font-family: var(--font_accent);
	font-weight: bold;
	font-size: 22px;
	line-height: 1;
	text-align: right;
	white-space: nowrap;
}
.ds-row__val span { margin-left: 1px; font-size: 14px; }
.ds-d { color: var(--blue_2); font-size: 10.5px; text-align: right; white-space: nowrap; }
.ds-d.good { color: #3f9a45; }
.ds-d.bad { color: #d05f5f; }

/* Шкала среднего */
.ds-scale { position: relative; height: 14px; }
.ds-scale::before {
	content: '';
	position: absolute;
	top: 6px;
	right: 0;
	left: 0;
	height: 2px;
	border-radius: 1px;
	background: var(--bg_1);
}
.ds-scale__zero { position: absolute; top: 2px; width: 1px; height: 10px; background: #cfd6e0; }
.ds-scale__span { position: absolute; top: 4px; min-width: 2px; height: 6px; border-radius: 3px; background: #d8e4f3; }
.ds-scale__prev {
	position: absolute;
	top: 3px;
	width: 8px;
	height: 8px;
	margin-left: -4px;
	border: 1.5px solid var(--blue_2);
	border-radius: 50%;
	background: #fff;
	box-sizing: border-box;
}
.ds-scale__cur { position: absolute; top: 2px; width: 10px; height: 10px; margin-left: -5px; border-radius: 50%; background: var(--blue_1); }

/* Клетки опор */
.ds-cells { display: flex; gap: 3px; height: 16px; }
.ds-cells i { flex: 1 1 0; min-width: 0; border-radius: 3px; background: var(--bg_1); }
.ds-cells.dense { gap: 1px; }
.ds-cells.dense i { border-radius: 1px; }
.ds-cells i.s0 { background: var(--ds-bad); }
.ds-cells i.s1 { background: var(--ds-ok); }
.ds-cells i.s2 { background: var(--ds-good); }
.ds-cells i.sn { background: #fff; box-shadow: inset 0 0 0 1px var(--ds-ok); }

/* Что влияло */
.ds-freq { display: grid; grid-template-columns: minmax(0, 1fr); gap: 18px 28px; }
.ds .ds-fq h3 {
	margin: 0 0 5px;
	font-family: var(--font_main);
	font-weight: bold;
	font-size: 13px;
	line-height: 1.2;
}
.ds-fq__row {
	display: grid;
	grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) 24px;
	align-items: center;
	gap: 8px;
	padding: 2px 0;
	font-size: 11.5px;
}
.ds-fq__l { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ds-fq__bar { position: relative; height: 6px; border-radius: 3px; background: var(--bg_1); }
.ds-fq__fill { position: absolute; top: 0; bottom: 0; left: 0; min-width: 3px; border-radius: 3px; }
.ds-fq__prev { position: absolute; top: -3px; width: 2px; height: 12px; margin-left: -1px; background: var(--blue_1); opacity: .35; }
.ds-fq__n { font-family: var(--font_accent); font-weight: bold; font-size: 16px; line-height: 1; text-align: right; }
.ds-fq__none { color: var(--blue_2); font-size: 11px; }
.ds-fq__gone { margin-top: 4px; color: var(--blue_2); font-size: 10.5px; }

.ds-stack { margin-bottom: 10px; }
.ds-stack__t { margin-bottom: 4px; font-size: 11.5px; }
.ds-stack__bar { display: flex; gap: 2px; height: 10px; margin-bottom: 5px; }
.ds-stack__bar span { min-width: 3px; border-radius: 2px; }
.ds-stack__leg { display: flex; flex-wrap: wrap; gap: 2px 12px; color: var(--blue_2); font-size: 10.5px; }
.ds-stack__leg span { display: inline-flex; align-items: center; gap: 4px; }
.ds-stack__leg i { width: 8px; height: 8px; border-radius: 2px; }
.ds-stack__leg b { color: var(--blue_1); }

.ds-list-title {
	margin: 0 0 8px;
	font-family: var(--font_accent);
	font-weight: bold;
	font-size: 26px;
	line-height: 1;
}

@media (width > 600px) {
	.ds-freq { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (width > 860px) {
	.ds-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
	.ds-row { grid-template-columns: 120px minmax(0, 1fr) 48px 48px; }
}
@media (width > 1170px) {
	.ds-freq { grid-template-columns: repeat(4, minmax(0, 1fr)); }
	.ds-panel { padding: 16px 18px 18px; }
}

/* ---------- ZenLib 2: новый вид ---------- */
.ds-tabs {
	gap: 4px;
	padding: 4px;
	border-radius: var(--zl-r-btn, 12px);
	background: var(--zl-ink-7, #eef0f7);
}
.ds-tab {
	min-height: 44px;
	padding: 0 18px;
	border: 0;
	border-radius: 9px;
	color: var(--zl-ink);
	font-family: var(--zl-font);
	font-weight: 600;
	font-size: 15px;
	transition: background-color .2s, color .2s;
}
.ds-tab[aria-selected="true"] { background: var(--zl-ink); color: #fff; }
.ds-tab:hover { color: inherit; }
.ds-range { color: var(--zl-ink-72); font-size: 13px; }
.ds-head { align-items: center; margin-bottom: 14px; }

.ds-panel {
	margin-bottom: 12px;
	padding: 16px;
	border: var(--zl-line, 1.5px) solid var(--zl-ink-16);
	border-radius: var(--zl-r-card, 16px);
	box-shadow: none;
}
.ds .ds-panel h2,
.ds-list-title,
.ds-signals__title {
	margin: 0 0 8px;
	font-family: var(--zl-font);
	font-weight: 700;
	font-size: 20px;
	line-height: 1.2;
}
.ds-note { margin: 0 0 12px; color: var(--zl-ink-72); font-size: 13px; line-height: 1.35; }
.ds-note--under { margin: 10px 0 0; }
.ds-empty { border: var(--zl-line, 1.5px) solid var(--zl-ink-16); border-radius: var(--zl-r-card, 16px); box-shadow: none; font-size: 15px; }
.ds-legend { color: var(--zl-ink-72); font-size: 12px; gap: 4px 12px; }
.ds-legend i.tq { width: 14px; border-top: 2px dotted var(--zl-ink-40); }
.ds-chart text { font-size: 10px; fill: var(--zl-ink-72); }
.ds-g { stroke: var(--zl-ink-7); }
.ds-g.mid { stroke: var(--zl-ink-16); }
.ds-band { fill: var(--zl-ink-7); }
.ds-tq { fill: none; stroke: var(--zl-ink-40); stroke-width: 2; stroke-dasharray: 1 4; stroke-linecap: round; }
.ds-tq-dot { fill: var(--zl-ink-40); }
.ds-tip {
	width: 220px;
	padding: 12px 14px;
	border: var(--zl-line, 1.5px) solid var(--zl-ink-16);
	border-radius: var(--zl-r-btn, 12px);
	box-shadow: 0 6px 24px rgba(8, 18, 60, .12);
	font-size: 13px;
}
.ds-tip__date { font-family: var(--zl-font); font-weight: 700; font-size: 16px; }
.ds-tip__words, .ds-tip__link { font-size: 12px; }
.ds-row { grid-template-columns: 104px minmax(0, 1fr) 46px 46px; padding: 8px 0; border-top-color: var(--zl-ink-7); }
.ds-row__label { font-size: 13px; line-height: 1.2; }
.ds-row__label small { font-size: 11px; color: var(--zl-ink-72); }
.ds-row__val { font-family: var(--zl-font); font-weight: 700; font-size: 19px; }
.ds-row__val span { font-size: 12px; font-weight: 500; }
.ds-d { font-size: 12px; color: var(--zl-ink-72); }
.ds-d.good { color: var(--zl-ok); }
.ds-d.bad { color: var(--zl-warn); }
.ds-row--tap .ds-scale__cur { background: var(--zl-ink-55); }
.ds-scale::before { background: var(--zl-ink-7); }
.ds-scale__zero { background: var(--zl-ink-16); }
.ds-scale__span { background: var(--zl-ink-16); }
.ds-scale__prev { border-color: var(--zl-ink-55); }
.ds-cells i { background: var(--zl-ink-7); }
.ds .ds-fq h3 { font-family: var(--zl-font); font-size: 15px; font-weight: 700; margin-bottom: 8px; }
.ds-fq__row { font-size: 13px; padding: 3px 0; }
.ds-fq__bar { background: var(--zl-ink-7); }
.ds-fq__n { font-family: var(--zl-font); font-size: 15px; }
.ds-fq__none, .ds-fq__gone, .ds-stack__leg { font-size: 12.5px; color: var(--zl-ink-72); }
.ds-stack__t { font-size: 13px; }

/* Ранние сигналы */
.ds-signals { display: flex; flex-direction: column; gap: 8px; margin-bottom: 18px; }
.ds-signals__title small { margin-left: 6px; color: var(--zl-ink-72); font-size: 13px; font-weight: 500; }
.ds-sig {
	display: flex;
	flex-direction: column;
	gap: 4px;
	padding: 14px 16px;
	border-radius: var(--zl-r-btn, 12px);
	background: var(--zl-ink-7);
	color: var(--zl-ink);
	font-size: 14px;
	animation: ds-in .45s var(--zl-ease, ease) both;
}
.ds-sig:nth-child(3) { animation-delay: .06s; }
.ds-sig:nth-child(4) { animation-delay: .12s; }
.ds-sig:nth-child(5) { animation-delay: .18s; }
@keyframes ds-in { from { opacity: 0; transform: translateY(6px); } }
.ds-sig b { font-size: 16px; font-weight: 700; }
.ds-sig p { margin: 0; }
.ds-sig ul { margin: 2px 0 0; padding: 0; list-style: none; }
.ds-sig li { position: relative; margin: 0; padding-left: 14px; }
.ds-sig li::before { content: ''; position: absolute; top: .6em; left: 2px; width: 5px; height: 5px; border-radius: 50%; background: currentColor; opacity: .6; }
.ds-sig a { align-self: flex-start; display: inline-flex; align-items: center; min-height: 40px; margin-top: 2px; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; color: inherit; }
.ds-sig--warn, .ds-sig--care { background: var(--zl-warn-bg); color: #6E1A2A; }
.ds-sig--warn b, .ds-sig--care b { color: var(--zl-warn); }
.ds-sig--ok { background: var(--zl-ok-bg); color: #184F3D; }
.ds-sig--ok b { color: var(--zl-ok); }

/* Что с чем связано */
.ds-corr { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; }
.ds-corr__row { padding: 12px 14px; border-radius: var(--zl-r-btn, 12px); background: var(--zl-ink-7); }
.ds-corr__row p { margin: 0 0 8px; font-size: 14px; line-height: 1.35; }
.ds-corr__row.good b { color: var(--zl-ok); }
.ds-corr__row.bad b { color: var(--zl-warn); }
.ds-corr__row small { color: var(--zl-ink-72); font-size: 12px; }
.ds-corr__scale { position: relative; height: 14px; margin-bottom: 6px; }
.ds-corr__scale::before { content: ''; position: absolute; top: 6px; left: 0; right: 0; height: 2px; border-radius: 1px; background: var(--zl-ink-16); }
.ds-corr__scale span { position: absolute; top: 2px; width: 10px; height: 10px; margin-left: -5px; border-radius: 50%; box-sizing: border-box; }
.ds-corr__scale .no { border: 1.5px solid var(--zl-ink-55); background: #fff; }
.ds-corr__scale .yes { background: var(--zl-ink); }

@media (width > 600px) {
	.ds-corr { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (width > 960px) {
	.ds .ds-panel h2, .ds-list-title, .ds-signals__title { font-size: 22px; }
	.ds-signals { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
	.ds-signals__title { grid-column: 1 / -1; }
}
.dl-stats-btn {
	display: grid;
	place-items: center;
	flex: none;
	width: 44px;
	height: 44px;
	padding: 0;
	border: var(--zl-line, 1.5px) solid var(--zl-ink);
	border-radius: 50%;
	background: transparent;
	color: var(--zl-ink);
	cursor: pointer;
	transition: background-color .2s, color .2s, transform .15s var(--zl-ease);
}
.dl-stats-btn svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.dl-stats-btn[aria-pressed="true"] { background: var(--zl-ink); color: #fff; }
.dl-stats-btn:active { transform: scale(.94); }

#ds.is-in, .dl.is-in { animation: dl-in .35s var(--zl-ease); }
@keyframes dl-in {
	from { opacity: 0; transform: translateY(-6px); }
	to { opacity: 1; transform: none; }
}

.dl-head {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 8px 12px;
	margin-bottom: 8px;
}
.dl-head .ds-list-title { margin: 0; }
.dl-filter {
	display: flex;
	gap: 2px;
	padding: 3px;
	border-radius: var(--zl-r-btn, 12px);
	background: var(--zl-ink-7);
}
.dl-filter button {
	min-height: 34px;
	padding: 0 11px;
	border: 0;
	border-radius: 9px;
	background: none;
	color: var(--zl-ink);
	font-family: var(--zl-font);
	font-weight: 600;
	font-size: 13px;
	cursor: pointer;
	transition: background-color .2s, color .2s;
}
.dl-filter button[aria-pressed="true"] { background: var(--zl-ink); color: #fff; }

.dl { margin-bottom: 40px; }
.dl-month + .dl-month { margin-top: 14px; }
.dl-month__t {
	position: sticky;
	top: calc(60px + env(safe-area-inset-top, 0px));
	z-index: 5;
	margin: 0;
	padding: 8px 2px 6px;
	background: rgba(255, 255, 255, .92);
	-webkit-backdrop-filter: blur(8px);
	backdrop-filter: blur(8px);
	color: var(--zl-ink-72);
	font-family: var(--zl-font);
	font-weight: 700;
	font-size: 13px;
	letter-spacing: .04em;
	text-transform: uppercase;
}
.dl-list {
	display: flex;
	flex-direction: column;
	border: var(--zl-line, 1.5px) solid var(--zl-ink-16);
	gap: 1px;
	border-radius: var(--zl-r-card, 16px);
	background: var(--zl-ink-7);
	overflow: hidden;
}
.dl-row {
	display: grid;
	grid-template-columns: 38px 18px minmax(0, 1fr) auto;
	align-items: center;
	gap: 8px;
	min-height: 46px;
	padding: 5px 12px;
	background: #fff;
	color: var(--zl-ink);
	text-decoration: none;
	transition: background-color .2s;
}
.dl-row:hover, .dl-row:active { background: #f6f7fb; color: var(--zl-ink); }
.dl-row.is-today { box-shadow: inset 3px 0 0 var(--zl-ink); }

.dl-date { display: flex; align-items: baseline; gap: 3px; line-height: 1; }
.dl-date b { font-size: 17px; font-weight: 700; }
.dl-date small { color: var(--zl-ink-55); font-size: 11px; }

.dl-dot {
	justify-self: center;
	width: 12px;
	height: 12px;
	border-radius: 50%;
	background: var(--c, var(--zl-ink-16));
}
.dl-main {
	min-width: 0;
	overflow: hidden;
	color: var(--zl-ink-72);
	font-size: 14px;
	white-space: nowrap;
	text-overflow: ellipsis;
}
.dl-main:empty::before { content: '—'; color: var(--zl-ink-40); }

.dl-end { display: flex; align-items: center; gap: 5px; }
.dl-flag {
	padding: 2px 6px;
	border-radius: 6px;
	font-style: normal;
	font-weight: 700;
	font-size: 11px;
	line-height: 1.3;
}
.dl-flag.is-man { background: var(--zl-warn-bg); color: var(--zl-warn); }
.dl-flag.is-dep { background: var(--zl-ink-7); color: var(--zl-ink-72); }
.dl-mens { width: 7px; height: 7px; border-radius: 50%; background: #E8A3AF; }
.dl-mark { min-width: 26px; font-size: 15px; font-weight: 700; text-align: right; }
.dl-mark.is-pos { color: var(--zl-ok); }
.dl-mark.is-neg { color: var(--zl-warn); }
.dl-mark.is-zero { color: var(--zl-ink-55); }

.dl-ic { display: grid; place-items: center; }
.dl-ic svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.dl-row.is-ev .dl-main,
.dl-row.is-cp .dl-main { grid-column: 3 / -1; color: var(--zl-ink); font-weight: 600; }
.dl-row.is-ev .dl-ic { color: var(--zl-warn); }
.dl-row.is-cp { background: var(--blue_4, #e6f0fb); }
.dl-row.is-cp:hover, .dl-row.is-cp:active { background: #d8e6f7; }

.dl[data-f="ev"] .dl-row:not(.is-ev),
.dl[data-f="cp"] .dl-row:not(.is-cp),
.dl[data-f="ev"] .dl-month:not(:has(.is-ev)),
.dl[data-f="cp"] .dl-month:not(:has(.is-cp)) { display: none; }

@media (width > 600px) {
	.dl-row { grid-template-columns: 44px 18px minmax(0, 1fr) auto; padding: 6px 16px; }
}
</style>
