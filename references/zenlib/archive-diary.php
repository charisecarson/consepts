<?php get_header(); ?>

<div class="container arhive">

<div class="thumbnail" style="background-image:url(https://zenlib.iqblog.ru/wp-content/uploads/2025/05/135f3b02448a8234f57962dffe8d8739-e1746642548492.jpg)"></div>

<div class="content">

<div class="page_title">
	<div class="block">
		<h1>Дневник настроения</h1>
	</div>
	<?php if ( is_user_logged_in() ) : ?>
	<button type="button" class="dl-stats-btn" data-stats-toggle aria-controls="ds" aria-pressed="true" aria-label="Статистика" title="Статистика"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h16"/><path d="M7 16v-5M12 16V6M17 16v-8"/></svg></button>
	<?php endif; ?>
	<a href="<?php echo esc_url( home_url( '/new-diary/' ) ); ?>" class="button plus" aria-label="Новая запись"></a>
</div>

<?php if ( is_user_logged_in() ) { ?>

<?php get_template_part( 'inc/diary_stats' ); ?>

<?php
$dl_months = array();
$dl_today  = wp_date( 'Y-m-d' );
$dl_year   = wp_date( 'Y' );
$dl_icons  = array(
	'ev' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 3L5 14h6l-1 7 8-11h-6z"/></svg>',
	'cp' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4M5 4h12l-2.5 4.5L17 13H5"/></svg>',
);

if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		$ts  = get_post_timestamp();
		$key = wp_date( 'Y-m', $ts );
		if ( ! isset( $dl_months[ $key ] ) ) {
			$dl_months[ $key ] = array(
				'title' => wp_date( wp_date( 'Y', $ts ) === $dl_year ? 'F' : 'F Y', $ts ),
				'rows'  => array(),
			);
		}
		$type = get_field( 'zapis_sobytie' );
		$row  = array(
			'url'   => get_permalink(),
			'day'   => wp_date( 'j', $ts ),
			'wd'    => mb_strtolower( wp_date( 'D', $ts ) ),
			'today' => wp_date( 'Y-m-d', $ts ) === $dl_today,
			'type'  => 'sobytie' === $type ? 'ev' : ( 'checkpoint' === $type ? 'cp' : 'day' ),
		);
		if ( 'ev' === $row['type'] ) {
			$t = wp_strip_all_tags( (string) get_field( 'chto_proizoshlo' ) );
			$row['text'] = '' !== trim( $t ) ? $t : get_the_title();
		} elseif ( 'cp' === $row['type'] ) {
			$row['text'] = 'Чекпойнт недели';
		} else {
			$mark  = get_field( 'oczenka_dnya' );
			$words = get_field( 'words' );
			$row['color'] = sanitize_hex_color( (string) get_field( 'color' ) );
			$row['mark']  = is_numeric( $mark ) ? (int) $mark : null;
			$row['text']  = is_array( $words ) ? implode( ' · ', array_slice( array_map( 'strval', $words ), 0, 3 ) ) : '';
			$row['man']   = (int) get_field( 'maniya' );
			$row['dep']   = (int) get_field( 'depressiya' );
			$row['mens']  = (bool) get_field( 'menstruacziya' );
		}
		$dl_months[ $key ]['rows'][] = $row;
	endwhile;
endif;
?>

<div class="dl-head">
	<div class="ds-list-title">Все записи</div>
	<div class="dl-filter" role="group" aria-label="Показать">
		<button type="button" data-f="all" aria-pressed="true">Все</button>
		<button type="button" data-f="ev" aria-pressed="false">События</button>
		<button type="button" data-f="cp" aria-pressed="false">Чекпойнты</button>
	</div>
</div>

<div class="dl" data-f="all">
<?php foreach ( $dl_months as $m ) : ?>
	<section class="dl-month">
		<h3 class="dl-month__t"><?php echo esc_html( mb_convert_case( $m['title'], MB_CASE_TITLE ) ); ?></h3>
		<div class="dl-list">
		<?php foreach ( $m['rows'] as $r ) : ?>
			<a href="<?php echo esc_url( $r['url'] ); ?>" class="dl-row is-<?php echo esc_attr( $r['type'] ); ?><?php echo $r['today'] ? ' is-today' : ''; ?>">
				<span class="dl-date"><b><?php echo esc_html( $r['day'] ); ?></b><small><?php echo esc_html( $r['wd'] ); ?></small></span>
				<?php if ( 'day' === $r['type'] ) : ?>
					<span class="dl-dot"<?php echo $r['color'] ? ' style="--c:' . esc_attr( $r['color'] ) . '"' : ''; ?>></span>
					<span class="dl-main"><?php echo esc_html( $r['text'] ); ?></span>
					<span class="dl-end">
						<?php if ( $r['mens'] ) : ?><i class="dl-mens" title="Цикл"></i><?php endif; ?>
						<?php if ( $r['man'] ) : ?><i class="dl-flag is-man" title="Мания">М<?php echo (int) $r['man']; ?></i><?php endif; ?>
						<?php if ( $r['dep'] ) : ?><i class="dl-flag is-dep" title="Депрессия">Д<?php echo (int) $r['dep']; ?></i><?php endif; ?>
						<?php if ( null !== $r['mark'] ) : ?><b class="dl-mark is-<?php echo $r['mark'] > 0 ? 'pos' : ( $r['mark'] < 0 ? 'neg' : 'zero' ); ?>"><?php echo $r['mark'] > 0 ? '+' . (int) $r['mark'] : ( $r['mark'] < 0 ? '−' . abs( (int) $r['mark'] ) : '0' ); ?></b><?php endif; ?>
					</span>
				<?php else : ?>
					<span class="dl-ic"><?php echo $dl_icons[ $r['type'] ]; ?></span>
					<span class="dl-main"><?php echo esc_html( $r['text'] ); ?></span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
		</div>
	</section>
<?php endforeach; ?>
</div>

<script>
(function () {
  var btn = document.querySelector('[data-stats-toggle]'), ds = document.getElementById('ds');
  if (btn && ds) {
    btn.addEventListener('click', function () {
      var show = ds.hidden;
      ds.hidden = !show;
      btn.setAttribute('aria-pressed', String(show));
      if (show) {
        ds.classList.remove('is-in');
        void ds.offsetWidth;
        ds.classList.add('is-in');
        window.dispatchEvent(new Event('resize'));
      }
    });
  }
  var list = document.querySelector('.dl'), f = document.querySelector('.dl-filter');
  if (list && f) {
    f.addEventListener('click', function (e) {
      var b = e.target.closest('[data-f]');
      if (!b) return;
      list.setAttribute('data-f', b.getAttribute('data-f'));
      f.querySelectorAll('[data-f]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
      list.classList.remove('is-in');
      void list.offsetWidth;
      list.classList.add('is-in');
    });
  }
})();
</script>

<?php } else { ?>
<div class="loginform_bg"><?php get_template_part( 'inc/login_form' ); ?></div>
<?php } ?>

</div></div>

<?php get_footer(); ?>
