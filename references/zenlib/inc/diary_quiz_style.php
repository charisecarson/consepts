<style>


#autoQuiz.diary-quiz input[type="color"] { cursor: pointer; }

#autoQuiz.diary-quiz .zn-rich { border-radius: 0; }

#autoQuiz .dq-types .d-mark { border-radius: 50%; }

/* range: компактно, значение — в строке заголовка */
#autoQuiz.diary-quiz .belief { padding: 0; border: 0; border-radius: 0; background: none; }
#autoQuiz.diary-quiz .belief input[type="range"] { margin: 10px 0 6px; }
#autoQuiz.diary-quiz .dq-range { margin-bottom: 20px; }

/* списки чекбоксов / radio (как в ACF) */
#autoQuiz .dq-opts { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; }
#autoQuiz .dq-opts.cols2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 14px; }
#autoQuiz .dq-opts.row { flex-direction: row; flex-wrap: wrap; gap: 8px 18px; }
#autoQuiz .dq-opts + .chip-add { margin-top: 12px; }
#autoQuiz .dq-opt { position: relative; display: inline-flex; margin: 0; font-size: 14px; line-height: 1.25; cursor: pointer; }
#autoQuiz .dq-opt > span { display: inline-flex; align-items: flex-start; gap: 6px; }
#autoQuiz .dq-opt > span::before {
    content: "\e907";
    flex: 0 0 auto;
    font-family: "icomoon" !important;
    font-size: 18px;
    line-height: 1;
    color: var(--blue_2);
}
#autoQuiz .dq-opt input[type="radio"] + span::before { content: "\e909"; font-size: 14px; margin-top: 2px; }
#autoQuiz .dq-opt input[type="checkbox"]:checked + span::before { content: "\e908"; color: var(--blue_1); }
#autoQuiz .dq-opt input[type="radio"]:checked + span::before { content: "\e90a"; color: var(--blue_1); }
#autoQuiz .dq-opt input:focus-visible + span { outline: 2px solid var(--blue_3); outline-offset: 2px; border-radius: 4px; }
#autoQuiz .dq-daily .dq-opt input:checked + span { color: var(--blue_3); text-decoration: line-through; opacity: .5; }

#autoQuiz .dq-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
#autoQuiz .dq-pair .dq-sub { margin-top: 4px; }

/* навигация прилипает к низу */
#autoQuiz.diary-quiz #mainNav {
    position: sticky;
    bottom: 0;
    z-index: 20;
    margin: 26px -20px 0;
    padding: 12px 20px calc(12px + env(safe-area-inset-bottom, 0px));
    border-top: 0;
    background: none;
    box-shadow: none;
}

/* ежедневное */
#autoQuiz.diary-quiz .field-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
#autoQuiz .dq-count {
    display: inline-block;
    flex: 0 0 auto;
    margin-left: auto;
    padding: 3px 9px 4px;
    border-radius: 12px;
    background: var(--blue_4);
    font-family: var(--font_main);
    font-size: 12px;
    font-weight: bold;
    vertical-align: middle;
    color: var(--blue_3);
}
#autoQuiz .dq-sub { margin-top: 10px; }
#autoQuiz .dq-sub .chips { margin-bottom: 0; }
#autoQuiz .dq-sub-label {
    display: block;
    margin-bottom: 6px;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--blue_3);
}

/* списки задач */
#autoQuiz .dq-sections { display: flex; flex-direction: column; gap: 12px; margin-bottom: 12px; }
#autoQuiz .dq-section {
    padding: 12px 14px;
    border: 1.5px solid var(--aq-line);
    border-radius: var(--border-radius);
    background: var(--bg_1);
}
#autoQuiz .dq-section-top { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
#autoQuiz .dq-section-top .icon-btn { flex: 0 0 28px; }
#autoQuiz input.dq-section-title {
    flex: 1;
    padding: 4px 0 5px;
    border: 0;
    border-bottom: 1.5px dashed var(--aq-line);
    border-radius: 0;
    background: none;
    font-family: var(--font_accent);
    font-size: 15px;
    font-weight: bold;
    line-height: 1.1;
}
#autoQuiz input.dq-section-title:focus { box-shadow: none; border-bottom-color: var(--blue_3); }
#autoQuiz .dq-tasks { display: flex; flex-direction: column; gap: 6px; }
#autoQuiz .dq-task { display: flex; align-items: flex-start; gap: 8px; }
#autoQuiz .dq-check { position: relative; flex: 0 0 18px; padding-top: 11px; cursor: pointer; }
#autoQuiz .dq-check .d-mark { display: block; margin: 0; background: #fff; }
#autoQuiz textarea.dq-task-text {
    flex: 1;
    min-height: 40px;
    padding: 8px 11px;
    font-size: 14.5px;
    resize: none;
    overflow: hidden;
}
#autoQuiz .dq-task.is-done .dq-task-text { color: var(--blue_3); text-decoration: line-through; }
#autoQuiz .dq-task .icon-btn,
#autoQuiz .dq-prior { flex: 0 0 28px; margin-top: 6px; }
#autoQuiz .dq-prior {
    width: 28px;
    height: 28px;
    padding: 0;
    border: 1.5px solid var(--aq-line);
    border-radius: 50%;
    background: #fff;
    color: var(--blue_2);
    font-family: var(--font_main);
    font-size: 15px;
    font-weight: bold;
    line-height: 1;
    cursor: pointer;
    transition: all .15s;
}
#autoQuiz .dq-prior:hover { border-color: var(--blue_3); }
#autoQuiz .dq-prior.is-on { border-color: var(--red); background: var(--red); color: var(--blue_1); }
#autoQuiz .dq-add-task {
    margin: 8px 0 0 26px;
    padding: 4px 0;
    border: 0;
    background: none;
    color: var(--blue_3);
    font-family: var(--font_main);
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}
#autoQuiz .dq-add-task:hover { color: var(--blue_1); }

#autoQuiz .zn-rich__area p,
#autoQuiz .dq-summary-rich p,
#autoQuiz .dq-recap-html p { margin: 0 0 8px; }
#autoQuiz .zn-rich__area ul, #autoQuiz .zn-rich__area ol,
#autoQuiz .dq-summary-rich ul, #autoQuiz .dq-summary-rich ol,
#autoQuiz .dq-recap-html ul, #autoQuiz .dq-recap-html ol { margin: 0 0 8px; padding-left: 22px; }
#autoQuiz .zn-rich__area ol,
#autoQuiz .dq-summary-rich ol,
#autoQuiz .dq-recap-html ol { list-style: decimal; }
#autoQuiz .zn-rich__area ol > li,
#autoQuiz .dq-summary-rich ol > li,
#autoQuiz .dq-recap-html ol > li { margin-left: 0; list-style: decimal; }
#autoQuiz .zn-rich__area ol > li::before,
#autoQuiz .dq-summary-rich ol > li::before,
#autoQuiz .dq-recap-html ol > li::before { content: none; }
#autoQuiz .dq-summary-rich > :last-child,
#autoQuiz .dq-recap-html > :last-child { margin-bottom: 0; }
#autoQuiz .dq-summary-rich { font-size: 14.5px; line-height: 1.55; }

/* recap */
#autoQuiz .dq-recap-html { font-size: 14px; line-height: 1.5; }
#autoQuiz .dq-recap-edit { margin-left: 6px; font-weight: normal; color: var(--blue_1); text-decoration: underline; text-underline-offset: 2px; }

#autoQuiz .dq-count[hidden] { display: none; }
#autoQuiz .dq-link-btn {
    flex: 0 0 auto;
    margin-left: auto;
    padding: 0;
    border: 0;
    background: none;
    color: var(--blue_1);
    font-family: var(--font_main);
    font-size: 14px;
    font-weight: normal;
    line-height: 1.3;
    text-decoration: underline;
    text-underline-offset: 2px;
    cursor: pointer;
}
#autoQuiz .dq-link-btn:hover { color: var(--blue_3); }

/* цвет дня */
#autoQuiz .dq-palette { display: flex; flex-wrap: wrap; gap: 10px; }
#autoQuiz .dq-swatch {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: var(--c, #fff);
    box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .08);
    cursor: pointer;
    transition: transform .15s, box-shadow .15s;
}
#autoQuiz .dq-swatch:hover { transform: scale(1.08); }
#autoQuiz .dq-swatch.is-on { box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--blue_1); }
#autoQuiz .dq-swatch:focus-visible { outline: 2px solid var(--blue_3); outline-offset: 3px; }
#autoQuiz .dq-swatch-custom { border: 1.5px dashed var(--blue_2); box-shadow: none; color: var(--blue_1); }
#autoQuiz .dq-swatch-custom.is-on { border-style: solid; border-color: transparent; }
#autoQuiz .dq-palette .sr-input { bottom: 0; left: 0; }

/* итог */
#autoQuiz .dq-day { display: flex; align-items: center; gap: 16px; margin-bottom: 16px; }
#autoQuiz .dq-day-mark {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 72px;
    width: 72px;
    height: 72px;
    border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(0,0,0,.06);
    font-family: var(--font_accent);
    font-size: 23px;
    font-weight: bold;
    line-height: 1;
    color: var(--blue_1);
}
#autoQuiz .dq-day-info { display: flex; flex-direction: column; gap: 6px; }
#autoQuiz .dq-day-info .ba-label { margin: 0; }
#autoQuiz .dq-tags { display: flex; flex-wrap: wrap; gap: 6px; }
#autoQuiz .dq-tags span {
    padding: 3px 10px 4px;
    border-radius: 14px;
    background: var(--blue_4);
    font-size: 13px;
}
#autoQuiz .dq-mens {
    align-self: flex-start;
    padding: 3px 10px 4px;
    border-radius: 14px;
    background: color-mix(in srgb, var(--red) 35%, #fff);
    font-size: 13px;
}
#autoQuiz .dq-tiles {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 8px;
    margin-bottom: 22px;
}
#autoQuiz .dq-tile {
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding: 10px 12px;
    border-radius: var(--border-radius);
    background: var(--bg_1);
}
#autoQuiz .dq-tile strong {
    font-family: var(--font_accent);
    font-size: 16px;
    font-weight: bold;
    line-height: 1.05;
    color: var(--blue_1);
}
#autoQuiz .dq-sec-title { margin: 8px 0 4px !important; font-weight: bold; }
#autoQuiz .dq-sec-title:first-child { margin-top: 0 !important; }
#autoQuiz ul.dq-task-list { margin: 0; padding: 0; list-style: none; }
#autoQuiz .dq-task-list li { display: flex; align-items: flex-start; gap: 8px; margin: 0 0 4px; }
#autoQuiz .dq-tick {
    position: relative;
    flex: 0 0 16px;
    width: 16px;
    height: 16px;
    margin-top: 3px;
    border: 2px solid var(--blue_2);
    border-radius: 4px;
}
#autoQuiz .dq-task-list li.is-done .dq-tick { border-color: var(--blue_1); background: var(--blue_1); }
#autoQuiz .dq-task-list li.is-done .dq-tick::after {
    content: "";
    position: absolute;
    left: 3px;
    top: 0;
    width: 4px;
    height: 8px;
    border: solid #fff;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}
#autoQuiz .dq-task-list li.is-done > span:last-child { color: var(--blue_3); }
#autoQuiz .dq-prior-mark { color: color-mix(in srgb, var(--red) 55%, var(--blue_1)); }
</style>
