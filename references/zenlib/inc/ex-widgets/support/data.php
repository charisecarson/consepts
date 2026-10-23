<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_support_data() {
	return array(
		'phrases' => array( 'Сейчас правда трудно — и это не делает тебя хуже.', 'Одна ошибка не перечёркивает всё остальное.', 'Устать — не слабость. Можно передохнуть.', 'Ты делаешь, что можешь, в этих обстоятельствах.', 'С этим можно разбираться постепенно, по шагу.', 'Заботиться о себе можно и без идеального результата.' ),
		'questions' => array(
			array( 'q' => 'О чём это чувство?', 'a' => array( array( 'О конкретном поступке — или о том, что не сделано', 1 ), array( 'Скорее о том, какой я вообще', 'shame' ) ) ),
			array( 'q' => 'Был ли тогда реальный выбор — с теми знаниями и силами, что были?', 'a' => array( array( 'Да, выбор был', 2 ), array( 'Нет, выбора почти не было', 'other' ) ) ),
			array( 'q' => 'Чья это в основном ответственность?', 'a' => array( array( 'Моя', 3 ), array( 'Общая', 3 ), array( 'Скорее чужая', 'other' ) ) ),
			array( 'q' => 'Можно ли сейчас что-то сделать: извиниться, исправить, возместить?', 'a' => array( array( 'Да', 'fix' ), array( 'Отчасти', 'fix' ), array( 'Нет, уже нельзя', 'past' ) ) ),
		),
		'results' => array(
			'fix' => array( 'angle' => 0, 'title' => 'Можно исправить', 'text' => 'Похоже, эта вина по делу: она указывает на поступок, за который ты отвечаешь, и что-то ещё можно сделать. Это хорошая новость — значит, есть выход.', 'task' => 'Какой один шаг можно сделать?', 'opts' => array( 'Извиниться', 'Исправить то, что можно', 'Спросить, чем помочь' ), 'ph' => 'Мой шаг…' ),
			'other' => array( 'angle' => 90, 'title' => 'Чужая ноша', 'text' => 'Похоже, ты несёшь то, что не полностью зависело от тебя. Брать на себя чужую ответственность — частая ловушка у заботливых людей.', 'task' => 'Допиши фразу — так ноша возвращается на своё место:', 'ph' => 'Это не только моя ответственность, потому что…' ),
			'shame' => array( 'angle' => 180, 'title' => 'Стыд за себя', 'text' => 'Похоже, дело не в конкретном поступке, а в ощущении «со мной что-то не так». Это уже не вина, а стыд. Исправить его поступком нельзя — ему нужна поддержка, а не наказание.' ),
			'past' => array( 'angle' => 270, 'title' => 'Уже не изменить', 'text' => 'Похоже, ответственность правда была, но исправить уже ничего нельзя. Так бывает. Вина может стать опытом, а не бесконечным наказанием.', 'task' => 'Что ты возьмёшь с собой на будущее?', 'ph' => 'В следующий раз я…' ),
		),
	);
}

function exw_support_practice_keys( $value, $keys ) {
	return is_array( $value ) && count( $value ) === count( $keys ) && ! array_diff( $keys, array_keys( $value ) );
}

function exw_support_route( $answers ) {
	if ( ! is_array( $answers ) || array_values( $answers ) !== $answers || ! $answers || count( $answers ) > 4 ) {
		return false;
	}
	$questions = exw_support_data()['questions'];
	$next = 0;
	foreach ( $answers as $answer ) {
		if ( ! is_int( $next ) || ! is_int( $answer ) || ! isset( $questions[ $next ]['a'][ $answer ] ) ) {
			return false;
		}
		$next = $questions[ $next ]['a'][ $answer ][1];
	}
	return is_string( $next ) ? $next : false;
}

function exw_support_validate( $raw, $widget ) {
	if ( ! exw_support_practice_keys( $raw, array( 'schema', 'widget', 'started', 'ended', 'duration', 'state' ) ) || 1 !== $raw['schema'] || $widget !== $raw['widget'] || ! in_array( $widget, array( 'self-compassion', 'guilt-compass' ), true ) ) {
		return false;
	}
	foreach ( array( 'started', 'ended', 'duration' ) as $key ) {
		if ( ! is_int( $raw[ $key ] ) ) {
			return false;
		}
	}
	if ( $raw['started'] < 946684800 || $raw['ended'] < $raw['started'] || $raw['ended'] > time() + 300 || $raw['ended'] - $raw['started'] > DAY_IN_SECONDS || $raw['duration'] < 0 || $raw['duration'] > $raw['ended'] - $raw['started'] ) {
		return false;
	}
	$state = $raw['state'];
	if ( 'self-compassion' === $widget ) {
		if ( ! exw_support_practice_keys( $state, array( 'critic', 'before', 'friend', 'after', 'savePhrase' ) ) || ! is_int( $state['before'] ) || $state['before'] < 0 || $state['before'] > 10 || ( null !== $state['after'] && ( ! is_int( $state['after'] ) || $state['after'] < 0 || $state['after'] > 10 ) ) || ! is_bool( $state['savePhrase'] ) ) {
			return false;
		}
		foreach ( array( 'critic', 'friend' ) as $key ) {
			if ( ! is_string( $state[ $key ] ) || '' === trim( $state[ $key ] ) || mb_strlen( $state[ $key ] ) > 2000 ) {
				return false;
			}
		}
	} else {
		if ( ! exw_support_practice_keys( $state, array( 'situation', 'answers', 'result', 'step' ) ) || ! is_string( $state['situation'] ) || mb_strlen( $state['situation'] ) > 2000 || ! is_string( $state['step'] ) || mb_strlen( $state['step'] ) > 2000 || ! is_string( $state['result'] ) || exw_support_route( $state['answers'] ) !== $state['result'] || ( 'shame' === $state['result'] && '' !== $state['step'] ) ) {
			return false;
		}
	}
	return $raw;
}

add_action( 'wp_ajax_exw_support_phrases', function () {
	$practice = exw_history_authorize();
	if ( 'self-compassion' !== get_post_meta( $practice, 'ex_widget', true ) ) {
		wp_send_json_error( array( 'code' => 'practice' ), 400 );
	}
	$posts = get_posts( array( 'post_type' => 'ex_session', 'post_status' => 'private', 'post_parent' => $practice, 'author' => get_current_user_id(), 'posts_per_page' => 20, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'meta_key' => '_exw_support_phrase', 'meta_value' => '1' ) );
	$phrases = array();
	$seen = array();
	foreach ( $posts as $post ) {
		$data = exw_support_validate( json_decode( $post->post_content, true ), 'self-compassion' );
		if ( $data && $data['state']['savePhrase'] && 'self-compassion' === get_post_meta( $post->ID, '_exw_widget', true ) && ! in_array( $data['state']['friend'], $seen, true ) ) {
			$seen[] = $data['state']['friend'];
			$phrases[] = array( 'id' => $post->ID, 'text' => $data['state']['friend'] );
		}
	}
	wp_send_json_success( array( 'phrases' => $phrases ) );
} );

add_action( 'wp_ajax_exw_support_phrase_remove', function () {
	$practice = exw_history_authorize();
	$id = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$post = get_post( $id );
	$data = $post ? exw_support_validate( json_decode( $post->post_content, true ), 'self-compassion' ) : false;
	if ( 'self-compassion' !== get_post_meta( $practice, 'ex_widget', true ) || ! $post || 'ex_session' !== $post->post_type || 'private' !== $post->post_status || get_current_user_id() !== (int) $post->post_author || $practice !== (int) $post->post_parent || 'self-compassion' !== get_post_meta( $id, '_exw_widget', true ) || ! $data || ! $data['state']['savePhrase'] ) {
		wp_send_json_error( array( 'code' => 'session' ), 404 );
	}
	$posts = get_posts( array( 'post_type' => 'ex_session', 'post_status' => 'private', 'post_parent' => $practice, 'author' => get_current_user_id(), 'posts_per_page' => -1, 'meta_key' => '_exw_support_phrase', 'meta_value' => '1' ) );
	foreach ( $posts as $row ) {
		$record = exw_support_validate( json_decode( $row->post_content, true ), 'self-compassion' );
		if ( $record && $record['state']['friend'] === $data['state']['friend'] && 'self-compassion' === get_post_meta( $row->ID, '_exw_widget', true ) ) {
			update_post_meta( $row->ID, '_exw_support_phrase', '0' );
			if ( '0' !== (string) get_post_meta( $row->ID, '_exw_support_phrase', true ) ) {
				wp_send_json_error( array( 'code' => 'save' ), 500 );
			}
		}
	}
	wp_send_json_success( array( 'id' => $id ) );
} );
