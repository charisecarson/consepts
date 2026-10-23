<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_depression_data() {
	return array(
		'version' => 1,
		'questions' => array(
			'Снижение интереса и удовольствия от привычных дел',
			'Чувство подавленности или безнадежности',
			'Проблемы со сном (неспособность заснуть, раннее пробуждение или слишком долгий сон)',
			'Чувство усталости или недостатка энергии',
			'Плохой аппетит или переедание',
			'Плохое мнение о себе или чувство, что не смог оправдать ожиданий моей семьи',
			'Проблемы с концентрацией внимания (например, при чтении газеты или просмотре телевизионной передачи)',
			'Замедленность движений или речи, которая стала заметна другим людям, или, напротив, суетливость, когда движения и речь стали более быстрыми и беспокойными',
			'Мысли о том, что мне бы хотелось умереть или причинить себе боль',
		),
		'options' => array( 'Совсем нет', 'В течение нескольких дней', 'Более, чем половину этого времени', 'Почти каждый день' ),
		'levels' => array(
			array( 'max' => 4, 'title' => 'Минимальная выраженность симптомов', 'text' => 'Можно сохранить привычный ритм и позаботиться о том, что всё же беспокоило.' ),
			array( 'max' => 9, 'title' => 'Лёгкая выраженность симптомов', 'text' => 'На ближайшие дни можно немного снизить нагрузку и выбрать один-два способа поддержать себя.' ),
			array( 'max' => 14, 'title' => 'Умеренная выраженность симптомов', 'text' => 'Попробуй упростить день: оставить необходимое и добавить одно посильное действие.' ),
			array( 'max' => 19, 'title' => 'Умеренно тяжёлая выраженность симптомов', 'text' => 'Можно сократить план до необходимого минимума. Маленьких шагов достаточно.' ),
			array( 'max' => 27, 'title' => 'Тяжёлая выраженность симптомов', 'text' => 'Выбери одно самое доступное действие. Выполнять весь список не нужно.' ),
		),
		'impact' => array( 'Совсем не мешали', 'Немного мешали', 'Сильно мешали', 'Очень сильно мешали' ),
		'sleep' => array( 'Трудно уснуть или часто просыпаюсь', 'Сплю слишком долго', 'И то и другое', 'Пропустить' ),
		'movement' => array( 'Больше замедленности', 'Больше суетливости', 'И то и другое', 'Пропустить' ),
		'actions' => exw_support_actions(),
	);
}

function exw_support_actions() {
	return array(
		'load' => array( 'title' => 'Разгрузить день', 'tip' => 'Отложить одно необязательное дело.', 'icon' => 'calendar', 'practice' => 'thought-sort' ),
		'routine' => array( 'title' => 'Оставить привычный минимум', 'tip' => 'Умыться, поесть, позаботиться о животных.', 'icon' => 'body', 'practice' => 'needs' ),
		'food' => array( 'title' => 'Поесть что-то простое', 'tip' => 'Йогурт, банан или бутерброд — достаточно.', 'icon' => 'needs', 'practice' => 'needs' ),
		'water' => array( 'title' => 'Поставить воду рядом', 'tip' => 'Сделать несколько глотков.', 'icon' => 'needs', 'practice' => '' ),
		'sleep' => array( 'title' => 'Подготовиться ко сну', 'tip' => 'Душ, чтение или тихая музыка — что тебе привычнее.', 'icon' => 'moon', 'practice' => 'evening' ),
		'wake' => array( 'title' => 'Сохранить время подъёма', 'tip' => 'После подъёма открыть шторы и умыться.', 'icon' => 'observe', 'practice' => '' ),
		'start' => array( 'title' => 'Начать с пяти минут', 'tip' => 'Потом решить, продолжать ли.', 'icon' => 'steps', 'practice' => 'action-start' ),
		'move' => array( 'title' => 'Немного подвигаться', 'tip' => 'Пройтись по комнате или плавно потянуться.', 'icon' => 'body', 'practice' => '' ),
		'music' => array( 'title' => 'Включить любимую музыку', 'tip' => 'Можно просто слушать или немного покачаться.', 'icon' => 'senses', 'practice' => '' ),
		'walk' => array( 'title' => 'Выйти ненадолго', 'tip' => 'Цвета, звуки, воздух. Вспомни босоногую тропу.', 'icon' => 'senses', 'practice' => '' ),
		'comfort' => array( 'title' => 'Добавить уюта', 'tip' => 'Плед, мягкий свет или знакомый приятный запах.', 'icon' => 'heart', 'practice' => 'anchors' ),
		'pleasant' => array( 'title' => 'Выбрать приятную мелочь', 'tip' => 'Рисование, музыка или чай — без обязательного результата.', 'icon' => 'draw', 'practice' => 'pleasant-plan' ),
		'write' => array( 'title' => 'Выгрузить мысли', 'tip' => 'Записать как есть, без разбора.', 'icon' => 'write', 'practice' => 'thought-sort' ),
		'kind' => array( 'title' => 'Сказать себе что-то мягкое', 'tip' => '«Сейчас мне тяжело. Я делаю доступное».', 'icon' => 'heart', 'practice' => 'self-compassion' ),
		'ground' => array( 'title' => 'Заметить, что вокруг', 'tip' => 'Посмотреть на предметы и почувствовать опору.', 'icon' => 'senses', 'practice' => 'grounding' ),
	);
}

function exw_depression_validate( $raw ) {
	if ( ! is_array( $raw ) || 1 !== ( $raw['schema'] ?? null ) || 'depression' !== ( $raw['widget'] ?? null ) || 'phq9-ru-2023' !== ( $raw['instrument'] ?? null ) || ! is_int( $raw['started'] ?? null ) || ! is_int( $raw['ended'] ?? null ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || ! is_array( $raw['answers'] ?? null ) || array_keys( $raw['answers'] ) !== range( 0, 8 ) || ! is_int( $raw['impact'] ?? null ) || $raw['impact'] < 0 || $raw['impact'] > 3 ) {
		return false;
	}
	foreach ( $raw['answers'] as $value ) {
		if ( ! is_int( $value ) || $value < 0 || $value > 3 ) {
			return false;
		}
	}
	foreach ( array( 'sleep', 'movement' ) as $key ) {
		if ( ! array_key_exists( $key, $raw ) || ( null !== $raw[ $key ] && ( ! is_int( $raw[ $key ] ) || $raw[ $key ] < 0 || $raw[ $key ] > 2 ) ) ) {
			return false;
		}
	}
	if ( ( 0 === $raw['answers'][2] && null !== $raw['sleep'] ) || ( 0 === $raw['answers'][7] && null !== $raw['movement'] ) ) {
		return false;
	}
	$selected = exw_support_keys( $raw['selected'] ?? null );
	if ( false === $selected ) {
		return false;
	}
	return array( 'schema' => 1, 'widget' => 'depression', 'instrument' => 'phq9-ru-2023', 'started' => $raw['started'], 'ended' => $raw['ended'], 'answers' => $raw['answers'], 'impact' => $raw['impact'], 'sleep' => $raw['sleep'], 'movement' => $raw['movement'], 'selected' => $selected, 'score' => array_sum( $raw['answers'] ) );
}

function exw_support_keys( $raw ) {
	if ( ! is_array( $raw ) || array_values( $raw ) !== $raw || count( $raw ) > count( exw_support_actions() ) ) {
		return false;
	}
	$keys = array();
	foreach ( $raw as $key ) {
		if ( ! is_string( $key ) || ! isset( exw_support_actions()[ $key ] ) || in_array( $key, $keys, true ) ) {
			return false;
		}
		$keys[] = $key;
	}
	return $keys;
}
