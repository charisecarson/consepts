<style>


#autoQuiz.diary-quiz {
    --aq-line: color-mix(in srgb, var(--blue_2) 45%, #fff);
    color: var(--blue_1);
    font-family: var(--font_main);
    font-size: 15px;
}
#autoQuiz.diary-quiz [hidden] { display: none !important; }
#autoQuiz.diary-quiz *, #autoQuiz.diary-quiz *::before, #autoQuiz.diary-quiz *::after { box-sizing: border-box; }

#autoQuiz.diary-quiz .aq-alert {
    margin-bottom: 18px;
    padding: 12px 14px;
    border: 1.5px solid var(--red);
    border-radius: var(--border-radius);
    background: color-mix(in srgb, var(--red) 18%, #fff);
    font-size: 14px;
}


#autoQuiz.diary-quiz .step-head { margin-bottom: 18px; }
#autoQuiz.diary-quiz .step-sub {
    margin: 0 0 2px;
    font-size: 12px;
    font-weight: bold;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--blue_2);
}
#autoQuiz.diary-quiz .step-head h2 {
    margin: 0;
    font-family: var(--font_accent);
    font-size: 24px;
    font-weight: bold;
    line-height: 1.1;
    color: var(--blue_1);
}


#autoQuiz.diary-quiz .thought-recap {
    margin-bottom: 22px;
    padding: 12px 14px;
    border-left: 3px solid var(--blue_3);
    border-radius: var(--border-radius);
    background: var(--blue_4);
}
#autoQuiz.diary-quiz .recap-label {
    display: block;
    margin-bottom: 3px;
    font-size: 11px;
    font-weight: bold;
    color: var(--blue_3);
}
#autoQuiz.diary-quiz .recap-text {
    margin: 0;
    font-size: 15px;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}


#autoQuiz.diary-quiz .field { margin-bottom: 26px; }
#autoQuiz.diary-quiz .field:last-child { margin-bottom: 0; }
#autoQuiz.diary-quiz .field > label,
#autoQuiz.diary-quiz .field-label {
    display: block;
    margin-bottom: 6px;
    font-family: var(--font_accent);
    font-size: 17px;
    font-weight: bold;
    line-height: 1.05;
    color: var(--blue_1);
}
#autoQuiz.diary-quiz .req { margin-left: 2px; color: var(--blue_3); }
#autoQuiz.diary-quiz .hint {
    margin: 0 0 10px;
    font-size: 13px;
    line-height: 1.45;
    color: var(--blue_3);
}
#autoQuiz.diary-quiz .hint a {
    color: var(--blue_1);
    text-decoration: underline;
    text-underline-offset: 2px;
}

#autoQuiz.diary-quiz textarea,
#autoQuiz.diary-quiz input[type="text"] {
    width: 100%;
    padding: 11px 13px;
    border: 1.5px solid var(--aq-line);
    border-radius: var(--border-radius);
    background: #fff;
    color: var(--blue_1);
    font-family: var(--font_main);
    font-size: 15px;
    line-height: 1.4;
    resize: vertical;
    transition: border-color .15s, box-shadow .15s;
}
#autoQuiz.diary-quiz textarea::placeholder,
#autoQuiz.diary-quiz input[type="text"]::placeholder { color: var(--blue_2); }
#autoQuiz.diary-quiz textarea:focus,
#autoQuiz.diary-quiz input[type="text"]:focus {
    outline: none;
    border-color: var(--blue_3);
    box-shadow: 0 0 0 3px var(--blue_4);
}
#autoQuiz.diary-quiz textarea.invalid {
    border-color: var(--red);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--red) 30%, #fff);
}
#autoQuiz.diary-quiz .err {
    display: none;
    margin: 7px 0 0;
    font-size: 13px;
    font-weight: bold;
    color: color-mix(in srgb, var(--red) 45%, var(--blue_1));
}
#autoQuiz.diary-quiz .err.show { display: block; }


#autoQuiz.diary-quiz .belief {
    padding: 14px 16px 12px;
    border: 1.5px solid var(--aq-line);
    border-radius: var(--border-radius);
    background: #fff;
}
#autoQuiz.diary-quiz input[type="range"] {
    -webkit-appearance: none;
    appearance: none;
    width: 100%;
    height: 6px;
    margin: 8px 0 4px;
    border-radius: 4px;
    background: linear-gradient(to right, var(--blue_1) var(--val, 50%), var(--aq-line) var(--val, 50%));
    cursor: pointer;
}
#autoQuiz.diary-quiz input[type="range"]::-webkit-slider-thumb {
    -webkit-appearance: none;
    width: 22px;
    height: 22px;
    border: 3px solid var(--blue_1);
    border-radius: 50%;
    background: #fff;
    box-shadow: var(--shadow_card);
}
#autoQuiz.diary-quiz input[type="range"]::-moz-range-thumb {
    width: 16px;
    height: 16px;
    border: 3px solid var(--blue_1);
    border-radius: 50%;
    background: #fff;
    box-shadow: var(--shadow_card);
}
#autoQuiz.diary-quiz input[type="range"]::-moz-range-track { height: 6px; border-radius: 4px; background: var(--aq-line); }
#autoQuiz.diary-quiz input[type="range"]::-moz-range-progress { height: 6px; border-radius: 4px; background: var(--blue_1); }
#autoQuiz.diary-quiz .belief-scale {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-top: 2px;
    font-size: 12px;
    color: var(--blue_3);
}
#autoQuiz.diary-quiz .belief-val {
    font-family: var(--font_accent);
    font-size: 19px;
    font-weight: bold;
    line-height: 1;
    white-space: nowrap;
    color: var(--blue_1);
}


#autoQuiz.diary-quiz .arglist { display: flex; flex-direction: column; gap: 12px; margin-bottom: 12px; }
#autoQuiz.diary-quiz .arg-row {
    padding: 12px 14px;
    border: 1.5px solid var(--aq-line);
    border-radius: var(--border-radius);
    background: var(--bg_1);
}
#autoQuiz.diary-quiz .arglist-against .arg-row { border-style: dashed; }
#autoQuiz.diary-quiz .arg-row-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
#autoQuiz.diary-quiz .arg-index {
    font-family: var(--font_accent);
    font-size: 15px;
    font-weight: bold;
    line-height: 1;
    color: var(--blue_1);
}
#autoQuiz.diary-quiz .icon-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    padding: 0;
    border: 1.5px solid var(--aq-line);
    border-radius: 50%;
    background: #fff;
    color: var(--blue_1);
    font-size: 16px;
    line-height: 1;
    cursor: pointer;
    transition: background .15s, border-color .15s;
}
#autoQuiz.diary-quiz .icon-btn:hover { border-color: var(--blue_3); background: var(--blue_4); }
#autoQuiz.diary-quiz .icon-btn:disabled { opacity: .35; cursor: not-allowed; }
#autoQuiz.diary-quiz .arg-text { margin-bottom: 10px; font-size: 14.5px; }
#autoQuiz.diary-quiz .arg-belief { display: flex; align-items: center; gap: 10px; }
#autoQuiz.diary-quiz .arg-belief-label { flex: 0 0 auto; font-size: 12px; color: var(--blue_3); }
#autoQuiz.diary-quiz .arg-belief input[type="range"] { flex: 1; margin: 0; }
#autoQuiz.diary-quiz .arg-belief-val {
    flex: 0 0 44px;
    font-family: var(--font_accent);
    font-size: 15px;
    font-weight: bold;
    line-height: 1;
    text-align: right;
    color: var(--blue_1);
}

#autoQuiz.diary-quiz .btn-add {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 15px 9px;
    border: 1.5px dashed var(--blue_2);
    border-radius: 16px;
    background: none;
    color: var(--blue_1);
    font-family: var(--font_main);
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    transition: background .15s, border-color .15s;
}
#autoQuiz.diary-quiz .btn-add:hover { border-style: solid; border-color: var(--blue_3); background: var(--blue_4); }


#autoQuiz.diary-quiz .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
#autoQuiz.diary-quiz .chip { position: relative; display: inline-flex; margin: 0; }
#autoQuiz.diary-quiz .chip input { position: absolute; inset: 0; margin: 0; opacity: 0; cursor: pointer; }
#autoQuiz.diary-quiz .chip span {
    display: inline-flex;
    padding: 7px 13px 8px;
    border: 1.5px solid var(--aq-line);
    border-radius: 16px;
    background: #fff;
    color: var(--blue_1);
    font-size: 14px;
    transition: all .15s;
}
#autoQuiz.diary-quiz .chip input:checked + span { border-color: var(--blue_1); background: var(--blue_1); color: #fff; }
#autoQuiz.diary-quiz .chip input:focus-visible + span { outline: 2px solid var(--blue_3); outline-offset: 2px; }
#autoQuiz.diary-quiz .chip-add { display: flex; gap: 8px; max-width: 420px; }
#autoQuiz.diary-quiz .chip-add input[type="text"] { flex: 1; padding: 8px 13px; border-radius: 16px; font-size: 14px; }
#autoQuiz.diary-quiz .chip-add button {
    padding: 8px 15px;
    border: 1.5px solid var(--aq-line);
    border-radius: 16px;
    background: var(--blue_4);
    color: var(--blue_1);
    font-family: var(--font_main);
    font-size: 14px;
    font-weight: bold;
    white-space: nowrap;
    cursor: pointer;
}
#autoQuiz.diary-quiz .chip-add button:hover { border-color: var(--blue_3); }


#autoQuiz.diary-quiz .distortions { display: flex; flex-direction: column; gap: 8px; }
#autoQuiz.diary-quiz .distortion-card {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 14px;
    border: 1.5px solid var(--aq-line);
    border-radius: var(--border-radius);
    background: #fff;
    cursor: pointer;
    transition: border-color .15s, background .15s;
}
#autoQuiz.diary-quiz .distortion-card:hover { border-color: var(--blue_2); }
#autoQuiz.diary-quiz .distortion-card.is-checked { border-color: var(--blue_1); background: var(--blue_4); }
#autoQuiz.diary-quiz .sr-input {
    position: absolute;
    width: 1px;
    height: 1px;
    margin: -1px;
    padding: 0;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}
#autoQuiz.diary-quiz .d-mark {
    position: relative;
    flex: 0 0 18px;
    width: 18px;
    height: 18px;
    margin-top: 1px;
    border: 2px solid var(--blue_2);
    border-radius: 5px;
    transition: all .15s;
}
#autoQuiz.diary-quiz .sr-input:checked ~ .d-mark { border-color: var(--blue_1); background: var(--blue_1); }
#autoQuiz.diary-quiz .sr-input:checked ~ .d-mark::after {
    content: "";
    position: absolute;
    left: 4px;
    top: 0;
    width: 5px;
    height: 9px;
    border: solid #fff;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}
#autoQuiz.diary-quiz .sr-input:focus-visible ~ .d-mark { outline: 2px solid var(--blue_3); outline-offset: 2px; }
#autoQuiz.diary-quiz .d-body strong { display: block; margin-bottom: 2px; font-size: 14.5px; color: var(--blue_1); }
#autoQuiz.diary-quiz .d-body small { display: block; font-size: 12.5px; line-height: 1.4; color: var(--blue_3); }


#autoQuiz.diary-quiz #mainNav { margin-top: 26px; padding-top: 20px; border-top: 1px solid var(--aq-line); }
#autoQuiz.diary-quiz .nav-group { display: flex; gap: 10px; }
#autoQuiz.diary-quiz .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin: 0;
    padding: 12px 20px 13px;
    border: 1.5px solid transparent;
    border-radius: 16px;
    font-family: var(--font_main);
    font-size: 15px;
    font-weight: bold;
    line-height: 1;
    cursor: pointer;
    transition: all .15s;
}
#autoQuiz.diary-quiz .btn-primary { background: var(--blue_1); color: #fff; }
#autoQuiz.diary-quiz .btn-primary:hover { background: var(--blue_3); }
#autoQuiz.diary-quiz .btn-primary:disabled { opacity: .6; cursor: wait; }
#autoQuiz.diary-quiz .btn-ghost { border-color: var(--blue_2); background: none; color: var(--blue_1); }
#autoQuiz.diary-quiz .btn-ghost:hover { background: var(--blue_4); }
#autoQuiz.diary-quiz .btn-ghost .chev { transform: rotate(180deg); }
#autoQuiz.diary-quiz #backBtn { flex: 0 0 auto; }
#autoQuiz.diary-quiz #nextBtn { flex: 1; }


#autoQuiz.diary-quiz .before-after { display: flex; flex-direction: column; gap: 10px; margin-bottom: 16px; }
#autoQuiz.diary-quiz .ba-item { padding: 14px 16px; border-radius: var(--border-radius); background: var(--blue_4); }
#autoQuiz.diary-quiz .ba-label {
    display: block;
    margin-bottom: 4px;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--blue_3);
}
#autoQuiz.diary-quiz .ba-text { margin: 0; font-size: 15px; line-height: 1.45; }
#autoQuiz.diary-quiz .ba-arrow { align-self: center; font-size: 16px; color: var(--blue_2); transform: rotate(90deg); }
#autoQuiz.diary-quiz .belief-compare {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 18px;
    margin-bottom: 22px;
    padding: 12px 18px;
    border-radius: var(--border-radius);
    background: var(--bg_1);
}
#autoQuiz.diary-quiz .bc-item { display: flex; flex-direction: column; align-items: center; gap: 2px; }
#autoQuiz.diary-quiz .bc-label { font-size: 12px; color: var(--blue_3); }
#autoQuiz.diary-quiz .bc-val { font-family: var(--font_accent); font-size: 26px; font-weight: bold; line-height: 1; color: var(--blue_1); }
#autoQuiz.diary-quiz .bc-arrow { font-size: 18px; color: var(--blue_2); }
#autoQuiz.diary-quiz .summary-block { margin-bottom: 16px; }
#autoQuiz.diary-quiz .summary-block h3 {
    margin: 0 0 4px;
    font-family: var(--font_accent);
    font-size: 17px;
    font-weight: bold;
    line-height: 1.05;
    color: var(--blue_1);
}
#autoQuiz.diary-quiz .summary-block p,
#autoQuiz.diary-quiz .summary-block ul { margin: 0; font-size: 14.5px; line-height: 1.55; }

@media (min-width: 720px) {
    #autoQuiz.diary-quiz .step-head h2 { font-size: 42px; }
    #autoQuiz.diary-quiz .before-after { flex-direction: row; align-items: stretch; }
    #autoQuiz.diary-quiz .before-after .ba-item { flex: 1; }
    #autoQuiz.diary-quiz .ba-arrow { transform: none; }
}


</style>
