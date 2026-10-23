<?php get_header(); ?>

<div class="container arhive">

<div class="thumbnail" style="background-image:url(https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg)"></div>

<div class="content">

<div class="page_title">
	<div class="block"><h1>Планировщик</h1></div>
	<a href="<?php echo esc_url( home_url( '/new-task/' ) ); ?>" class="button plus" aria-label="Новая задача"></a>
</div>

<?php if ( is_user_logged_in() ) :

$tp_today = zl_task_today();
$tp_tasks = zl_task_collect();
$tp_terms = zl_task_goals();
$tp_names = wp_list_pluck( $tp_terms, 'name', 'term_id' );

/* ---------- Сводка и группы по срокам ---------- */
$tp_open    = array_filter( $tp_tasks, function ( $t ) { return ! $t['done']; } );
$tp_active  = count( array_filter( $tp_open, function ( $t ) { return 'active' === $t['status']; } ) );
$tp_buckets = array( 'over' => array(), 'today' => array(), 'week' => array(), 'later' => array(), 'none' => array() );
foreach ( $tp_open as $t ) {
	if ( ! $t['due'] ) {
		if ( ! $t['parent'] ) $tp_buckets['none'][] = $t;
		continue;
	}
	$d = zl_task_diff( $tp_today, $t['due'] );
	if ( $d < 0 )       $tp_buckets['over'][]  = $t;
	elseif ( 0 === $d ) $tp_buckets['today'][] = $t;
	elseif ( $d <= 7 )  $tp_buckets['week'][]  = $t;
	else                $tp_buckets['later'][] = $t;
}
$tp_habits      = array_filter( $tp_open, function ( $t ) { return $t['tracker'] && 'active' === $t['status']; } );
$tp_habits_done = count( array_filter( $tp_habits, function ( $t ) use ( $tp_today ) { return ! empty( $t['marks'][ $tp_today ] ); } ) );
$tp_over        = count( $tp_buckets['over'] );
$tp_soon        = count( $tp_buckets['today'] ) + count( $tp_buckets['week'] );
?>

<section class="tp" id="tp" aria-label="Планировщик">

	<div class="tp-today">
		<button type="button" class="tp-stat" data-go="goals"><b><?php echo $tp_active; ?></b><span>активных задач</span></button>
		<button type="button" class="tp-stat<?php echo $tp_over ? ' is-alert' : ''; ?>" data-go="deadlines" data-anchor="tp-due-over"><b><?php echo $tp_over; ?></b><span>просрочено</span></button>
		<button type="button" class="tp-stat" data-go="deadlines" data-anchor="tp-due-today"><b><?php echo $tp_soon; ?></b><span>срок в ближайшие 7&nbsp;дней</span></button>
		<button type="button" class="tp-stat" data-go="habits"><b><span id="tp-habits-today"><?php echo $tp_habits_done; ?></span><small>/<?php echo count( $tp_habits ); ?></small></b><span>привычек отмечено сегодня</span></button>
	</div>

	<div class="tp-tabs" role="tablist" aria-label="Режим">
		<button type="button" class="tp-tab" role="tab" data-tab="goals" aria-selected="true">Цели</button>
		<button type="button" class="tp-tab" role="tab" data-tab="deadlines" aria-selected="false">Сроки</button>
		<button type="button" class="tp-tab" role="tab" data-tab="habits" aria-selected="false">Привычки</button>
		<button type="button" class="tp-tab" role="tab" data-tab="stats" aria-selected="false">Итоги</button>
	</div>

	<div class="tp-filters" id="tp-filters">
		<input type="search" class="tp-search" id="tp-search" placeholder="Найти задачу" aria-label="Найти задачу">
		<div class="main_links tp-chips" id="tp-goal-chips">
			<?php foreach ( $tp_terms as $term ) : ?>
				<button type="button" class="item item_1 goal" data-goal="<?php echo $term->term_id; ?>" aria-pressed="false"><?php echo esc_html( $term->name ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="main_links tp-chips" id="tp-status-chips">
			<button type="button" class="item item_1 active" data-st="active" aria-pressed="true">Активные</button>
			<button type="button" class="item item_1 active" data-st="pause" aria-pressed="true">В ожидании</button>
			<button type="button" class="item item_1" data-st="finish" aria-pressed="false">Завершённые</button>
		</div>
	</div>

	<?php /* ---------- Цели ---------- */ ?>
	<div class="tp-view" data-view="goals" role="tabpanel">
		<?php
		$tp_groups = array();
		foreach ( $tp_terms as $term ) $tp_groups[ $term->term_id ] = array( 'term' => $term, 'list' => array() );
		$tp_groups[0] = array( 'term' => null, 'list' => array() );
		foreach ( $tp_tasks as $t ) {
			if ( $t['parent'] && isset( $tp_tasks[ $t['parent'] ] ) ) continue;
			if ( ! $t['goals'] ) { $tp_groups[0]['list'][] = $t; continue; }
			foreach ( $t['goals'] as $gid ) {
				if ( isset( $tp_groups[ $gid ] ) ) $tp_groups[ $gid ]['list'][] = $t;
			}
		}

		foreach ( $tp_groups as $gid => $grp ) :
			if ( ! $grp['list'] ) continue;
			$term = $grp['term'];
			$list = zl_task_sort( $grp['list'] );
			$open = array_filter( $list, function ( $t ) { return ! $t['done']; } );
			$pcts = array_filter( wp_list_pluck( $open, 'pct' ), 'is_numeric' );
			$trek = $term ? get_field( 'treklist', $term ) : '';
			$fut  = $term ? get_field( 'budushhee', $term ) : '';
			?>
			<section class="tp-goal" data-goal="<?php echo $gid; ?>">
				<div class="tp-goal__head">
					<h2><?php echo $term ? esc_html( $term->name ) : 'Без цели'; ?></h2>
					<?php if ( $trek ) : ?><a href="<?php echo esc_url( $trek ); ?>" class="tp-link">Треклист</a><?php endif; ?>
				</div>
				<div class="tp-goal__sub">
					<?php
					echo 'в работе: ' . count( $open );
					if ( $pcts ) echo ', средний прогресс ' . (int) round( array_sum( $pcts ) / count( $pcts ) ) . '%';
					?>
				</div>
				<?php if ( $term && $term->description ) : ?><div class="tp-goal__desc"><?php echo esc_html( $term->description ); ?></div><?php endif; ?>
				<div class="tp-list">
					<?php foreach ( $list as $t ) echo zl_task_card( $t, 'g' . $gid ); ?>
				</div>
				<?php if ( $fut ) : ?>
					<details class="tp-future"><summary>Задачи на будущее</summary><div class="tp-desc"><?php echo $fut; ?></div></details>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
		<div class="tp-empty" hidden>По этому фильтру задач нет.</div>
	</div>

	<?php /* ---------- Сроки ---------- */ ?>
	<div class="tp-view" data-view="deadlines" role="tabpanel" hidden>
		<?php
		$tp_bucket_t = array( 'over' => 'Просрочено', 'today' => 'Сегодня', 'week' => 'Ближайшие 7 дней', 'later' => 'Позже', 'none' => 'Без срока' );
		foreach ( $tp_bucket_t as $b => $title ) :
			$list = zl_task_sort( $tp_buckets[ $b ] );
			if ( 'none' !== $b ) usort( $list, function ( $a, $c ) { return strcmp( $a['due'], $c['due'] ); } );
			if ( ! $list && in_array( $b, array( 'later', 'none' ), true ) ) continue;
			$cards = '';
			foreach ( $list as $t ) $cards .= zl_task_card( $t, 'd', $tp_names );

			if ( 'none' === $b ) : ?>
				<details class="tp-goal tp-due-group" id="tp-due-none">
					<summary><h2><?php echo $title; ?> <small><?php echo count( $list ); ?></small></h2></summary>
					<div class="tp-list"><?php echo $cards; ?></div>
				</details>
			<?php else : ?>
				<section class="tp-goal tp-due-group<?php echo 'over' === $b ? ' is-over' : ''; ?>" id="tp-due-<?php echo $b; ?>">
					<div class="tp-goal__head"><h2><?php echo $title; ?> <small><?php echo count( $list ); ?></small></h2></div>
					<?php if ( $list ) : ?>
						<div class="tp-list"><?php echo $cards; ?></div>
					<?php else : ?>
						<div class="tp-goal__sub"><?php echo 'over' === $b ? 'Ничего не просрочено.' : 'На сегодня сроков нет.'; ?></div>
					<?php endif; ?>
				</section>
			<?php endif;
		endforeach; ?>
		<div class="tp-note">Срок ставится в поле «Срок» при редактировании задачи.</div>
	</div>

	<?php /* ---------- Привычки ---------- */ ?>
	<div class="tp-view" data-view="habits" role="tabpanel" hidden>
		<?php if ( $tp_habits ) : ?>
			<div class="tp-note">Нажмите на день, чтобы поставить или снять отметку.</div>
			<div class="tp-habits">
				<?php foreach ( zl_task_sort( $tp_habits ) as $t ) : ?>
					<div class="tp-habit" data-id="<?php echo $t['id']; ?>">
						<div class="tp-habit__head">
							<a class="tp-habit__title" href="<?php echo esc_url( $t['url'] ); ?>"><?php echo esc_html( $t['title'] ); ?></a>
							<span class="tp-habit__week"><b data-f="week"><?php echo $t['week'] . '/' . $t['norma']; ?></b> за неделю</span>
						</div>
						<?php echo zl_task_days( $t ); ?>
						<div class="tp-habit__foot">
							<span data-f="streak"><?php echo zl_task_streak_text( $t['streak'] ); ?></span>
							<span>лучшая: <b data-f="best"><?php echo $t['best']; ?></b> дн.</span>
							<?php if ( $t['target'] ) : ?><span>всего <b data-f="cur"><?php echo zl_task_num( $t['cur'] ); ?></b>/<?php echo zl_task_num( $t['target'] ); ?></span><?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="tp-empty">Активных привычек нет. Привычка — задача с типом «Счетчик повторов/дней» и отмеченным «Это трекер привычки?».</div>
		<?php endif; ?>
	</div>

	<?php /* ---------- Итоги ---------- */ ?>
	<div class="tp-view" data-view="stats" role="tabpanel" hidden>
		<?php get_template_part( 'inc/task_stats', null, array( 'tasks' => $tp_tasks, 'terms' => $tp_terms ) ); ?>
	</div>

	<div class="tp-toast" id="tp-toast" role="status" aria-live="polite" hidden></div>
</section>

<?php else : ?>
<div class="loginform_bg"><?php get_template_part( 'inc/login_form' ); ?></div>
<?php endif; ?>

</div></div>

<?php get_footer(); ?>
