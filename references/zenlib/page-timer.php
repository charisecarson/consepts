<?php /* Template Name: Timer */?>
<?php 
acf_form_head(); // Подключаем необходимые ресурсы ACF
get_header();
date_default_timezone_set('UTC');
 ?>



<div class="container single">
<?php 
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id($post->ID), 'medium' );
		if( $thumb ){
			$url = $thumb['0'];
		} else {
			$url = "https://zenlib.iqblog.ru/wp-content/uploads/2025/05/freepik__enhance__68434.jpeg";
		}
	echo '<div class="thumbnail" style="background-image:url(' . $url . ')">';
	if ( is_user_logged_in() ) { echo '<a href="' . get_edit_post_link($post->ID) . '" class="edit_link"><span class="icon-Edit_2"></span></a>'; }
	echo '</div>';
 ?>
 


<div class="content">
<?php if ( is_user_logged_in() ) { 

// Получаем все записи повторителя
$timer_entries = get_field('ne_kuru');
$last_date = null;
$intervals = [];

// Функция для проверки, является ли запись срывом
function is_failure_entry($entry) {
    return isset($entry['chto_sdelala']) && 
           in_array($entry['chto_sdelala'], ['yes', 'home']) &&
           !empty($entry['date']);
}

// ФИЛЬТРУЕМ записи: оставляем только те, где chto_sdelala = 'yes' или 'home'
$failure_entries = [];
if ($timer_entries && is_array($timer_entries)) {
    $failure_entries = array_values(array_filter($timer_entries, 'is_failure_entry'));
    
    // Сортируем по дате (от старых к новым)
    usort($failure_entries, function($a, $b) {
        return strtotime($a['date']) - strtotime($b['date']);
    });
}

// Рассчитываем промежутки между записями срывов
if (count($failure_entries) > 1) {
    for ($i = 1; $i < count($failure_entries); $i++) {
        $prev_date = new DateTime($failure_entries[$i-1]['date']);
        $current_date = new DateTime($failure_entries[$i]['date']);
        $interval = $current_date->diff($prev_date);
        
        $intervals[] = [
            'start' => $failure_entries[$i-1]['date'],
            'end' => $failure_entries[$i]['date'],
            'days' => $interval->days,
            'hours' => $interval->h,
            'minutes' => $interval->i
        ];
    }
}

// Последняя запись для основного таймера
if (!empty($failure_entries)) {
    $last_entry = end($failure_entries);
    $last_date = $last_entry['date'];
}

// Рассчет разницы времени для основного таймера
$time_diff = ['days' => 0, 'hours' => 0, 'minutes' => 0];
if ($last_date) {
    $now = new DateTime(current_time('mysql'));
    $last = new DateTime($last_date);
    $interval = $now->diff($last);
    
    $time_diff = [
        'days'    => $interval->days,
        'hours'   => $interval->h,
        'minutes' => $interval->i
    ];
}

// Локализация данных для JavaScript
$js_data = [
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce'    => wp_create_nonce('timer_ajax_nonce'),
    'post_id'  => get_the_ID(),
];

// Счетчик выбора "no" (оставляем как есть)
$no_count = 0;
if ($timer_entries && is_array($timer_entries)) {
    foreach ($timer_entries as $entry) {
        if (isset($entry['chto_sdelala']) && $entry['chto_sdelala'] === 'no') {
            $no_count++;
        }
    }
}
$no_count_text = 'раз';
if ($no_count % 10 == 2 || $no_count % 10 == 3 || $no_count % 10 == 4) {
	if ($no_count % 100 != 12 && $no_count % 100 != 13 && $no_count % 100 != 14) {
		$no_count_text = 'раза';
		}
	}
?>




<div class="timer-container">
    <div class="timer-section">
        <h1>Не курю
        <div id="timer-display">
            <?php if ($last_date):
			$last_date_short = new DateTime($last_date);
			$last_date_short_time_only = $last_date_short->format('H:i'); // Получим время в формате часы:минуты:секунды
			
			$days = $time_diff['days'];
			if ( $days == 1 ) { $days_text = 'день';} else if ($days == 2 ) {$days_text = 'дня';} else { $days_text = 'дней';}
			$hours = $time_diff['hours'];
			if ( $hours == 1 ) { $hours_text = 'час';} else if ($hours == 2 || $hours == 3  || $hours == 4 ) {$hours_text = 'часа';} else { $hours_text = 'часов';}
			$minutes = $time_diff['minutes'];
			if ( $minutes == 1 ) { $minutes_text = 'минута';} else if ($minutes == 2 ) {$minutes_text = 'минуты';} else { $minutes_text = 'минут';}
			?>
                <span class="days"><?php echo $days; ?></span> <?php echo $days_text; ?> 
                <span class="hours"><?php echo $hours; ?></span> <?php echo $hours_text; ?> 
                <span class="minutes"><?php echo $minutes; ?></span> <?php echo $minutes_text; ?>
				<span class="last_date">[ <?php echo $last_date_short_time_only; ?> ]</span>
            <?php else: ?>
                <span>Таймер не настроен</span>
            <?php endif; ?>
        </div></h1>		
		<div class="counter-section">Справилась с порывом: <?php echo $no_count; ?> <?php echo $no_count_text; ?></div>
		
        <div id="timer-message" style="display:none; margin-top:10px;"></div>
    </div>
 
 <div class="text_section">
<h3>Каждая [НЕ]затяжка — шаг к победе</h3>
<ul>
<li>Дыхание — пригодится в горах!</li>
<li>Обоняние — ты любишь запахи</li>
<li>Свобода и независимость</li>
<li>Красота — кожа, ногти, волосы</li>
<li>Здоровье</li>
</ul>
 </div>
 
<div class="tech_section">

<div class="item">
<div class="title">Подожди 5 минут <span class="icon-arrow-down"></span></div>
<div class="text">Позыв волнообразный, он пройдет через несколько минут. Поставь таймер на 5 минут и займи себя чем-то.</div>
</div>


<div class="item">
<div class="title">Стакан воды <span class="icon-arrow-down"></span></div>
<div class="text">Медленно выпей стакан воды. Это займет время, очистит организм и поможет снизить тягу.</div>
</div>



<div class="item">
<div class="title">Смени деятельность и обстановку <span class="icon-arrow-down"></span></div>
<div class="text">— ЛФК, растяжка, разминка<br>— умывание холодной водой или душ<br>— просто выйди на улицу без сигареты.<br>— приберитесь где-нибудь</div>
</div>



<div class="item">
<div class="title">Подыши <span class="icon-arrow-down"></span></div>
<div class="text">10 раз медленно и глубоко вдохни и выдохни. Концентрируйся на дыхании. Это успокаивает нервную систему. <a href="https://zenlib.iqblog.ru/ex/kvadratnoe-dyhanie-4-4-4-4/">«Квадратное дыхание» 4-4-4-4</a></div>
</div>



<div class="item">
<div class="title">Холод <span class="icon-arrow-down"></span></div>
<div class="text">Умойся холодной водой или съешь мороженое. Холод вызывает резкий сенсорный сдвиг.</div>
</div>



<div class="item">
<div class="title">Чистка зубов <span class="icon-arrow-down"></span></div>
<div class="text">Ощущение свежести во рту помогает перебить желание закурить.</div>
</div>



<div class="item">
<div class="title">Дыхание в тягу <span class="icon-arrow-down"></span></div>
<div class="text">
<ol>
<li>Закрой глаза и подыши: несколько медленных вдохов и выдохов.</li>
<li>Найди, где именно в теле живёт ощущение тяги?</li>
<li>На вдохе мягко направь воздух в эту точку.</li>
<li>Не пытайся ничего изменить. Просто «дыши» в это место, создавая вокруг него пространство.</li>
<li>Наблюдай: меняется ли интенсивность, температура или локация?</li>
</ol>
Цель — не убрать дискомфорт, а перестать с ним бороться. Когда ты перестаёшь сжиматься вокруг ощущения, оно часто меняется само.
<b>Дополнительно</b>
Вместо того чтобы злиться на напряжение, попробуй мысленно сказать: «Спасибо, тело, что посылаешь сигнал. Ты хочешь мне что-то сказать. Я слышу тебя».
Мы привыкли бороться с телом, когда ему дискомфортно. Благодарность — это способ принять сигнал, не воюя с собой. Ты не соглашаешься на зависимость, но перестаёшь сопротивляться физиологии.

 <a href="https://zenlib.iqblog.ru/ex/dyhanie-v-tyagu/">Перейти к практике</a></div>
</div>





<div class="item">
<div class="title">Медитация «Листья на ручье» <span class="icon-arrow-down"></span></div>
<div class="text">
<ol start="1">
<li>Найди тихое место, сядь удобно, закрой глаза.</li>
<li>Сделай 3–4 глубоких вдоха и выдоха.</li>
<li>Представь, что сидишь на берегу тихого ручья. Весна или лето, вода течёт спокойно.</li>
<li>По воде плывут листья — они падают, плывут и исчезают за поворотом.</li>
<li>С каждым вдохом и выдохом возвращай внимание к ручью.</li>
</ol>
<strong>Работа с мыслями/тягой:</strong>
<ol start="1">
<li>Когда появляется мысль, образ или желание — положи его на лист.</li>
<li>Представь, как лист с этой мыслью медленно уплывает и исчезает.</li>
<li>Не удерживай лист, не плыви за ним, не оценивай мысль.</li>
<li>Если заметила, что увлёклась и думаешь о чём-то другом — скажи себе: «А, я уплыла за листьями», и снова вернись на берег.</li>
</ol>
</div>
</div>





<div class="item">
<div class="title">Семантическое насыщение <span class="icon-arrow-down"></span></div>
<div class="text">
<p>Используется для мыслей, которые кажутся очень убедительными и «вкусными».</p>
<p>Инструкция:</p>
<p>1. Возьмите одну мысль, которая сильно цепляет (например, «Пиво — это единственная радость сегодня»).<br>
2. Произнесите её медленно, с расстановкой.<br>
3. Произнесите её очень быстро, скороговоркой, 10 раз подряд.<br>
4. Произнесите её глупым голосом (как мультяшный персонаж, как робот, как утка).<br>
5. Произнесите её шёпотом.<br>
6. Заметьте: изменилось ли что-то? Мысль всё ещё так же убедительна? Или она стала просто набором звуков?</p>
<p>Механизм: Когда мы повторяем слово много раз, оно теряет смысл (семантическое насыщение). Мозг перестаёт реагировать на него как на команду.</p>

</div>
</div>

</div>


<style>
                .tech_section .text {
                    display: none;
                    /* по умолчанию скрыт */
                    margin-top: 10px;
                }

                .tech_section {
                    display: flex;
                    flex-direction: column;
                    gap: 6px;
                    margin-bottom: 40px;
                }

                .tech_section .item {
                    border: 1px solid var(--blue_2);
                    padding: 7px 11px;
                }

                .tech_section .title {
                    font-family: "AmaticSC";
                    font-size: 18px;
                    font-weight: bold !important;
                    line-height: 18px;
                    display: flex;
                    justify-content: space-between;
                }

                .tech_section a {
                    display: block;
                    margin-top: 10px;
                    text-decoration: underline;
                    margin-bottom: 9px;
                }
				.tech_section .item.open .icon-arrow-down {
    transform: rotate(180deg);
}

.tech_section .item .icon-arrow-down {
    transition: 0.5s;
}
</style>
 
 
 
 
 







<?php
if ($timer_entries && is_array($timer_entries)) {
    // Русские названия месяцев и дней недели
    $months = [
        1 => 'янв.', 2 => 'фев.', 3 => 'мар.', 4 => 'апр.', 
        5 => 'мая', 6 => 'июн.', 7 => 'июл.', 8 => 'авг.', 
        9 => 'сен.', 10 => 'окт.', 11 => 'ноя.', 12 => 'дек.'
    ];
    
    $weekdays = ['вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб'];
    
    // Группируем записи по дням
    $stats_by_day = [];
    
    foreach ($timer_entries as $entry) {
        if (!empty($entry['date'])) {
            $date = new DateTime($entry['date']);
            $day_key = $date->format('Y-m-d');
            
            if (!isset($stats_by_day[$day_key])) {
                $stats_by_day[$day_key] = [
                    'cigarettes' => 0,
                    'refusals' => 0,
                    'date' => $date
                ];
            }
            
            // Считаем сигареты (chto_sdelala = 'yes' или 'home')
            if (isset($entry['chto_sdelala']) && in_array($entry['chto_sdelala'], ['yes', 'home'])) {
                $stats_by_day[$day_key]['cigarettes']++;
            }
            
            // Считаем отказы (chto_sdelala = 'no')
            if (isset($entry['chto_sdelala']) && $entry['chto_sdelala'] === 'no') {
                $stats_by_day[$day_key]['refusals']++;
            }
        }
    }
    
    // Сортируем по дате (от новых к старым)
    krsort($stats_by_day);
    
    if (!empty($stats_by_day)) {
        ?>
<div class="statistika_po_dnyam hide">
<div class="title"><h3>Статистика по дням</h3 ><span class="icon-arrow-down"></span></div>
<div class="text">
        <table class="stats-table">
            <thead>
                <tr>
                    <th>Дата</th>
                    <th>Сигарет</th>
                    <th>Отказов</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stats_by_day as $day => $stats): 
                    $day_num = $stats['date']->format('j');
                    $month_num = (int)$stats['date']->format('n');
                    $weekday_num = (int)$stats['date']->format('w'); // 0-воскресенье, 6-суббота
                    
                    $date_formatted = $day_num . ' ' . $months[$month_num] . ' (' . $weekdays[$weekday_num] . ')';
                    ?>
                    <tr>
                        <td><?php echo $date_formatted; ?></td>
                        <td><?php echo $stats['cigarettes']; ?></td>
                        <td><?php echo $stats['refusals']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
</div>
</div>
        <?php
    } else {
        echo '<p>Нет данных для статистики.</p>';
    }
} else {
    echo '<p>Нет записей для статистики.</p>';
}
?>

<style>

.stats-table th {
    background-color: var(--blue_4);
    font-weight: bold;
}
.statistika_po_dnyam {
    margin-bottom: 30px;
    display: flex;
    flex-direction: column;
    gap: 0;
}

.statistika_po_dnyam .title {
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
}

.statistika_po_dnyam h3 {
    margin: 0 !important;
    flex-shrink: 1;
    flex-grow: 1;
}
.statistika_po_dnyam.hide .text {
    max-height: 100px;
    overflow: hidden;
}
.statistika_po_dnyam .icon-arrow-down {
    transform: rotate(180deg);
}
.statistika_po_dnyam.hide .icon-arrow-down {
    transform: rotate(0deg);
}
</style>







     <?php acf_form(array(
        'post_id'       => $post->ID,
        'post_title'    => false,
        'post_content'  => false,
        'post_type'     => 'page',
        'submit_value'  => 'Сохранить изменения',
		'return' => '',
		
    )); ?>






 
    <div class="history-section">
        <h3>История периодов</h3>
        <div id="intervals-container">
            <?php if (!empty($intervals)): ?>
            <?php $count_d = 0; ?>
                <table>
                    <tbody>
                        <?php foreach (array_reverse($intervals) as $interval): 
                            $count_d = $count_d + 1;			
                            $days = $interval['days'];
                            if ( $days == 1 ) { $days_text = 'день';} else if ($days == 2 ) {$days_text = 'дня';} else { $days_text = 'дней';}
                            $hours = $interval['hours'];
                            if ( $hours == 1 ) { $hours_text = 'час';} else if ($hours == 2 || $hours == 3  || $hours == 4 ) {$hours_text = 'часа';} else { $hours_text = 'часов';}
                            $minutes = $interval['minutes'];
                            if ( $minutes == 1 ) { $minutes_text = 'минута';} else if ($minutes == 2 ) {$minutes_text = 'минуты';} else { $minutes_text = 'минут';}
                            if ($count_d == 1 ) { $count_text = '[ Последний ]';} else {$count_text = '';}
                            ?>
                            <tr>
                                <td class="fail">
                                    <?php echo $days; ?> <?php echo $days_text; ?> <?php echo $hours; ?> <?php echo $hours_text; ?> <?php echo $minutes; ?> <?php echo $minutes_text; ?> <?php echo $count_text; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>История периодов отсутствует</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<br><br>









<h3>Для анализа</h3>

<?php
// Проверяем, есть ли записи в repeater поле
if ( have_rows( 'ne_kuru' ) ) : 
    
    echo '<div class="smoking-diary">';
    
    $counter = 1;
    
    // Перебираем все записи repeater поля
    while ( have_rows( 'ne_kuru' ) ) : the_row();
        
        echo '<div class="diary-entry">';
        echo '<h3>Запись #' . $counter . '</h3>';
        
        // Получаем и выводим значение каждого поля
        $date = get_sub_field( 'date' );
        if ( $date ) {
            echo '<p><strong>Дата:</strong> ' . date_i18n( 'l, d.m.Y H:i', strtotime( $date ) ) . '</p>';
        }
        
        $situacziya = get_sub_field( 'situacziya' );
        if ( $situacziya ) {
            echo '<p><strong>Ситуация:</strong> ' . esc_html( $situacziya ) . '</p>';
        }
        
        $myslemocziya_do = get_sub_field( 'myslemocziya_do' );
        if ( $myslemocziya_do ) {
            echo '<p><strong>Мысль/эмоция ДО:</strong> ' . esc_html( $myslemocziya_do ) . '</p>';
        }
        
        $oczenka_tyagi = get_sub_field( 'oczenka_tyagi' );
        if ( $oczenka_tyagi !== '' ) {
            echo '<p><strong>Оценка тяги:</strong> ' . esc_html( $oczenka_tyagi ) . '/5</p>';
        }
        
        $techniques = get_sub_field( 'tehniki_dlya_otkaza' ); // Пустое поле "Техники для отказа"
        if ( $techniques ) {
            echo '<p><strong>Техники для отказа:</strong> ' . esc_html( $techniques ) . '</p>';
        }
        
        $chto_sdelala = get_sub_field( 'chto_sdelala' );
        if ( $chto_sdelala ) {
            $result_text = '';
            switch ( $chto_sdelala ) {
                case 'no':
                    $result_text = 'Не курила';
                    break;
                case 'yes':
                    $result_text = 'Покурила на улице';
                    break;
                case 'home':
                    $result_text = 'Покурила в туалете';
                    break;
            }
            echo '<p><strong>Итог:</strong> ' . $result_text . '</p>';
        }
$alternativnoe_dejstvie = get_sub_field( 'alternativnoe_dejstvie' );
if ( $alternativnoe_dejstvie ) {
    echo '<p><strong>Альтернативное действие:</strong> ' . esc_html( $alternativnoe_dejstvie ) . '</p>';
}        
        $oshhushheniya_v_tele_posle = get_sub_field( 'oshhushheniya_v_tele_posle' );
        if ( $oshhushheniya_v_tele_posle ) {
            echo '<p><strong>Ощущения в теле после:</strong> ' . esc_html( $oshhushheniya_v_tele_posle ) . '</p>';
        }
        
        $reakcziya_psihiki = get_sub_field( 'reakcziya_psihiki' );
        if ( $reakcziya_psihiki ) {
            echo '<p><strong>Реакция психики:</strong> ' . esc_html( $reakcziya_psihiki ) . '</p>';
        }
        
        echo '<hr>';
        echo '</div>';
        
        $counter++;
        
    endwhile;
    
    echo '</div>';
    
else :
    echo '<p>Записей в дневнике курения пока нет.</p>';
endif;
?>


<style>

#timer-display {
    font-size: 28px;
    margin: -5px 0 -2px;
}

#timer-display span.last_date {
    color: var(--blue_3);
    font-size: 26px;
    opacity: 0.5;
}
.counter-section {
    font-family: "AmaticSC";
    font-weight: bold;
    font-size: 22px;
    border-bottom: 1px solid var(--blue_1);
    display: inline;
}
#timer-message {
    padding: 10px;
    border-radius: 4px;
}
.success {
    background: var(--zl-ok-bg);
    color: #155724;
}
.error {
    background: var(--zl-warn-bg);
    color: #721c24;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}
.acf-table > tbody > tr > th, .acf-table > tbody > tr > td, .acf-table > thead > tr > th, .acf-table > thead > tr > td {
    padding: 2px;
}

.content .acf-fields > .acf-field {
    padding: 2px 10px;
    margin-bottom: 6px;
}

.acf-field .acf-label {
    margin: 0;
}

.acf-field .acf-label label {
    font-size: 18px;
    margin-bottom: 3px !important;
}
.acf-field.acf-field-text.acf-field-684c82b262ff0, .acf-field.acf-field-date-picker.acf-field-684c82b762ff1 {
    display: none;
}
.acf-field input[type=text], .acf-field input[type=password], .acf-field input[type=date], .acf-field input[type=datetime], .acf-field input[type=datetime-local], .acf-field input[type=email], .acf-field input[type=month], .acf-field input[type=number], .acf-field input[type=search], .acf-field input[type=tel], .acf-field input[type=time], .acf-field input[type=url], .acf-field input[type=week], .acf-field textarea, .acf-field select {
    padding: 2px 0px;
    font-size: 12px;
}
.acf-field[data-name=date] label {
    display: none;
}

.acf-field[data-name=date] input {
    font-family: "AmaticSC";
    font-size: 16px;
    font-weight: bold !important;
    color: var(--blue_1);
}
.acf-field textarea {
    border-color: var(--bg_1) !important;
    background: var(--bg_1) !important;
    padding: 6px 6px;
    outline: none;
    field-sizing: content;
    min-height: 25px;
    overflow-y: hidden;
    color: var(--blue_1);
    font-family: "NewsCycle", sans-serif;
    font-size: 13px;
}
.acf-field p.description {
    margin-bottom: 5px !important;
}

.acf-range-wrap input[type=number] {
    top: -44px;
    right: 0;
}
.acf-fields > .acf-field {
    border-top-color: white;
}
.acf-field.acf-field-repeater.acf-field-6839ce08ef503 {
    padding: 0;
}
.text_section {
    background: var(--blue_4);
    padding: 12px 18px;
    margin-bottom: 20px;
    margin-top: 20px;
    border-radius: 6px;
}

.container.single .content .text_section h3 {
    margin-bottom: 10px;
    margin-top: 3px;
    font-size: 17px;
    font-family: "NewsCycle", sans-serif;
    font-weight: normal;
}
.acf-repeater > table tbody {
    display: flex;
    flex-direction: column-reverse;
    gap: 10px;
}

.acf-repeater > table tbody .acf-row {
    display: flex;
    flex-grow: 1;
    align-items: stretch;
    flex-direction: column;
    position: relative;
    border: 1px solid var(--blue_2);
    padding-top: 5px;
}

.acf-repeater > table tbody .acf-row-handle.remove {
    position: absolute;
    left: -8px;
    top: 9px;
    border: none;
    padding: 0;
    background: white !important;
    width: 14px;
    height: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.acf-repeater > table tbody .acf-row.-collapsed .acf-row-handle.remove {
    top: 4px;
}
.acf-icon:before {
    content: "\e928";
    font-family: 'icomoon' !important;
}

.acf-icon.-collapse:before {
    content: "\e92b" !important;
    font-family: 'icomoon' !important;
    margin: 0;
}

.-collapsed .acf-icon.-collapse:before {
    content: "\e928" !important;
}
.acf-repeater > table tbody .acf-row-handle.remove > a {
    display: none !important;
}
.acf-icon.-minus:before {
    content: "\e905";
    font-family: 'icomoon' !important;
    opacity: 0.5;
    display: block;
    width: max-content;
    height: max-content;
}
.acf-repeater > table tbody .acf-row-handle.remove > a.acf-icon.-minus.small.acf-js-tooltip {
    display: block !important;
    border: none;
    margin: 0;
    width: 100%;
    height: 100%;
}
.acf-icon.-minus:before {
    content: "\e905";
    font-family: 'icomoon' !important;
    opacity: 0.5;
}
.acf-repeater .acf-row-handle.order {
    display: flex;
    flex-direction: row-reverse;
    align-items: center;
    justify-content: space-between;
    border: none;
    width: 100%;
    padding: 0;
}

.acf-repeater .acf-row-handle .acf-icon {
    display: block;
    position: initial;
    flex-shrink: 0;
    margin: 0;
    border: none;
    margin-right: 9px;
}

.acf-repeater .acf-row-handle.order .acf-row-number {
    display: block;
    margin-left: 9px;
}

.acf-repeater .acf-row-handle.order + td {
    border: none;
}

.acf-repeater > table {
    border: none;
}

[data-name="ne_kuru"] > .acf-label > label {
    font-size: 26px;
    margin-bottom: 9px !important;
}


.acf-actions {
    position: absolute;
    top: -37px;
    right: 0;
}

.acf-repeater {
    position: relative;
}

.acf-repeater > .acf-actions .acf-button {
    padding: 6px 12px 8px;
    margin: 0;
}

.acf-repeater > table tbody .acf-row.-collapsed {
    padding-top: 0;
}

.acf-repeater > table tbody .acf-row.-collapsed .acf-row-handle.order + td {
    display: none;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Обработчик клика на заголовок
    $('.statistika_po_dnyam .title').click(function() {
        // Находим родительский блок statistika_po_dnyam
        var $statBlock = $(this).closest('.statistika_po_dnyam');
        
        // Переключаем класс hide
        $statBlock.toggleClass('hide');

    });
});
</script>


<script>
jQuery(document).ready(function($) {
    // Функция для установки текущей даты в поле
    function setCurrentDateToField($input) {
        if ($input.length && !$input.val()) {
            var now = new Date();
            var formattedDate = now.getFullYear() + '-' + 
                               String(now.getMonth() + 1).padStart(2, '0') + '-' + 
                               String(now.getDate()).padStart(2, '0') + ' ' + 
                               String(now.getHours()).padStart(2, '0') + ':' + 
                               String(now.getMinutes()).padStart(2, '0') + ':' + 
                               String(now.getSeconds()).padStart(2, '0');
            
            $input.val(formattedDate).trigger('change');
            return true;
        }
        return false;
    }
    
    // Устанавливаем дату для уже существующих пустых полей
    $('.acf-field-date-time-picker input[type="text"]').each(function() {
        setCurrentDateToField($(this));
    });
    
    // Отслеживаем клик по кнопке "Добавить"
    $(document).on('click', '.acf-repeater-add-row', function(e) {
        var $button = $(this);
        var $repeater = $button.closest('.acf-repeater');
        
        // Ждем 500ms для гарантии, что строка добавилась
        setTimeout(function() {
            // Ищем последнюю добавленную строку
            var $lastRow = $repeater.find('.acf-row:not(.acf-clone)').last();
            
            // Ищем в ней поле даты
            var $dateInput = $lastRow.find('.acf-field-date-time-picker input[type="text"]');
            
            // Устанавливаем текущую дату
            setCurrentDateToField($dateInput);
        }, 500);
    });
});
</script>


<script>
jQuery(document).ready(function($) {
    
    // Вместо этого - сворачиваем только существующие записи с датой
    $('.acf-repeater .acf-table .acf-row').each(function() {
        var $row = $(this);
        var $dateInput = $row.find('.acf-field-date-time-picker input[type="text"]');
        
        // Если поле даты заполнено - сворачиваем
        if ($dateInput.val()) {
            $row.addClass('-collapsed');
        } else {
            // Если пустое - оставляем открытым и устанавливаем текущую дату
            $row.removeClass('-collapsed');
            
            var now = new Date();
            var formattedDate = now.getFullYear() + '-' + 
                               String(now.getMonth() + 1).padStart(2, '0') + '-' + 
                               String(now.getDate()).padStart(2, '0') + ' ' + 
                               String(now.getHours()).padStart(2, '0') + ':' + 
                               String(now.getMinutes()).padStart(2, '0') + ':' + 
                               String(now.getSeconds()).padStart(2, '0');
            
            $dateInput.val(formattedDate).trigger('change');
        }
    });
    
    // При добавлении новой записи - автоматически устанавливаем дату
    $(document).on('click', '.acf-repeater-add-row', function() {
        setTimeout(function() {
            // Находим последнюю добавленную строку
            var $lastRow = $('.acf-repeater .acf-table .acf-row:not(.acf-clone)').last();
            
            // Устанавливаем текущую дату
            var $dateInput = $lastRow.find('.acf-field-date-time-picker input[type="text"]');
            if ($dateInput.length && !$dateInput.val()) {
                var now = new Date();
                var formattedDate = now.getFullYear() + '-' + 
                                   String(now.getMonth() + 1).padStart(2, '0') + '-' + 
                                   String(now.getDate()).padStart(2, '0') + ' ' + 
                                   String(now.getHours()).padStart(2, '0') + ':' + 
                                   String(now.getMinutes()).padStart(2, '0') + ':' + 
                                   String(now.getSeconds()).padStart(2, '0');
                
                $dateInput.val(formattedDate).trigger('change');
            }
            
            // Оставляем новую строку открытой
            $lastRow.removeClass('-collapsed');
        }, 400);
    });
});
</script>


<script>
jQuery(document).ready(function($) {
    $('.tech_section .title').click(function() {
        var $item = $(this).closest('.item');

        // Проверяем, есть ли уже открытый элемент
        var isOpen = $item.hasClass('open');

        // Закрываем все
        $('.tech_section .item').removeClass('open').find('.text').slideUp();

        // Если кликнули по закрытому, открываем его и добавляем класс
        if (!isOpen) {
            $item.addClass('open');
            $item.find('.text').slideDown();
        }
        // Иначе - оставляем закрытым (уже закрыли выше)
    });
});
</script>




<script type="text/javascript">
// Передаем данные из PHP в JavaScript
var timerData = <?php echo json_encode($js_data); ?>;
</script>


<?php } else { ?>
<?php get_template_part('inc/login_form'); ?>
<?php }?>
</div></div>



	

<?php get_footer(); ?>