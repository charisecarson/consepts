<?php
//////////////////////////////////////////////////////////////////
// Set Content Width
//////////////////////////////////////////////////////////////////
if ( ! isset( $content_width ) )
	$content_width = 1080;

//////////////////////////////////////////////////////////////////
// Theme set up
//////////////////////////////////////////////////////////////////
add_action( 'after_setup_theme', 'solopine_theme_setup' );

if ( !function_exists('solopine_theme_setup') ) {

	function solopine_theme_setup() {
	
		// Register navigation menu
		register_nav_menus(
			array(
				'main-menu' => 'Primary Menu',
				'diary-menu' => 'Дневники',
			)
		);
		
		// Title tag
		add_theme_support( 'title-tag' );
		
		
		// Featured image
		add_theme_support( 'post-thumbnails' );
		
		// Feed Links
		add_theme_support( 'automatic-feed-links' );
	
	}

}

// правильный способ подключить стили и скрипты темы

add_action( 'wp_enqueue_scripts', 'theme_add_scripts' );

function theme_add_scripts() {
	// подключаем файл стилей темы
	wp_enqueue_style('sp_style', get_stylesheet_uri());
	wp_enqueue_style('responsive', get_template_directory_uri() . '/css/responsive.css');
	wp_enqueue_style('icomoon', get_template_directory_uri() . '/fonts/icomoon/icomoon.css');
	wp_enqueue_style('slick', get_template_directory_uri() . '/css/slick.css');	
	
	
	// подключаем js файл темы	
	// jQuery берём встроенный в WordPress
	wp_enqueue_script('jquery');
	wp_enqueue_script('fitvids', get_template_directory_uri() . '/js/fitvids.js', array('jquery'), '', true);
	wp_enqueue_script('slick', get_template_directory_uri() . '/js/slick.js', array('jquery'), '', true);
	wp_enqueue_script('sp_scripts', get_template_directory_uri() . '/js/solopine.js', array('jquery'), '1', true);

}




//////////////////////////////////////////////////////////////////
// COMMENTS LAYOUT
//////////////////////////////////////////////////////////////////
if ( !function_exists('solopine_comments') ) {
	function solopine_comments($comment, $args, $depth) {
		$GLOBALS['comment'] = $comment;
		
		?>
		<li <?php comment_class(); ?> id="comment-<?php comment_ID() ?>">
			
			<div class="thecomment">
						
				<div class="author-img">
					<?php echo get_avatar($comment,$args['avatar_size']); ?>
				</div>
				
				<div class="comment-text">
					<span class="reply">
						<?php comment_reply_link(array_merge( $args, array('reply_text' => __('Reply', 'solopine'), 'depth' => $depth, 'max_depth' => $args['max_depth'])), $comment->comment_ID); ?>
						<?php edit_comment_link(__('Edit', 'solopine')); ?>
					</span>
					<span class="author"><?php echo get_comment_author_link(); ?></span>
					<span class="date"><?php printf(__('%1$s at %2$s', 'solopine'), get_comment_date(),  get_comment_time()) ?></span>
					<?php if ($comment->comment_approved == '0') : ?>
						<em><i class="icon-info-sign"></i> <?php _e('Comment awaiting approval', 'solopine'); ?></em>
						<br />
					<?php endif; ?>
					<?php comment_text(); ?>
				</div>
						
			</div>
			
			
		</li>

		<?php 
	}
}

//////////////////////////////////////////////////////////////////
// PAGINATION
//////////////////////////////////////////////////////////////////
if ( !function_exists('solopine_pagination') ) {

function solopine_pagination() {
	
	?>
	
	<div class="pagination">

		<div class="older"><?php next_posts_link(__( 'Older Posts <i class="fa fa-angle-double-right"></i>', 'solopine')); ?></div>
		<div class="newer"><?php previous_posts_link(__( '<i class="fa fa-angle-double-left"></i> Newer Posts', 'solopine')); ?></div>
		
	</div>
					
	<?php
	
}

}
	

// Регистрируем хук и передаем название функции, 
// которая будет вносить изменения в выборку
add_action( 'pre_get_posts', 'sort_my_category_by_date' );

// Пишем саму функцию, которая внедрит нужную сортировку
function sort_my_category_by_date( $query ) {
    if ( ! is_admin() && $query->is_main_query() ) {
            $query->set( 'orderby', 'date' );
            $query->set( 'order', 'ASC' );
    }
}




// Modify ACF Form Label for Post Title Field
function wd_post_title_acf_name( $field ) {
     if( is_page_template( 'page-new-care.php' ) || is_singular( 'care' )) {
          $field['label'] = 'Уходовая процедура';		 
	 } else if( is_page_template( 'page-new-task.php' ) || is_page_template( 'page-edit-task.php' ) || is_singular( 'task' )) {
          $field['label'] = 'Задача';		 
	 } else if( is_page_template('page-new-product.php' ) || is_singular( 'product' ) || is_page_template( 'page-new-diary.php' ) || is_page_template( 'page-edit-diary.php' ) || is_singular( 'diary' )|| is_page_template( 'page-edit-lfk.php' )) {
          $field['label'] = 'Дата';		 
	 }
     return $field;
}
add_filter('acf/load_field/name=_post_title', 'wd_post_title_acf_name');




add_filter( 'post_type_labels_post', 'rename_posts_labels' );

# заменим слово "записи" на "посты" для типа записей 'post'
function rename_posts_labels( $labels ){
	// заменять автоматически нельзя: Запись = Статья, а в тексте получим "Просмотреть статья"

	$new = [
		'name'                  => 'Статьи',
		'singular_name'         => 'Статья',
		'add_new'               => 'Добавить статью',
		'add_new_item'          => 'Добавить статью',
		'edit_item'             => 'Редактировать статью',
		'new_item'              => 'Новая статья',
		'view_item'             => 'Просмотреть статью',
		'search_items'          => 'Поиск статей',
		'not_found'             => 'Статьи не найдены.',
		'not_found_in_trash'    => 'Статьи в корзине не найдены.',
		'parent_item_colon'     => '',
		'all_items'             => 'Все статьи',
		'archives'              => 'Статьи',
		'insert_into_item'      => 'Вставить в статью',
		'uploaded_to_this_item' => 'Загруженные для этой статьи',
		'featured_image'        => 'Миниатюра статьи',
		'filter_items_list'     => 'Фильтровать список',
		'items_list_navigation' => 'Навигация по списку',
		'items_list'            => 'Список статей',
		'menu_name'             => 'Статьи',
		'name_admin_bar'        => 'Статья', // пункте "добавить"
	];

	return (object) array_merge( (array) $labels, $new );
}




//////////////////////////////////////////////////////////////////
// THE EXCERPT
//////////////////////////////////////////////////////////////////
if ( !function_exists('custom_excerpt_length') ) {
function custom_excerpt_length( $length ) {
	return 200;
}
add_filter( 'excerpt_length', 'custom_excerpt_length', 999 );
}

if ( !function_exists('sp_string_limit_words') ) {
function sp_string_limit_words($string, $word_limit)
{
	$words = explode(' ', $string, ($word_limit + 1));
	
	if(count($words) > $word_limit) {
		array_pop($words);
	}
	
	return implode(' ', $words);
}
}



//////////////////////////////////////////////////////////////////
// скрытие админпанели
//////////////////////////////////////////////////////////////////
function hide_adminbar_on_mobile() {
  if (wp_is_mobile()) {
    add_filter('show_admin_bar', '__return_false');
  }
}
add_action('wp', 'hide_adminbar_on_mobile');




//////////////////////////////////////////////////////////////////
// настройки цикла для дневника и продуктивности (все посты + сортировка)
//////////////////////////////////////////////////////////////////
function custom_diary_archive_query($query) {
    if ( !is_admin() && $query->is_main_query() && (is_post_type_archive('diary') || is_post_type_archive('product') )) {
        // Игнорировать пагинацию
        $query->set('posts_per_page', -1);
        // Сортировка от новых к старым
        $query->set('orderby', 'date');
        $query->set('order', 'DESC');
    }
}
add_action('pre_get_posts', 'custom_diary_archive_query');




//////////////////////////////////////////////////////////////////
// set_custom_post_date_title
//////////////////////////////////////////////////////////////////
add_action('wp_insert_post', 'set_custom_post_date_title', 10, 3);
function set_custom_post_date_title($post_id, $post, $update) {
    // Проверяем тип записи, автосохранение и ревизии
    if (in_array($post->post_type, ['diary', 'product', 'lfk', 'body', 'food']) 
        && !$update 
        && !wp_is_post_autosave($post_id))
    {
        // Определяем заголовок
        $new_title = '';

        // Если это запись дневника и в POST передан чекпойнт
        if ($post->post_type == 'diary' 
            && isset($_POST['acf']['field_6834b0edb18af']) 
            && $_POST['acf']['field_6834b0edb18af'] == 'checkpoint') 
        {
            $new_title = 'Чекпоинт за неделю';
        } else {
            // Для остальных случаев – дата на русском с днём недели
            $months = [
                1 => 'января', 2 => 'февраля', 3 => 'марта', 
                4 => 'апреля', 5 => 'мая', 6 => 'июня',
                7 => 'июля', 8 => 'августа', 9 => 'сентября',
                10 => 'октября', 11 => 'ноября', 12 => 'декабря'
            ];
            $days_of_week = [
                0 => 'вс',
                1 => 'пн',
                2 => 'вт',
                3 => 'ср',
                4 => 'чт',
                5 => 'пт',
                6 => 'сб'
            ];

            // wp_date() использует часовой пояс из настроек WordPress
            $current_day = wp_date('j'); 
            $current_month = $months[(int) wp_date('n')];
            $current_weekday = $days_of_week[(int) wp_date('w')]; // 0 (вс) – 6 (сб)

            $new_title = $current_day . ' ' . $current_month . ' [' . $current_weekday . ']';
        }

        // Отключаем хук чтобы избежать рекурсии
        remove_action('wp_insert_post', 'set_custom_post_date_title', 10);

        // Обновляем запись
        wp_update_post([
            'ID' => $post_id,
            'post_title' => $new_title,
            'post_name' => sanitize_title($new_title)
        ]);

        // Возвращаем хук обратно
        add_action('wp_insert_post', 'set_custom_post_date_title', 10, 3);
    }
}




// Добавление кастомных стилей в TinyMCE
add_filter('mce_css', 'my_acf_tinymce_styles');
function my_acf_tinymce_styles($mce_css) {
    $editor_css = get_template_directory_uri() . '/css/editor-style.css'; // путь к вашему CSS
    $mce_css .= ( $mce_css ? ',' : '' ) . $editor_css;
    return $mce_css;
}




// Планировщик: данные задач, журнал, AJAX, аналитика
require_once get_theme_file_path( 'inc/task-functions.php' );


// РЕДИРЕКТ ПОСЛЕ СОЗДАНИЯ ДНЕВНИКА, ЗАДАЧИ
add_action('acf/save_post', 'my_custom_after_save', 20);
function my_custom_after_save($post_id) {
    // Только для форм acf_form() на фронтенде: в админке, AJAX и REST не редиректим
    if ( is_admin() || wp_doing_ajax() || ( defined('REST_REQUEST') && REST_REQUEST ) ) {
        return;
    }
    if ( ! isset($_POST['_acf_form']) ) {
        return;
    }
    if (get_post_type($post_id) == 'diary' || get_post_type($post_id) == 'task') {
        wp_safe_redirect( get_permalink($post_id) );
        exit;
    }
}


// // чекбокс с лейблом "раскрыть статистику?"
add_action('wp_ajax_save_statistika_setting', 'save_statistika_setting');

function save_statistika_setting() {
    if ( ! current_user_can('edit_posts') ) {
        wp_send_json_error('Недостаточно прав');
    }
    if ( isset($_POST['value']) ) {
        $value = sanitize_text_field($_POST['value']);
        update_field('statistika_v_dnevnike', $value, 'option'); // или другой объект - зависит от вашей настройки
        wp_send_json_success('Настройка сохранена');
    } else {
        wp_send_json_error('Нет данных');
    }
}

// Переменная ajaxurl на фронтенде (в WordPress она есть только в админке),
// её использует скрипт чекбокса статистики в single-diary.php
add_action('wp_head', 'theme_frontend_ajaxurl', 1);
function theme_frontend_ajaxurl() {
    echo '<script>var ajaxurl = ' . wp_json_encode( admin_url('admin-ajax.php') ) . ';</script>' . "\n";
}




// my_custom_login_stylesheet
function my_custom_login_stylesheet() {
    wp_enqueue_style('custom-login', get_template_directory_uri() . '/css/login.css');
}
add_action('login_enqueue_scripts', 'my_custom_login_stylesheet');

// Меняем логотип
function my_login_logo_url() {
    return home_url(); // ссылка по клику
}
add_filter('login_headerurl', 'my_login_logo_url');



// Заголовок в форме в textarea
add_filter('acf/prepare_field/name=_post_title', 'change_title_field_to_textarea');
function change_title_field_to_textarea($field) {
    $field['type'] = 'textarea';
    return $field;
}


// Цвета в редакторе
function my_acf_color_palette( $init ) {
    $custom_colors = '
        "000000", "Black",
        "FFFFFF", "White",
        "FF0000", "Red"
    ';
    $init['textcolor_map'] = '[' . $custom_colors . ']';
    $init['textcolor_rows'] = 1; // Number of rows in color grid
    return $init;
}
add_filter('tiny_mce_before_init', 'my_acf_color_palette');




/**
 * Календарь для типа записей 'care'.
 */
/**
 * Выводит календарь со списком записей типа 'care' внутри ячеек.
 * Использование в шаблоне: <?php display_care_calendar_with_posts(); ?>
 */
function display_care_calendar_with_posts() {
    // 1. ПОЛУЧАЕМ И ОБРАБАТЫВАЕМ ВХОДНЫЕ ДАННЫЕ
    $month = isset($_GET['cal_month']) ? intval($_GET['cal_month']) : (int) current_time('n');
    $year  = isset($_GET['cal_year'])  ? intval($_GET['cal_year'])  : (int) current_time('Y');

    // Корректировка при переходе через декабрь/январь
    if ($month < 1) {
        $month = 12;
        $year--;
    } elseif ($month > 12) {
        $month = 1;
        $year++;
    }

    // 2. ГРАНИЦЫ МЕСЯЦА ДЛЯ ЗАПРОСА ПОСТОВ (в локальном времени)
    $first_day = sprintf('%04d-%02d-01 00:00:00', $year, $month);
    $last_day  = date('Y-m-t 23:59:59', strtotime($first_day));

    // 3. ЗАПРОС ПОСТОВ
    $args = array(
        'post_type'      => 'care',
        'posts_per_page' => -1,
        'post_status'    => array('publish', 'future'),
        'date_query'     => array(
            array(
                'after'     => $first_day,
                'before'    => $last_day,
                'inclusive' => true,
            ),
        ),
    );
    $posts_query = new WP_Query($args);

    // Группируем посты по дням
    $posts_by_day = array();
    if ($posts_query->have_posts()) {
        while ($posts_query->have_posts()) {
            $posts_query->the_post();
            $day = (int) get_the_date('j');
            if (!isset($posts_by_day[$day])) {
                $posts_by_day[$day] = array();
            }
            $posts_by_day[$day][] = array(
                'title'  => get_the_title(),
                'link'   => get_permalink(),
                'status' => get_field('status'),
            );
        }
        wp_reset_postdata();
    }

    // 4. ДАННЫЕ ДЛЯ ПОСТРОЕНИЯ СЕТКИ КАЛЕНДАРЯ (с учётом часового пояса WordPress)
    // Создаём объект DateTime для первого дня месяца в часовом поясе WordPress
    $first_day_dt = new DateTime($first_day, wp_timezone());
    $days_in_month      = (int) $first_day_dt->format('t');
    
    // Русские названия месяцев (в именительном падеже)
    $months_ru = array(
        1 => 'Январь', 2 => 'Февраль', 3 => 'Март', 4 => 'Апрель',
        5 => 'Май', 6 => 'Июнь', 7 => 'Июль', 8 => 'Август',
        9 => 'Сентябрь', 10 => 'Октябрь', 11 => 'Ноябрь', 12 => 'Декабрь'
    );
    $month_number = (int)$first_day_dt->format('n');
    $month_name = $months_ru[$month_number];
    
    $start_of_week      = (int) get_option('start_of_week', 0); // 0 = вс, 1 = пн ...
    $weekday_of_first   = (int) $first_day_dt->format('w');    // 0 = вс ... 6 = сб
    $adjusted_weekday   = ( $weekday_of_first - $start_of_week + 7 ) % 7; // пустых ячеек до 1 числа

    // Заголовки дней недели
    $days_standard = array('Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб');
    $days_ordered = array_merge(
        array_slice($days_standard, $start_of_week),
        array_slice($days_standard, 0, $start_of_week)
    );

    // 5. ВЫВОД HTML
    ?>
    <div class="care_calendar">
        <div class="calendar_header">
            <a href="<?php echo esc_url( add_query_arg(array('cal_month' => $month - 1, 'cal_year' => $year)) ); ?>" class="prev-month"><span class="icon-arrow-left"></span></a>
            <span class="current-month"><?php echo $month_name . ' ' . $year; ?></span>
            <a href="<?php echo esc_url( add_query_arg(array('cal_month' => $month + 1, 'cal_year' => $year)) ); ?>" class="next-month"><span class="icon-arrow-right"></span></a>
        </div>

        <table class="calendar_table">
            <thead>
                <tr>
                    <?php foreach ($days_ordered as $day_name) : ?>
                        <th><?php echo $day_name; ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                $day_counter = 1;
                $row_counter = 0;
                $today_day   = (int) current_time('j');
                $today_month = (int) current_time('n');
                $today_year  = (int) current_time('Y');

                // Пустые ячейки до первого числа
                echo '<tr>';
                for ($i = 0; $i < $adjusted_weekday; $i++) {
                    echo '<td class="empty"></td>';
                    $row_counter++;
                }

                // Дни месяца
                while ($day_counter <= $days_in_month) {
                    if ($row_counter == 7) {
                        echo '</tr><tr>';
                        $row_counter = 0;
                    }

                    $is_today = ( $day_counter == $today_day && $month == $today_month && $year == $today_year );
                    $td_class = $is_today ? 'day today' : 'day';
                    echo '<td class="' . $td_class . '">';
                    echo '<span class="day-number">' . $day_counter . '</span>';

                    if (isset($posts_by_day[$day_counter])) {
                        echo '<ul class="day-posts">';
                        foreach ($posts_by_day[$day_counter] as $post_data) {
                            echo '<li><a href="' . esc_url($post_data['link']) . '" class="status ' . esc_attr($post_data['status']) . '">' . esc_html($post_data['title']) . '</a></li>';
                        }
                        echo '</ul>';
                    }

                    echo '</td>';

                    $day_counter++;
                    $row_counter++;
                }

                // Заполняем оставшиеся ячейки пустыми
                while ($row_counter < 7) {
                    echo '<td class="empty"></td>';
                    $row_counter++;
                }
                echo '</tr>';
                ?>
            </tbody>
        </table>
    </div>
    <?php
}



require_once get_theme_file_path( 'inc/zl-core.php' );
require_once get_theme_file_path( 'inc/breath-block.php' );
require_once get_theme_file_path( 'inc/ex-widgets/ex-widgets.php' );
