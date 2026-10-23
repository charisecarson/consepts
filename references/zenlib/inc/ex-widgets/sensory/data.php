<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_sensory_validate( $raw, $widget ) {
	$fields = array( 'schema', 'widget', 'mode', 'started', 'ended', 'duration', 'relief' );
	if ( ! is_array( $raw ) || array_diff( $fields, array_keys( $raw ) ) || 1 !== $raw['schema'] || $widget !== $raw['widget'] ) {
		return false;
	}
	$allowed = array( 'grounding' => array( 'senses', 'return' ), 'cocoon' => array( 'white', 'pink', 'brown', 'rain' ), 'anchors' => array( 'sequence' ) );
	if ( ! isset( $allowed[ $widget ] ) ) {
		return false;
	}
	$modes = $allowed[ $widget ];
	if ( ! in_array( $raw['mode'], $modes, true ) || ! in_array( $raw['relief'], array( 'yes', 'some', 'no', 'skip' ), true ) ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || ! is_int( $raw['duration'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > 7200 || $raw['duration'] > $raw['ended'] - $raw['started'] + 1 ) {
		return false;
	}
	return array_intersect_key( $raw, array_flip( $fields ) );
}

function exw_sensory_result() {
	?>
	<section data-sensory-result hidden>
		<h3 class="exw-title" tabindex="-1" data-sensory-title>Практика завершена</h3>
		<p class="exw-lead" data-sensory-detail></p><p>Стало легче?</p>
		<div class="exw-actions" role="group" aria-label="Стало легче?">
			<?php foreach ( array( 'yes' => 'Да', 'some' => 'Немного', 'no' => 'Нет', 'skip' => 'Пропустить' ) as $key => $label ) : ?>
				<button type="button" class="exw-btn exw-btn--ghost" data-relief="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>
		<p data-sensory-status role="status"></p>
		<div class="exw-actions"><button type="button" class="exw-btn" data-sensory-save disabled>Сохранить результат</button><button type="button" class="exw-btn exw-btn--link" data-sensory-again>Ещё раз</button></div>
	</section>
	<section class="exw-sensory-past" data-sensory-past hidden>
		<h3 class="exw-title">Прошлое прохождение</h3><p data-sensory-past-detail></p>
		<button type="button" class="exw-btn exw-btn--link" data-sensory-past-close>Закрыть результат</button>
	</section>
	<?php
}

