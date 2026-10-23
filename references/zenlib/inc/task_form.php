<?php
/* Форма задачи. Аргументы: post_id (0 — новая), mode (full | steps), state, server_state, error */

$tf_pid    = isset( $args['post_id'] ) ? (int) $args['post_id'] : 0;
$tf_mode   = ( isset( $args['mode'] ) && 'steps' === $args['mode'] ) ? 'steps' : 'full';
$tf_state  = isset( $args['state'] ) ? $args['state'] : zl_tf_default_state();
$tf_server = isset( $args['server_state'] ) && is_array( $args['server_state'] ) ? $args['server_state'] : null;
$tf_error  = isset( $args['error'] ) ? $args['error'] : '';
$tf_js     = 'steps' === $tf_mode ? 'steps' : ( $tf_pid ? 'edit' : 'new' );
$tf_full   = 'full' === $tf_mode;
$tf_ch     = zl_tf_choices();
$tf_par    = $tf_full ? zl_tf_parent_options( $tf_pid ) : array();

$tf_goal_desc = array(
	'no'    => 'Сделать и отметить',
	'repit' => 'Привычка или повторяющееся действие',
	'summ'  => 'Накопить или потратить сумму',
	'list'  => 'Прогресс по чек-листу',
);

/* $kind: chips (чекбоксы) | radio; $layout: '' (столбик) | cols2 | row */
$tf_opts = function ( $kind, $key, $label, $layout = '', $custom = false ) {
	?>
	<div class="field" data-<?php echo esc_attr( $kind ); ?>="<?php echo esc_attr( $key ); ?>">
		<span class="field-label"><?php echo esc_html( $label ); ?><?php if ( 'toggle' === $custom ) : ?> <button type="button" class="dq-link-btn" data-add-toggle>Добавить новое</button><?php endif; ?></span>
		<div class="dq-opts <?php echo esc_attr( $layout ); ?>"></div>
		<?php if ( $custom ) : ?>
			<div class="chip-add"<?php echo 'toggle' === $custom ? ' hidden' : ''; ?>><input type="text" placeholder="Добавить своё..."><button type="button">Добавить</button></div>
		<?php endif; ?>
	</div>
	<?php
};

$tf_rich = function ( $name, $label ) {
	?>
	<div class="field" data-rich="<?php echo esc_attr( $name ); ?>">
		<span class="field-label"><?php echo esc_html( $label ); ?></span>
		<?php zl_rich_editor( $label ); ?>
	</div>
	<?php
};

$tf_num = function ( $key, $label ) {
	$id = 'tf' . ucfirst( $key );
	?>
	<div class="dq-sub">
		<label class="dq-sub-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<input type="text" id="<?php echo esc_attr( $id ); ?>" inputmode="decimal" autocomplete="off" data-bind="<?php echo esc_attr( $key ); ?>">
	</div>
	<?php
};
?>

<div id="autoQuiz" class="diary-quiz task-quiz">
	<form id="quizForm" method="post" novalidate>
		<?php wp_nonce_field( 'zl_tf_' . $tf_mode . '_' . $tf_pid, 'tf_nonce', false ); ?>
		<input type="hidden" name="tf_data" id="tfData" value="">

		<?php if ( $tf_error ) : ?>
			<div class="aq-alert" role="alert"><?php echo esc_html( $tf_error ); ?></div>
		<?php endif; ?>

		<?php if ( $tf_full ) : ?>

			<div class="field">
				<label for="tfTitle">Задача<span class="req">*</span></label>
				<div class="tf-title">
					<label class="dq-check" title="Сделано"><input type="checkbox" class="sr-input" data-toggle="done" aria-label="Сделано"><span class="d-mark" aria-hidden="true"></span></label>
					<input type="text" id="tfTitle" data-bind="title" placeholder="Что нужно сделать?" autocomplete="off">
				</div>
				<p class="err" id="tfTitleErr" role="alert">Назови задачу — без этого не сохранить.</p>
			</div>

			<?php $tf_rich( 'desc', 'Описание / что нужно сделать' ); ?>

			<div class="field">
				<span class="field-label">Тип цели</span>
				<div class="distortions tf-goal-types" role="radiogroup" aria-label="Тип цели">
					<?php foreach ( $tf_ch['goal'] as $o ) : ?>
						<label class="distortion-card">
							<input type="radio" name="tf_goal" class="sr-input" value="<?php echo esc_attr( $o['v'] ); ?>">
							<span class="d-mark" aria-hidden="true"></span>
							<span class="d-body"><strong><?php echo esc_html( $o['l'] ); ?></strong><?php if ( isset( $tf_goal_desc[ $o['v'] ] ) ) : ?><small><?php echo esc_html( $tf_goal_desc[ $o['v'] ] ); ?></small><?php endif; ?></span>
						</label>
					<?php endforeach; ?>
				</div>

				<div class="tf-box" data-if="repit">
					<div class="dq-opts">
						<label class="dq-opt"><input type="checkbox" class="sr-input" data-toggle="tracker"><span>Это трекер привычки</span></label>
					</div>
					<div class="dq-sub" data-if="tracker">
						<span class="dq-sub-label tf-sub-row">Норма в неделю <span class="dq-count" data-range-val></span></span>
						<div class="belief">
							<input type="range" data-range="norma" min="1" max="7" step="1" value="7" aria-label="Норма в неделю, дней">
							<div class="belief-scale"><span>1 день</span><span>каждый день</span></div>
						</div>
					</div>
					<div class="dq-pair">
						<?php $tf_num( 'goalRepit', 'Цель, раз/дней' ); ?>
						<?php $tf_num( 'countRepit', 'Сделано' ); ?>
					</div>
				</div>

				<div class="tf-box" data-if="summ">
					<div class="dq-pair">
						<?php $tf_num( 'countSumm', 'Текущая сумма, ₽' ); ?>
						<?php $tf_num( 'goalSumm', 'Целевая сумма, ₽' ); ?>
					</div>
				</div>
			</div>

			<div class="field" data-if="notlist">
				<div class="dq-opts">
					<label class="dq-opt"><input type="checkbox" class="sr-input" data-toggle="showSteps"><span>Показывать список пунктов</span></label>
				</div>
			</div>

		<?php endif; ?>

		<div class="field" data-steps<?php echo $tf_full ? ' data-if="steps"' : ''; ?>>
			<div class="dq-section">
				<div class="dq-section-top">
					<?php if ( $tf_full ) : ?>
						<input type="text" class="dq-section-title" data-bind="stepsTitle" placeholder="Название списка" aria-label="Название списка">
					<?php else : ?>
						<span class="tf-steps-title"><?php echo esc_html( '' !== $tf_state['stepsTitle'] ? $tf_state['stepsTitle'] : 'Этапы выполнения' ); ?></span>
					<?php endif; ?>
					<span class="dq-count" data-steps-count hidden></span>
				</div>
				<div class="dq-tasks" data-steps-list></div>
				<button type="button" class="dq-add-task" data-add-step>+ Пункт</button>
			</div>
		</div>

		<?php if ( $tf_full ) : ?>

			<?php $tf_opts( 'radio', 'status', 'Статус', 'row' ); ?>

			<div class="field">
				<label for="tfSrok">Срок</label>
				<div class="tf-date">
					<input type="date" id="tfSrok" data-bind="srok">
					<button type="button" class="dq-link-btn" data-clear="srok">Убрать</button>
				</div>
			</div>

			<div class="field">
				<div class="dq-opts">
					<label class="dq-opt"><input type="checkbox" class="sr-input" data-toggle="pin"><span>Закрепить задачу</span></label>
				</div>
			</div>

			<?php $tf_opts( 'chips', 'goals', 'Связь с целями', 'cols2', 'toggle' ); ?>

			<div class="field">
				<label for="tfParent">Родительская задача</label>
				<select id="tfParent" data-bind="parent">
					<option value="">Нет</option>
					<?php foreach ( $tf_par as $o ) : ?>
						<option value="<?php echo esc_attr( $o['v'] ); ?>"><?php echo esc_html( $o['l'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<?php $tf_rich( 'rezultat', 'Результат / заметки' ); ?>

		<?php endif; ?>

		<div id="mainNav">
			<div class="nav-group">
				<button type="button" id="nextBtn" class="btn btn-primary"><span id="nextLabel"><?php echo 'edit' === $tf_js ? 'Сохранить изменения' : 'Сохранить'; ?></span></button>
			</div>
		</div>

	</form>
</div>

<script>
(function(){
  "use strict";

  var MODE         = '<?php echo $tf_js; ?>';
  var STORAGE_KEY  = 'zenlib_task_draft_v1_u<?php echo (int) get_current_user_id(); ?>';
  var CH           = <?php echo wp_json_encode( $tf_ch ); ?>;
  var DEFAULTS     = <?php echo wp_json_encode( zl_tf_default_state() ); ?>;
  var INITIAL      = <?php echo wp_json_encode( $tf_state ); ?>;
  var SERVER_STATE = <?php echo $tf_server ? wp_json_encode( $tf_server ) : 'null'; ?>;

  var root = document.getElementById('autoQuiz');
  var form = document.getElementById('quizForm');
  var dataInput = document.getElementById('tfData');
  var saveBtn = document.getElementById('nextBtn');
  var saveLabel = document.getElementById('nextLabel');
  var titleInput = document.getElementById('tfTitle');
  var titleErr = document.getElementById('tfTitleErr');

  var state, renderers = [];

  var RULES = {
    repit:   function(){ return state.goal === 'repit'; },
    summ:    function(){ return state.goal === 'summ'; },
    tracker: function(){ return state.goal === 'repit' && state.tracker; },
    notlist: function(){ return state.goal !== 'list'; },
    steps:   function(){ return state.goal === 'list' || state.showSteps; }
  };

  // ---- helpers ----
  function esc(str){
    return String(str==null?'':str).replace(/[&<>"']/g, function(ch){
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch];
    });
  }
  function clone(o){ return JSON.parse(JSON.stringify(o)); }
  function prefersReducedMotion(){ return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches; }
  function autosize(t){ if(!t.offsetParent) return; t.style.height = 'auto'; t.style.height = (t.scrollHeight + 3) + 'px'; }
  function richEmpty(html){
    var d = document.createElement('div'); d.innerHTML = html || '';
    return !d.textContent.replace(/\u00a0/g,' ').trim() && !d.querySelector('img,iframe,video,table,hr');
  }
  function newStep(){ return {text:'', done:false}; }

  // ---- state ----
  function normalize(s){
    var d = clone(DEFAULTS), st = {};
    s = (s && typeof s === 'object') ? s : {};
    Object.keys(d).forEach(function(k){
      if(k === 'steps') return;
      var dv = d[k], v = s[k];
      if(Array.isArray(dv)) st[k] = Array.isArray(v) ? v.map(String) : dv;
      else if(typeof dv === 'number'){ var n = parseFloat(v); st[k] = isNaN(n) ? dv : n; }
      else if(typeof dv === 'boolean') st[k] = !!v;
      else st[k] = (v == null) ? dv : String(v);
    });
    st.steps = (Array.isArray(s.steps) ? s.steps : []).filter(function(t){ return t && typeof t === 'object'; })
      .map(function(t){ return {text:String(t.text || ''), done:!!t.done}; });
    if(!st.steps.length) st.steps = [newStep()];
    if(!(CH.goal || []).some(function(o){ return o.v === st.goal; })) st.goal = 'no';
    return st;
  }

  var saveTimer = null;
  function saveDraft(){ if(MODE !== 'new') return; try{ localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); }catch(e){} }
  function debouncedSave(){ if(MODE !== 'new') return; clearTimeout(saveTimer); saveTimer = setTimeout(saveDraft, 500); }
  function clearDraft(){ clearTimeout(saveTimer); try{ localStorage.removeItem(STORAGE_KEY); }catch(e){} }
  function loadDraft(){ try{ var raw = localStorage.getItem(STORAGE_KEY); if(raw) state = normalize(JSON.parse(raw)); }catch(e){} }

  function updateVisibility(){
    root.querySelectorAll('[data-if]').forEach(function(el){
      var f = RULES[el.dataset.if];
      el.hidden = f ? !f() : false;
    });
    root.querySelectorAll('.dq-task-text').forEach(autosize);
  }
  function updateStepsCount(){
    var el = root.querySelector('[data-steps-count]');
    if(!el) return;
    var all = 0, ok = 0;
    state.steps.forEach(function(t){ if(t.text.trim()){ all++; if(t.done) ok++; } });
    el.textContent = ok + ' из ' + all;
    el.hidden = !all;
  }
  function onChange(){
    updateVisibility();
    updateStepsCount();
    debouncedSave();
  }

  // ---- options (checkbox / radio lists) ----
  function chipHtml(type, name, o, checked){
    return '<label class="dq-opt"><input type="' + type + '" class="sr-input"' + (name ? ' name="' + esc(name) + '"' : '') + ' value="' + esc(o.v) + '"' + (checked ? ' checked' : '') + '><span>' + esc(o.l) + '</span></label>';
  }
  function initChips(el){
    var key = el.dataset.chips, chipsEl = el.querySelector('.dq-opts'), pool = [];
    function render(){
      var sel = state[key];
      pool = (CH[key] || []).slice();
      sel.forEach(function(v){ if(!pool.some(function(o){ return o.v === v; })) pool.push({v:v, l:v}); });
      chipsEl.innerHTML = pool.map(function(o){ return chipHtml('checkbox', '', o, sel.indexOf(o.v) !== -1); }).join('');
    }
    chipsEl.addEventListener('change', function(e){
      var t = e.target;
      if(!t.matches('input[type="checkbox"]')) return;
      var arr = state[key].filter(function(x){ return x !== t.value; });
      if(t.checked) arr.push(t.value);
      state[key] = arr;
      onChange();
    });
    var add = el.querySelector('.chip-add'), toggle = el.querySelector('[data-add-toggle]');
    if(add){
      var input = add.querySelector('input'), btn = add.querySelector('button');
      if(toggle){
        toggle.addEventListener('click', function(){ add.hidden = !add.hidden; if(!add.hidden) input.focus(); });
        input.addEventListener('keydown', function(e){ if(e.key === 'Escape'){ input.value = ''; add.hidden = true; toggle.focus(); } });
      }
      var addCustom = function(){
        var val = input.value.trim();
        if(!val) return;
        var low = val.toLowerCase();
        var ex = pool.filter(function(o){ return o.l.toLowerCase() === low || o.v.toLowerCase() === low; })[0];
        var v = ex ? ex.v : val;
        if(state[key].indexOf(v) === -1) state[key].push(v);
        render();
        onChange();
        input.value = '';
        if(toggle){ add.hidden = true; toggle.focus(); } else input.focus();
      };
      btn.addEventListener('click', addCustom);
      input.addEventListener('keydown', function(e){ if(e.key === 'Enter'){ e.preventDefault(); addCustom(); } });
    }
    renderers.push(render);
  }

  function initRadio(el){
    var key = el.dataset.radio, chipsEl = el.querySelector('.dq-opts'), name = 'tf_r_' + key;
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

  // ---- range ----
  function initRange(el){
    var key = el.dataset.range, min = +el.min, max = +el.max;
    var out = el.closest('.dq-sub, .field').querySelector('[data-range-val]');
    function show(){
      var v = +el.value;
      out.textContent = v >= 7 ? 'каждый день' : v + ' из 7';
      el.style.setProperty('--val', ((v - min) / (max - min) * 100) + '%');
    }
    el.addEventListener('input', function(){ state[key] = +el.value; show(); onChange(); });
    renderers.push(function(){ el.value = state[key]; show(); });
  }

  // ---- steps ----
  function initSteps(el){
    var wrap = el.querySelector('[data-steps-list]');
    function render(focusIdx){
      wrap.innerHTML = state.steps.map(function(t, i){
        return '<div class="dq-task' + (t.done ? ' is-done' : '') + '" data-ti="' + i + '">' +
          '<label class="dq-check" title="Выполнено"><input type="checkbox" class="sr-input" data-act="done" aria-label="Выполнено"' + (t.done ? ' checked' : '') + '><span class="d-mark" aria-hidden="true"></span></label>' +
          '<textarea class="dq-task-text" rows="1" placeholder="Пункт" aria-label="Пункт ' + (i + 1) + '">' + esc(t.text) + '</textarea>' +
          '<button type="button" class="icon-btn" data-act="del" title="Удалить пункт" aria-label="Удалить пункт">×</button>' +
        '</div>';
      }).join('');
      wrap.querySelectorAll('.dq-task-text').forEach(autosize);
      if(focusIdx != null){ var f = wrap.querySelector('[data-ti="' + focusIdx + '"] .dq-task-text'); if(f) f.focus(); }
    }
    function idx(t){ var r = t.closest('.dq-task'); return r ? +r.dataset.ti : -1; }

    wrap.addEventListener('input', function(e){
      if(!e.target.classList.contains('dq-task-text')) return;
      state.steps[idx(e.target)].text = e.target.value;
      autosize(e.target);
      updateStepsCount(); debouncedSave();
    });
    wrap.addEventListener('change', function(e){
      if(e.target.dataset.act !== 'done') return;
      state.steps[idx(e.target)].done = e.target.checked;
      e.target.closest('.dq-task').classList.toggle('is-done', e.target.checked);
      onChange();
    });
    wrap.addEventListener('click', function(e){
      var btn = e.target.closest('button[data-act="del"]');
      if(!btn) return;
      var i = idx(btn);
      if(state.steps.length > 1) state.steps.splice(i, 1); else state.steps[0] = newStep();
      render();
      onChange();
    });
    wrap.addEventListener('keydown', function(e){
      if(e.key !== 'Enter' || e.shiftKey || !e.target.classList.contains('dq-task-text')) return;
      e.preventDefault();
      var i = idx(e.target);
      state.steps.splice(i + 1, 0, newStep());
      render(i + 1);
      onChange();
    });
    el.querySelector('[data-add-step]').addEventListener('click', function(){
      state.steps.push(newStep());
      render(state.steps.length - 1);
      onChange();
    });
    renderers.push(function(){ render(); });
  }

  // ---- rich text ----
  function initRich(el){
    var key = el.dataset.rich, box = el.querySelector('.zn-rich'), area = el.querySelector('.zn-rich__area');
    function sync(){ state[key] = richEmpty(area.innerHTML) ? '' : area.innerHTML; debouncedSave(); }
    function bindRich(){ ZLRich.bind(box, sync); }
    if (window.ZLRich) bindRich(); else document.addEventListener('DOMContentLoaded', bindRich);
    renderers.push(function(){ area.innerHTML = state[key] || ''; });
  }

  // ---- init widgets ----
  root.querySelectorAll('[data-chips]').forEach(initChips);
  root.querySelectorAll('[data-radio]').forEach(initRadio);
  root.querySelectorAll('[data-range]').forEach(initRange);
  root.querySelectorAll('[data-steps]').forEach(initSteps);
  root.querySelectorAll('[data-rich]').forEach(initRich);

  root.querySelectorAll('[data-bind]').forEach(function(inp){
    var key = inp.dataset.bind;
    var upd = function(){
      state[key] = inp.value;
      if(inp === titleInput && inp.value.trim()){ titleErr.classList.remove('show'); inp.classList.remove('invalid'); }
      onChange();
    };
    inp.addEventListener('input', upd);
    inp.addEventListener('change', upd);
    renderers.push(function(){ inp.value = state[key]; });
  });

  root.querySelectorAll('[data-clear]').forEach(function(b){
    var key = b.dataset.clear, inp = root.querySelector('[data-bind="' + key + '"]');
    b.addEventListener('click', function(){ state[key] = ''; if(inp) inp.value = ''; onChange(); });
  });

  root.querySelectorAll('[data-toggle]').forEach(function(cb){
    var key = cb.dataset.toggle;
    function mark(){ if(key === 'done') cb.closest('.tf-title').classList.toggle('is-done', cb.checked); }
    cb.addEventListener('change', function(){ state[key] = cb.checked; mark(); onChange(); });
    renderers.push(function(){ cb.checked = !!state[key]; mark(); });
  });

  var goalRadios = root.querySelectorAll('input[name="tf_goal"]');
  function markGoals(){ goalRadios.forEach(function(x){ x.closest('.distortion-card').classList.toggle('is-checked', x.checked); }); }
  goalRadios.forEach(function(r){
    r.addEventListener('change', function(){ if(!r.checked) return; state.goal = r.value; markGoals(); onChange(); });
  });
  renderers.push(function(){ goalRadios.forEach(function(x){ x.checked = (x.value === state.goal); }); markGoals(); });

  // ---- save ----
  function validate(){
    if(MODE !== 'steps' && !state.title.trim()){
      titleErr.classList.add('show');
      titleInput.classList.add('invalid');
      var top = titleInput.getBoundingClientRect().top + window.pageYOffset - 80;
      window.scrollTo({top:top, behavior: prefersReducedMotion() ? 'auto' : 'smooth'});
      titleInput.focus({preventScroll:true});
      return false;
    }
    return true;
  }
  function save(){
    if(!validate()) return;
    dataInput.value = JSON.stringify(state);
    root.querySelectorAll('input:not([type="hidden"]), textarea, select').forEach(function(el){ el.disabled = true; });
    saveBtn.disabled = true;
    saveLabel.textContent = 'Сохранение…';
    clearDraft();
    form.submit();
  }
  saveBtn.addEventListener('click', save);
  form.addEventListener('submit', function(e){ if(!dataInput.value){ e.preventDefault(); save(); } });

  // ---- init ----
  state = normalize(INITIAL);
  if(SERVER_STATE){ state = normalize(SERVER_STATE); saveDraft(); }
  else if(MODE === 'new'){ loadDraft(); }
  renderers.forEach(function(fn){ fn(); });
  updateVisibility();
  updateStepsCount();

})();
</script>

<?php get_template_part( 'inc/automatism_style' ); ?>
<?php get_template_part( 'inc/diary_quiz_style' ); ?>
<?php get_template_part( 'inc/task_form_style' ); ?>
