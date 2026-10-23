<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zl_ex_shelves() {
	return array(
		'all' => array( 'Все', 'Вся библиотека упражнений и тестов', 'library' ),
		'favorite' => array( 'Избранное', 'Практики, которые помогают тебе лучше всего', 'heart' ),
		'tests' => array( 'Тесты', 'Понять своё состояние и потребности', 'checkup' ),
		'breath' => array( 'Дыхание', 'Настроить ритм дыхания и сделать паузу', 'breath' ),
		'sleep' => array( 'Перед сном', 'Завершить день и настроиться на отдых', 'moon' ),
		'body' => array( 'Тело и движение', 'Почувствовать тело, расслабиться или размяться', 'body' ),
		'senses' => array( 'Органы чувств', 'Вернуться в настоящий момент через ощущения', 'senses' ),
		'observe' => array( 'Наблюдать за собой', 'Заметить чувства, потребности и изменения состояния', 'observe' ),
		'thoughts' => array( 'Разобраться с мыслями', 'Распутать мысли и посмотреть на них со стороны', 'thoughts' ),
		'emotions' => array( 'Сильные эмоции', 'Дать чувствам место и выдержать импульс', 'emotions' ),
		'support' => array( 'Поддержка себя', 'Найти опору и отнестись к себе бережнее', 'heart' ),
		'steps' => array( 'Маленькие шаги', 'Выбрать посильное действие и начать', 'steps' ),
		'write' => array( 'Письмо и рисование', 'Выразить переживания словами, линиями и цветом', 'write' ),
	);
}

function zl_ex_shelf_choices() {
	$choices = array();
	foreach ( zl_ex_shelves() as $key => $shelf ) {
		if ( ! in_array( $key, array( 'all', 'favorite', 'tests' ), true ) ) {
			$choices[ $key ] = $shelf[0];
		}
	}
	return $choices;
}

function zl_ex_default_shelves( $id ) {
	$widgets = array(
		'body-map' => array( 'body', 'observe' ),
		'checkup' => array( 'observe' ),
		'depression' => array( 'observe', 'support' ),
		'needs' => array( 'observe', 'support' ),
		'emotion-wheel' => array( 'observe', 'emotions' ),
		'grounding' => array( 'senses', 'emotions' ),
		'cocoon' => array( 'senses', 'body' ),
		'anchors' => array( 'senses', 'body' ),
		'idea-bank' => array( 'thoughts', 'write' ),
		'purchase' => array( 'emotions', 'thoughts', 'write' ),
		'dissociation' => array( 'body', 'senses' ),
		'pmr' => array( 'body', 'sleep' ),
		'heavy' => array( 'body', 'sleep' ),
		'shuffle' => array( 'thoughts', 'sleep' ),
		'evening' => array( 'write', 'sleep' ),
		'shake' => array( 'body' ),
		'energy-release' => array( 'body', 'emotions' ),
		'glitter-jar' => array( 'senses', 'emotions' ),
		'leaves' => array( 'thoughts', 'observe' ),
		'distortions' => array( 'thoughts', 'observe' ),
		'thought-analysis' => array( 'thoughts', 'write', 'emotions' ),
		'three-scenarios' => array( 'thoughts', 'write' ),
		'thought-sort' => array( 'thoughts', 'write', 'steps' ),
		'task-sort' => array( 'steps', 'write' ),
		'bedtime-unload' => array( 'thoughts', 'write', 'support' ),
		'guilt-compass' => array( 'emotions', 'support', 'thoughts' ),
		'self-compassion' => array( 'support', 'emotions' ),
		'three-moments' => array( 'support', 'observe', 'write' ),
		'values-compass' => array( 'observe', 'steps' ),
		'circle-of-influence' => array( 'thoughts', 'steps' ),
		'impulse-pause' => array( 'emotions', 'observe' ),
		'quit-smoking' => array( 'emotions', 'body' ),
		'focus-plant' => array( 'steps' ),
		'action-start' => array( 'steps' ),
		'pleasant-plan' => array( 'steps', 'support' ),
		'tiny-step' => array( 'steps', 'support' ),
	);
	$widget = get_post_meta( $id, 'ex_widget', true );
	if ( 'breath' === $widget ) {
		return array( 'breath' );
	}
	if ( is_string( $widget ) && isset( $widgets[ $widget ] ) ) {
		return $widgets[ $widget ];
	}
	$groups = array(
		'breath' => array( 32, 287, 693, 696, 702, 1036, 1690, 1909 ),
		'body' => array( 25, 34, 214, 455, 566, 1038, 1040, 1043, 1360, 1820 ),
		'senses' => array( 36, 44, 209, 211, 289, 1119 ),
		'observe' => array( 28, 214, 543, 585, 1408, 1974, 1976 ),
		'thoughts' => array( 23, 48, 543, 688, 1109, 1697, 1699, 1705, 1822 ),
		'emotions' => array( 18, 44, 477, 523, 1150, 1256, 1690 ),
		'support' => array( 28, 503, 1121, 1408, 1922, 645 ),
		'steps' => array( 56, 394, 399, 494, 495, 496, 501, 503, 1121, 1150, 1647, 1922 ),
		'write' => array( 23, 48, 523, 585, 643, 688 ),
	);
	$shelves = array();
	foreach ( $groups as $key => $ids ) {
		if ( in_array( (int) $id, $ids, true ) ) {
			$shelves[] = $key;
		}
	}
	if ( $shelves ) {
		return $shelves;
	}
	$types = (array) get_post_meta( $id, 'teh_type', true );
	$types_map = array( 'breath' => 'breath', 'yoga' => 'body', 'body' => 'body', 'fizra' => 'body', 'sensor' => 'senses', 'aromo' => 'senses', 'music' => 'senses', 'art' => 'write', 'kpt' => 'thoughts', 'ast' => 'thoughts', 'dpt' => 'emotions', 'sos' => 'emotions', 'control' => 'observe', 'awareness' => 'observe', 'food' => 'support' );
	foreach ( $types as $type ) {
		if ( is_string( $type ) && isset( $types_map[ $type ] ) ) {
			$shelves[] = $types_map[ $type ];
		}
	}
	return array_values( array_unique( $shelves ? $shelves : array( 'observe' ) ) );
}

function zl_ex_post_shelves( $id ) {
	if ( metadata_exists( 'post', $id, 'ex_shelves' ) ) {
		$value = get_post_meta( $id, 'ex_shelves', true );
		return array_values( array_intersect( array_filter( (array) $value, 'is_string' ), array_keys( zl_ex_shelf_choices() ) ) );
	}
	return zl_ex_default_shelves( $id );
}

function zl_ex_catalog_fields() {
	return array(
		'key' => 'group_zl_ex_catalog',
		'title' => 'Карточка в библиотеке',
		'fields' => array(
			array( 'key' => 'field_zl_ex_shelves', 'name' => 'ex_shelves', 'label' => 'Полки', 'type' => 'checkbox', 'choices' => zl_ex_shelf_choices(), 'return_format' => 'value', 'layout' => 'vertical', 'default_value' => array(), 'instructions' => 'Можно выбрать несколько полок. Избранное и тесты определяются существующими полями. Начальное распределение можно изменить или снять все полки.' ),
			array( 'key' => 'field_zl_ex_illustration', 'name' => 'ex_illustration', 'label' => 'Иллюстрация карточки', 'type' => 'select', 'choices' => array_merge( array( '' => 'Автоматически' ), zl_ex_illustration_choices() ), 'return_format' => 'value', 'allow_null' => 0, 'default_value' => '' ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'ex' ) ) ),
		'active' => true,
	);
}

add_action( 'acf/init', function () {
	if ( function_exists( 'acf_add_local_field_group' ) ) {
		acf_add_local_field_group( zl_ex_catalog_fields() );
	}
} );

add_filter( 'acf/load_value/name=ex_shelves', function ( $value, $post_id ) {
	$id = is_numeric( $post_id ) ? absint( $post_id ) : 0;
	return $id && ! metadata_exists( 'post', $id, 'ex_shelves' ) ? zl_ex_default_shelves( $id ) : $value;
}, 10, 2 );

add_filter( 'acf/update_value/name=ex_shelves', function ( $value ) {
	return array_values( array_unique( array_intersect( array_filter( (array) $value, 'is_string' ), array_keys( zl_ex_shelf_choices() ) ) ) );
} );

function zl_ex_archive_card( $id ) {
	$goals = zl_ex_goals( $id );
	$labels = zl_ex_goal_choices();
	$goal = $goals ? $labels[ reset( $goals ) ] : '';
	$fav = '1' === (string) get_post_meta( $id, 'favorite', true );
	?>
	<a class="item ex zl-cardx zl-ex-card" href="<?php echo esc_url( get_permalink( $id ) ); ?>">
		<span class="zl-ex-card__art"><?php echo zl_ex_illustration( zl_ex_post_illustration( $id ), 76 ); ?><?php if ( $fav ) : ?><span class="zl-ex-card__favorite" aria-label="В избранном" title="В избранном">♡</span><?php endif; ?></span>
		<div class="content"><h3><?php echo esc_html( get_the_title( $id ) ); ?></h3><div class="text"><?php echo esc_html( wp_strip_all_tags( zl_card_text( $id ) ) ); ?></div></div>
		<span class="zl-ex-card__meta"><span><?php echo 'test' === zl_ex_kind( $id ) ? 'Тест' : 'Практика'; ?></span><?php if ( $goal ) : ?><span><?php echo esc_html( $goal ); ?></span><?php endif; ?></span>
	</a>
	<?php
}






