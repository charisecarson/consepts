<?php
/* Дневник: сводка за неделю / месяц / год (подключается в archive-diary.php) */

if ( ! defined( 'ABSPATH' ) ) exit;

require_once get_template_directory() . '/inc/diary-quiz-functions.php';

$ds_tz    = wp_timezone();
$ds_today = new DateTimeImmutable( 'today', $ds_tz );
$ds_from  = $ds_today->modify( '-729 days' );

$ds_query = new WP_Query( array(
	'post_type'              => 'diary',
	'post_status'            => 'publish',
	'posts_per_page'         => -1,
	'orderby'                => 'date',
	'order'                  => 'ASC',
	'no_found_rows'          => true,
	'update_post_term_cache' => false,
	'date_query'             => array( array( 'after' => $ds_from->format( 'Y-m-d 00:00:00' ), 'inclusive' => true ) ),
) );

/* Подписи вариантов */
$ds_choices = function_exists( 'dq_choices' ) ? dq_choices() : array();
$ds_map     = function ( $name ) use ( $ds_choices ) {
	$out = array();
	if ( ! empty( $ds_choices[ $name ] ) ) {
		foreach ( $ds_choices[ $name ] as $ch ) $out[ $ch['v'] ] = $ch['l'];
	}
	return $out;
};
$ds_ez_total = count( $ds_map( 'utro' ) ) + count( $ds_map( 'den' ) ) + count( $ds_map( 'vecher' ) );
if ( ! $ds_ez_total ) $ds_ez_total = 14;

$ds_num = function ( $m, $k ) {
	if ( ! isset( $m[ $k ][0] ) || '' === $m[ $k ][0] || ! is_numeric( $m[ $k ][0] ) ) return null;
	return $m[ $k ][0] + 0;
};
$ds_str = function ( $m, $k ) {
	return isset( $m[ $k ][0] ) ? (string) $m[ $k ][0] : '';
};
$ds_arr = function ( $m, $k, $map = array() ) {
	if ( ! isset( $m[ $k ][0] ) ) return null;
	$v = maybe_unserialize( $m[ $k ][0] );
	if ( ! is_array( $v ) ) $v = ( '' === (string) $v ) ? array() : array( $v );
	$out = array();
	foreach ( $v as $x ) {
		$x = trim( (string) $x );
		if ( '' === $x ) continue;
		$out[ isset( $map[ $x ] ) ? $map[ $x ] : $x ] = 1;
	}
	return array_keys( $out );
};

$ds_days   = array();
$ds_events = array();

foreach ( $ds_query->posts as $p ) {
	$m    = get_post_meta( $p->ID );
	$date = substr( $p->post_date, 0, 10 );
	$type = $ds_str( $m, 'zapis_sobytie' );
	$url  = get_permalink( $p );

	if ( 'sobytie' === $type || 'checkpoint' === $type ) {
		$title = 'sobytie' === $type ? $ds_str( $m, 'chto_proizoshlo' ) : '';
		if ( '' === $title ) $title = get_the_title( $p );
		$ds_events[] = array( 'd' => $date, 't' => wp_strip_all_tags( $title ), 'k' => 'sobytie' === $type ? 'e' : 'c', 'u' => $url );
		continue;
	}

	$ez = null;
	foreach ( array( 'utro', 'den', 'vecher' ) as $part ) {
		$sel = $ds_arr( $m, 'ezhednevnoe_' . $part );
		if ( null !== $sel ) $ez = (int) $ez + count( $sel );
	}
	if ( null !== $ez ) $ez = (int) round( $ez * 100 / $ds_ez_total );

	$color = sanitize_hex_color( $ds_str( $m, 'color' ) );

	$ds_days[ $date ] = array(
		'n'  => $ds_num( $m, 'nastroenie' ),
		'e'  => $ds_num( $m, 'energiya' ),
		't'  => $ds_num( $m, 'trevozhnost' ),
		's'  => $ds_num( $m, 'skorost' ),
		'r'  => $ds_num( $m, 'prinyatie_reshenij' ),
		'm'  => $ds_num( $m, 'maniya' ),
		'd'  => $ds_num( $m, 'depressiya' ),
		'o'  => $ds_num( $m, 'oczenka_dnya' ),
		'h'  => $ds_num( $m, 'chasy_sna' ),
		'rz' => $ds_str( $m, 'rezhim_dnya' ),
		'ap' => $ds_num( $m, 'pitanie_appetit' ),
		'ce' => $ds_num( $m, 'pitanie_chto_ela' ),
		'f'  => $ds_arr( $m, 'fizra', $ds_map( 'fizra' ) ),
		'pr' => $ds_str( $m, 'rabota_produktivnost' ),
		'ob' => $ds_str( $m, 'rabota_obyom_raboty' ),
		'ez' => $ez,
		'pl' => $ds_num( $m, 'plana_dnya' ),
		'mn' => (bool) $ds_str( $m, 'menstruacziya' ),
		'c'  => $color ? $color : '',
		'w'  => $ds_arr( $m, 'words' ),
		'tr' => $ds_arr( $m, 'triggery' ),
		'sh' => $ds_arr( $m, 'selfhelp' ),
		'pm' => $ds_arr( $m, 'priznaki_manii', $ds_map( 'manii' ) ),
		'pn' => $ds_arr( $m, 'priznaki_norm', $ds_map( 'norm' ) ),
		'pd' => $ds_arr( $m, 'priznaki_depressii', $ds_map( 'depr' ) ),
		'su' => in_array( 'suicidality', (array) $ds_arr( $m, 'priznaki_depressii' ), true ),
		'u'  => $url,
	);
}

$ds_opts = function ( $name ) use ( $ds_choices ) {
	return ! empty( $ds_choices[ $name ] ) ? $ds_choices[ $name ] : array();
};

/* Отметки «Как ты сейчас?» с главной: одно среднее на день */
$ds_taps = array();
if ( function_exists( 'zl_mood_log' ) ) {
	foreach ( zl_mood_log() as $d => $list ) {
		if ( $d < $ds_from->format( 'Y-m-d' ) || ! is_array( $list ) || ! $list ) continue;
		$v = 0; $e = 0;
		foreach ( $list as $t ) { $v += (float) $t['v']; $e += (float) $t['e']; }
		$ds_taps[ $d ] = array( round( $v / count( $list ), 1 ), round( $e / count( $list ), 1 ), count( $list ) );
	}
}

$ds_data = array(
	'today'  => $ds_today->format( 'Y-m-d' ),
	'taps'   => (object) $ds_taps,
	'links'  => array(
		'mania'   => add_query_arg( '_sfm_state', 'mania', zl_ex_archive_url() ),
		'depr'    => add_query_arg( '_sfm_state', 'depression', zl_ex_archive_url() ),
		'anx'     => add_query_arg( '_sfm_state', 'trevozhnost', zl_ex_archive_url() ),
		'sleep'   => add_query_arg( '_sfm_state', 'insomnia', zl_ex_archive_url() ),
	),
	'newUrl' => home_url( '/new-diary/' ),
	'days'   => (object) $ds_days,
	'events' => $ds_events,
	'prod'   => $ds_opts( 'prod' ),
	'obyom'  => $ds_opts( 'obyom' ),
);

get_template_part( 'inc/diary_stats_style' );
?>

<section class="ds" id="ds" aria-label="Сводка дневника">

	<div class="ds-head">
		<div class="ds-tabs" role="tablist" aria-label="Период">
			<button type="button" class="ds-tab" role="tab" data-p="week" aria-selected="true">Неделя</button>
			<button type="button" class="ds-tab" role="tab" data-p="month" aria-selected="false">Месяц</button>
			<button type="button" class="ds-tab" role="tab" data-p="year" aria-selected="false">Год</button>
		</div>
		<div class="ds-range" id="ds-range"></div>
	</div>

	<div class="ds-signals" id="ds-signals" aria-label="Ранние сигналы"></div>

	<div class="ds-empty" id="ds-empty" hidden>
		За этот период записей нет. <a href="<?php echo esc_url( $ds_data['newUrl'] ); ?>">Заполнить дневник</a>
	</div>

	<div class="ds-body" id="ds-body">

		<div class="ds-panel ds-wave">
			<div class="ds-panel__head">
				<h2>Настроение и энергия</h2>
				<div class="ds-legend">
					<span><i class="mo"></i>настроение</span>
					<span><i class="en"></i>энергия</span>
					<span><i class="tq"></i>отметки</span>
					<span><i class="ma"></i>мания</span>
					<span><i class="de"></i>депрессия</span>
					<span><i class="ev"></i>событие</span>
					<span><i class="mn"></i>цикл</span>
				</div>
			</div>
			<div class="ds-chart-wrap">
				<div class="ds-chart" id="ds-chart"></div>
				<div class="ds-tip" id="ds-tip" hidden></div>
			</div>
			<div class="ds-note ds-note--under">Полоса под графиком — цвет дня. Нажми на день, чтобы увидеть подробности.</div>
		</div>

		<div class="ds-grid">
			<div class="ds-panel">
				<h2>Самочувствие</h2>
				<div class="ds-note">Точка — среднее, кольцо — <span class="ds-prev-label">прошлая неделя</span>, полоса — разброс за период.</div>
				<div id="ds-state"></div>
			</div>
			<div class="ds-panel">
				<h2>Опоры</h2>
				<div class="ds-note" id="ds-habits-note"></div>
				<div id="ds-habits"></div>
			</div>
		</div>

		<div class="ds-panel">
			<h2>Что влияло</h2>
			<div class="ds-note">Полоса — доля дней с отметкой, черта — <span class="ds-prev-label">прошлая неделя</span>.</div>
			<div class="ds-freq" id="ds-freq"></div>
		</div>

		<div class="ds-panel">
			<h2>Что с чем связано</h2>
			<div class="ds-note">Сравнение дней с признаком и без него за выбранный период. Это совпадения, а не причины.</div>
			<div id="ds-corr"></div>
		</div>

	</div>
</section>

<script type="application/json" id="ds-data"><?php echo wp_json_encode( $ds_data ); ?></script>
<script>
(function () {
	var root = document.getElementById('ds');
	if (!root) return;
	var D = JSON.parse(document.getElementById('ds-data').textContent);
	var DAYS = D.days || {}, TAPS = D.taps || {}, DAY = 864e5;

	var MONTHS = ['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
	var MS = ['янв','фев','мар','апр','май','июн','июл','авг','сен','окт','ноя','дек'];
	var WD = ['вс','пн','вт','ср','чт','пт','сб'];
	var P = {
		week:  { n: 7,   b: 1, prev: 'прошлая неделя', cell: 'Клетка — день.' },
		month: { n: 30,  b: 1, prev: 'прошлый месяц',  cell: 'Клетка — день.' },
		year:  { n: 364, b: 7, prev: 'прошлый год',    cell: 'Клетка — неделя, цвет — средний за неделю.' }
	};

	var $ = function (id) { return document.getElementById(id); };
	var chart = $('ds-chart'), tip = $('ds-tip');

	function pad(x) { return x < 10 ? '0' + x : '' + x; }
	function parse(s) { var a = s.split('-'); return Date.UTC(+a[0], a[1] - 1, +a[2]); }
	function key(t) { var d = new Date(t); return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate()); }
	function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function nn(v) { return v !== null && v !== undefined; }
	function fmt(v, sign) {
		if (!nn(v)) return '—';
		var r = Math.round(v * 10) / 10;
		var s = String(Math.abs(r)).replace('.', ',');
		return (r < 0 ? '−' : (sign && r > 0 ? '+' : '')) + s;
	}
	function avg(rs, f) { var s = 0, c = 0; rs.forEach(function (r) { var v = f(r); if (nn(v)) { s += v; c++; } }); return c ? s / c : null; }
	function ext(rs, f) { var lo = null, hi = null; rs.forEach(function (r) { var v = f(r); if (nn(v)) { lo = lo === null ? v : Math.min(lo, v); hi = hi === null ? v : Math.max(hi, v); } }); return [lo, hi]; }
	function plus5(v) { return nn(v) ? v + 5 : null; }

	var T = parse(D.today);
	var EV = {};
	(D.events || []).forEach(function (e) { (EV[e.d] = EV[e.d] || []).push(e); });

	function period(n, back) {
		var out = [];
		for (var i = 0; i < n; i++) {
			var t = T - (back * n + n - 1 - i) * DAY, k = key(t);
			out.push({ t: t, k: k, r: DAYS[k] || null, q: TAPS[k] || null, ev: EV[k] || [] });
		}
		return out;
	}
	function recs(list) { return list.map(function (x) { return x.r; }).filter(Boolean); }

	/* ---------- Самочувствие ---------- */
	var STATE = [
		{ l: 'Оценка дня',       f: function (r) { return r.o; },        min: -5, max: 5,  dir: 1,  sign: true, zero: 0 },
		{ l: 'Настроение',       f: function (r) { return plus5(r.n); }, min: 0,  max: 10, dir: 1,  zero: 5 },
		{ l: 'Энергия',          f: function (r) { return plus5(r.e); }, min: 0,  max: 10, dir: 1,  zero: 5 },
		{ l: 'Тревожность',      f: function (r) { return r.t; },        min: 0,  max: 10, dir: -1 },
		{ l: 'Скорость',         f: function (r) { return r.s; },        min: -5, max: 5,  dir: 0,  sign: true, zero: 0 },
		{ l: 'Решения/импульсы', f: function (r) { return r.r; },        min: -2, max: 2,  dir: 0,  sign: true, zero: 0 },
		{ l: 'Мания',            f: function (r) { return r.m; },        min: 0,  max: 5,  dir: -1, peak: true },
		{ l: 'Депрессия',        f: function (r) { return r.d; },        min: 0,  max: 5,  dir: -1, peak: true }
	];

	function delta(c, p, dir, ideal, eps) {
		var dec = eps >= 1;
		if (!nn(c) || !nn(p)) return '<span class="ds-d">—</span>';
		var d = c - p, cls = '';
		if (Math.abs(d) >= eps) {
			if (dir === 1) cls = d > 0 ? 'good' : 'bad';
			else if (dir === -1) cls = d < 0 ? 'good' : 'bad';
			else cls = Math.abs(c - ideal) < Math.abs(p - ideal) ? 'good' : 'bad';
		}
		var arrow = Math.abs(d) < eps ? '=' : (d > 0 ? '↑' : '↓');
		return '<span class="ds-d ' + cls + '">' + arrow + (arrow === '=' ? '' : ' ' + (dec ? Math.round(Math.abs(d)) : fmt(Math.abs(d)))) + '</span>';
	}

	function renderState(cur, prev) {
		var h = '';
		STATE.forEach(function (s) {
			var c = avg(cur, s.f), p = avg(prev, s.f), e = ext(cur, s.f);
			var pos = function (v) { return ((v - s.min) / (s.max - s.min) * 100).toFixed(1) + '%'; };
			var sub = s.peak && nn(e[1]) && e[1] > 0 ? '<small>макс. ' + fmt(e[1]) + '</small>' : '';
			h += '<div class="ds-row">' +
				'<div class="ds-row__label">' + s.l + sub + '</div>' +
				'<div class="ds-scale">' +
					(nn(s.zero) ? '<span class="ds-scale__zero" style="left:' + pos(s.zero) + '"></span>' : '') +
					(nn(e[0]) ? '<span class="ds-scale__span" style="left:' + pos(e[0]) + ';width:calc(' + pos(e[1]) + ' - ' + pos(e[0]) + ')"></span>' : '') +
					(nn(p) ? '<span class="ds-scale__prev" style="left:' + pos(p) + '"></span>' : '') +
					(nn(c) ? '<span class="ds-scale__cur" style="left:' + pos(c) + '"></span>' : '') +
				'</div>' +
				'<div class="ds-row__val">' + fmt(c, s.sign) + '</div>' +
				delta(c, p, s.dir, s.zero, 0.2) +
			'</div>';
		});
		var qc = LIST.filter(function (x) { return x.q; }).map(function (x) { return x.q; });
		var qp = PREV.filter(function (x) { return x.q; }).map(function (x) { return x.q; });
		[['Отметки: настроение', 0], ['Отметки: энергия', 1]].forEach(function (q) {
			var f = function (a) { return a[q[1]] + 5; };
			var c = avg(qc, f), p = avg(qp, f), e = ext(qc, f);
			if (!nn(c) && !nn(p)) return;
			var pos = function (v) { return (v / 10 * 100).toFixed(1) + '%'; };
			h += '<div class="ds-row ds-row--tap">' +
				'<div class="ds-row__label">' + q[0] + '<small>дней с отметками: ' + qc.length + '</small></div>' +
				'<div class="ds-scale"><span class="ds-scale__zero" style="left:50%"></span>' +
					(nn(e[0]) ? '<span class="ds-scale__span" style="left:' + pos(e[0]) + ';width:calc(' + pos(e[1]) + ' - ' + pos(e[0]) + ')"></span>' : '') +
					(nn(p) ? '<span class="ds-scale__prev" style="left:' + pos(p) + '"></span>' : '') +
					(nn(c) ? '<span class="ds-scale__cur" style="left:' + pos(c) + '"></span>' : '') +
				'</div>' +
				'<div class="ds-row__val">' + fmt(c) + '</div>' +
				delta(c, p, 1, 5, 0.2) +
			'</div>';
		});
		$('ds-state').innerHTML = h;
	}

	/* ---------- Опоры ---------- */
	function stSleep(r) { if (!nn(r.h)) return null; if (r.h <= 5 || r.h > 9 || r.rz === 'bad' || r.rz === 'no') return 0; return r.rz === 'normal' ? 2 : 1; }
	function stFood(r) {
		var a = r.ap, c = r.ce;
		if (!nn(a) && !nn(c)) return null;
		if (a === -2 || c === -2 || a === -1 || c === -1) return 0;
		if (a === 0 || (a !== 1 && c >= 0)) return 2;
		return 1;
	}
	function stFiz(r) { if (!r.f) return null; return r.f.length > 1 ? 2 : (r.f.length === 1 ? 1 : 0); }
	function stEz(r) { if (!nn(r.ez)) return null; return r.ez > 80 ? 2 : (r.ez > 60 ? 1 : 0); }
	function stPl(r) { if (!nn(r.pl)) return null; return r.pl >= 70 ? 2 : (r.pl >= 50 ? 1 : 0); }
	function share(rs, st) { var ok = 0, all = 0; rs.forEach(function (r) { var s = st(r); if (nn(s)) { all++; if (s === 2) ok++; } }); return all ? ok * 100 / all : null; }

	var HABITS = [
		{ l: 'Сон', st: stSleep, eps: 0.2, dir: 0, ideal: 7.5,
			v: function (rs) { return avg(rs, function (r) { return r.h; }); },
			t: function (v) { return nn(v) ? fmt(v) + '<span>ч</span>' : '—'; },
			sub: function (rs) { var n = rs.filter(function (r) { return r.rz === 'bad' || r.rz === 'no'; }).length; return n ? 'режим сбит: ' + n : ''; } },
		{ l: 'Питание', st: stFood, eps: 3, dir: 1,
			v: function (rs) { return share(rs, stFood); },
			t: function (v) { return nn(v) ? Math.round(v) + '<span>%</span>' : '—'; },
			sub: function () { return 'дни в норме'; } },
		{ l: 'Физра', st: stFiz, eps: 0.5, dir: 1,
			v: function (rs) { var c = 0, any = false; rs.forEach(function (r) { if (r.f) { any = true; if (r.f.length) c++; } }); return any ? c : null; },
			t: function (v) { return nn(v) ? v + '<span>дн.</span>' : '—'; },
			sub: function () { return 'дни с активностью'; } },
		{ l: 'Ежедневное', st: stEz, eps: 3, dir: 1,
			v: function (rs) { return avg(rs, function (r) { return r.ez; }); },
			t: function (v) { return nn(v) ? Math.round(v) + '<span>%</span>' : '—'; },
			sub: function () { return 'обязательное'; } },
		{ l: 'План', st: stPl, eps: 3, dir: 1,
			v: function (rs) { return avg(rs, function (r) { return r.pl; }); },
			t: function (v) { return nn(v) ? Math.round(v) + '<span>%</span>' : '—'; },
			sub: function () { return 'сделано из запланированного'; } }
	];

	var C_BAD = [232, 163, 175], C_OK = [217, 221, 236], C_GOOD = [127, 194, 168];
	function mix(a, b, k) { return 'rgb(' + a.map(function (x, i) { return Math.round(x + (b[i] - x) * k); }).join(',') + ')'; }
	function scoreColor(m) { return m <= 1 ? mix(C_BAD, C_OK, m) : mix(C_OK, C_GOOD, m - 1); }
	function dayTitle(t) { var d = new Date(t); return WD[d.getUTCDay()] + ', ' + d.getUTCDate() + ' ' + MONTHS[d.getUTCMonth()]; }

	function cells(list, st, b) {
		var h = '';
		for (var j = 0; j < list.length; j += b) {
			var chunk = list.slice(j, j + b);
			if (b === 1) {
				var x = chunk[0], s = x.r ? st(x.r) : undefined;
				var cls = s === undefined ? '' : (s === null ? 'sn' : 's' + s);
				h += '<i class="' + cls + '" title="' + dayTitle(x.t) + '"></i>';
			} else {
				var sum = 0, c = 0;
				chunk.forEach(function (x) { if (x.r) { var s = st(x.r); if (nn(s)) { sum += s; c++; } } });
				h += c ? '<i style="background:' + scoreColor(sum / c) + '" title="' + dayTitle(chunk[0].t) + ' — ' + c + ' дн. с данными"></i>' : '<i title="' + dayTitle(chunk[0].t) + '"></i>';
			}
		}
		return h;
	}

	function renderHabits(list, cur, prev, p) {
		var h = '';
		HABITS.forEach(function (hb) {
			var c = hb.v(cur), pv = hb.v(prev), sub = hb.sub(cur);
			h += '<div class="ds-row ds-row--habit">' +
				'<div class="ds-row__label">' + hb.l + (sub ? '<small>' + sub + '</small>' : '') + '</div>' +
				'<div class="ds-cells' + (p.b > 1 || list.length > 14 ? ' dense' : '') + '">' + cells(list, hb.st, p.b) + '</div>' +
				'<div class="ds-row__val">' + hb.t(c) + '</div>' +
				delta(c, pv, hb.dir, hb.ideal, hb.eps) +
			'</div>';
		});
		$('ds-habits').innerHTML = h;
		$('ds-habits-note').textContent = p.cell + ' Зелёный — хорошо, серый — нейтрально, красный — провал.';
	}

	/* ---------- Что влияло ---------- */
	var FQ = [
		{ k: 'tr', l: 'Триггеры',           c: 'var(--blue_1)' },
		{ k: 'sh', l: 'Самопомощь',         c: 'var(--blue_3)' },
		{ k: 'pd', l: 'Признаки депрессии', c: 'var(--ds-depr)' },
		{ k: 'pm', l: 'Признаки мании',     c: 'var(--ds-mania)' },
		{ k: 'pn', l: 'Признаки нормы',     c: 'var(--ds-good)' },
		{ k: 'f',  l: 'Физра',              c: 'var(--ds-good)' },
		{ k: 'w',  l: 'Слова дня',          c: 'var(--blue_2)', lim: 10 }
	];
	var PROD_C = { excellent: 'var(--ds-good)', worked: '#A0A9D0', difficulty: '#F3CDD4', zero: 'var(--ds-bad)', didnt: '#EEF0F7' };
	var OBYOM_C = { excellent: 'var(--ds-bad)', worked: '#A0A9D0', difficulty: '#D9DDEC', didnt: '#EEF0F7', vichodnoy: 'var(--ds-good)' };

	function counts(rs, k) { var o = {}; rs.forEach(function (r) { (r[k] || []).forEach(function (v) { o[v] = (o[v] || 0) + 1; }); }); return o; }

	function stack(title, rs, k, opts, colors) {
		var cnt = {}, all = 0;
		rs.forEach(function (r) { if (r[k]) { cnt[r[k]] = (cnt[r[k]] || 0) + 1; all++; } });
		if (!all) return '<div class="ds-stack"><div class="ds-stack__t">' + title + '</div><div class="ds-fq__none">Нет отметок</div></div>';
		var bar = '', leg = '';
		opts.forEach(function (o) {
			var n = cnt[o.v] || 0;
			if (!n) return;
			var c = colors[o.v] || 'var(--blue_2)';
			bar += '<span style="flex:' + n + ' 1 0;background:' + c + '" title="' + esc(o.l) + ': ' + n + '"></span>';
			leg += '<span><i style="background:' + c + '"></i>' + esc(o.l) + ' <b>' + n + '</b></span>';
		});
		return '<div class="ds-stack"><div class="ds-stack__t">' + title + '</div><div class="ds-stack__bar">' + bar + '</div><div class="ds-stack__leg">' + leg + '</div></div>';
	}

	function renderFreq(cur, prev) {
		var nc = cur.length, np = prev.length, h = '';
		FQ.forEach(function (q) {
			var a = counts(cur, q.k), b = counts(prev, q.k);
			var keys = Object.keys(a).sort(function (x, y) { return a[y] - a[x] || x.localeCompare(y); });
			var more = 0;
			if (q.lim && keys.length > q.lim) { more = keys.length - q.lim; keys = keys.slice(0, q.lim); }
			var rows = keys.map(function (v) {
				var w = nc ? a[v] / nc * 100 : 0, pw = np && b[v] ? b[v] / np * 100 : null;
				return '<div class="ds-fq__row"><div class="ds-fq__l">' + esc(v) + '</div>' +
					'<div class="ds-fq__bar"><span class="ds-fq__fill" style="width:' + w.toFixed(1) + '%;background:' + q.c + '"></span>' +
					(nn(pw) ? '<span class="ds-fq__prev" style="left:' + pw.toFixed(1) + '%"></span>' : '') + '</div>' +
					'<div class="ds-fq__n">' + a[v] + '</div></div>';
			}).join('');
			var gone = Object.keys(b).filter(function (v) { return !a[v]; });
			h += '<div class="ds-fq"><h3>' + q.l + '</h3>' +
				(rows || '<div class="ds-fq__none">Не отмечено</div>') +
				(more ? '<div class="ds-fq__none">и ещё ' + more + '</div>' : '') +
				(gone.length ? '<div class="ds-fq__gone">Ушло: ' + gone.map(esc).join(', ') + '</div>' : '') +
			'</div>';
		});
		h += '<div class="ds-fq ds-fq--work"><h3>Работа</h3>' +
			stack('Продуктивность', cur, 'pr', D.prod || [], PROD_C) +
			stack('Объём', cur, 'ob', D.obyom || [], OBYOM_C) +
		'</div>';
		$('ds-freq').innerHTML = h;
	}

	/* ---------- График ---------- */
	var G = null, LIST = [], PREV = [], CUR = 'week', pinned = null;

	function segments(vals, gap) {
		var out = [], seg = [];
		vals.forEach(function (v, j) {
			if (!nn(v)) return;
			if (seg.length && j - seg[seg.length - 1] > (gap || 1)) { out.push(seg); seg = []; }
			seg.push(j);
		});
		if (seg.length) out.push(seg);
		return out;
	}

	function renderChart() {
		var p = P[CUR], list = LIST, n = list.length, b = p.b, nb = Math.ceil(n / b);
		var W = Math.max(280, Math.round(chart.clientWidth || 320)), small = W < 520;
		var L = 24, R = 4, pw = W - L - R, step = pw / n;
		var mT = 10, mH = small ? 120 : 160, mB = mT + mH;
		var rY = mB + 18, rH = small ? 12 : 14;
		var mnY = rY + rH + 3;
		var bT = mnY + 12, bH = small ? 44 : 56, bM = bT + bH / 2;
		var aY = bT + bH + 16, H = aY + 4;
		var X = function (i) { return L + (i + 0.5) * step; };
		var XB = function (j) { return L + (j * b + Math.min(b, n - j * b) / 2) * step; };
		var YM = function (v) { return mB - v / 10 * mH; };

		var bk = [];
		for (var j = 0; j < nb; j++) {
			var rs = recs(list.slice(j * b, j * b + b));
			var e = ext(rs, function (r) { return plus5(r.n); });
			bk.push({
				mo: avg(rs, function (r) { return plus5(r.n); }),
				en: avg(rs, function (r) { return plus5(r.e); }),
				lo: e[0], hi: e[1],
				ma: avg(rs, function (r) { return r.m; }),
				de: avg(rs, function (r) { return r.d; }),
				tq: avg(list.slice(j * b, j * b + b).filter(function (x) { return x.q; }), function (x) { return x.q[0] + 5; })
			});
		}

		var s = [];
		s.push('<svg viewBox="0 0 ' + W + ' ' + H + '" width="' + W + '" height="' + H + '" role="img" aria-label="График настроения, энергии, мании и депрессии">');

		[0, 5, 10].forEach(function (v) {
			s.push('<line class="ds-g' + (v === 5 ? ' mid' : '') + '" x1="' + L + '" x2="' + (W - R) + '" y1="' + YM(v) + '" y2="' + YM(v) + '"/>');
			s.push('<text x="' + (L - 6) + '" y="' + (YM(v) + 3) + '" text-anchor="end">' + v + '</text>');
		});

		if (b > 1) {
			segments(bk.map(function (x) { return x.hi; })).forEach(function (seg) {
				var top = seg.map(function (j) { return XB(j).toFixed(1) + ',' + YM(bk[j].hi).toFixed(1); });
				var bot = seg.slice().reverse().map(function (j) { return XB(j).toFixed(1) + ',' + YM(bk[j].lo).toFixed(1); });
				s.push('<polygon class="ds-band" points="' + top.concat(bot).join(' ') + '"/>');
			});
		}

		function line(k, cls) {
			segments(bk.map(function (x) { return x[k]; }), 3).forEach(function (seg) {
				var d = seg.map(function (j, i) { return (i ? 'L' : 'M') + XB(j).toFixed(1) + ' ' + YM(bk[j][k]).toFixed(1); }).join('');
				if (seg.length > 1) s.push('<path class="' + cls + '" d="' + d + '"/>');
				else s.push('<circle class="' + cls + '-dot" cx="' + XB(seg[0]).toFixed(1) + '" cy="' + YM(bk[seg[0]][k]).toFixed(1) + '" r="2"/>');
			});
		}
		line('en', 'ds-en');
		line('tq', 'ds-tq');
		line('mo', 'ds-mo');
		if (b === 1) {
			var r = n > 7 ? 2.2 : 3.5;
			bk.forEach(function (x, j) { if (nn(x.mo)) s.push('<circle class="ds-mo-dot" cx="' + XB(j).toFixed(1) + '" cy="' + YM(x.mo).toFixed(1) + '" r="' + r + '"/>'); });
		}

		/* лента цветов дня */
		s.push('<clipPath id="ds-rib"><rect x="' + L + '" y="' + rY + '" width="' + pw + '" height="' + rH + '" rx="' + (rH / 2) + '"/></clipPath>');
		s.push('<g clip-path="url(#ds-rib)"><rect x="' + L + '" y="' + rY + '" width="' + pw + '" height="' + rH + '" fill="#EEF0F7"/>');
		list.forEach(function (x, i) {
			if (!x.r) return;
			s.push('<rect x="' + (L + i * step).toFixed(2) + '" y="' + rY + '" width="' + (step + 0.6).toFixed(2) + '" height="' + rH + '" fill="' + (x.r.c || '#D9DDEC') + '"/>');
		});
		s.push('</g>');

		/* события и цикл */
		list.forEach(function (x, i) {
			x.ev.forEach(function (e, q) {
				var cy = rY - 5 - q * 7;
				if (e.k === 'e') s.push('<circle class="ds-ev" cx="' + X(i).toFixed(1) + '" cy="' + cy + '" r="3"/>');
				else s.push('<rect class="ds-cp" x="' + (X(i) - 2.5).toFixed(1) + '" y="' + (cy - 2.5) + '" width="5" height="5"/>');
			});
			if (x.r && x.r.mn) s.push('<rect class="ds-mn" x="' + (L + i * step).toFixed(2) + '" y="' + mnY + '" width="' + Math.max(1, step).toFixed(2) + '" height="3"/>');
		});

		/* мания / депрессия */
		s.push('<line class="ds-g" x1="' + L + '" x2="' + (W - R) + '" y1="' + bM + '" y2="' + bM + '"/>');
		s.push('<text x="' + (L - 4) + '" y="' + (bT + 8) + '" text-anchor="end">м</text>');
		s.push('<text x="' + (L - 4) + '" y="' + (bT + bH) + '" text-anchor="end">д</text>');
		var bw = Math.max(1.2, step * b * (b > 1 ? 0.7 : 0.55)), half = bH / 2;
		bk.forEach(function (x, j) {
			var cx = XB(j) - bw / 2;
			if (x.ma > 0) s.push('<rect class="ds-ma" x="' + cx.toFixed(1) + '" y="' + (bM - x.ma / 5 * half).toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + (x.ma / 5 * half).toFixed(1) + '" rx="1"/>');
			if (x.de > 0) s.push('<rect class="ds-de" x="' + cx.toFixed(1) + '" y="' + bM + '" width="' + bw.toFixed(1) + '" height="' + (x.de / 5 * half).toFixed(1) + '" rx="1"/>');
		});

		/* подписи оси */
		var lastM = -1;
		list.forEach(function (x, i) {
			var d = new Date(x.t), dd = d.getUTCDate(), mo = d.getUTCMonth(), lab = '', anchor = 'middle', lx = X(i);
			if (CUR === 'week') lab = WD[d.getUTCDay()] + ' ' + dd;
			else if (CUR === 'month') {
				if ((n - 1 - i) % 5 === 0) { lab = dd + (mo !== lastM ? ' ' + MS[mo] : ''); lastM = mo; }
			} else if (dd === 1 && (!small || mo % 2 === 0) && i < n - 8) { lab = MS[mo]; anchor = 'start'; lx = L + i * step; }
			if (lab) s.push('<text class="ds-ax' + ((CUR !== 'year' && (d.getUTCDay() === 0 || d.getUTCDay() === 6)) ? ' we' : '') + '" x="' + lx.toFixed(1) + '" y="' + aY + '" text-anchor="' + anchor + '">' + lab + '</text>');
		});

		s.push('<line class="ds-guide" id="ds-guide" x1="0" x2="0" y1="' + mT + '" y2="' + (bT + bH) + '" visibility="hidden"/>');
		s.push('</svg>');
		chart.innerHTML = s.join('');
		G = { L: L, step: step, n: n, W: W };
		if (pinned !== null) showTip(pinned); else hideTip();
	}

	function tipHtml(i) {
		var x = LIST[i], r = x.r, d = new Date(x.t);
		var h = '<div class="ds-tip__date">' + (r && r.c ? '<i style="background:' + r.c + '"></i>' : '') + WD[d.getUTCDay()] + ', ' + d.getUTCDate() + ' ' + MONTHS[d.getUTCMonth()] + '</div>';
		if (r) {
			var rows = [
				['Оценка дня', fmt(r.o, true)], ['Настроение', fmt(plus5(r.n))], ['Энергия', fmt(plus5(r.e))], ['Тревожность', fmt(r.t)],
				['Мания / депрессия', (nn(r.m) || nn(r.d)) ? fmt(r.m) + ' / ' + fmt(r.d) : '—'],
				['Сон', nn(r.h) ? fmt(r.h) + ' ч' : '—']
			];
			if (x.q) rows.push(['Отметки (' + x.q[2] + ')', fmt(x.q[0], true) + ' / ' + fmt(x.q[1], true)]);
			h += rows.map(function (q) { return '<div class="ds-tip__row"><span>' + q[0] + '</span><span>' + q[1] + '</span></div>'; }).join('');
			if (r.w && r.w.length) h += '<div class="ds-tip__words">' + r.w.map(function (w) { return '#' + esc(w); }).join(' ') + '</div>';
		} else {
			h += '<div class="ds-tip__none">Записи нет</div>';
			if (x.q) h += '<div class="ds-tip__row"><span>Отметки (' + x.q[2] + ')</span><span>' + fmt(x.q[0], true) + ' / ' + fmt(x.q[1], true) + '</span></div>';
		}
		x.ev.forEach(function (e) { h += '<a class="ds-tip__ev" href="' + esc(e.u) + '">' + (e.k === 'e' ? '● ' : '■ ') + esc(e.t) + '</a>'; });
		if (r) h += '<a class="ds-tip__link" href="' + esc(r.u) + '">Открыть запись</a>';
		return h;
	}

	function showTip(i) {
		if (!G || i < 0 || i >= G.n) return;
		var gx = G.L + (i + 0.5) * G.step, guide = document.getElementById('ds-guide');
		if (guide) { guide.setAttribute('x1', gx); guide.setAttribute('x2', gx); guide.setAttribute('visibility', 'visible'); }
		tip.innerHTML = tipHtml(i);
		tip.hidden = false;
		var tw = tip.offsetWidth, left = Math.min(Math.max(gx - tw / 2, 0), G.W - tw);
		tip.style.left = left + 'px';
		tip.classList.toggle('pinned', pinned !== null);
	}
	function hideTip() {
		tip.hidden = true;
		var guide = document.getElementById('ds-guide');
		if (guide) guide.setAttribute('visibility', 'hidden');
	}
	function idxAt(e) {
		var rect = chart.getBoundingClientRect(), x = (e.clientX - rect.left) * (G.W / rect.width);
		return Math.max(0, Math.min(G.n - 1, Math.floor((x - G.L) / G.step)));
	}

	chart.addEventListener('pointermove', function (e) { if (e.pointerType === 'mouse' && pinned === null && G) showTip(idxAt(e)); });
	chart.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse' && pinned === null) hideTip(); });
	chart.addEventListener('click', function (e) {
		if (!G) return;
		var i = idxAt(e);
		pinned = pinned === i ? null : i;
		if (pinned === null) hideTip(); else showTip(i);
		e.stopPropagation();
	});
	document.addEventListener('click', function (e) {
		if (pinned !== null && !tip.contains(e.target)) { pinned = null; hideTip(); }
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && pinned !== null) { pinned = null; hideTip(); } });


	/* ---------- Ранние сигналы: последние дни против твоей обычной нормы ---------- */
	function median(a) { a = a.filter(nn).sort(function (x, y) { return x - y; }); if (!a.length) return null; var m = a.length >> 1; return a.length % 2 ? a[m] : (a[m - 1] + a[m]) / 2; }
	function lastDays(n) { var out = []; for (var i = n - 1; i >= 0; i--) { var k = key(T - i * DAY); out.push({ k: k, t: T - i * DAY, r: DAYS[k] || null, q: TAPS[k] || null }); } return out; }
	function shortDate(t) { var d = new Date(t); return d.getUTCDate() + ' ' + MONTHS[d.getUTCMonth()]; }

	function renderSignals() {
		var box = $('ds-signals'); if (!box) return;
		var base = []; for (var i = 8; i <= 67; i++) { var bk = key(T - i * DAY); if (DAYS[bk]) base.push(DAYS[bk]); }
		var B = {
			n: median(base.map(function (r) { return r.n; })), e: median(base.map(function (r) { return r.e; })),
			s: median(base.map(function (r) { return r.s; })), enough: base.length >= 7
		};
		var d7 = lastDays(7), r7 = d7.filter(function (x) { return x.r; });
		var last = function (n) { return r7.slice(-n); };
		var cnt = function (arr, f) { return arr.filter(function (x) { return f(x.r); }).length; };
		var mean = function (arr, f) { return avg(arr.map(function (x) { return x.r; }), f); };
		var sig = [];

		var su = r7.filter(function (x) { return x.r.su; });
		if (su.length) sig.push({ lvl: 'care', t: 'Были мысли о смерти', p: 'Отмечено: ' + su.map(function (x) { return shortDate(x.t); }).join(', ') + '. Если они становятся чаще или навязчивее — лучше не оставаться с этим одной: написать близкому человеку или своему специалисту.' });

		var l4 = last(4), sleepLow = l4.length >= 3 && cnt(l4, function (r) { return nn(r.h) && r.h < 6; }) >= 3;

		var l3 = last(3), up = [];
		if (sleepLow) up.push('сна меньше 6 часов в ' + cnt(l4, function (r) { return nn(r.h) && r.h < 6; }) + ' из ' + l4.length + ' последних записей');
		var eUp = mean(l3, function (r) { return r.e; }), sUp = mean(l3, function (r) { return r.s; });
		if (l3.length >= 2 && nn(eUp) && eUp - (nn(B.e) && B.enough ? B.e : 0) >= 2) up.push('энергия выше обычного');
		if (l3.length >= 2 && nn(sUp) && sUp - (nn(B.s) && B.enough ? B.s : 0) >= 2) up.push('скорость выше обычного');
		if (cnt(l3, function (r) { return nn(r.m) && r.m >= 2; }) >= 2) up.push('мания 2+ в ' + cnt(l3, function (r) { return nn(r.m) && r.m >= 2; }) + ' из ' + l3.length + ' дней');
		if (cnt(l3, function (r) { return r.pm && r.pm.length >= 3; }) >= 2) up.push('3+ признака мании несколько дней подряд');
		if (up.length >= 2) sig.push({ lvl: 'warn', t: 'Похоже на ранние признаки подъёма', li: up, a: [D.links.mania, 'Техники при мании'] });

		var l5 = last(5), down = [];
		var nDn = mean(l5, function (r) { return r.n; }), eDn = mean(l5, function (r) { return r.e; });
		if (l5.length >= 3 && nn(nDn) && nDn - (nn(B.n) && B.enough ? B.n : 0) <= -2) down.push('настроение ниже обычного');
		if (l5.length >= 3 && nn(eDn) && eDn - (nn(B.e) && B.enough ? B.e : 0) <= -2) down.push('энергия ниже обычного');
		if (cnt(l5, function (r) { return nn(r.d) && r.d >= 2; }) >= 3) down.push('депрессия 2+ в ' + cnt(l5, function (r) { return nn(r.d) && r.d >= 2; }) + ' из ' + l5.length + ' дней');
		if (cnt(l5, function (r) { return r.pd && r.pd.length >= 3; }) >= 2) down.push('3+ признака депрессии в нескольких днях');
		var q3 = d7.slice(-3).filter(function (x) { return x.q; });
		if (q3.length >= 2 && avg(q3, function (x) { return x.q[0]; }) <= -2) down.push('отметки на главной в «неприятной» половине');
		if (down.length >= 2) sig.push({ lvl: 'warn', t: 'Похоже на ранние признаки спада', li: down, a: [D.links.depr, 'Техники при депрессии'] });

		var anx = cnt(l5, function (r) { return nn(r.t) && r.t >= 7; });
		if (anx >= 3) sig.push({ lvl: 'warn', t: 'Тревожность держится высокой', p: '7 и выше в ' + anx + ' из ' + l5.length + ' последних записей.', a: [D.links.anx, 'Техники при тревоге'] });

		if (sleepLow && up.length < 2) sig.push({ lvl: 'info', t: 'Мало сна', p: 'Меньше 6 часов в ' + cnt(l4, function (r) { return nn(r.h) && r.h < 6; }) + ' из ' + l4.length + ' последних записей.', a: [D.links.sleep, 'Техники при бессоннице'] });
		var rz = cnt(l5, function (r) { return r.rz === 'bad' || r.rz === 'no'; });
		if (rz >= 3) sig.push({ lvl: 'info', t: 'Режим сбит', p: 'Сбитый режим или без сна в ' + rz + ' из ' + l5.length + ' последних записей.' });
		var ez = cnt(l5, function (r) { return nn(r.ez) && r.ez < 40; });
		if (ez >= 3) sig.push({ lvl: 'info', t: 'Обязательное проседает', p: 'Меньше 40% в ' + ez + ' из ' + l5.length + ' последних записей.' });

		var lastK = null; Object.keys(DAYS).forEach(function (k) { if (!lastK || k > lastK) lastK = k; });
		var gap = lastK ? Math.round((T - parse(lastK)) / DAY) : null;
		if (nn(gap) && gap >= 3) sig.push({ lvl: 'info', t: 'Давно не было записей', p: 'Последняя — ' + gap + ' дн. назад. Без записей сигналы видны хуже.', a: [D.newUrl, 'Заполнить дневник'] });

		if (!sig.some(function (x) { return x.lvl !== 'info'; })) {
			sig.unshift({ lvl: 'ok', t: 'Тревожных сигналов нет', p: B.enough ? 'Последние дни в пределах твоей обычной нормы.' : 'Для сравнения с обычной нормой нужно побольше записей — пока проверяю по общим порогам.' });
		}

		box.innerHTML = '<h2 class="ds-signals__title">Ранние сигналы <small>последние 7 дней</small></h2>' + sig.map(function (x) {
			return '<div class="ds-sig ds-sig--' + x.lvl + '"><b>' + esc(x.t) + '</b>' +
				(x.p ? '<p>' + esc(x.p) + '</p>' : '') +
				(x.li ? '<ul>' + x.li.map(function (l) { return '<li>' + esc(l) + '</li>'; }).join('') + '</ul>' : '') +
				(x.a ? '<a href="' + esc(x.a[0]) + '">' + esc(x.a[1]) + '</a>' : '') + '</div>';
		}).join('');
	}

	/* ---------- Что с чем связано ---------- */
	var OUTCOMES = [
		{ l: 'оценка дня', f: function (r) { return nn(r.o) ? r.o + 5 : null; }, dir: 1 },
		{ l: 'настроение', f: function (r) { return plus5(r.n); }, dir: 1 },
		{ l: 'энергия', f: function (r) { return plus5(r.e); }, dir: 1 },
		{ l: 'тревожность', f: function (r) { return r.t; }, dir: -1 }
	];
	function factors(rs) {
		var F = [
			{ l: 'спишь 7+ часов', f: function (r) { return nn(r.h) ? r.h >= 7 : null; } },
			{ l: 'была физра', f: function (r) { return r.f ? r.f.length > 0 : null; } },
			{ l: 'обязательное выполнено на 80%+', f: function (r) { return nn(r.ez) ? r.ez >= 80 : null; } },
			{ l: 'план выполнен на 70%+', f: function (r) { return nn(r.pl) ? r.pl >= 70 : null; } },
			{ l: 'режим нормальный', f: function (r) { return r.rz ? r.rz === 'normal' : null; } },
			{ l: 'аппетит в норме', f: function (r) { return nn(r.ap) ? r.ap === 0 : null; } },
			{ l: 'идёт цикл', f: function (r) { return !!r.mn; } }
		];
		var add = function (k, pre) {
			var c = counts(rs, k);
			Object.keys(c).forEach(function (v) { if (c[v] >= 3) F.push({ l: pre + ' «' + v + '»', f: function (r) { return r[k] ? r[k].indexOf(v) >= 0 : null; } }); });
		};
		add('tr', 'был триггер'); add('sh', 'была самопомощь');
		return F;
	}
	function renderCorr(cur) {
		var el = $('ds-corr');
		if (cur.length < 10) { el.innerHTML = '<div class="ds-fq__none">Нужно хотя бы 10 записей за период — сейчас ' + cur.length + '. Выбери месяц или год.</div>'; return; }
		var found = [];
		factors(cur).forEach(function (F) {
			OUTCOMES.forEach(function (O) {
				var yes = [], no = [];
				cur.forEach(function (r) { var g = F.f(r), v = O.f(r); if (g === null || !nn(v)) return; (g ? yes : no).push(v); });
				if (yes.length < 3 || no.length < 3) return;
				var a = yes.reduce(function (s, v) { return s + v; }, 0) / yes.length, b = no.reduce(function (s, v) { return s + v; }, 0) / no.length;
				var d = a - b;
				if (Math.abs(d) < 1) return;
				found.push({ F: F, O: O, a: a, b: b, d: d, ny: yes.length, nn: no.length, w: Math.abs(d) * Math.sqrt(Math.min(yes.length, no.length)) });
			});
		});
		found.sort(function (x, y) { return y.w - x.w; });
		var seen = {}, top = [];
		found.forEach(function (x) { if (top.length < 6 && !seen[x.F.l + x.O.l]) { seen[x.F.l + x.O.l] = 1; top.push(x); } });
		if (!top.length) { el.innerHTML = '<div class="ds-fq__none">Заметных различий за период нет.</div>'; return; }
		el.innerHTML = '<div class="ds-corr">' + top.map(function (x) {
			var good = x.d * x.O.dir > 0, pos = function (v) { return (v / 10 * 100).toFixed(1) + '%'; };
			return '<div class="ds-corr__row ' + (good ? 'good' : 'bad') + '">' +
				'<p>Когда ' + esc(x.F.l) + ', ' + x.O.l + ' в среднем <b>' + (x.d > 0 ? 'выше' : 'ниже') + ' на ' + fmt(Math.abs(x.d)) + '</b></p>' +
				'<div class="ds-corr__scale"><span class="no" style="left:' + pos(x.b) + '" title="без: ' + fmt(x.b) + '"></span><span class="yes" style="left:' + pos(x.a) + '" title="с: ' + fmt(x.a) + '"></span></div>' +
				'<small>' + x.ny + ' дн. с признаком · ' + x.nn + ' без</small>' +
			'</div>';
		}).join('') + '</div>';
	}

	/* ---------- Сборка ---------- */
	function rangeText(list) {
		var a = new Date(list[0].t), z = new Date(list[list.length - 1].t);
		if (a.getUTCFullYear() !== z.getUTCFullYear()) return a.getUTCDate() + ' ' + MONTHS[a.getUTCMonth()] + ' ' + a.getUTCFullYear() + ' — ' + z.getUTCDate() + ' ' + MONTHS[z.getUTCMonth()] + ' ' + z.getUTCFullYear();
		if (a.getUTCMonth() !== z.getUTCMonth()) return a.getUTCDate() + ' ' + MONTHS[a.getUTCMonth()] + ' — ' + z.getUTCDate() + ' ' + MONTHS[z.getUTCMonth()];
		return a.getUTCDate() + '–' + z.getUTCDate() + ' ' + MONTHS[z.getUTCMonth()];
	}

	function render(pk) {
		CUR = pk; pinned = null;
		var p = P[pk];
		LIST = period(p.n, 0);
		PREV = period(p.n, 1);
		var cur = recs(LIST), prev = recs(PREV);

		root.querySelectorAll('.ds-tab').forEach(function (b) { b.setAttribute('aria-selected', b.getAttribute('data-p') === pk ? 'true' : 'false'); });
		root.querySelectorAll('.ds-prev-label').forEach(function (el) { el.textContent = p.prev; });
		$('ds-range').innerHTML = rangeText(LIST) + ', записей: <b>' + cur.length + '</b> из ' + p.n;

		var empty = !cur.length;
		$('ds-empty').hidden = !empty;
		$('ds-body').hidden = empty;
		if (empty) return;

		renderChart();
		renderState(cur, prev);
		renderHabits(LIST, cur, prev, p);
		renderFreq(cur, prev);
		renderCorr(cur);
	}

	root.querySelectorAll('.ds-tab').forEach(function (b) {
		b.addEventListener('click', function () {
			var pk = b.getAttribute('data-p');
			try { localStorage.setItem('ds_period', pk); } catch (e) {}
			render(pk);
		});
	});

	var rt;
	window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { if (!$('ds-body').hidden) renderChart(); }, 150); });

	renderSignals();
	var start = 'week';
	try { var sv = localStorage.getItem('ds_period'); if (sv && P[sv]) start = sv; } catch (e) {}
	render(start);
})();
</script>
