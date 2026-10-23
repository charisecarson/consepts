<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$auth = zl_can_see_private();
$pid = $auth ? zl_diary_today_id() : 0;
$wd = wp_date( 'l' );
$wd = mb_strtoupper( mb_substr( $wd, 0, 1 ) ) . mb_substr( $wd, 1 );
if ( $pid ) {
	zl_require_dq();
	$state = dq_load_state( $pid );
	$ch = dq_choices();
	$cur = zl_day_part();
	$parts = array( 'utro' => 'Утро', 'den' => 'День', 'vecher' => 'Вечер' );
	$all = 0;
	$on = 0;
	foreach ( $parts as $p => $l ) {
		$all += count( $ch[ $p ] );
		$on += count( array_intersect( $state['daily'][ $p ], wp_list_pluck( $ch[ $p ], 'v' ) ) );
	}
}
$links = exw_links();
?>
<section class="zl-day zl-work" id="zl-work" role="tabpanel" aria-labelledby="zl-mode-work"<?php echo $pid ? ' data-pid="' . (int) $pid . '"' : ''; ?>>
	<div class="zl-home-col zl-daily-col">
		<div class="zl-sec__head zl-day__head">
			<h2><span class="zl-day__wd"><?php echo esc_html( $wd ); ?></span><span class="zl-day__dt"><?php echo esc_html( wp_date( 'j F' ) ); ?></span></h2>
			<span class="zl-sec__links">
				<a href="<?php echo esc_url( home_url( '/diary/' ) ); ?>">дневник</a>
				<?php if ( $pid ) : ?><a href="<?php echo esc_url( get_permalink( $pid ) ); ?>">сегодня</a><?php endif; ?>
				<a class="zl-plus" href="<?php echo esc_url( home_url( '/new-diary/' ) ); ?>" aria-label="Новая запись в дневнике"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></a>
			</span>
		</div>
		<?php if ( $pid ) : ?>
			<div class="zl-work-block__head"><h2>Обязательное</h2><span data-daily-count><?php echo (int) $on . ' / ' . (int) $all; ?></span><button type="button" class="zl-work-collapse" data-home-collapse="daily" aria-expanded="true" aria-controls="zl-daily-body" aria-label="Свернуть или развернуть обязательное"><svg class="zl-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button></div>
			<div id="zl-daily-body" class="zl-card zl-daily">
				<div class="zl-bar"><span data-daily-bar style="width:<?php echo $all ? round( $on / $all * 100 ) : 0; ?>%"></span></div>
				<div class="zl-seg" role="tablist" aria-label="Время дня">
					<?php foreach ( $parts as $p => $l ) :
						$n = count( array_intersect( $state['daily'][ $p ], wp_list_pluck( $ch[ $p ], 'v' ) ) ); ?>
						<button type="button" role="tab" data-part-tab="<?php echo esc_attr( $p ); ?>" aria-selected="<?php echo $p === $cur ? 'true' : 'false'; ?>"><?php echo esc_html( $l ); ?><small><?php echo (int) $n . ' / ' . count( $ch[ $p ] ); ?></small></button>
					<?php endforeach; ?>
				</div>
				<?php foreach ( $parts as $p => $l ) : ?>
					<div class="zl-checks" data-part-panel="<?php echo esc_attr( $p ); ?>" role="tabpanel"<?php echo $p === $cur ? '' : ' hidden'; ?>>
						<?php foreach ( $ch[ $p ] as $o ) :
							$is = in_array( $o['v'], $state['daily'][ $p ], true ); ?>
							<button type="button" class="zl-check" data-part="<?php echo esc_attr( $p ); ?>" data-val="<?php echo esc_attr( $o['v'] ); ?>" aria-pressed="<?php echo $is ? 'true' : 'false'; ?>"><span class="zl-check__box" aria-hidden="true"></span><span><?php echo esc_html( $o['l'] ); ?></span></button>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php elseif ( $auth ) : ?>
			<div class="zl-card zl-empty"><p>Записи за сегодня пока нет. Отметки и план дня появятся вместе с ней.</p><a class="zl-btn zl-btn--ink" href="<?php echo esc_url( home_url( '/new-diary/' ) ); ?>">Заполнить дневник</a></div>
		<?php else : ?>
			<?php get_template_part( 'inc/login_form' ); ?>
		<?php endif; ?>
		<div class="zl-home-actions zl-home-tools">
			<a class="zl-home-tile zl-home-tile--planner" href="<?php echo esc_url( home_url( '/task/' ) ); ?>"><?php echo zl_glyph( 'planner' ); ?><b>Планировщик</b></a>
			<a class="zl-home-tile zl-home-tile--sort" href="<?php echo esc_url( isset( $links['task-sort'] ) ? $links['task-sort'] : zl_ex_archive_url() ); ?>"><?php echo zl_glyph( 'sortdeals' ); ?><b>Разобрать дела</b></a>
		</div>
	</div>
	<div class="zl-home-col zl-plan-col">
		<?php if ( $pid ) : ?>
			<?php
			$secs = array(); $pa = 0; $po = 0;
			foreach ( $state['list'] as $si => $sec ) {
				$tasks = array();
				foreach ( $sec['tasks'] as $ti => $t ) {
					if ( '' === trim( $t['text'] ) ) continue;
					$tasks[ $ti ] = $t; $pa++; if ( $t['done'] ) $po++;
				}
				if ( $tasks ) $secs[ $si ] = array( 'title' => $sec['title'], 'tasks' => $tasks );
			}
			?>
			<div class="zl-work-block__head"><h2>Запланировано на сегодня</h2><button type="button" class="zl-work-collapse" data-home-collapse="plan" aria-expanded="true" aria-controls="zl-plan-body" aria-label="Свернуть или развернуть план на сегодня"><svg class="zl-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button></div>
			<div class="zl-card zl-plan" id="zl-plan-body">
				<div class="zl-card__head"><span data-plan-count><?php echo (int) $po . ' / ' . (int) $pa; ?></span></div>
				<div class="zl-plan__body" data-plan-body>
					<?php if ( ! $secs ) : ?>
						<div class="zl-plan__foot">
							<p class="zl-plan__empty">План на сегодня пуст.</p>
							<a class="zl-btn" href="<?php echo esc_url( home_url( '/edit_diary/?utm_postid=' . $pid ) ); ?>">Планировать</a>
						</div>
					<?php else : foreach ( $secs as $si => $sec ) : ?>
						<?php if ( '' !== trim( $sec['title'] ) ) : ?><div class="zl-plan__sec"><?php echo esc_html( $sec['title'] ); ?></div><?php endif; ?>
						<?php foreach ( $sec['tasks'] as $ti => $t ) : ?>
							<button type="button" class="zl-task" data-s="<?php echo (int) $si; ?>" data-t="<?php echo (int) $ti; ?>" aria-pressed="<?php echo $t['done'] ? 'true' : 'false'; ?>">
								<span class="zl-task__box" aria-hidden="true"></span>
								<span class="zl-task__text"><?php echo esc_html( $t['text'] ); ?></span>
								<?php if ( $t['prior'] ) : ?><span class="zl-task__prior" aria-label="Приоритет">!</span><?php endif; ?>
							</button>
						<?php endforeach; ?>
					<?php endforeach; ?>
						<div class="zl-plan__foot">
							<p class="zl-plan__note">«Сделано из запланированного» в дневнике: <span data-plan-pct><?php echo $pa ? round( $po / $pa * 100 ) : 0; ?>%</span></p>
							<a class="zl-btn" href="<?php echo esc_url( home_url( '/edit_diary/?utm_postid=' . $pid ) ); ?>">Планировать</a>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php else : ?>
			<div class="zl-work-block__head"><h2>Запланировано на сегодня</h2><button type="button" class="zl-work-collapse" data-home-collapse="plan" aria-expanded="true" aria-controls="zl-plan-body" aria-label="Свернуть или развернуть план на сегодня"><svg class="zl-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button></div><div class="zl-card zl-empty" id="zl-plan-body"><p><?php echo $auth ? 'План появится после заполнения дневника.' : 'Войди, чтобы видеть свой план дня.'; ?></p></div>
		<?php endif; ?>
	</div>
	<div class="zl-home-col zl-work-tools">
		<?php $main_checklist = zl_home_main_checklist(); ?>
		<?php if ( $main_checklist && current_user_can( 'edit_post', $main_checklist ) ) : ?>
			<div class="zl-work-block__head"><h2><a href="<?php echo esc_url( get_permalink( $main_checklist ) ); ?>"><?php echo esc_html( get_the_title( $main_checklist ) ); ?></a></h2><button type="button" class="zl-work-collapse" data-home-collapse="checklist" aria-expanded="true" aria-controls="zl-home-checklist-body" aria-label="Свернуть или развернуть основной чек-лист"><svg class="zl-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button></div>
			<section class="zl-card zl-home-main-checklist" id="zl-home-checklist-body" aria-label="Основной чек-лист">
				<?php zl_lfk_editor( $main_checklist, true ); ?>
			</section>
		<?php elseif ( $auth ) : ?>
			<div class="zl-card zl-empty"><p>Выбери «Основной чек-лист на главной» в настройках нужного чек-листа.</p><a class="zl-btn" href="<?php echo esc_url( home_url( '/lfk/' ) ); ?>">Выбрать чек-лист</a></div>
		<?php endif; ?>
		<section class="zl-home-checklists" aria-label="Выбранные чек-листы">
			<?php $checklists = array_diff( zl_home_checklists(), array( $main_checklist ) ); ?>
			<?php foreach ( $checklists as $id ) :
				$note = zl_lfk_state( $id );
				$total = 0;
				$done = 0;
				foreach ( $note['list'] as $section ) {
					foreach ( $section['tasks'] as $task ) {
						if ( '' !== trim( $task['text'] ) ) { $total++; $done += $task['done'] ? 1 : 0; }
					}
				}
				?>
				<a class="zl-home-checklist" href="<?php echo esc_url( get_permalink( $id ) ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 6 2 2 3-4M11 6h10M3 12l2 2 3-4M11 12h10M3 18l2 2 3-4M11 18h10"/></svg><span><?php echo esc_html( get_the_title( $id ) ); ?></span><small><?php echo (int) $done . ' / ' . (int) $total; ?></small></a>
			<?php endforeach; ?>
			<?php if ( ! $checklists && $auth ) : ?><p class="zl-home-hint">Включи «Показывать на главной» в нужных чек-листах.</p><?php endif; ?>
		</section>
	</div>
</section>


