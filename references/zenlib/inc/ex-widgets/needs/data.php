<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_needs_data() {
	return array(
		'version' => 1,
		'items'   => array(
			'water'   => array( 'name' => 'Вода', 'q' => 'Пила воду сегодня?', 'options' => array( 'Почти не пила', 'Немного', 'Пью регулярно' ), 'tip' => 'Налей воды и сделай несколько глотков.' ),
			'food'    => array( 'name' => 'Еда', 'q' => 'Когда последний раз нормально ела?', 'options' => array( 'Давно или не помню', 'Только перекусила', 'Недавно ела' ), 'tip' => 'Выбери простую еду, которую сейчас легко приготовить или достать.' ),
			'sleep'   => array( 'name' => 'Сон', 'q' => 'Удалось выспаться за последние одну-две ночи?', 'options' => array( 'Не выспалась', 'Частично', 'Да' ), 'tip' => 'Освободи немного времени для отдыха и подумай, что поможет спокойно лечь сегодня.' ),
			'rest'    => array( 'name' => 'Отдых', 'q' => 'За последние два дня были паузы без дел и обязанностей?', 'options' => array( 'Не было', 'Совсем короткие', 'Да, отдыхала' ), 'tip' => 'Дай себе короткую паузу, в которой ничего не нужно успевать.' ),
			'move'    => array( 'name' => 'Движение', 'q' => 'Сегодня или вчера удалось немного подвигаться?', 'options' => array( 'Почти нет', 'Немного', 'Да' ), 'tip' => 'Если телу комфортно, потянись или немного пройдись в удобном темпе.' ),
			'air'     => array( 'name' => 'Свет и воздух', 'q' => 'Сегодня или вчера были дневной свет и свежий воздух?', 'options' => array( 'Нет', 'Немного у окна', 'Да' ), 'tip' => 'Подойди к окну или ненадолго выйди на воздух, если это удобно.' ),
			'body'    => array( 'name' => 'Самочувствие', 'q' => 'Есть боль или дискомфорт, которые сейчас требуют внимания?', 'options' => array( 'Да, заметные', 'Небольшие', 'Нет' ), 'tip' => 'Позаботься о комфорте тела. Если боль сохраняется или усиливается, обратись за медицинской помощью.' ),
			'care'    => array( 'name' => 'Уход за собой', 'q' => 'Сегодня удалось умыться, позаботиться о гигиене и одежде?', 'options' => array( 'Пока нет', 'Частично', 'Да' ), 'tip' => 'Выбери одно простое действие: умыться, почистить зубы или переодеться.' ),
			'comfort' => array( 'name' => 'Комфорт', 'q' => 'Сейчас телу удобно, а свет и звук не перегружают?', 'options' => array( 'Не комфортно', 'Не совсем', 'Да' ), 'tip' => 'Поправь одежду или позу, убавь лишний звук и свет, если хочется.' ),
			'people'  => array( 'name' => 'Общение', 'q' => 'За последние два дня был контакт, после которого стало теплее?', 'options' => array( 'Не было', 'Немного', 'Да' ), 'tip' => 'Если хочется контакта, напиши человеку, с которым тебе спокойно.' ),
			'space'   => array( 'name' => 'Время для себя', 'q' => 'За последние два дня было время для себя и возможность сказать «нет»?', 'options' => array( 'Не было', 'Не всегда', 'Да' ), 'tip' => 'Оставь небольшой промежуток только себе. Можно сказать: «Сейчас мне нужна пауза».' ),
			'joy'     => array( 'name' => 'Приятное', 'q' => 'Сегодня или вчера было что-то приятное просто для тебя?', 'options' => array( 'Не было', 'Совсем немного', 'Да' ), 'tip' => 'Выбери приятную мелочь: чай, песню, книгу или тёплый душ.' ),
		),
	);
}

function exw_needs_validate( $raw ) {
	if ( ! is_array( $raw ) || ! isset( $raw['schema'], $raw['widget'], $raw['mode'], $raw['started'], $raw['ended'], $raw['state'], $raw['done'] ) || 1 !== $raw['schema'] || 'needs' !== $raw['widget'] || 'recent' !== $raw['mode'] || ! is_array( $raw['state'] ) || ! is_array( $raw['done'] ) ) {
		return false;
	}
	if ( ! is_int( $raw['started'] ) || ! is_int( $raw['ended'] ) || $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS ) {
		return false;
	}
	$items = exw_needs_data()['items'];
	if ( count( $raw['state'] ) !== count( $items ) || count( $raw['done'] ) > count( $items ) || array_values( $raw['done'] ) !== $raw['done'] ) {
		return false;
	}
	$state = array();
	foreach ( $items as $key => $item ) {
		if ( ! isset( $raw['state'][ $key ] ) || ! is_int( $raw['state'][ $key ] ) || ! in_array( $raw['state'][ $key ], array( 0, 1, 2 ), true ) ) {
			return false;
		}
		$state[ $key ] = $raw['state'][ $key ];
	}
	$done = array();
	foreach ( $raw['done'] as $key ) {
		if ( ! is_string( $key ) || ! isset( $state[ $key ] ) || 2 === $state[ $key ] || in_array( $key, $done, true ) ) {
			return false;
		}
		$done[] = $key;
	}
	return array( 'schema' => 1, 'widget' => 'needs', 'mode' => 'recent', 'started' => $raw['started'], 'ended' => $raw['ended'], 'state' => $state, 'done' => $done );
}
