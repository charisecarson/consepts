<?php
/* Квиз дневника. Аргументы: post_id (0 — новая), state, server_state, error, prev_plan, date */

$dq_pid    = isset( $args['post_id'] ) ? (int) $args['post_id'] : 0;
$dq_edit   = $dq_pid > 0;
$dq_state  = isset( $args['state'] ) ? $args['state'] : dq_default_state();
$dq_server = isset( $args['server_state'] ) && is_array( $args['server_state'] ) ? $args['server_state'] : null;
$dq_error  = isset( $args['error'] ) ? $args['error'] : '';
$dq_prev   = isset( $args['prev_plan'] ) ? $args['prev_plan'] : null;
$dq_date   = isset( $args['date'] ) ? $args['date'] : '';
$dq_ch     = dq_choices();
$dq_rg     = dq_ranges();

$dq_palette = array(
	'#443322' => 'Коричневый',
	'#800c0c' => 'Бордовый',
	'#dd3333' => 'Красный',
	'#f1b4b1' => 'Лососевый',
	'#ffe02e' => 'Золотисто-оранжевый',
	'#c7d63c' => 'Оливковый',
	'#158542' => 'Зелёный',
	'#2da7b4' => 'Тёмная бирюза',
	'#15acec' => 'Голубой',
	'#2845e9' => 'Синий',
	'#2031c9' => 'Индиго',
	'#683799' => 'Фиолетовый',
	'#a8a8a8' => 'Серый',
);

$dq_type_desc = array(
	'zapis'      => 'Ежедневная запись: планы, рутина, состояние и итоги дня',
	'sobytie'    => 'Отметить важное событие',
	'checkpoint' => 'Недельный разбор и план на следующую неделю',
);

$dq_range = function ( $name, $label, $fmt, $left = '', $right = '' ) use ( $dq_rg ) {
	$h = dq_hint( $name );
	if ( $h ) {
		$parts = array_values( array_filter( array_map( 'trim', preg_split( '/\s+[—–-]\s+/u', $h ) ), 'strlen' ) );
		if ( count( $parts ) > 1 ) {
			$left  = $parts[0];
			$right = end( $parts );
		}
	}
	$p = $dq_rg[ $name ];
	?>
	<div class="field dq-range">
		<span class="field-label"><?php echo esc_html( $label ); ?> <span class="dq-count" data-range-val></span></span>
		<div class="belief">
			<input type="range" data-range="<?php echo esc_attr( $name ); ?>" data-fmt="<?php echo esc_attr( $fmt ); ?>" min="<?php echo esc_attr( $p[0] ); ?>" max="<?php echo esc_attr( $p[1] ); ?>" step="<?php echo esc_attr( $p[2] ); ?>" value="<?php echo esc_attr( $p[3] ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
			<div class="belief-scale"><span><?php echo esc_html( $left ); ?></span><span><?php echo esc_html( $right ); ?></span></div>
		</div>
	</div>
	<?php
};

/* $kind: chips (чекбоксы) | radio; $layout: '' (столбик) | cols2 | row */
$dq_opts = function ( $kind, $key, $label, $layout = '', $custom = false, $sub = false ) {
	?>
	<div class="<?php echo $sub ? 'dq-sub' : 'field'; ?>" data-<?php echo esc_attr( $kind ); ?>="<?php echo esc_attr( $key ); ?>">
		<span class="<?php echo $sub ? 'dq-sub-label' : 'field-label'; ?>"><?php echo esc_html( $label ); ?><?php if ( 'toggle' === $custom ) : ?> <button type="button" class="dq-link-btn" data-add-toggle>Добавить новое</button><?php endif; ?></span>
		<div class="dq-opts <?php echo esc_attr( $layout ); ?>"></div>
		<?php if ( $custom ) : ?>
			<div class="chip-add"<?php echo 'toggle' === $custom ? ' hidden' : ''; ?>><input type="text" placeholder="Добавить своё..."><button type="button">Добавить</button></div>
		<?php endif; ?>
	</div>
	<?php
};

$dq_rich = function ( $name, $label, $hint = '' ) {
	?>
	<div class="field" data-rich="<?php echo esc_attr( $name ); ?>">
		<span class="field-label"><?php echo esc_html( $label ); ?></span>
		<?php if ( $hint ) : ?><p class="hint"><?php echo nl2br( esc_html( $hint ) ); ?></p><?php endif; ?>
		<?php zl_rich_editor( $label ); ?>
	</div>
	<?php
};

$dq_sections = function ( $name, $label, $with_prior, $progress = false ) {
	?>
	<div class="field" data-sections="<?php echo esc_attr( $name ); ?>"<?php echo $with_prior ? ' data-prior="1"' : ''; ?>>
		<span class="field-label"><?php echo esc_html( $label ); ?><?php if ( $progress ) : ?> <span class="dq-count" data-plan-progress hidden></span><?php endif; ?></span>
		<div class="dq-sections"></div>
		<button type="button" class="btn-add" data-add-section>+ Добавить раздел</button>
	</div>
	<?php
};

$dq_recap_plan = function () use ( $dq_prev ) {
	if ( ! $dq_prev ) return;
	?>
	<div class="thought-recap">
		<span class="recap-label">План с прошлого чекпойнта <a href="<?php echo esc_url( $dq_prev['edit'] ); ?>" class="dq-recap-edit">изменить</a></span>
		<div class="dq-recap-html"><?php echo $dq_prev['html']; ?></div>
	</div>
	<?php
};
?>

<div id="autoQuiz" class="diary-quiz">
	<form id="quizForm" method="post" novalidate>
		<?php wp_nonce_field( 'dq_save_diary_' . $dq_pid, 'dq_nonce', false ); ?>
		<input type="hidden" name="dq_data" id="dqData" value="">

		<?php if ( $dq_error ) : ?>
			<div class="aq-alert" role="alert"><?php echo esc_html( $dq_error ); ?></div>
		<?php endif; ?>

		<?php if ( $dq_edit ) : ?>
			<div class="field" id="dqTitleField" hidden>
				<label for="dqTitle">Дата</label>
				<input type="text" id="dqTitle" data-bind="title">
			</div>
		<?php endif; ?>

		<!-- TYPE -->
		<section class="step" data-step="type" hidden>
			<div class="step-head">
				<p class="step-sub" data-counter></p>
				<h2>Что записываем?</h2>
			</div>
			<div class="distortions dq-types">
				<?php foreach ( $dq_ch['type'] as $o ) : ?>
					<label class="distortion-card">
						<input type="radio" name="dq_type" class="sr-input" value="<?php echo esc_attr( $o['v'] ); ?>">
						<span class="d-mark" aria-hidden="true"></span>
						<span class="d-body"><strong><?php echo esc_html( $o['l'] ); ?></strong><?php if ( isset( $dq_type_desc[ $o['v'] ] ) ) : ?><small><?php echo esc_html( $dq_type_desc[ $o['v'] ] ); ?></small><?php endif; ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</section>

		<!-- ZAPIS: PLAN -->
		<section class="step" data-step="plan" hidden>
			<div class="step-head">
				<p class="step-sub" data-counter></p>
				<h2>Планирование и&nbsp;реализация</h2>
			</div>

			<div class="field">
				<span class="field-label">Обязательное ежедневное <span class="dq-count" data-daily-count></span></span>
				<div class="dq-daily">
					<?php foreach ( array( 'utro' => 'Утро', 'den' => 'День', 'vecher' => 'Вечер' ) as $p => $l ) : ?>
						<?php $dq_opts( 'chips', 'daily.' . $p, $l, 'cols2', false, true ); ?>
					<?php endforeach; ?>
				</div>
			</div>

			<?php $dq_sections( 'list', 'Запланировано на сегодня', true, true ); ?>
			<?php $dq_sections( 'done', 'Сделано и приблизило к цели', false ); ?>
		</section>

		<!-- ZAPIS: ROUTINE -->
		<section class="step" data-step="routine" hidden>
			<div class="step-head">
				<p class="step-sub" data-counter></p>
				<h2>Рутина</h2>
			</div>

			<div class="field">
				<div class="dq-opts">
					<label class="dq-opt"><input type="checkbox" class="sr-input" data-toggle="mens"><span>Менструация</span></label>
				</div>
			</div>

			<?php $dq_range( 'sleep', 'Часы сна', 'hours', 'Без сна', '20 ч' ); ?>
			<?php $dq_opts( 'radio', 'rezhim', 'Режим дня', 'row' ); ?>

			<div class="field">
				<span class="field-label">Питание</span>
				<div class="dq-pair">
					<?php $dq_opts( 'radio', 'appetit', 'Аппетит', '', false, true ); ?>
					<?php $dq_opts( 'radio', 'chtoEla', 'Что ела', '', false, true ); ?>
				</div>
			</div>

			<?php $dq_opts( 'chips', 'fizra', 'Физра', 'cols2', true ); ?>

			<div class="field">
				<span class="field-label">Работа</span>
				<div class="dq-pair">
					<?php $dq_opts( 'radio', 'prod', 'Продуктивность', '', false, true ); ?>
					<?php $dq_opts( 'radio', 'obyom', 'Объём работы', '', false, true ); ?>
				</div>
			</div>
		</section>

		<!-- ZAPIS: STATE -->
		<section class="step" data-step="state" hidden>
			<div class="step-head">
				<p class="step-sub" data-counter></p>
				<h2>Анализ состояния</h2>
			</div>

			<?php $dq_range( 'nastroenie', 'Настроение', 'text', '-5', '+5' ); ?>
			<?php $dq_range( 'trevozhnost', 'Тревожность', 'text', '0', '10' ); ?>
			<?php $dq_range( 'energiya', 'Энергия', 'text', '-5', '+5' ); ?>
			<?php $dq_range( 'skorost', 'Скорость', 'text', '-5', '+5' ); ?>
			<?php $dq_range( 'reshenij', 'Принятие решений', 'text', 'Трудно решать', 'Импульсивность' ); ?>
			<?php $dq_opts( 'chips', 'manii', 'Признаки мании', '', 'toggle' ); ?>
			<?php $dq_opts( 'chips', 'norm', 'Признаки нормы', '', 'toggle' ); ?>
			<?php $dq_opts( 'chips', 'depr', 'Признаки депрессии', '', 'toggle' ); ?>
			<?php $dq_range( 'maniya', 'Мания', 'text', 'Нет', '5' ); ?>
			<?php $dq_range( 'depressiya', 'Депрессия', 'text', 'Нет', '5' ); ?>
			<?php $dq_opts( 'chips', 'triggery', 'Триггеры', 'cols2', true ); ?>
			<?php $dq_opts( 'chips', 'selfhelp', 'Самопомощь', 'cols2', true ); ?>
		</section>

		<!-- ZAPIS: FINAL -->
		<section class="step" data-step="final" hidden>
			<div class="step-head">
				<p class="step-sub" data-counter></p>
				<h2>Итоги дня</h2>
			</div>

			<?php $dq_range( 'oczenka', 'Общая оценка дня', 'text', 'Ужасный день', 'Отличный день!' ); ?>

			<div class="field">
				<span class="field-label">Цвет дня</span>
				<div class="dq-palette" data-palette="color">
					<?php foreach ( $dq_palette as $hex => $name ) : ?>
						<button type="button" class="dq-swatch" data-swatch="<?php echo esc_attr( $hex ); ?>" style="--c:<?php echo esc_attr( $hex ); ?>" title="<?php echo esc_attr( $name ); ?>" aria-label="<?php echo esc_attr( $name ); ?>" aria-pressed="false"></button>
					<?php endforeach; ?>
					<button type="button" class="dq-swatch dq-swatch-custom" data-swatch-custom title="Свой вариант" aria-label="Свой вариант" aria-pressed="false">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18c1.1 0 1.6-.8 1.6-1.6 0-.5-.2-.9-.5-1.2-.3-.3-.5-.7-.5-1.2 0-.9.7-1.6 1.6-1.6h1.9A4.9 4.9 0 0 0 21 10.5C21 6.4 17 3 12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="7.5" cy="11" r="1.3" fill="currentColor"/><circle cx="10.5" cy="7.3" r="1.3" fill="currentColor"/><circle cx="15" cy="7.5" r="1.3" fill="currentColor"/></svg>
					</button>
					<input type="color" class="sr-input" data-color-input tabindex="-1" aria-hidden="true" value="#f1f2f4">
				</div>
			</div>

			<?php $dq_opts( 'chips', 'words', 'Слова дня', 'cols2', true ); ?>
			<?php $dq_rich( 'dayText', 'Описание дня, планы на завтра' ); ?>
		</section>

		<!-- SOBYTIE -->
		<section class="step" data-step="event" hidden>
			<div class="step-head">
				<p class="step-sub" data-counter></p>
				<h2>Событие</h2>
			</div>

			<div class="field">
				<label for="dqEventWhat">Что произошло?<span class="req">*</span></label>
				<input type="text" id="dqEventWhat" data-bind="eventWhat">
				<p class="err" id="dqEventErr" role="alert">Опиши событие — без этого не сохранить.</p>
			</div>

			<?php $dq_rich( 'eventText', 'Подробности' ); ?>
		</section>

		<!-- CHECKPOINT: REVIEW -->
		<section class="step" data-step="cpReview" hidden>
			<div class="step-head">
				<p class="step-sub" data-counter></p>
				<h2>Итоги недели</h2>
			</div>

			<?php $dq_recap_plan(); ?>
			<?php $dq_rich( 'cpDone', 'Что из запланированного удалось выполнить?' ); ?>

			<?php $dq_rich( 'cpNotDone', 'Что не сделано и почему?' ); ?>

			<?php $dq_rich( 'cpSummary', 'Итоги недели (резюме)' ); ?>
		</section>

		<!-- CHECKPOINT: PLAN -->
		<section class="step" data-step="cpPlan" hidden>
			<div class="step-head">
				<p class="step-sub" data-counter></p>
				<h2>План на следующую неделю</h2>
			</div>

			<?php $dq_rich( 'cpPlan', 'План на следующую неделю', dq_hint( 'cpPlan' ) ); ?>
		</section>

		<div id="mainNav">
			<div class="nav-group">
				<button type="button" id="backBtn" class="btn btn-ghost" hidden><svg class="chev" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>Назад</button>
				<button type="button" id="nextBtn" class="btn btn-primary"><span id="nextLabel">Далее</span><svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
			</div>
		</div>

	</form>
</div>

<script>
(function(){
  "use strict";

  var MODE         = '<?php echo $dq_edit ? 'edit' : 'new'; ?>';
  var STORAGE_KEY  = 'zenlib_diary_draft_v1_u<?php echo (int) get_current_user_id(); ?>';
  var CH           = <?php echo wp_json_encode( $dq_ch ); ?>;
  var DEFAULTS     = <?php echo wp_json_encode( dq_default_state() ); ?>;
  var INITIAL      = <?php echo wp_json_encode( $dq_state ); ?>;
  var SERVER_STATE = <?php echo $dq_server ? wp_json_encode( $dq_server ) : 'null'; ?>;

  var FLOW = { zapis:['plan','routine','state','final'], sobytie:['event'], checkpoint:['cpReview','cpPlan'] };
  var RANGE_TEXT = {
    nastroenie:  {'-5':'Полная апатия','-4':'Сильная грусть','-3':'Грусть','-2':'Подавленность','-1':'Чуть ниже нормы','0':'Норма','1':'Хорошее','2':'Приподнятое','3':'Радостное','4':'Очень приподнятое','5':'Жизнь прекрасна!'},
    trevozhnost: {'0':'Спокойствие','1':'Почти спокойно','2':'Лёгкое беспокойство','3':'Беспокойство','4':'Заметная тревога','5':'Умеренная тревога','6':'Выраженная тревога','7':'Сильная тревога','8':'Очень сильная тревога','9':'На грани паники','10':'Паника'},
    energiya:    {'-5':'Нет сил','-4':'Сильная усталость','-3':'Усталость','-2':'Вялость','-1':'Чуть ниже нормы','0':'Норма','1':'Бодрость','2':'Много энергии','3':'Очень много энергии','4':'Беспокойная энергия','5':'Не могу сидеть на месте'},
    skorost:     {'-5':'Всё очень медленно','-4':'Сильное замедление','-3':'Замедление','-2':'Медленнее обычного','-1':'Чуть медленнее','0':'Норма','1':'Чуть быстрее','2':'Быстрее обычного','3':'Ускорение','4':'Сильное ускорение','5':'х500'},
    reshenij:    {'-2':'Трудно решать','-1':'Не хочется решать','0':'Всё ок','1':'Лёгкие решения','2':'Импульсивные поступки'},
    maniya:      {'0':'Нет','1':'Слабые признаки','2':'Лёгкая','3':'Умеренная','4':'Выраженная','5':'Сильная'},
    depressiya:  {'0':'Нет','1':'Слабые признаки','2':'Лёгкая','3':'Умеренная','4':'Выраженная','5':'Сильная'},
    oczenka:     {'-5':'Ужасный день','-4':'Очень плохой','-3':'Плохой','-2':'Тяжёлый','-1':'Так себе','0':'Норм','1':'Приятный','2':'Хороший','3':'Прекрасный','4':'Супер!','5':'Идеальный день!'}
  };
  function rangeText(key, v){ var m = RANGE_TEXT[key]; return (m && m[String(+v)]) || String(v); }
  var LIST_ARRAYS = ['fizra','manii','norm','depr','triggery','selfhelp','words'];

  var root = document.getElementById('autoQuiz');
  var form = document.getElementById('quizForm');
  var dataInput = document.getElementById('dqData');
  var backBtn = document.getElementById('backBtn');
  var nextBtn = document.getElementById('nextBtn');
  var nextLabel = document.getElementById('nextLabel');
  var eventErr = document.getElementById('dqEventErr');
  var eventInput = document.getElementById('dqEventWhat');

  var state, cur = null;
  var renderers = [];

  // ---- helpers ----
  function esc(str){
    return String(str==null?'':str).replace(/[&<>"']/g, function(ch){
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch];
    });
  }
  function clone(o){ return JSON.parse(JSON.stringify(o)); }
  function prefersReducedMotion(){ return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches; }
  function getPath(p){ var a = p.split('.'), o = state; for(var i=0;i<a.length;i++) o = o[a[i]]; return o; }
  function setPath(p, v){ var a = p.split('.'), o = state; for(var i=0;i<a.length-1;i++) o = o[a[i]]; o[a[a.length-1]] = v; }
  function labelOf(key, v){
    var l = CH[key] || [];
    for(var i=0;i<l.length;i++){ if(l[i].v === String(v)) return l[i].l; }
    return String(v);
  }
  function fmtNum(v){ return String(v).replace('.', ','); }
  function fmtRange(fmt, v, max, key){
    if(fmt === 'text') return rangeText(key, v);
    v = +v;
    switch(fmt){
      case 'signed':   return v > 0 ? '+' + v : String(v);
      case 'hours':    return v <= 0 ? 'Без сна' : fmtNum(v) + ' ч';
      case 'of':       return v + ' / ' + max;
      default:         return fmtNum(v);
    }
  }
  function newTask(){ return {text:'', done:false, prior:false}; }
  function flow(){ return (MODE === 'new' ? ['type'] : []).concat(FLOW[state.type] || FLOW.zapis); }
  function richEmpty(html){
    var d = document.createElement('div'); d.innerHTML = html || '';
    return !d.textContent.replace(/\u00a0/g,' ').trim();
  }
  function autosize(t){ if(!t.offsetParent) return; t.style.height = 'auto'; t.style.height = (t.scrollHeight + 3) + 'px'; }

  // ---- state ----
  function normalize(s){
    var d = clone(DEFAULTS), st = {};
    s = (s && typeof s === 'object') ? s : {};
    Object.keys(d).forEach(function(k){
      var dv = d[k], v = s[k];
      if(Array.isArray(dv)){ st[k] = Array.isArray(v) ? v : dv; }
      else if(dv && typeof dv === 'object'){
        st[k] = {};
        Object.keys(dv).forEach(function(p){ st[k][p] = (v && Array.isArray(v[p])) ? v[p].map(String) : []; });
      }
      else if(typeof dv === 'number'){ var n = parseFloat(v); st[k] = isNaN(n) ? dv : n; }
      else if(typeof dv === 'boolean'){ st[k] = !!v; }
      else { st[k] = (v == null) ? dv : String(v); }
    });
    ['list','done'].forEach(function(k){
      st[k] = st[k].filter(function(x){ return x && typeof x === 'object'; }).map(function(sec){
        var tasks = Array.isArray(sec.tasks) ? sec.tasks : [];
        tasks = tasks.map(function(t){ return {text:String((t && t.text) || ''), done:!!(t && t.done), prior:!!(t && t.prior)}; });
        if(!tasks.length) tasks = [newTask()];
        return {title:String(sec.title || ''), tasks:tasks};
      });
      if(!st[k].length) st[k] = clone(DEFAULTS[k]);
    });
    LIST_ARRAYS.forEach(function(k){ st[k] = st[k].map(String); });
    if(!FLOW[st.type]) st.type = 'zapis';
    return st;
  }

  var saveTimer = null;
  function saveDraft(){ if(MODE !== 'new') return; try{ localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); }catch(e){} }
  function debouncedSave(){ if(MODE !== 'new') return; clearTimeout(saveTimer); saveTimer = setTimeout(saveDraft, 500); }
  function clearDraft(){ clearTimeout(saveTimer); try{ localStorage.removeItem(STORAGE_KEY); }catch(e){} }
  function loadDraft(){
    try{ var raw = localStorage.getItem(STORAGE_KEY); if(raw) state = normalize(JSON.parse(raw)); }catch(e){}
  }

  function onChange(){
    updateDailyCount();
    updatePlanProgress();
    debouncedSave();
  }

  // ---- counters ----
  function planStats(){
    var all = 0, ok = 0;
    state.list.forEach(function(sec){ sec.tasks.forEach(function(t){ if(t.text.trim()){ all++; if(t.done) ok++; } }); });
    return {all:all, ok:ok, pct: all ? Math.round(ok * 100 / all) : 0};
  }
  function dailyStats(){
    var total = 0, sel = 0;
    ['utro','den','vecher'].forEach(function(p){ total += (CH[p] || []).length; sel += state.daily[p].length; });
    return {total:total, sel:sel};
  }
  function updateDailyCount(){
    var el = root.querySelector('[data-daily-count]');
    if(!el) return;
    var d = dailyStats();
    el.textContent = d.sel + ' из ' + d.total;
  }
  function updatePlanProgress(){
    var el = root.querySelector('[data-plan-progress]');
    if(!el) return;
    var p = planStats();
    el.textContent = p.ok + ' из ' + p.all;
    el.hidden = !p.all;
  }

  // ---- options (checkbox / radio lists) ----
  function chipHtml(type, name, o, checked){
    return '<label class="dq-opt"><input type="' + type + '" class="sr-input"' + (name ? ' name="' + esc(name) + '"' : '') + ' value="' + esc(o.v) + '"' + (checked ? ' checked' : '') + '><span>' + esc(o.l) + '</span></label>';
  }
  function initChips(el){
    var path = el.dataset.chips, optKey = path.split('.').pop();
    var chipsEl = el.querySelector('.dq-opts');
    var pool = [];
    function render(){
      var sel = getPath(path);
      pool = (CH[optKey] || []).slice();
      sel.forEach(function(v){ if(!pool.some(function(o){ return o.v === v; })) pool.push({v:v, l:v}); });
      chipsEl.innerHTML = pool.map(function(o){ return chipHtml('checkbox', '', o, sel.indexOf(o.v) !== -1); }).join('');
    }
    chipsEl.addEventListener('change', function(e){
      var t = e.target;
      if(!t.matches('input[type="checkbox"]')) return;
      var arr = getPath(path).filter(function(x){ return x !== t.value; });
      if(t.checked) arr.push(t.value);
      setPath(path, arr);
      onChange();
    });
    var add = el.querySelector('.chip-add'), toggle = el.querySelector('[data-add-toggle]');
    if(add){
      var input = add.querySelector('input'), btn = add.querySelector('button');
      if(toggle){
        toggle.addEventListener('click', function(){
          add.hidden = !add.hidden;
          if(!add.hidden) input.focus();
        });
        input.addEventListener('keydown', function(e){ if(e.key === 'Escape'){ input.value = ''; add.hidden = true; toggle.focus(); } });
      }
      var addCustom = function(){
        var val = input.value.trim();
        if(!val) return;
        var low = val.toLowerCase();
        var ex = pool.filter(function(o){ return o.l.toLowerCase() === low || o.v.toLowerCase() === low; })[0];
        var v = ex ? ex.v : val;
        var arr = getPath(path);
        if(arr.indexOf(v) === -1) arr.push(v);
        if(ex){
          var cb = Array.prototype.filter.call(chipsEl.querySelectorAll('input'), function(i){ return i.value === v; })[0];
          if(cb) cb.checked = true;
        } else {
          render();
        }
        onChange();
        input.value = '';
        if(toggle){ add.hidden = true; toggle.focus(); } else input.focus();
      };
      btn.addEventListener('click', addCustom);
      input.addEventListener('keydown', function(e){ if(e.key === 'Enter'){ e.preventDefault(); addCustom(); } });
    }
    renderers.push(render);
  }

  // ---- radio chips ----
  function initRadio(el){
    var key = el.dataset.radio, chipsEl = el.querySelector('.dq-opts'), name = 'dq_r_' + key;
    function render(){
      chipsEl.innerHTML = (CH[key] || []).map(function(o){ return chipHtml('radio', name, o, String(state[key]) === o.v); }).join('');
    }
    chipsEl.addEventListener('change', function(e){
      if(e.target.name !== name) return;
      state[key] = e.target.value;
      onChange();
    });
    renderers.push(render);
  }

  // ---- ranges ----
  function initRange(el){
    var key = el.dataset.range, fmt = el.dataset.fmt, min = +el.min, max = +el.max;
    var out = el.closest('.field').querySelector('[data-range-val]');
    function show(){
      var v = +el.value;
      out.textContent = fmtRange(fmt, v, max, key);
      el.style.setProperty('--val', ((v - min) / (max - min) * 100) + '%');
    }
    el.addEventListener('input', function(){ state[key] = +el.value; show(); onChange(); });
    renderers.push(function(){ el.value = state[key]; show(); });
  }

  // ---- sections (task lists) ----
  function initSections(el){
    var key = el.dataset.sections, withPrior = el.dataset.prior === '1';
    var wrap = el.querySelector('.dq-sections');

    function render(focusSel){
      var secs = state[key];
      wrap.innerHTML = secs.map(function(sec, si){
        return '<div class="dq-section" data-si="' + si + '">' +
          '<div class="dq-section-top">' +
            '<input type="text" class="dq-section-title" placeholder="Название раздела" value="' + esc(sec.title) + '">' +
            '<button type="button" class="icon-btn" data-act="del-section" title="Удалить раздел" aria-label="Удалить раздел"' + (secs.length <= 1 ? ' disabled' : '') + '>×</button>' +
          '</div>' +
          '<div class="dq-tasks">' + sec.tasks.map(function(t, ti){
            return '<div class="dq-task' + (t.done ? ' is-done' : '') + '" data-ti="' + ti + '">' +
              '<label class="dq-check" title="Выполнено"><input type="checkbox" class="sr-input" data-act="done"' + (t.done ? ' checked' : '') + '><span class="d-mark" aria-hidden="true"></span></label>' +
              (withPrior ? '<button type="button" class="dq-prior' + (t.prior ? ' is-on' : '') + '" data-act="prior" aria-pressed="' + (t.prior ? 'true' : 'false') + '" title="Приоритет">!</button>' : '') +
              '<textarea class="dq-task-text" rows="1" placeholder="Задача">' + esc(t.text) + '</textarea>' +
              '<button type="button" class="icon-btn" data-act="del-task" title="Удалить задачу" aria-label="Удалить задачу">×</button>' +
            '</div>';
          }).join('') + '</div>' +
          '<button type="button" class="dq-add-task" data-act="add-task">+ Задача</button>' +
        '</div>';
      }).join('');
      wrap.querySelectorAll('.dq-task-text').forEach(autosize);
      if(focusSel){ var f = wrap.querySelector(focusSel); if(f) f.focus(); }
    }
    function idx(target){
      var s = target.closest('.dq-section'), t = target.closest('.dq-task');
      return {si: s ? +s.dataset.si : -1, ti: t ? +t.dataset.ti : -1};
    }
    function taskSel(si, ti){ return '.dq-section[data-si="' + si + '"] .dq-task[data-ti="' + ti + '"] .dq-task-text'; }

    wrap.addEventListener('input', function(e){
      var i = idx(e.target);
      if(i.si < 0) return;
      if(e.target.classList.contains('dq-section-title')){
        state[key][i.si].title = e.target.value;
      } else if(e.target.classList.contains('dq-task-text')){
        state[key][i.si].tasks[i.ti].text = e.target.value;
        autosize(e.target);
      }
      onChange();
    });
    wrap.addEventListener('change', function(e){
      if(e.target.dataset.act !== 'done') return;
      var i = idx(e.target);
      state[key][i.si].tasks[i.ti].done = e.target.checked;
      e.target.closest('.dq-task').classList.toggle('is-done', e.target.checked);
      onChange();
    });
    wrap.addEventListener('click', function(e){
      var btn = e.target.closest('button[data-act]');
      if(!btn) return;
      var i = idx(btn), sec = state[key][i.si], act = btn.dataset.act;
      if(act === 'del-section'){
        if(state[key].length > 1) state[key].splice(i.si, 1);
        render();
      } else if(act === 'del-task'){
        if(sec.tasks.length > 1) sec.tasks.splice(i.ti, 1); else sec.tasks[0] = newTask();
        render();
      } else if(act === 'prior'){
        var t = sec.tasks[i.ti];
        t.prior = !t.prior;
        btn.classList.toggle('is-on', t.prior);
        btn.setAttribute('aria-pressed', t.prior ? 'true' : 'false');
      } else if(act === 'add-task'){
        sec.tasks.push(newTask());
        render(taskSel(i.si, sec.tasks.length - 1));
      }
      onChange();
    });
    wrap.addEventListener('keydown', function(e){
      if(e.key !== 'Enter' || e.shiftKey || !e.target.classList.contains('dq-task-text')) return;
      e.preventDefault();
      var i = idx(e.target), sec = state[key][i.si];
      sec.tasks.splice(i.ti + 1, 0, newTask());
      render(taskSel(i.si, i.ti + 1));
      onChange();
    });
    el.querySelector('[data-add-section]').addEventListener('click', function(){
      state[key].push({title:'', tasks:[newTask()]});
      render('.dq-section[data-si="' + (state[key].length - 1) + '"] .dq-section-title');
      onChange();
    });
    renderers.push(function(){ render(); });
  }

  // ---- rich text ----
  function initRich(el){
    var key = el.dataset.rich, box = el.querySelector('.zn-rich'), area = el.querySelector('.zn-rich__area');
    function sync(){ state[key] = richEmpty(area.innerHTML) ? '' : area.innerHTML; onChange(); }
    function bindRich(){ ZLRich.bind(box, sync); }
    if (window.ZLRich) bindRich(); else document.addEventListener('DOMContentLoaded', bindRich);
    renderers.push(function(){ area.innerHTML = state[key] || ''; });
  }

  // ---- init widgets ----
  root.querySelectorAll('[data-chips]').forEach(initChips);
  root.querySelectorAll('[data-radio]').forEach(initRadio);
  root.querySelectorAll('[data-range]').forEach(initRange);
  root.querySelectorAll('[data-sections]').forEach(initSections);
  root.querySelectorAll('[data-rich]').forEach(initRich);

  root.querySelectorAll('[data-bind]').forEach(function(inp){
    var key = inp.dataset.bind;
    inp.addEventListener('input', function(){
      state[key] = inp.value;
      if(key === 'eventWhat' && inp.value.trim()){ eventErr.classList.remove('show'); inp.classList.remove('invalid'); }
      if(inp.tagName === 'TEXTAREA') autosize(inp);
      onChange();
    });
    renderers.push(function(){ inp.value = state[key]; if(inp.tagName === 'TEXTAREA') autosize(inp); });
  });

  root.querySelectorAll('[data-toggle]').forEach(function(cb){
    var key = cb.dataset.toggle;
    cb.addEventListener('change', function(){ state[key] = cb.checked; onChange(); });
    renderers.push(function(){ cb.checked = !!state[key]; });
  });

  (function(){
    var pal = root.querySelector('[data-palette]');
    if(!pal) return;
    var key = pal.dataset.palette;
    var swatches = pal.querySelectorAll('[data-swatch]');
    var customBtn = pal.querySelector('[data-swatch-custom]');
    var picker = pal.querySelector('[data-color-input]');
    function isPreset(c){ return Array.prototype.some.call(swatches, function(b){ return b.dataset.swatch === c; }); }
    function show(){
      var c = (state[key] || '').toLowerCase();
      swatches.forEach(function(b){ var on = b.dataset.swatch === c; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      var custom = !!c && !isPreset(c);
      customBtn.classList.toggle('is-on', custom);
      customBtn.setAttribute('aria-pressed', custom ? 'true' : 'false');
      customBtn.style.setProperty('--c', custom ? c : '');
      customBtn.style.color = custom ? (textColor(c) || 'var(--blue_1)') : '';
      customBtn.title = custom ? 'Свой вариант: ' + c : 'Свой вариант';
    }
    swatches.forEach(function(b){
      b.addEventListener('click', function(){
        state[key] = (state[key] || '').toLowerCase() === b.dataset.swatch ? '' : b.dataset.swatch;
        show(); onChange();
      });
    });
    customBtn.addEventListener('click', function(){
      picker.value = state[key] || '#f1f2f4';
      if(typeof picker.showPicker === 'function'){ try{ picker.showPicker(); return; }catch(e){} }
      picker.click();
    });
    picker.addEventListener('input', function(){ state[key] = picker.value.toLowerCase(); show(); onChange(); });
    renderers.push(show);
  })();

  var typeRadios = root.querySelectorAll('input[name="dq_type"]');
  typeRadios.forEach(function(r){
    r.addEventListener('change', function(){
      if(!r.checked) return;
      state.type = r.value;
      typeRadios.forEach(function(x){ x.closest('.distortion-card').classList.toggle('is-checked', x.checked); });
      onChange();
    });
  });
  renderers.push(function(){
    typeRadios.forEach(function(x){ x.checked = (x.value === state.type); x.closest('.distortion-card').classList.toggle('is-checked', x.checked); });
  });

  function applyStateToFields(){
    renderers.forEach(function(fn){ fn(); });
    updateDailyCount();
    updatePlanProgress();
  }

  // ---- navigation ----
  function scrollToForm(){
    var top = form.getBoundingClientRect().top + window.pageYOffset - 16;
    if(window.pageYOffset > top) window.scrollTo({top:top, behavior: prefersReducedMotion() ? 'auto' : 'smooth'});
  }
  function show(key, noScroll){
    root.querySelectorAll('.step').forEach(function(s){ s.hidden = (s.dataset.step !== key); });
    cur = key;
    var f = flow(), i = f.indexOf(key);
    var c = root.querySelector('.step[data-step="' + key + '"] [data-counter]');
    if(c) c.textContent = 'Шаг ' + (i + 1) + ' из ' + f.length;
    backBtn.hidden = (i === 0);
    nextLabel.textContent = (i === f.length - 1) ? 'Сохранить' : 'Далее';
    root.querySelectorAll('.step[data-step="' + key + '"] textarea').forEach(autosize);
    document.dispatchEvent(new CustomEvent('dq:step', {detail:{key:key, flow:f}}));
    if(!noScroll) scrollToForm();
  }
  document.addEventListener('dq:go', function(e){
    var key = e.detail;
    if(key === cur || flow().indexOf(key) < 0) return;
    show(key, true);
  });
  function validate(key){
    if(key === 'event' && !state.eventWhat.trim()){
      eventErr.classList.add('show');
      eventInput.classList.add('invalid');
      eventInput.focus();
      return false;
    }
    return true;
  }
  function saveEntry(){
    if(state.type === 'sobytie' && !state.eventWhat.trim()){ show('event'); validate('event'); return; }
    dataInput.value = JSON.stringify(state);
    root.querySelectorAll('input:not([type="hidden"]), textarea').forEach(function(el){ el.disabled = true; });
    nextBtn.disabled = true;
    backBtn.disabled = true;
    nextLabel.textContent = 'Сохранение…';
    clearDraft();
    form.submit();
  }

  nextBtn.addEventListener('click', function(){
    if(!validate(cur)) return;
    var f = flow(), i = f.indexOf(cur);
    if(i < f.length - 1) show(f[i + 1]);
    else saveEntry();
  });
  backBtn.addEventListener('click', function(){
    var f = flow(), i = f.indexOf(cur);
    if(i > 0) show(f[i - 1]);
  });
  form.addEventListener('submit', function(e){ if(!dataInput.value) e.preventDefault(); });

  function textColor(hex){
    var m = /^#?([0-9a-f]{6})$/i.exec(hex || '');
    if(!m) return '';
    var n = parseInt(m[1], 16), r = n >> 16, g = (n >> 8) & 255, b = n & 255;
    return (0.299 * r + 0.587 * g + 0.114 * b) < 140 ? '#fff' : '';
  }

  // ---- init ----
  state = normalize(INITIAL);
  if(SERVER_STATE){ state = normalize(SERVER_STATE); saveDraft(); }
  else if(MODE === 'new'){ loadDraft(); }
  applyStateToFields();

  if(SERVER_STATE && MODE === 'new'){
    var fl = flow(); show(fl[fl.length - 1], true);
  } else {
    show(flow()[0], true);
  }

})();
</script>

<?php get_template_part( 'inc/diary_quiz_base_style' ); ?>
<?php get_template_part( 'inc/diary_quiz_style' ); ?>
