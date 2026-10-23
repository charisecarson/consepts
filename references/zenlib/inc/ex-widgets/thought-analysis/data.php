<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_thought_analysis_data() {
	return array(
		'emotions' => array(
			'apathy' => 'апатия',
			'guilt' => 'вина',
			'delight' => 'восторг',
			'anger' => 'злость',
			'grief' => 'горе',
			'sadness' => 'печаль',
			'annoyance' => 'досада',
			'confusion' => 'замешательство',
			'hope' => 'надежда',
			'awkwardness' => 'неловкость',
			'nervousness' => 'нервозность',
			'resentment' => 'обида',
			'loneliness' => 'одиночество',
			'optimism' => 'оптимизм',
			'despair' => 'отчаяние',
			'panic' => 'паника',
			'joy' => 'радость',
			'irritation' => 'раздражение',
			'disappointment' => 'разочарование',
			'boredom' => 'скука',
			'embarrassment' => 'смущение',
			'regret' => 'сожаление',
			'fear' => 'страх',
			'shame' => 'стыд',
			'anxiety' => 'тревога',
			'satisfaction' => 'удовлетворение',
			'tired' => 'усталость',
		),
		'distortions' => array(
			'black_white' => array(
				'title' => 'Черно-белое мышление',
				'description' => 'Мышление категориями "всё" или "ничего"',
			),
			'catastrophizing' => array(
				'title' => 'Катастрофизация',
				'description' => 'Преувеличение последствий',
			),
			'devaluing_positive' => array(
				'title' => 'Обесценивание позитивного',
				'description' => 'Полное отрицание позитивных аспектов события',
			),
			'emotional_justification' => array(
				'title' => 'Эмоциональное обоснование',
				'description' => 'Убеждение, что нечто является правдой, тк ты это "чувствуешь"',
			),
			'labeling' => array(
				'title' => 'Навешивание ярлыков',
				'description' => 'Попытка подменить действительность упрощенным ложным представлением',
			),
			'mental_filter' => array(
				'title' => 'Мысленный фильтр',
				'description' => 'Замечание только того, что подтверждает изначальное негативное убеждение',
			),
			'mind_reading' => array(
				'title' => 'Чтение мыслей',
				'description' => 'Приписывание мыслей, эмоций, мотиваций другим людям, основываясь только на собственных догадках.',
			),
			'overgeneralization' => array(
				'title' => 'Сверхобобщение',
				'description' => 'Формулирование обобщающих негативных выводов, выходящих далеко за пределы текущей ситуации',
			),
			'personalization' => array(
				'title' => 'Персонализация',
				'description' => 'представление о себе как о причине негативного поведения других людей',
			),
			'ought-ness' => array(
				'title' => 'Должествование',
				'description' => 'Наличие идеи о том, как должны вести себя другие люди или ты сама',
			),
			'i_could' => array(
				'title' => 'Можно было бы',
				'description' => 'Попытка переиграть прошлое снова и снова',
			),
		),
	);
}
function exw_thought_analysis_validate( $raw, $legacy = false ) {
	$required = array( 'schema', 'widget', 'mode', 'started', 'ended', 'duration', 'state' );
	if ( ! is_array( $raw ) || array_diff( $required, array_keys( $raw ) ) || 1 !== $raw['schema'] || 'thought-analysis' !== $raw['widget'] || 'analysis' !== $raw['mode'] || ! is_array( $raw['state'] ) ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || ! is_int( $raw['duration'] ) || $raw['ended'] < $raw['started'] || $raw['duration'] < 0 || $raw['duration'] > $raw['ended'] - $raw['started'] + 1 || ( ! $legacy && ( $raw['ended'] > time() + 300 || $raw['started'] < 946684800 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS ) ) ) {
		return false;
	}
	$state = array();
	foreach ( array( 'autoThought', 'event', 'body', 'behavior', 'adaptive' ) as $key ) {
		$value = $raw['state'][ $key ] ?? null;
		if ( ! is_string( $value ) || ( ! $legacy && ( 1 !== preg_match( '/\A.{0,2000}\z/us', $value ) || ( 'autoThought' === $key && '' === trim( $value ) ) ) ) ) {
			return false;
		}
		$state[ $key ] = $legacy ? $value : trim( sanitize_textarea_field( $value ) );
	}
	if ( ! $legacy && '' === trim( $state['autoThought'] ) ) {
		return false;
	}
	foreach ( array( 'beliefInitial', 'beliefFinal' ) as $key ) {
		$value = $raw['state'][ $key ] ?? null;
		if ( ! is_int( $value ) || $value < 0 || $value > 10 ) {
			return false;
		}
		$state[ $key ] = $value;
	}
	foreach ( array( 'argsFor', 'argsAgainst' ) as $key ) {
		$rows = $raw['state'][ $key ] ?? null;
		if ( ! is_array( $rows ) || ( ! $legacy && count( $rows ) > 20 ) ) {
			return false;
		}
		$state[ $key ] = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['text'], $row['belief'] ) || ! is_string( $row['text'] ) || ! is_int( $row['belief'] ) || $row['belief'] < 1 || $row['belief'] > 10 || ( ! $legacy && 1 !== preg_match( '/\A.{0,1000}\z/us', $row['text'] ) ) ) {
				return false;
			}
			$text = $legacy ? $row['text'] : trim( sanitize_textarea_field( $row['text'] ) );
			if ( '' !== trim( $text ) ) {
				$state[ $key ][] = array( 'text' => $text, 'belief' => $row['belief'] );
			}
		}
	}
	$dictionary = exw_thought_analysis_data();
	foreach ( array( 'emotions', 'distortions' ) as $key ) {
		$values = $raw['state'][ $key ] ?? null;
		if ( ! is_array( $values ) || ( ! $legacy && count( $values ) > ( 'emotions' === $key ? 40 : count( $dictionary['distortions'] ) ) ) ) {
			return false;
		}
		$state[ $key ] = array();
		foreach ( $values as $value ) {
			if ( ! is_string( $value ) || ( ! $legacy && ( 1 !== preg_match( '/\A.{1,80}\z/us', $value ) || ( 'distortions' === $key && ! isset( $dictionary['distortions'][ $value ] ) ) ) ) ) {
				return false;
			}
			$text = $legacy ? $value : trim( sanitize_text_field( $value ) );
			if ( '' === $text ) {
				return false;
			}
			$state[ $key ][] = $text;
		}
		$state[ $key ] = array_values( array_unique( $state[ $key ] ) );
	}
	return array( 'schema' => 1, 'widget' => 'thought-analysis', 'mode' => 'analysis', 'started' => $raw['started'], 'ended' => $raw['ended'], 'duration' => $raw['duration'], 'state' => $state );
}

function exw_thought_analysis_url() {
	return 'ex' === get_post_type( 48 ) && 'publish' === get_post_status( 48 ) ? get_permalink( 48 ) : zl_ex_archive_url();
}
