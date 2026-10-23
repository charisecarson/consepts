<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_impulse_pause_questions() {
	return array(
		'emotion' => array( 'title' => 'Что чувствуешь?', 'own' => 'Своё чувство', 'choices' => array( 'Злость', 'Раздражение', 'Тревогу', 'Страх', 'Обиду', 'Грусть', 'Стыд', 'Вину', 'Растерянность', 'Усталость', 'Не понимаю' ) ),
		'body' => array( 'title' => 'Где это ощущается в теле?', 'own' => 'Другое место', 'choices' => array( 'В голове', 'В горле', 'В груди', 'В животе', 'В плечах', 'В руках', 'В ногах', 'Во всём теле', 'Не замечаю' ) ),
		'impulse' => array( 'title' => 'Что хочется сделать?', 'own' => 'Своё действие', 'choices' => array( 'Что-то купить', 'Кому-то написать', 'Ответить резко', 'Накричать', 'Уйти', 'Всё бросить', 'Начать новое дело', 'Спрятаться', 'Закурить или выпить', 'Другое' ) ),
	);
}

function exw_impulse_pause_validate( $raw ) {
	$fields = array( 'schema', 'widget', 'mode', 'started', 'ended', 'duration', 'minutes', 'reason', 'answers', 'marks', 'decision' );
	if ( ! is_array( $raw ) || array_diff( $fields, array_keys( $raw ) ) || 1 !== $raw['schema'] || 'impulse-pause' !== $raw['widget'] || 'sequence' !== $raw['mode'] || ! in_array( $raw['minutes'], array( 5, 10, 15 ), true ) || ! in_array( $raw['reason'], array( 'timer', 'early' ), true ) || ! is_array( $raw['answers'] ) || ! is_array( $raw['marks'] ) || ! is_string( $raw['decision'] ) ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || ! is_int( $raw['duration'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > $raw['minutes'] * 60 || $raw['duration'] > $raw['ended'] - $raw['started'] + 1 || ( 'timer' === $raw['reason'] && $raw['duration'] !== $raw['minutes'] * 60 ) || 1 !== preg_match( '/\A.{0,500}\z/us', $raw['decision'] ) ) {
		return false;
	}
	$answers = array();
	foreach ( array_keys( exw_impulse_pause_questions() ) as $key ) {
		if ( ! isset( $raw['answers'][ $key ] ) || ! is_string( $raw['answers'][ $key ] ) || 1 !== preg_match( '/\A.{0,160}\z/us', $raw['answers'][ $key ] ) ) {
			return false;
		}
		$answers[ $key ] = trim( sanitize_text_field( $raw['answers'][ $key ] ) );
	}
	if ( count( $raw['marks'] ) < 2 || count( $raw['marks'] ) > 9 || array_keys( $raw['marks'] ) !== range( 0, count( $raw['marks'] ) - 1 ) ) {
		return false;
	}
	$marks = array();
	$last = 0;
	foreach ( $raw['marks'] as $mark ) {
		if ( ! is_array( $mark ) || ! isset( $mark['at'], $mark['value'] ) || ! is_int( $mark['at'] ) || ! is_int( $mark['value'] ) || $mark['at'] < $last || $mark['at'] > $raw['duration'] || $mark['value'] < 0 || $mark['value'] > 10 ) {
			return false;
		}
		$marks[] = array( 'at' => $mark['at'], 'value' => $mark['value'] );
		$last = $mark['at'];
	}
	if ( 0 !== $marks[0]['at'] || $last !== $raw['duration'] ) {
		return false;
	}
	return array(
		'schema' => 1,
		'widget' => 'impulse-pause',
		'mode' => 'sequence',
		'started' => $raw['started'],
		'ended' => $raw['ended'],
		'duration' => $raw['duration'],
		'minutes' => $raw['minutes'],
		'reason' => $raw['reason'],
		'answers' => $answers,
		'marks' => $marks,
		'decision' => trim( sanitize_textarea_field( $raw['decision'] ) ),
	);
}

function exw_impulse_pause_scale( $name ) {
	?>
	<div class="ip-scale" role="group" aria-label="Сила импульса от 0 до 10">
		<?php for ( $i = 0; $i <= 10; $i++ ) : ?>
			<button type="button" data-ip-scale="<?php echo esc_attr( $name ); ?>" data-ip-value="<?php echo (int) $i; ?>" aria-pressed="false"><?php echo (int) $i; ?></button>
		<?php endfor; ?>
	</div>
	<p class="ip-scale-ends"><span>0 — не тянет</span><span>10 — очень сильно</span></p>
	<?php
}
