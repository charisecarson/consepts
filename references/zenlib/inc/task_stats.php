<?php
/* Планировщик: вкладка «Итоги» (подключается в archive-task.php) */

if ( ! defined( 'ABSPATH' ) ) exit;

$st_tasks = isset( $args['tasks'] ) ? $args['tasks'] : zl_task_collect();
$st_terms = isset( $args['terms'] ) ? $args['terms'] : zl_task_goals();
$st_today = zl_task_today();
$st_m30   = zl_task_shift( $st_today, -29 );

/* ---------- Сбор ---------- */
$st_weeks_n  = 12;
$st_week0    = zl_task_shift( zl_task_week_start( $st_today ), -7 * ( $st_weeks_n - 1 ) );
$st_weeks    = array_fill( 0, $st_weeks_n, 0 );
$st_activity = array();
$st_done30   = 0;
$st_marks30  = 0;
$st_durs     = array();
$st_stale    = array();

foreach ( $st_tasks as $t ) {
	if ( $t['done'] && $t['finished'] ) {
		$w = (int) floor( zl_task_diff( $st_week0, $t['finished'] ) / 7 );
		if ( $w >= 0 && $w < $st_weeks_n ) $st_weeks[ $w ]++;
		if ( $t['finished'] >= $st_m30 ) $st_done30++;
		if ( zl_task_diff( $t['finished'], $st_today ) <= 180 ) $st_durs[] = max( 0, zl_task_diff( $t['created'], $t['finished'] ) );
	}
	foreach ( $t['log'] as $e ) {
		if ( empty( $e['d'] ) ) continue;
		$d = substr( $e['d'], 0, 10 );
		$a = $e['a'];
		if ( 'repit' === $a && $d >= $st_m30 ) $st_marks30++;
		if ( in_array( $a, array( 'repit', 'summ', 'create' ), true ) || ( 'step' === $a && $e['v'] > 0 ) || ( 'status' === $a && 'finish' === $e['v'] ) ) {
			$st_activity[ $d ] = ( isset( $st_activity[ $d ] ) ? $st_activity[ $d ] : 0 ) + 1;
		}
	}
	if ( ! $t['done'] && 'active' === $t['status'] && ! $t['tracker'] ) {
		$idle = zl_task_diff( $t['last'], $st_today );
		if ( $idle >= 21 ) $st_stale[] = $t + array( 'idle' => $idle );
	}
}
sort( $st_durs );
$st_median = $st_durs ? $st_durs[ (int) floor( ( count( $st_durs ) - 1 ) / 2 ) ] : null;
usort( $st_stale, function ( $a, $b ) { return $b['idle'] - $a['idle']; } );
$st_active_days = count( array_filter( array_keys( $st_activity ), function ( $d ) use ( $st_m30 ) { return $d >= $st_m30; } ) );

/* Цели */
$st_goal_rows = array();
foreach ( array_merge( $st_terms, array( null ) ) as $term ) {
	$gid = $term ? $term->term_id : 0;
	$row = array( 'name' => $term ? $term->name : 'Без цели', 'a' => 0, 'p' => 0, 'f' => 0, 'pct' => array() );
	foreach ( $st_tasks as $t ) {
		if ( $t['parent'] && isset( $st_tasks[ $t['parent'] ] ) ) continue;
		if ( $gid ? ! in_array( $gid, $t['goals'], true ) : (bool) $t['goals'] ) continue;
		if ( $t['done'] ) $row['f']++;
		elseif ( 'pause' === $t['status'] ) $row['p']++;
		else $row['a']++;
		if ( ! $t['done'] && null !== $t['pct'] ) $row['pct'][] = $t['pct'];
	}
	if ( $row['a'] + $row['p'] + $row['f'] ) $st_goal_rows[] = $row;
}

/* Привычки за 4 недели */
$st_habits = array_filter( $st_tasks, function ( $t ) { return $t['tracker'] && ! $t['done'] && 'active' === $t['status']; } );
$st_h_from = zl_task_shift( $st_today, -27 );
?>

<div class="tp-kpi">
	<div><b><?php echo $st_done30; ?></b><span>задач завершено за 30 дней</span></div>
	<div><b><?php echo $st_active_days; ?><small>/30</small></b><span>дней с движением по задачам</span></div>
	<div><b><?php echo $st_marks30; ?></b><span>отметок привычек и повторов за 30 дней</span></div>
	<div><b><?php echo null === $st_median ? '—' : $st_median; ?></b><span>дней обычно от создания до завершения</span></div>
</div>

<div class="tp-grid">

	<div class="tp-panel">
		<h2>Цели</h2>
		<div class="tp-legend"><span><i class="a"></i>активные</span><span><i class="p"></i>в ожидании</span><span><i class="f"></i>завершённые</span></div>
		<?php foreach ( $st_goal_rows as $r ) :
			$all = $r['a'] + $r['p'] + $r['f']; ?>
			<div class="tp-grow">
				<div class="tp-grow__name"><?php echo esc_html( $r['name'] ); ?><?php if ( $r['pct'] ) : ?><small>прогресс <?php echo (int) round( array_sum( $r['pct'] ) / count( $r['pct'] ) ); ?>%</small><?php endif; ?></div>
				<div class="tp-stack" title="<?php echo esc_attr( "активные: {$r['a']}, в ожидании: {$r['p']}, завершённые: {$r['f']}" ); ?>">
					<?php foreach ( array( 'a', 'p', 'f' ) as $k ) : if ( $r[ $k ] ) : ?><i class="<?php echo $k; ?>" style="flex:<?php echo $r[ $k ]; ?> 1 0"></i><?php endif; endforeach; ?>
				</div>
				<div class="tp-grow__n"><?php echo $r['f']; ?><small>/<?php echo $all; ?></small></div>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="tp-panel">
		<h2>Завершено по неделям</h2>
		<div class="tp-note">Последние <?php echo $st_weeks_n; ?> недель, справа — текущая.</div>
		<?php $st_wmax = max( 1, max( $st_weeks ) ); ?>
		<div class="tp-weeks">
			<?php foreach ( $st_weeks as $i => $n ) :
				$ws = zl_task_shift( $st_week0, 7 * $i ); ?>
				<div class="tp-weeks__col<?php echo $i === $st_weeks_n - 1 ? ' is-now' : ''; ?>" title="<?php echo esc_attr( 'неделя с ' . zl_task_date_label( $ws ) . ': ' . $n ); ?>">
					<span class="tp-weeks__n"><?php echo $n ? $n : ''; ?></span>
					<span class="tp-weeks__bar" style="height:<?php echo round( $n * 100 / $st_wmax ); ?>%"></span>
					<span class="tp-weeks__d"><?php echo esc_html( zl_task_date_label( $ws ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="tp-panel">
		<h2>Активность</h2>
		<div class="tp-note">Отметки, суммы, выполненные пункты и завершённые задачи по дням. Чем темнее клетка, тем больше действий.</div>
		<?php echo zl_task_heat( $st_activity, 26 ); ?>
	</div>

	<?php if ( $st_habits ) : ?>
	<div class="tp-panel">
		<h2>Привычки за 4 недели</h2>
		<div class="tp-note">Доля от нормы в неделю, серия — дни подряд.</div>
		<?php foreach ( zl_task_sort( $st_habits ) as $t ) :
			$days = zl_task_count_days( $t['marks'], $st_h_from, $st_today );
			$rate = (int) min( 100, round( $days * 100 / ( $t['norma'] * 4 ) ) ); ?>
			<div class="tp-grow">
				<div class="tp-grow__name"><a href="<?php echo esc_url( $t['url'] ); ?>"><?php echo esc_html( $t['title'] ); ?></a><small>серия <?php echo $t['streak']; ?>, лучшая <?php echo $t['best']; ?></small></div>
				<div class="tp-meter<?php echo $rate >= 80 ? ' is-good' : ( $rate < 40 ? ' is-low' : '' ); ?>"><i style="width:<?php echo $rate; ?>%"></i></div>
				<div class="tp-grow__n"><?php echo $rate; ?><small>%</small></div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<div class="tp-panel">
		<h2>Без движения</h2>
		<div class="tp-note">Активные задачи, которые не менялись 3 недели и дольше. Стоит обновить, отложить или закрыть.</div>
		<?php if ( $st_stale ) : ?>
			<div class="tp-stale">
				<?php foreach ( array_slice( $st_stale, 0, 10 ) as $t ) : ?>
					<a href="<?php echo esc_url( $t['url'] ); ?>"><span><?php echo esc_html( $t['title'] ); ?></span><b><?php echo $t['idle']; ?> дн.</b></a>
				<?php endforeach; ?>
				<?php if ( count( $st_stale ) > 10 ) : ?><div class="tp-note">и ещё <?php echo count( $st_stale ) - 10; ?></div><?php endif; ?>
			</div>
		<?php else : ?>
			<div class="tp-goal__sub">Все активные задачи двигались за последние три недели.</div>
		<?php endif; ?>
	</div>

</div>

<div class="tp-note">Журнал действий ведётся с момента обновления планировщика: отметки, сделанные раньше, в графиках не учитываются.</div>
