<style>
/* ==========================================================================
   Форма задачи (дополнение к inc/automatism_style.php и inc/diary_quiz_style.php)
   ========================================================================== */

#autoQuiz.task-quiz { margin-top: 10px; }

/* название + «сделано» */
#autoQuiz .tf-title { display: flex; align-items: center; gap: 10px; }
#autoQuiz .tf-title .dq-check { flex: 0 0 22px; padding-top: 0; }
#autoQuiz .tf-title .d-mark { flex-basis: 22px; width: 22px; height: 22px; border-radius: 6px; }
#autoQuiz .tf-title .sr-input:checked ~ .d-mark::after { left: 6px; top: 1px; width: 6px; height: 11px; }
#autoQuiz input#tfTitle {
    flex: 1;
    min-width: 0;
    padding: 8px 13px 9px;
    font-family: var(--font_accent);
    font-size: 19px;
    font-weight: bold;
    line-height: 1.1;
}
#autoQuiz .tf-title.is-done input#tfTitle { color: var(--blue_3); text-decoration: line-through; }
#autoQuiz input.invalid {
    border-color: var(--red);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--red) 30%, #fff);
}

/* тип цели */
#autoQuiz .tf-goal-types { display: grid; grid-template-columns: 1fr; gap: 8px; }
#autoQuiz .tf-goal-types .d-mark { border-radius: 50%; }

/* блок параметров цели */
#autoQuiz .tf-box {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-top: 12px;
    padding: 14px;
    border: 1.5px solid var(--aq-line);
    border-radius: var(--border-radius);
    background: var(--bg_1);
}
#autoQuiz .tf-box .dq-sub { margin-top: 0; }
#autoQuiz .tf-box input[type="text"] { padding: 9px 12px; }
#autoQuiz .tf-sub-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
#autoQuiz .tf-sub-row .dq-count { text-transform: none; letter-spacing: 0; }

/* пункты */
#autoQuiz .tf-steps-title {
    flex: 1;
    font-family: var(--font_accent);
    font-size: 17px;
    font-weight: bold;
    line-height: 1.05;
}
#autoQuiz .dq-section-top .dq-count { margin-left: 0; }

/* дата и select */
#autoQuiz .tf-date { display: flex; align-items: center; gap: 14px; }
#autoQuiz .tf-date input { flex: 1; min-width: 0; }
#autoQuiz .tf-date .dq-link-btn { margin-left: 0; }
#autoQuiz input[type="date"],
#autoQuiz select {
    width: 100%;
    min-height: 46px;
    padding: 11px 13px;
    border: 1.5px solid var(--aq-line);
    border-radius: var(--border-radius);
    background-color: #fff;
    color: var(--blue_1);
    font-family: var(--font_main);
    font-size: 15px;
    line-height: 1.4;
    transition: border-color .15s, box-shadow .15s;
}
#autoQuiz input[type="date"]::-webkit-date-and-time-value { text-align: left; }
#autoQuiz select {
    -webkit-appearance: none;
    appearance: none;
    padding-right: 38px;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 16 16' fill='none'%3E%3Cpath d='M3 6l5 5 5-5' stroke='%23889' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 13px center;
    text-overflow: ellipsis;
    cursor: pointer;
}
#autoQuiz input[type="date"]:focus,
#autoQuiz select:focus {
    outline: none;
    border-color: var(--blue_3);
    box-shadow: 0 0 0 3px var(--blue_4);
}

/* кнопка сохранения */
#autoQuiz.task-quiz #nextBtn { flex: 1; }

@media (min-width: 560px) {
    #autoQuiz .tf-goal-types { grid-template-columns: 1fr 1fr; }
}
</style>
