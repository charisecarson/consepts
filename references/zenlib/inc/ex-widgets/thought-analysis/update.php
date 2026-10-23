<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function exw_thought_analysis_sources() {
	return array( 48, 1965 );
}

function exw_thought_analysis_ready() {
	foreach ( exw_thought_analysis_sources() as $id ) {
		if ( 'ex' !== get_post_type( $id ) || ! in_array( get_post_status( $id ), array( 'publish', 'draft' ), true ) || ( 48 === $id && 'publish' !== get_post_status( $id ) ) || ! current_user_can( 'edit_post', $id ) ) {
			return false;
		}
	}
	return true;
}

function exw_thought_analysis_fields() {
	return array( 'small_text', 'ex_widget', '_ex_widget', 'ex_about', '_ex_about', 'ex_shelves', '_ex_shelves', 'ex_goals', '_ex_goals', 'favorite' );
}

function exw_thought_analysis_restore( $backups ) {
	$ok = true;
	foreach ( $backups as $id => $backup ) {
		$result = wp_update_post( wp_slash( array_merge( array( 'ID' => $id ), $backup['post'] ) ), true );
		$ok = ! is_wp_error( $result ) && $result && $ok;
		foreach ( exw_thought_analysis_fields() as $key ) {
			delete_post_meta( $id, $key );
			foreach ( $backup['meta'][ $key ] ?? array() as $value ) {
				add_post_meta( $id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
			if ( (array) get_post_meta( $id, $key, false ) !== array_map( 'maybe_unserialize', $backup['meta'][ $key ] ?? array() ) ) {
				$ok = false;
			}
		}
	}
	return $ok;
}

function exw_thought_analysis_update_run() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'auth', 'Недостаточно прав.' );
	}
	if ( get_option( 'exw_thought_analysis_updated' ) ) {
		return true;
	}
	if ( ! exw_thought_analysis_ready() ) {
		return new WP_Error( 'sources', 'Состав записей изменился. Проверь №48, №1965.' );
	}
	if ( ! add_option( 'exw_thought_analysis_update_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Обновление уже запущено. Проверь результат и резервные данные перед повтором.' );
	}
	$backups = array();
	$restored = true;
	try {
		$attempt = '_exw_thought_analysis_backup_' . wp_generate_uuid4();
		foreach ( exw_thought_analysis_sources() as $id ) {
			$post = get_post( $id );
			$backup = array(
				'post' => array( 'post_title' => $post->post_title, 'post_content' => $post->post_content, 'post_excerpt' => $post->post_excerpt, 'post_name' => $post->post_name, 'post_status' => $post->post_status ),
				'meta' => get_post_meta( $id ),
				'terms' => wp_get_object_terms( $id, get_object_taxonomies( 'ex' ), array( 'fields' => 'all' ) ),
				'url' => get_permalink( $id ),
			);
			if ( is_wp_error( $backup['terms'] ) || ! add_post_meta( $id, $attempt, wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить резервные данные №' . $id . '.' );
			}
			$backups[ $id ] = $backup;
			add_post_meta( $id, '_exw_thought_analysis_backup', wp_slash( $backup ), true );
		}
		$about = '<p>Разбор автоматической мысли состоит из трёх шагов. Сначала запиши мысль и событие, затем оцени, насколько веришь исходной мысли.</p><p>На втором шаге можно добавить аргументы за и против с оценкой убедительности каждого, ощущения в теле, поведение и эмоции. Отметь знакомые когнитивные искажения; эти ответы необязательны.</p><p>В конце запиши более взвешенный взгляд и снова оцени веру в исходную мысль. Сравнение показывает твои оценки, а не правильность ответа. После сохранения результат доступен в личной истории этой карточки.</p>';
		$result = wp_update_post( wp_slash( array( 'ID' => 48, 'post_title' => 'Анализ автоматических мыслей', 'post_content' => $about ) ), true );
		if ( is_wp_error( $result ) || ! $result ) {
			throw new RuntimeException( 'Не удалось обновить карточку №48.' );
		}
		$fields = array( 'ex_widget' => 'thought-analysis', '_ex_widget' => 'field_exw_widget', 'ex_about' => $about, '_ex_about' => 'field_zl_ex_about', 'ex_shelves' => array( 'thoughts', 'write', 'emotions' ), '_ex_shelves' => 'field_zl_ex_shelves', 'ex_goals' => array( 'thoughts', 'emotions' ), '_ex_goals' => 'field_zl_ex_goals', 'small_text' => 'Мысль, аргументы, эмоции и искажения. Найди более взвешенный взгляд и сравни веру в исходную мысль.' );
		foreach ( array( 1965 ) as $source ) {
			if ( '1' === (string) get_post_meta( $source, 'favorite', true ) ) {
				$fields['favorite'] = '1';
			}
		}
		foreach ( $fields as $key => $value ) {
			update_post_meta( 48, $key, wp_slash( $value ) );
			if ( get_post_meta( 48, $key, true ) !== $value ) {
				throw new RuntimeException( 'Не удалось сохранить поле №48: ' . $key );
			}
		}
		foreach ( array( 1965 ) as $id ) {
			$result = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true );
			if ( is_wp_error( $result ) || ! $result || 'draft' !== get_post_status( $id ) ) {
				throw new RuntimeException( 'Не удалось изменить статус №' . $id . '.' );
			}
		}
		update_option( 'exw_thought_analysis_updated', time(), false );
		if ( ! get_option( 'exw_thought_analysis_updated' ) ) {
			throw new RuntimeException( 'Не удалось записать результат обновления.' );
		}
		return true;
	} catch ( Throwable $error ) {
		$restored = exw_thought_analysis_restore( $backups );
		return new WP_Error( 'update', $error->getMessage() . ( $restored ? ' Исходные записи восстановлены.' : ' Восстановление неполное; резервные данные сохранены, блокировка оставлена.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_thought_analysis_update_lock' );
		}
	}
}

function exw_thought_analysis_retire_run() {
	if ( ! current_user_can( 'manage_options' ) || ! get_option( 'exw_thought_analysis_updated' ) || 'thought-analysis' !== get_post_meta( 48, 'ex_widget', true ) || 'publish' !== get_post_status( 48 ) ) {
		return new WP_Error( 'auth', 'Сначала обнови и проверь карточку №48.' );
	}
	if ( get_option( 'exw_thought_analysis_retired' ) ) {
		return true;
	}
	if ( ! add_option( 'exw_thought_analysis_migrate_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Перенос или завершение уже запущены.' );
	}
	try {
		if ( exw_thought_analysis_legacy_ids( 1 ) ) {
			throw new RuntimeException( 'Остались старые или незавершённые записи. Сначала закончи перенос.' );
		}
		$ids = get_posts( array( 'post_type' => 'ex_session', 'post_status' => array_keys( get_post_stati() ), 'meta_key' => '_exw_thought_analysis_legacy_backup', 'posts_per_page' => -1, 'fields' => 'ids', 'suppress_filters' => true ) );
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			$backup = get_post_meta( $id, '_exw_thought_analysis_legacy_backup', true );
			$expected = $backup['data'] ?? exw_thought_analysis_legacy_data( $backup );
			$status = in_array( $backup['post']['post_status'], array( 'trash', 'auto-draft' ), true ) ? 'trash' : 'private';
			if ( 'done' !== get_post_meta( $id, '_exw_thought_analysis_migration', true ) || '1' !== get_post_meta( $id, '_exw_thought_analysis_legacy', true ) || 'thought-analysis' !== get_post_meta( $id, '_exw_widget', true ) || ! exw_thought_analysis_validate( json_decode( $post->post_content, true ), true ) || wp_json_encode( $expected ) !== $post->post_content || $status !== $post->post_status || 48 !== (int) $post->post_parent || (int) $post->post_author !== (int) $backup['post']['post_author'] || $post->post_date !== $backup['post']['post_date'] || $post->post_date_gmt !== $backup['post']['post_date_gmt'] ) {
				throw new RuntimeException( 'Проверь перенос записи №' . $id . '. Тип записей ещё не отключён.' );
			}
		}
		foreach ( array( 'acf-post-type' => 'post_type_682669ed5325f', 'acf-field-group' => 'group_6826953f2b038' ) as $type => $name ) {
			$definitions = get_posts( array( 'post_type' => $type, 'name' => $name, 'post_status' => array_keys( get_post_stati() ), 'posts_per_page' => -1, 'suppress_filters' => true ) );
			foreach ( $definitions as $definition ) {
				if ( 'trash' === $definition->post_status ) {
					continue;
				}
				$backup = array( 'post' => get_object_vars( $definition ), 'meta' => get_post_meta( $definition->ID ) );
				if ( ! get_post_meta( $definition->ID, '_exw_thought_analysis_definition_backup', true ) && ! add_post_meta( $definition->ID, '_exw_thought_analysis_definition_backup', wp_slash( $backup ), true ) ) {
					throw new RuntimeException( 'Не удалось сохранить определение ACF.' );
				}
				if ( is_wp_error( wp_update_post( array( 'ID' => $definition->ID, 'post_status' => 'trash' ), true ) ) || 'trash' !== get_post_status( $definition->ID ) ) {
					throw new RuntimeException( 'Не удалось отключить определение ACF. Перенесённые данные сохранены; повтори завершение.' );
				}
			}
		}
		$pages = get_posts( array( 'post_type' => 'page', 'name' => 'new-automatism', 'post_status' => array_keys( get_post_stati() ), 'posts_per_page' => -1, 'suppress_filters' => true ) );
		foreach ( $pages as $page ) {
			if ( 'trash' === $page->post_status ) {
				continue;
			}
			$backup = array( 'post' => get_object_vars( $page ), 'meta' => get_post_meta( $page->ID ) );
			if ( ! get_post_meta( $page->ID, '_exw_thought_analysis_page_backup', true ) && ! add_post_meta( $page->ID, '_exw_thought_analysis_page_backup', wp_slash( $backup ), true ) ) {
				throw new RuntimeException( 'Не удалось сохранить старую страницу формы.' );
			}
			if ( is_wp_error( wp_update_post( array( 'ID' => $page->ID, 'post_status' => 'trash' ), true ) ) || 'trash' !== get_post_status( $page->ID ) ) {
				throw new RuntimeException( 'Не удалось убрать старую страницу формы.' );
			}
		}
		update_option( 'exw_thought_analysis_retired', time(), false );
		if ( ! get_option( 'exw_thought_analysis_retired' ) ) {
			throw new RuntimeException( 'Не удалось записать завершение переноса.' );
		}
		if ( post_type_exists( 'automatism' ) ) {
			unregister_post_type( 'automatism' );
		}
		flush_rewrite_rules( false );
		return true;
	} catch ( Throwable $error ) {
		return new WP_Error( 'retire', $error->getMessage() );
	} finally {
		delete_option( 'exw_thought_analysis_migrate_lock' );
	}
}

function exw_thought_analysis_legacy_ids( $limit = 20 ) {
	$args = array( 'post_status' => array_keys( get_post_stati() ), 'posts_per_page' => $limit, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true );
	$pending = get_posts( array_merge( $args, array( 'post_type' => 'ex_session', 'meta_key' => '_exw_thought_analysis_migration', 'meta_value' => 'pending', 'posts_per_page' => -1 ) ) );
	$pending = array_filter( $pending, function ( $id ) {
		$backup = get_post_meta( $id, '_exw_thought_analysis_legacy_backup', true );
		return ! isset( $backup['post']['post_status'] ) || 'publish' === $backup['post']['post_status'];
	} );
	$old = get_posts( array_merge( $args, array( 'post_type' => 'automatism', 'post_status' => 'publish' ) ) );
	return array_slice( array_values( array_unique( array_merge( $pending, $old ) ) ), 0, $limit );
}

add_filter( 'register_post_type_args', function ( $args, $type ) {
	if ( 'automatism' === $type ) {
		$args['public'] = false;
		$args['publicly_queryable'] = false;
		$args['show_ui'] = ! get_option( 'exw_thought_analysis_retired' ) && current_user_can( 'manage_options' );
		$args['show_in_menu'] = $args['show_ui'];
		$args['show_in_nav_menus'] = false;
		$args['supports'] = array( 'title', 'author' );
		$args['map_meta_cap'] = false;
		$args['capabilities'] = array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ), 'manage_options' );
		$args['show_in_rest'] = false;
		$args['exclude_from_search'] = true;
		$args['rewrite'] = false;
		$args['has_archive'] = false;
	}
	return $args;
}, 100, 2 );

add_action( 'init', function () {
	if ( get_option( 'exw_thought_analysis_retired' ) && post_type_exists( 'automatism' ) ) {
		unregister_post_type( 'automatism' );

	}
}, 100 );

add_action( 'template_redirect', function () {
	if ( is_admin() || wp_doing_ajax() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $base && 0 === strpos( $path, $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) + 1 );
	}
	if ( 'new-automatism' === $path || 'automatism' === $path || 0 === strpos( $path, 'automatism/' ) ) {
		nocache_headers();
		wp_safe_redirect( exw_thought_analysis_url(), 302 );
		exit;
	}
}, 0 );

add_filter( 'wp_nav_menu_objects', function ( $items ) {
	foreach ( $items as $item ) {
		$path = trim( (string) wp_parse_url( $item->url, PHP_URL_PATH ), '/' );
		if ( preg_match( '~(?:^|/)(?:new-automatism|automatism)(?:/|$)~', $path ) ) {
			$item->url = exw_thought_analysis_url();
		}
	}
	return $items;
} );

add_action( 'admin_menu', function () {
	add_management_page( 'Анализ автоматических мыслей', 'Анализ автоматических мыслей', 'manage_options', 'exw-thought-analysis-update', function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap"><h1>Анализ автоматических мыслей</h1>
			<?php if ( get_option( 'exw_thought_analysis_retired' ) ) : ?>
				<p>Перенос завершён. №48 — анализ автоматических мыслей, №1965 — черновик. Тип automatism отключён, исходные данные сохранены в резервных полях.</p>
			<?php else : ?>
				<?php if ( ! get_option( 'exw_thought_analysis_updated' ) ) : ?>
					<p>Обнови №48 и переведи №1965 в черновики. ID, адреса, метки и резервные данные сохраняются.</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="exw_thought_analysis_update"><?php wp_nonce_field( 'exw_thought_analysis_update' ); ?><?php submit_button( 'Обновить карточки' ); ?></form>
				<?php else : ?>
					<p><a href="<?php echo esc_url( exw_thought_analysis_url() ); ?>" target="_blank" rel="noopener">Открыть карточку №48</a>. Проверь прохождение, сохранение и просмотр результата.</p>
					<?php if ( exw_thought_analysis_legacy_ids( 1 ) ) : ?>
						<?php foreach ( exw_thought_analysis_legacy_ids() as $legacy_id ) : $legacy_post = get_post( $legacy_id ); $legacy_backup = get_post_meta( $legacy_id, '_exw_thought_analysis_legacy_backup', true ); $legacy_owner = (int) ( $legacy_backup['post']['post_author'] ?? $legacy_post->post_author ); ?>
							<p>№<?php echo (int) $legacy_id; ?> · статус <?php echo esc_html( $legacy_post->post_status ); ?> · владелец №<?php echo (int) $legacy_owner; ?>: <?php echo get_userdata( $legacy_owner ) ? 'существует' : 'пользователь не найден'; ?>. <?php if ( 'automatism' === $legacy_post->post_type ) : ?><a href="<?php echo esc_url( admin_url( 'post.php?post=' . (int) $legacy_id . '&action=edit' ) ); ?>">Проверить запись и автора</a><?php endif; ?></p>
						<?php endforeach; ?>
						<p>Если владелец отсутствует, укажи автора в старой записи только после проверки принадлежности. Исходный резерв сохранится; следующий запуск учтёт исправление автора. Не назначай автора наугад.</p>
						<p>Остались опубликованные старые записи. Один запуск переносит до 20 записей с прежними ID, авторами и датами. Черновики и корзина не переносятся и остаются в базе. Повторяй, пока не появится кнопка завершения; исходные поля и резервные данные не удаляются.</p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="exw_thought_analysis_migrate"><?php wp_nonce_field( 'exw_thought_analysis_migrate' ); ?><?php submit_button( 'Перенести следующие записи' ); ?></form>
					<?php else : ?>
						<p>Опубликованных старых и незавершённых опубликованных записей не осталось. Черновики и корзина не переносились. После проверки карточки можно завершить перенос и убрать старые определения ACF.</p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="exw_thought_analysis_retire"><?php wp_nonce_field( 'exw_thought_analysis_retire' ); ?><p><label><input type="checkbox" name="reviewed" value="1" required> Карточка и перенесённая история проверены</label></p><?php submit_button( 'Завершить перенос и отключить automatism' ); ?></form>
					<?php endif; ?>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	} );
} );

foreach ( array( 'update', 'migrate', 'retire' ) as $ta_action ) {
	add_action( 'admin_post_exw_thought_analysis_' . $ta_action, function () use ( $ta_action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'exw_thought_analysis_' . $ta_action );
		if ( 'retire' === $ta_action && ( ! isset( $_POST['reviewed'] ) || '1' !== $_POST['reviewed'] ) ) {
			wp_die( 'Сначала проверь новую карточку и историю.' );
		}
		$callback = 'exw_thought_analysis_' . $ta_action . '_run';
		$result = $callback();
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}
		wp_safe_redirect( admin_url( 'tools.php?page=exw-thought-analysis-update' ) );
		exit;
	} );
}

function exw_thought_analysis_legacy_data( $backup ) {
	$post = $backup['post'];
	$get = function ( $key ) use ( $backup ) { return maybe_unserialize( $backup['meta'][ $key ][0] ?? '' ); };
	$number = function ( $value, $min = 0 ) {
		if ( '' === $value ) {
			return 5;
		}
		if ( ! is_numeric( $value ) || (float) $value !== (float) (int) $value || (int) $value < $min || (int) $value > 10 ) {
			throw new RuntimeException( 'В старой записи найдена недопустимая оценка. Исходные данные не изменены.' );
		}
		return (int) $value;
	};
	$state = array( 'autoThought' => $post['post_title'], 'beliefInitial' => $number( $get( 'uroven_very' ) ), 'beliefFinal' => $number( $get( 'uroven_very_2' ) ) );
	foreach ( array( 'event' => 'sobytie', 'body' => 'oshhushheniya_v_tele', 'behavior' => 'povedenie', 'adaptive' => 'adaptivnaya_mysl' ) as $key => $field ) {
		$value = $get( $field );
		if ( ! is_string( $value ) ) {
			throw new RuntimeException( 'Не удалось прочитать текст старой записи.' );
		}
		$state[ $key ] = $value;
	}
	foreach ( array( 'argsFor' => 'za', 'argsAgainst' => 'protiv' ) as $key => $field ) {
		$value = $get( $field );
		$rows = array();
		if ( is_array( $value ) ) {
			foreach ( $value as $row ) {
				if ( ! is_array( $row ) ) {
					throw new RuntimeException( 'Не удалось прочитать аргументы старой записи.' );
				}
				$rows[] = array( 'text' => $row['argument'] ?? '', 'belief' => $number( $row['uroven_very'] ?? '', 1 ) );
			}
		} elseif ( '' !== $value && ( ! is_numeric( $value ) || (float) $value !== (float) (int) $value || (int) $value < 0 || (int) $value > 10000 ) ) {
			throw new RuntimeException( 'Не удалось прочитать число аргументов.' );
		} else {
			for ( $i = 0; $i < (int) $value; ++$i ) {
				$rows[] = array( 'text' => $get( $field . '_' . $i . '_argument' ), 'belief' => $number( $get( $field . '_' . $i . '_uroven_very' ), 1 ) );
			}
		}
		$state[ $key ] = $rows;
	}
	$dictionary = exw_thought_analysis_data();
	foreach ( array( 'emotions' => array( 'emoczii', 'field_682698c1fe463' ), 'distortions' => array( 'kognitivnye_iskazheniya', 'field_682699c9fe464' ) ) as $key => $field ) {
		$values = $get( $field[0] );
		if ( '' === $values ) {
			$values = array();
		}
		if ( ! is_array( $values ) ) {
			throw new RuntimeException( 'Не удалось прочитать выбранные эмоции или искажения.' );
		}
		$acf = function_exists( 'acf_get_field' ) ? acf_get_field( $field[1] ) : false;
		$choices = $acf['choices'] ?? array();
		$state[ $key ] = array();
		foreach ( $values as $value ) {
			if ( ! is_string( $value ) ) {
				throw new RuntimeException( 'Не удалось прочитать выбранный ответ.' );
			}
			$label = $choices[ $value ] ?? ( 'emotions' === $key ? ( $dictionary['emotions'][ $value ] ?? $value ) : ( $dictionary['distortions'][ $value ]['title'] ?? $value ) );
			if ( 'distortions' === $key && preg_match( '~<b>(.*?)</b>~su', $label, $match ) ) {
				$label = $match[1];
			}
			$state[ $key ][] = wp_strip_all_tags( $label );
		}
	}
	$date = $post['post_date_gmt'];
	if ( '0000-00-00 00:00:00' === $date || '' === $date ) {
		$date = get_gmt_from_date( $post['post_date'] );
	}
	$time = strtotime( $date . ' UTC' );
	if ( false === $time ) {
		throw new RuntimeException( 'Не удалось прочитать дату старой записи.' );
	}
	$data = exw_thought_analysis_validate( array( 'schema' => 1, 'widget' => 'thought-analysis', 'mode' => 'analysis', 'started' => $time, 'ended' => $time, 'duration' => 0, 'state' => $state ), true );
	if ( ! $data || false === wp_json_encode( $data ) ) {
		throw new RuntimeException( 'Не удалось подготовить старую запись без потери данных.' );
	}
	return $data;
}

function exw_thought_analysis_legacy_restore( $id, $backup ) {
	$result = wp_update_post( wp_slash( $backup['post'] ), true );
	if ( ! $result || is_wp_error( $result ) ) {
		return false;
	}
	foreach ( array( '_exw_sid', '_exw_widget', '_exw_duration', '_exw_completed', '_exw_thought_analysis_legacy', '_exw_thought_analysis_migration' ) as $key ) {
		delete_post_meta( $id, $key );
		foreach ( $backup['meta'][ $key ] ?? array() as $value ) {
			add_post_meta( $id, $key, wp_slash( maybe_unserialize( $value ) ) );
		}
	}
	return 'automatism' === get_post_type( $id ) && get_post_status( $id ) === $backup['post']['post_status'] && get_post( $id )->post_content === $backup['post']['post_content'];
}

function exw_thought_analysis_migrate_run() {
	if ( ! current_user_can( 'manage_options' ) || ! get_option( 'exw_thought_analysis_updated' ) || 'thought-analysis' !== get_post_meta( 48, 'ex_widget', true ) || 'publish' !== get_post_status( 48 ) ) {
		return new WP_Error( 'auth', 'Сначала обнови карточку №48 с правами администратора.' );
	}
	if ( ! add_option( 'exw_thought_analysis_migrate_lock', time(), '', false ) ) {
		return new WP_Error( 'busy', 'Перенос уже запущен. Проверь результат и резервные данные перед повтором.' );
	}
	$restored = true;
	try {
		foreach ( exw_thought_analysis_legacy_ids() as $id ) {
			$backup = get_post_meta( $id, '_exw_thought_analysis_legacy_backup', true );
			$post = get_post( $id );
			if ( is_array( $backup ) && (int) ( $backup['post']['ID'] ?? 0 ) === (int) $id && 'automatism' === ( $backup['post']['post_type'] ?? '' ) && 'automatism' === $post->post_type && ! get_post_meta( $id, '_exw_thought_analysis_migration', true ) && ! get_userdata( (int) ( $backup['post']['post_author'] ?? 0 ) ) && get_userdata( (int) $post->post_author ) ) {
				if ( ! get_post_meta( $id, '_exw_thought_analysis_owner_repair_backup', true ) && ! add_post_meta( $id, '_exw_thought_analysis_owner_repair_backup', wp_slash( $backup ), true ) ) {
					throw new RuntimeException( 'Не удалось сохранить прежнего владельца №' . $id . '.' );
				}
				$backup['post']['post_author'] = (int) $post->post_author;
				update_post_meta( $id, '_exw_thought_analysis_legacy_backup', wp_slash( $backup ) );
				if ( serialize( get_post_meta( $id, '_exw_thought_analysis_legacy_backup', true ) ) !== serialize( $backup ) ) {
					throw new RuntimeException( 'Не удалось сохранить проверенного владельца №' . $id . '.' );
				}
			}
			if ( ! $backup ) {
				$backup = array( 'post' => get_object_vars( $post ), 'meta' => get_post_meta( $id ), 'terms' => wp_get_object_terms( $id, get_object_taxonomies( 'automatism' ), array( 'fields' => 'all' ) ) );
				unset( $backup['post']['filter'] );
				$backup['data'] = exw_thought_analysis_legacy_data( $backup );
				if ( is_wp_error( $backup['terms'] ) || ! add_post_meta( $id, '_exw_thought_analysis_legacy_backup', wp_slash( $backup ), true ) || serialize( get_post_meta( $id, '_exw_thought_analysis_legacy_backup', true ) ) !== serialize( $backup ) ) {
					throw new RuntimeException( 'Не удалось сохранить резервные данные №' . $id . '.' );
				}
			}
			if ( ! is_array( $backup ) || (int) ( $backup['post']['ID'] ?? 0 ) !== (int) $id || 'automatism' !== ( $backup['post']['post_type'] ?? '' ) ) {
				throw new RuntimeException( 'Запись №' . $id . ': резервные данные не соответствуют ID или типу исходной записи. Перенос остановлен; резерв не перезаписан.' );
			}
			if ( ! get_userdata( (int) ( $backup['post']['post_author'] ?? 0 ) ) ) {
				throw new RuntimeException( 'Запись №' . $id . ': владелец №' . (int) ( $backup['post']['post_author'] ?? 0 ) . ' не найден, исходный статус — ' . $backup['post']['post_status'] . '. Проверь автора через Инструменты → Анализ автоматических мыслей. Перенос остановлен без назначения владельца.' );
			}
			$data = $backup['data'] ?? exw_thought_analysis_legacy_data( $backup );
			$json = wp_json_encode( $data );
			$sid = get_post_meta( $id, '_exw_sid', true );
			if ( ! is_string( $sid ) || ! preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $sid ) ) {
				$sid = wp_generate_uuid4();
			}
			update_post_meta( $id, '_exw_thought_analysis_migration', 'pending' );
			if ( 'pending' !== get_post_meta( $id, '_exw_thought_analysis_migration', true ) ) {
				throw new RuntimeException( 'Не удалось записать начало переноса №' . $id . '.' );
			}
			try {
				$status = in_array( $backup['post']['post_status'], array( 'trash', 'auto-draft' ), true ) ? 'trash' : 'private';
				$result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_type' => 'ex_session', 'post_status' => $status, 'post_author' => (int) $backup['post']['post_author'], 'post_parent' => 48, 'post_title' => 'Прохождение практики', 'post_content' => $json, 'post_excerpt' => '', 'post_name' => 'n' . $id, 'post_password' => '', 'post_date' => $backup['post']['post_date'], 'post_date_gmt' => $backup['post']['post_date_gmt'] ) ), true );
				if ( ! $result || is_wp_error( $result ) ) {
					throw new RuntimeException( 'Не удалось перенести запись №' . $id . '.' );
				}
				foreach ( array( '_exw_sid' => $sid, '_exw_widget' => 'thought-analysis', '_exw_duration' => '0', '_exw_completed' => '0', '_exw_thought_analysis_legacy' => '1' ) as $key => $value ) {
					update_post_meta( $id, $key, $value );
					if ( $value !== get_post_meta( $id, $key, true ) ) {
						throw new RuntimeException( 'Не удалось сохранить поле переноса №' . $id . '.' );
					}
				}
				$post = get_post( $id );
				if ( 'ex_session' !== $post->post_type || $status !== $post->post_status || 48 !== (int) $post->post_parent || (int) $post->post_author !== (int) $backup['post']['post_author'] || $post->post_content !== $json || $post->post_date !== $backup['post']['post_date'] || $post->post_date_gmt !== $backup['post']['post_date_gmt'] ) {
					throw new RuntimeException( 'Проверка переноса №' . $id . ' не пройдена.' );
				}
				update_post_meta( $id, '_exw_thought_analysis_migration', 'done' );
				if ( 'done' !== get_post_meta( $id, '_exw_thought_analysis_migration', true ) ) {
					throw new RuntimeException( 'Не удалось подтвердить перенос №' . $id . '.' );
				}
			} catch ( Throwable $error ) {
				$restored = exw_thought_analysis_legacy_restore( $id, $backup );
				throw $error;
			}
		}
		return true;
	} catch ( Throwable $error ) {
		return new WP_Error( 'migration', $error->getMessage() . ( $restored ? ' Успешно перенесённые записи сохранены; остальные можно перенести повторным запуском.' : ' Восстановление неполное. Резервные данные и блокировка сохранены.' ) );
	} finally {
		if ( $restored ) {
			delete_option( 'exw_thought_analysis_migrate_lock' );
		}
	}
}

