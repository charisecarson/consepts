<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zl_ex_goal_choices() {
	return array(
		'calm' => 'Снизить тревогу и напряжение',
		'emotions' => 'Справиться с сильными эмоциями',
		'ground' => 'Вернуться в настоящий момент',
		'body' => 'Почувствовать и расслабить тело',
		'understand' => 'Понять своё состояние и потребности',
		'thoughts' => 'Разобраться в мыслях',
		'impulse' => 'Сдержать импульс',
		'start' => 'Начать действовать',
		'focus' => 'Сосредоточиться',
		'support' => 'Поддержать себя',
		'sleep' => 'Подготовиться ко сну',
		'pleasant' => 'Заметить приятное',
	);
}

function zl_ex_page_fields() {
	return array(
		'key' => 'group_zl_ex_page',
		'title' => 'Страница упражнения',
		'fields' => array(
			array(
				'key' => 'field_zl_ex_goals',
				'name' => 'ex_goals',
				'label' => 'Цели практики',
				'type' => 'checkbox',
				'instructions' => 'Выбери основные цели, обычно 1–3. По ним подбираются похожие практики. Начальные значения предложены по виджету и прежним меткам; их можно изменить или снять все.',
				'choices' => zl_ex_goal_choices(),
				'return_format' => 'value',
				'layout' => 'vertical',
				'default_value' => array(),
			),
			array(
				'key' => 'field_zl_ex_about',
				'name' => 'ex_about',
				'label' => 'О практике',
				'type' => 'wysiwyg',
				'toolbar' => 'basic',
				'media_upload' => 0,
				'instructions' => 'Дополнительные пояснения под упражнением. Если поле пустое, у виджета используется основной текст записи; у текстовой или дыхательной практики — её цели.',
			),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'ex' ) ) ),
		'active' => true,
	);
}

add_action( 'acf/init', function () {
	if ( function_exists( 'acf_add_local_field_group' ) ) {
		acf_add_local_field_group( zl_ex_page_fields() );
	}
} );

add_filter( 'acf/load_field_group', function ( $group ) {
	if ( 'group_681a5d667af48' === $group['key'] ) {
		$group['location'] = array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) );
	}
	return $group;
} );

function zl_ex_default_goals( $post_id ) {
	$widgets = array(
		'breath' => array( 'calm', 'body', 'focus' ),
		'body-map' => array( 'body', 'understand', 'ground' ),
		'emotion-wheel' => array( 'understand', 'emotions' ),
		'leaves' => array( 'thoughts', 'calm', 'ground' ),
		'distortions' => array( 'thoughts', 'understand' ),
		'glitter-jar' => array( 'calm', 'emotions', 'ground' ),
		'grounding' => array( 'ground', 'calm', 'emotions' ),
		'cocoon' => array( 'calm', 'body', 'sleep' ),
		'anchors' => array( 'ground', 'calm', 'body' ),
		'focus-plant' => array( 'focus', 'start' ),
		'checkup' => array( 'understand' ),
		'depression' => array( 'understand', 'support' ),
		'needs' => array( 'understand', 'support' ),
		'bedtime-unload' => array( 'sleep', 'thoughts', 'calm' ),
		'shake' => array( 'body', 'ground', 'start' ),
		'energy-release' => array( 'body', 'emotions', 'calm' ),
		'dissociation' => array( 'ground', 'body' ),
		'guilt-compass' => array( 'emotions', 'thoughts', 'support' ),
		'self-compassion' => array( 'support', 'emotions' ),
		'action-start' => array( 'start', 'focus', 'support' ),
		'pleasant-plan' => array( 'start', 'support' ),
		'tiny-step' => array( 'start', 'support' ),
		'impulse-pause' => array( 'impulse', 'emotions', 'calm' ),
		'idea-bank' => array( 'impulse', 'thoughts' ),
		'purchase' => array( 'impulse', 'thoughts' ),
		'thought-analysis' => array( 'thoughts', 'emotions' ),
		'three-scenarios' => array( 'thoughts', 'calm' ),
		'three-moments' => array( 'pleasant', 'support' ),
		'quit-smoking' => array( 'impulse', 'calm' ),
		'values-compass' => array( 'understand', 'start' ),
		'circle-of-influence' => array( 'thoughts', 'calm', 'start' ),
		'pmr' => array( 'body', 'calm', 'sleep' ),
		'heavy' => array( 'body', 'calm', 'sleep' ),
		'shuffle' => array( 'sleep', 'thoughts', 'calm' ),
		'evening' => array( 'sleep', 'thoughts', 'calm' ),
		'thought-sort' => array( 'thoughts', 'focus' ),
		'task-sort' => array( 'start', 'focus', 'thoughts' ),
	);
	$widget = get_post_meta( $post_id, 'ex_widget', true );
	if ( is_string( $widget ) && isset( $widgets[ $widget ] ) ) {
		return $widgets[ $widget ];
	}
	$goals = array();
	$states = (array) get_post_meta( $post_id, 'state', true );
	if ( in_array( 'insomnia', $states, true ) ) {
		$goals[] = 'sleep';
	}
	$actions = array(
		'calmness' => 'calm', 'relax' => 'body', 'mindfulness' => 'ground',
		'stop' => 'impulse', 'attention' => 'focus', 'kpd' => 'start',
		'organization' => 'thoughts', 'confidence' => 'support',
		'happy' => 'pleasant', 'balance' => 'understand', 'fresh' => 'start',
	);
	foreach ( (array) get_post_meta( $post_id, 'tech_act', true ) as $action ) {
		if ( is_string( $action ) && isset( $actions[ $action ] ) ) {
			$goals[] = $actions[ $action ];
		}
	}
	if ( ! $goals ) {
		$types = array(
			'breath' => 'calm', 'yoga' => 'body', 'body' => 'body', 'sensor' => 'ground',
			'awareness' => 'ground', 'kpt' => 'thoughts', 'ast' => 'thoughts',
			'dpt' => 'emotions', 'control' => 'understand', 'fizra' => 'body',
			'art' => 'emotions', 'music' => 'pleasant', 'aromo' => 'calm', 'food' => 'support',
		);
		foreach ( (array) get_post_meta( $post_id, 'teh_type', true ) as $type ) {
			if ( is_string( $type ) && isset( $types[ $type ] ) ) {
				$goals[] = $types[ $type ];
			}
		}
	}
	return array_slice( array_values( array_unique( $goals ) ), 0, 3 );
}

function zl_ex_goals( $post_id ) {
	if ( 'ex' !== get_post_type( $post_id ) ) {
		return array();
	}
	$value = metadata_exists( 'post', $post_id, 'ex_goals' )
		? get_post_meta( $post_id, 'ex_goals', true ) : zl_ex_default_goals( $post_id );
	$goals = array_filter( (array) $value, 'is_string' );
	return array_values( array_unique( array_intersect( $goals, array_keys( zl_ex_goal_choices() ) ) ) );
}

add_filter( 'acf/load_value/name=ex_goals', function ( $value, $post_id ) {
	if ( is_numeric( $post_id ) && 'ex' === get_post_type( (int) $post_id ) ) {
		return zl_ex_goals( (int) $post_id );
	}
	return $value;
}, 10, 2 );

add_filter( 'acf/update_value/name=ex_goals', function ( $value ) {
	return array_values( array_unique( array_intersect( array_filter( (array) $value, 'is_string' ), array_keys( zl_ex_goal_choices() ) ) ) );
} );

function zl_ex_related_ids( $post_id ) {
	$goals = zl_ex_goals( $post_id );
	if ( ! $goals ) {
		return array();
	}
	$ids = get_posts( array(
		'post_type' => 'ex', 'post_status' => 'publish', 'has_password' => false,
		'posts_per_page' => -1, 'fields' => 'ids', 'post__not_in' => array( $post_id ),
		'orderby' => 'title ID', 'order' => 'ASC',
	) );
	update_meta_cache( 'post', $ids );
	$ranked = array();
	foreach ( $ids as $order => $id ) {
		$matches = count( array_intersect( $goals, zl_ex_goals( $id ) ) );
		if ( $matches ) {
			$ranked[] = array( 'id' => $id, 'score' => $matches, 'order' => $order );
		}
	}
	usort( $ranked, function ( $a, $b ) {
		return ( $b['score'] <=> $a['score'] ) ?: ( $a['order'] <=> $b['order'] );
	} );
	return array_slice( array_column( $ranked, 'id' ), 0, 4 );
}

function zl_ex_head( $post_id ) {
	?>
	<header class="zl-ex-head">
		<a class="zl-ex-back" href="<?php echo esc_url( zl_ex_archive_url() ); ?>"><span aria-hidden="true">←</span> Все практики</a>
		<div class="zl-ex-heading">
			<?php echo zl_type_glyph( $post_id, 56 ); ?>
			<h1><?php echo esc_html( get_the_title( $post_id ) ); ?></h1>
			<div class="zl-ex-heading__actions">
				<button type="button" class="zl-ex-favorite" data-ex-favorite="<?php echo esc_attr( $post_id ); ?>" aria-label="Добавить в избранное" aria-pressed="false" hidden disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/></svg></button>
			<?php if ( current_user_can( 'edit_post', $post_id ) ) : ?>
				<a class="zl-single__edit" href="<?php echo esc_url( get_edit_post_link( $post_id ) ); ?>" aria-label="Редактировать упражнение"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M14 6l4 4"/></svg></a>
			<?php endif; ?>
			</div>
		</div>
		<p class="zl-ex-favorite__status" data-ex-favorite-status role="status"></p>
	</header>
	<?php
}

function zl_ex_about( $post_id, $widget ) {
	$about = function_exists( 'get_field' ) ? get_field( 'ex_about', $post_id ) : '';
	if ( is_string( $about ) && trim( $about ) ) {
		echo wp_kses_post( $about );
	} elseif ( $widget && trim( get_the_content( null, false, $post_id ) ) ) {
		the_content();
	} else {
		$choices = zl_ex_goal_choices();
		$goals = zl_ex_goals( $post_id );
		if ( $goals ) {
			echo '<p>Эта практика может помочь:</p><ul>';
			foreach ( $goals as $goal ) {
				echo '<li>' . esc_html( $choices[ $goal ] ) . '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p>Дополнительное описание пока не добавлено.</p>';
		}
	}
}

function zl_ex_history_panel( $widget ) {
	$available = in_array( $widget, array( 'quit-smoking', 'glitter-jar', 'emotion-wheel', 'self-compassion', 'guilt-compass', 'depression', 'body-map', 'needs', 'breath', 'grounding', 'cocoon', 'anchors', 'idea-bank', 'impulse-pause', 'purchase', 'thought-analysis', 'three-scenarios', 'thought-sort', 'leaves', 'action-start', 'pleasant-plan', 'shake', 'pmr', 'heavy', 'shuffle', 'evening' ), true );
	if ( ! $available ) {
		return;
	}
	?>
	<details class="zl-ex-panel exw-history" data-history>
		<summary><?php echo 'idea-bank' === $widget ? 'Идеи в банке' : ( 'purchase' === $widget ? 'История покупок' : 'История прохождений' ); ?><span class="zl-ex-chevron" aria-hidden="true"></span></summary>
		<div class="zl-ex-panel__body">
			<?php if ( 'breath' === $widget ) : ?><p class="zbr-summary" data-br-summary></p><?php endif; ?>
			<label class="exw-history__selection" data-history-selection hidden>
				<input type="checkbox" data-history-selected>
				<span>Показывать в сводке</span>
			</label>
			<p class="exw-history__status" data-history-status role="status">Загрузка истории…</p>
			<ul class="exw-history__list" data-history-list></ul>
			<div class="exw-actions">
				<button type="button" class="exw-btn exw-btn--ghost" data-history-more hidden>Показать ещё</button>
				<button type="button" class="exw-btn exw-btn--link" data-history-refresh>Обновить историю</button>
			</div>
			<noscript><p>Для просмотра истории нужен JavaScript.</p></noscript>
		</div>
	</details>
	<?php
}

function zl_ex_panels( $widget = '' ) {
	$post_id = get_the_ID();
	$related = zl_ex_related_ids( $post_id );
	?>
	<div class="zl-ex-panels">
		<?php if ( ! in_array( $widget, array( 'depression', 'thought-analysis', 'three-scenarios', 'shake' ), true ) ) : ?>
		<details class="zl-ex-panel">
			<summary>О практике<span class="zl-ex-chevron" aria-hidden="true"></span></summary>
			<div class="zl-ex-panel__body zl-single__text"><?php zl_ex_about( $post_id, $widget ); ?></div>
		</details>
		<?php endif; ?>
		<?php zl_ex_history_panel( $widget ); ?>
		<?php if ( $related ) : ?>
			<details class="zl-ex-panel">
				<summary>Похожие практики<span class="zl-ex-chevron" aria-hidden="true"></span></summary>
				<div class="zl-ex-panel__body">
					<div class="post_list zl-ex-related"><div>
						<?php foreach ( $related as $id ) { zl_card( $id ); } ?>
					</div></div>
				</div>
			</details>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'ex' ) ) {
		return;
	}
	$deps = array( 'zl-design' );
	$widget = function_exists( 'exw_current' ) ? exw_current() : '';
	if ( $widget ) {
		$deps[] = 'exw-common';
		if ( file_exists( get_theme_file_path( 'inc/ex-widgets/' . $widget . '/exw-' . $widget . '.css' ) ) ) {
			$deps[] = 'exw-' . $widget;
		}
		if ( in_array( $widget, array( 'quit-smoking', 'glitter-jar', 'emotion-wheel', 'self-compassion', 'guilt-compass', 'depression', 'body-map', 'needs', 'breath', 'grounding', 'cocoon', 'anchors', 'idea-bank', 'impulse-pause', 'purchase', 'thought-analysis', 'three-scenarios', 'thought-sort', 'leaves', 'action-start', 'pleasant-plan', 'shake', 'pmr', 'heavy', 'shuffle', 'evening' ), true ) ) {
			$deps[] = 'exw-history';
		}
	}
	$css = get_theme_file_path( 'css/zl-ex-page.css' );
	$js = get_theme_file_path( 'js/zl-ex-page.js' );
	if ( is_file( $css ) ) {
		wp_enqueue_style( 'zl-ex-page', get_theme_file_uri( 'css/zl-ex-page.css' ), $deps, filemtime( $css ) );
	}
	if ( is_file( $js ) ) {
		wp_enqueue_script( 'zl-ex-page', get_theme_file_uri( 'js/zl-ex-page.js' ), array(), filemtime( $js ), true );
		wp_localize_script( 'zl-ex-page', 'ZL_EX_PAGE', array( 'ajax' => admin_url( 'admin-ajax.php' ) ) );
	}
}, 50 );











function zl_ex_favorite_ajax() {
	nocache_headers();
	$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! is_user_logged_in() || ! $post_id || 'ex' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array( 'message' => 'Нет доступа к избранному.' ), 403 );
	}
	$nonce_action = 'zl_ex_favorite_' . $post_id;
	if ( isset( $_POST['favorite'] ) ) {
		if ( ! check_ajax_referer( $nonce_action, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'Обнови страницу и повтори.' ), 403 );
		}
		$value = is_string( $_POST['favorite'] ) ? wp_unslash( $_POST['favorite'] ) : '';
		if ( ! in_array( $value, array( '1', '4' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Недопустимое значение.' ), 400 );
		}
		if ( function_exists( 'update_field' ) ) {
			update_field( 'field_681a555d6e0ad', $value, $post_id );
		} else {
			update_post_meta( $post_id, 'favorite', $value );
		}
		if ( $value !== (string) get_post_meta( $post_id, 'favorite', true ) ) {
			wp_send_json_error( array( 'message' => 'Не удалось сохранить избранное.' ), 500 );
		}
	}
	wp_send_json_success( array(
		'favorite' => '1' === (string) get_post_meta( $post_id, 'favorite', true ),
		'nonce' => wp_create_nonce( $nonce_action ),
	) );
}
add_action( 'wp_ajax_zl_ex_favorite', 'zl_ex_favorite_ajax' );
