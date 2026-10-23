<style>
.content .tresklist_form .tresklist { padding: 0; }
.content .tresklist_form .tresklist > .acf-label { display: none; }

.acf-flexible-content .layout { border: none; }
.acf-flexible-content .layout .acf-fc-layout-order { display: none !important; }

[data-layout="block_zadach"] .acf-fc-layout-handle.ui-sortable-handle { display: none !important; }
[data-layout="block_zadach"] .acf-fc-layout-controls { display: none; }
[data-layout="block_zadach"] .acf-fields .acf-label { display: none; }

[data-layout="block_zadach"] .acf-fields .acf-input input {
	padding: 0;
	font-family: "AmaticSC";
	font-weight: bold;
	font-size: 25px;
	line-height: 27px;
}

.acf-field input { color: var(--blue_1); }

.content .acf-fields > .acf-field {
	margin-bottom: 8px;
	padding: 0;
	border: none;
}

.acf-field textarea {
	min-height: 20px;
	padding: 0;
	border: none;
	outline: none;
	overflow: hidden;
	resize: vertical;
	field-sizing: content;
	color: var(--blue_1);
	font-family: "NewsCycle", sans-serif;
	line-height: 19px;
}

.acf-flexible-content .layout .acf-fc-layout-handle {
	display: flex;
	align-items: center;
	min-height: 30px;
	padding: 6px 30px 6px 10px;
	border-bottom: 0;
	background: var(--blue_4);
	font-size: 0 !important;
}

.acf-flexible-content .layout .acf-fc-layout-handle::before {
	display: block;
	height: fit-content;
	color: var(--blue_1);
	font-family: "AmaticSC";
	font-weight: bold;
	font-size: 20px;
	line-height: 20px;
}

.acf-flexible-content .layout[data-layout="zadacha"] .acf-fc-layout-handle[data-zagolovok]::before {
	content: attr(data-zagolovok);
}

.acf-flexible-content .layout .acf-fc-layout-controls { top: 5px; right: 5px; }

/* Выполненные задачи */
.acf-flexible-content .layout.tt-done .acf-fc-layout-handle { background: var(--bg_1); }

.acf-flexible-content .layout.tt-done .acf-fc-layout-handle::before {
	color: var(--blue_2);
	text-decoration: line-through;
	text-decoration-thickness: 1px;
}

.tt-hide-done .acf-flexible-content .layout.tt-done { display: none; }

/* Сводка */
.tt-summary[hidden] { display: none; }

.tt-summary {
	margin-bottom: 22px;
	padding: 12px 12px 14px;
	background: var(--bg_1);
}

.tt-total {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	gap: 4px 10px;
}

.tt-total__num b {
	font-family: var(--font_accent);
	font-weight: bold;
	font-size: 29px;
	line-height: 0.9;
}

.tt-total__num span {
	color: var(--blue_2);
	font-family: var(--font_accent);
	font-weight: bold;
	font-size: 19px;
}

.tt-total__num i { font-style: normal; }
.tt-total__label { flex: 1 1 auto; color: var(--blue_2); font-size: 12px; }

.tt-hide {
	padding: 0 0 1px;
	border-bottom: 1px solid currentColor;
	background: none;
	color: var(--blue_1);
	font-size: 13px;
	cursor: pointer;
}

.tt-bar {
	height: 6px;
	margin: 8px 0 12px;
	border-radius: 3px;
	background: #fff;
	overflow: hidden;
}

.tt-bar i {
	display: block;
	height: 100%;
	border-radius: 3px;
	background: var(--blue_1);
	transition: width 0.3s;
}

.tt-blocks { display: flex; flex-direction: column; }

.tt-block {
	display: grid;
	grid-template-columns: minmax(0, 1fr) auto;
	gap: 3px 10px;
	padding: 7px 0;
	border-top: 1px solid #fff;
	background: none;
	color: var(--blue_1);
	text-align: left;
	cursor: pointer;
}

.tt-block:first-child { border-top: none; }
.tt-block__t { font-family: var(--font_accent); font-weight: bold; font-size: 14px; line-height: 1; }
.tt-block__n { color: var(--blue_2); font-size: 12px; font-weight: bold; }
.tt-block__bar { grid-column: 1 / -1; height: 3px; border-radius: 2px; background: #fff; overflow: hidden; }
.tt-block__bar i { display: block; height: 100%; background: var(--blue_3); }
.tt-block.is-full .tt-block__bar i { background: var(--zl-ok); }
.tt-block.is-full .tt-block__n { color: #3f9a45; }

@media (width > 960px) {
	.tt-summary { padding: 16px 18px 18px; }
	.tt-blocks { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 24px; }
	.tt-block:nth-child(2) { border-top: none; }
}

@media (prefers-reduced-motion: reduce) {
	.tt-bar i { transition: none; }
}
</style>
