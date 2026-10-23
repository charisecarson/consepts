<style>

/* =====================================================================
   Диалог Я-Родитель — оформление в виде чата
   (page-new-product.php: post_type "product", ACF-репитер "dialog")
   ===================================================================== */

/* ---------- базовый сброс ACF-полей под безрамочный стиль темы ---------- */

.product .acf-field {
    margin: 0 0 20px;
    padding: 0 !important;
    border: none !important;
    box-shadow: none !important;
    background: transparent !important;
}

.product .acf-form textarea,
.product .acf-form input[type="text"] {
    font-family: var(--font_main);
    color: var(--blue_1);
    outline: none;
}

.product .acf-form textarea {
    field-sizing: content;
    min-height: 20px;
    resize: none;
    overflow: hidden;
    line-height: 22px;
}

.product .acf-form .acf-label label {
    font-weight: normal !important;
}


/* ---------- вступление над формой ---------- */

.dialog_intro {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 26px;
    padding: 16px 18px;
    background: var(--blue_4);
    border-radius: var(--border-radius);
}

.dialog_intro_icon {
    flex-shrink: 0;
    font-size: 26px;
    line-height: 1;
}

.dialog_intro_title {
    margin-bottom: 4px;
    font-family: var(--font_accent);
    font-weight: bold;
    font-size: 16px;
    color: var(--blue_1);
}

.dialog_intro p {
    font-size: 14px;
    line-height: 20px;
    color: var(--blue_3);
}


/* ---------- дата записи (поле «Дата» = post_title) — маленькая метка ---------- */

.product [data-name="_post_title"] {
    margin-bottom: 18px !important;
}

.product [data-name="_post_title"] .acf-label label {
    display: none;
}

.product [data-name="_post_title"] textarea {
    display: inline-block;
    width: auto;
    min-width: 0;
    padding: 5px 14px;
    border-radius: 16px !important;
    background: var(--bg_1);
    font-family: var(--font_main);
    font-size: 12px;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: var(--blue_2);
}


/* ---------- поле «Тема» — как заголовок беседы ---------- */

.product [data-name="tema"] {
    margin-bottom: 26px !important;
}

.product [data-name="tema"] .acf-label label {
    display: block;
    margin-bottom: 6px !important;
    font-size: 10px;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: var(--blue_2);
}

.product [data-name="tema"] input[type="text"] {
    width: 100%;
    padding: 0 0 8px;
    border: none;
    border-bottom: 1px solid var(--blue_2);
    background: transparent;
    font-family: var(--font_accent);
    font-weight: bold;
    font-size: 19px;
}

.product [data-name="tema"] input[type="text"]::placeholder {
    color: var(--blue_2);
    opacity: .6;
}


/* ---------- окно чата (репитер "dialog") ---------- */

.product .dialog > .acf-input > .acf-repeater {
    position: relative;
    padding: 20px 14px 84px;
    background: var(--bg_1);
    border-radius: 16px !important;
}

.product .dialog .acf-repeater .acf-row {
    position: relative;
    display: flex !important;
    flex-direction: column !important;
    gap: 10px;
    margin-bottom: 26px;
}

.product .dialog .acf-repeater .acf-row:last-child {
    margin-bottom: 0;
}

/* два поля внутри реплики становятся прямыми flex-элементами строки,
   чтобы align-self разводил их по разным сторонам */
.product .dialog .acf-repeater .acf-row > .acf-fields {
    display: contents;
}

.product .dialog [data-name="me"],
.product .dialog [data-name="me_wise"] {
    max-width: 88%;
}

.product .dialog [data-name="me"] {
    align-self: flex-start;
}

.product .dialog [data-name="me_wise"] {
    align-self: flex-end;
}

/* подписи собеседников */
.product .dialog [data-name="me"] .acf-label,
.product .dialog [data-name="me_wise"] .acf-label {
    margin: 0 0 6px !important;
}

.product .dialog [data-name="me"] .acf-label label,
.product .dialog [data-name="me_wise"] .acf-label label {
    display: block;
    font-size: 10px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--blue_2);
}

.product .dialog [data-name="me"] .acf-label label:before {
    content: "🌊 ";
}

.product .dialog [data-name="me_wise"] .acf-label {
    text-align: right;
}

.product .dialog [data-name="me_wise"] .acf-label label:before {
    content: "🌿 ";
}

/* сами пузыри */
.product .dialog [data-name="me"] .acf-input,
.product .dialog [data-name="me_wise"] .acf-input {
    box-shadow: var(--shadow_card);
}

.product .dialog [data-name="me"] .acf-input {
    background: #fff;
    border-radius: 18px 18px 18px 4px !important;
}

.product .dialog [data-name="me_wise"] .acf-input {
    background: var(--blue_4);
    border-radius: 18px 18px 4px 18px !important;
}

.product .dialog [data-name="me"] textarea,
.product .dialog [data-name="me_wise"] textarea {
    width: 100%;
    padding: 13px 18px !important;
    font-size: 15px;
}

.product .dialog [data-name="me"] textarea {
    color: var(--blue_3);
}

.product .dialog [data-name="me_wise"] textarea {
    color: var(--blue_1);
}

.product .dialog [data-name="me"] textarea::placeholder,
.product .dialog [data-name="me_wise"] textarea::placeholder {
    color: var(--blue_2);
    opacity: .7;
}

/* кнопка удаления реплики — маленький кружок поверх строки */
.product .dialog .acf-repeater .acf-row-handle.remove {
    position: absolute;
    top: -8px;
    right: 4px;
    z-index: 2;
    width: 22px;
    height: 22px;
    background: transparent;
}

.product .dialog .acf-repeater .acf-row-handle.remove .acf-icon {
    width: 22px;
    height: 22px;
    border: none;
    border-radius: 50%;
    background: #fff;
    box-shadow: var(--shadow_card);
    color: var(--blue_2);
    text-indent: 0;
}

.product .dialog .acf-icon.-minus:before {
    content: "\e905";
    font-family: "icomoon" !important;
    font-size: 10px;
}

/* кнопка «Добавить» — по центру внизу окна чата */
.product .dialog .acf-repeater > .acf-actions {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 20px;
    display: flex;
    justify-content: center;
    margin: 0;
}

.product .dialog .acf-repeater > .acf-actions .acf-button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 22px 11px;
    border: none;
    border-radius: 16px;
    background: var(--blue_1);
    color: #fff;
    font-family: var(--font_main);
    font-size: 14px;
    text-shadow: none;
    box-shadow: var(--shadow_card);
}

.product .dialog .acf-repeater > .acf-actions .acf-button:before {
    content: "+";
    font-size: 17px;
    line-height: 1;
}


/* ---------- кнопка «Сохранить» ---------- */

.product .acf-form-submit {
    margin-top: 26px;
}

.product .acf-form-submit input[type="submit"] {
    display: block;
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 16px;
    background: var(--blue_1);
    color: #fff;
    font-family: var(--font_main);
    font-size: 16px;
    text-shadow: none;
    box-shadow: var(--shadow_card);
}


/* ---------- широкие экраны ---------- */

@media (width > 700px) {
    .product .dialog [data-name="me"],
    .product .dialog [data-name="me_wise"] {
        max-width: 70%;
    }
}

</style>
