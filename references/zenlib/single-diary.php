<?php
require_once get_template_directory() . '/inc/diary-quiz-functions.php';

list( $dq_error, $dq_posted ) = dq_handle_post( get_queried_object_id() );
?>
<?php get_header(); ?>
<div class="container single">

<?php 
$the_ID = $post->ID;
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id($the_ID), 'medium' );
		if( $thumb ){
			$url = $thumb['0'];
		} else {
			$url = "https://zenlib.iqblog.ru/wp-content/uploads/2025/05/freepik__enhance__53423.jpeg";
		}
	echo '<div class="thumbnail" style="background-image:url(' . $url . ')">';
	if ( is_user_logged_in() ) { echo '<a href="' . get_edit_post_link($post->ID) . '" class="edit_link"><span class="icon-Edit_2"></span></a><a href="https://zenlib.iqblog.ru/new-diary/" class="button plus"></a>'; }
	echo '</div>';
	
$menstruacziya = get_field('menstruacziya');
$oczenka_dnya = get_field('oczenka_dnya');
$day_color = get_field('color');
if (!$day_color) { $day_color = '#f1f2f4'; }
 ?>

<div class="content">

<?php if ( is_user_logged_in() ) { ?>


<div class="breadcrumbs">
<a href="https://zenlib.iqblog.ru/diary/">Дневник</a>
<span class="icon-arrow-left"></span>
<a href="<?php echo home_url(); ?>/edit_diary/?utm_postid=<?php echo $post->ID; ?>"> Редактировать</a>
</div>

<div class="page_title">
<div class="left">
<?php if ($menstruacziya) {echo '<div class="menstruacziya"></div>';} ?>
<h1><?php the_title(); ?></h1>
<div class="day_color" style="background: <?php echo $day_color; ?>"><div class="oczenka_dnya"><?php echo $oczenka_dnya; ?></div></div>
</div>

<div class="prev_next">
<?php
global $post;
// Предыдущая запись
$args_prev = array(
    'post_type' => 'diary',
    'posts_per_page' => 1,
    'orderby' => 'date',
    'order' => 'DESC',
    'date_query' => array(
        array(
            'before' => get_the_date('Y-m-d H:i:s', $post->ID),
            'inclusive' => false,
        ),
    ),
    'post__not_in' => array($post->ID),
);
$prev_query = new WP_Query($args_prev);
if ( $prev_query->have_posts() ) {
    $prev_post = $prev_query->posts[0];
    $prev_link = get_permalink($prev_post);
    echo '<a href="' . esc_url($prev_link) . '"><span class="icon-arrow-left"></span></a>';
} else {
    echo '<div><span class="icon-arrow-left"></span></div>';
}


// Следующая запись
$args_next = array(
    'post_type' => 'diary',
    'posts_per_page' => 1,
    'orderby' => 'date',
    'order' => 'ASC',
    'date_query' => array(
        array(
            'after' => get_the_date('Y-m-d H:i:s', $post->ID),
            'inclusive' => false,
        ),
    ),
    'post__not_in' => array($post->ID),
);
$next_query = new WP_Query($args_next);
if ( $next_query->have_posts() ) {
    $next_post = $next_query->posts[0];
    $next_link = get_permalink($next_post);
    echo '<a href="' . esc_url($next_link) . '"><span class="icon-arrow-right"></span></a>';
} else {
    echo '<div><span class="icon-arrow-right"></span></div>';
}
?>
</div>
</div>

<?php 
$zapis_sobytie = get_field('zapis_sobytie');
if ( $zapis_sobytie == 'zapis' ) {	

$min_val = 1.5;
$day_color = get_field('color');
$words = get_field('words');
$oczenka_dnya = get_field('oczenka_dnya');
if ( $oczenka_dnya > 0 ) { $oczenka_dnya = '+' . $oczenka_dnya; }

} else if ( $zapis_sobytie == 'checkpoint' ) {
	$dq_prev = dq_prev_plan( $post->ID );
	if ( $dq_prev ) {
?>
	<div class="last-checkpoint-plan">
		<h3>📋 План с прошлого чекпойнта <a href="<?php echo esc_url( $dq_prev['edit'] ); ?>" class="edit_link"><span class="icon-Edit_2"></span></a></h3>
		<div class="plan-content"><?php echo $dq_prev['html']; ?></div>
	</div>
<?php
	}
}
 ?>
<div class="words"><?php if ($words) { foreach ($words as $word) { echo '<span>#' . esc_html($word) . '</span>';} }?></div>



<?php if (have_posts()) : while (have_posts()) : the_post(); ?>

<?php 
$zapis_sobytie = get_field('zapis_sobytie');
if ( $zapis_sobytie != 'sobytie' ) {

$maniya = get_field('maniya');
if ( isset($maniya) ) {
if ( $maniya > 0 ) { $maniya_width=20*$maniya; $maniya_text=$maniya . '/5'; $maniya_style='red';} else {  $maniya_width=$min_val; $maniya_text='Нет'; $maniya_style='green';}}

$depressiya = get_field('depressiya');
if ( isset($depressiya) ) {
if ( $depressiya > 0 ) { $depressiya_width=20*$depressiya;  $depressiya_text=$depressiya . '/5'; $depressiya_style='red';} else {  $depressiya_width=$min_val;  $depressiya_text='Нет'; $depressiya_style='green'; }}

$trevozhnost = get_field('trevozhnost');
if ( isset($trevozhnost) ) {
if ( $trevozhnost > 0 ) { $trevozhnost_width=10*$trevozhnost;  $trevozhnost_text=$trevozhnost . '/10'; $trevozhnost_style='red';} else {  $trevozhnost_width=$min_val; $trevozhnost_text='Нет'; $trevozhnost_style='green';}}


$plana_dnya = get_field('plana_dnya');
if ( isset($plana_dnya) ) {
if ( $plana_dnya > 0 ) { $plana_dnya_width=$plana_dnya; } else {  $plana_dnya_width=$min_val; $plana_dnya=0; }
$plana_dnya_style='red';
if ( $plana_dnya >= 50 ) {$plana_dnya_style='green';}
if ( $plana_dnya >= 65 ) {$plana_dnya_style='super';}
}
else { $plana_dnya = '-'; $plana_dnya_width=$min_val; $plana_dnya_style='green';}





$ezhednevnoe_total = 0;
$ezhednevnoe_count = 0;
$ezhednevnoe_group_field = get_field('ezhednevnoe');
if ($ezhednevnoe_group_field) {
    $sub_fields = ['utro', 'den', 'vecher'];    
    foreach ($sub_fields as $field_name) {
        if (isset($ezhednevnoe_group_field[$field_name])) {
            $selected_values = $ezhednevnoe_group_field[$field_name];
            $field_object = get_field_object('ezhednevnoe_' . $field_name);            
            if ($field_object && isset($field_object['choices'])) {
                $all_choices = $field_object['choices'];
                $total_options = count($all_choices);
                $selected_count = is_array($selected_values) ? count($selected_values) : 0;
                $ezhednevnoe_total += $total_options;
                $ezhednevnoe_count += $selected_count;
            }
        }
    }    
    $ezhednevnoe_width = $ezhednevnoe_total > 0 ? $ezhednevnoe_count * 100 / $ezhednevnoe_total : $min_val;	
	$ezhednevnoe_style='red';
	if ( $ezhednevnoe_width >= 60 ) {$ezhednevnoe_style='green';}
	if ( $ezhednevnoe_width >= 80 ) {$ezhednevnoe_style='super';}
	$ezhednevnoe_text = $ezhednevnoe_count . '/' . $ezhednevnoe_total;
} else { $ezhednevnoe_text='-'; $ezhednevnoe_style='green'; $ezhednevnoe_width=$min_val;}


$nastroenie = get_field('nastroenie');
if ( isset($nastroenie) ) {
	$nastroenie = $nastroenie + 5;
	$nastroenie_text=$nastroenie . '/10';
	$nastroenie_width=10*abs($nastroenie);
	if ( $nastroenie < 5 || $nastroenie > 9 ) { $nastroenie_style='red';} 
	else if ( $nastroenie >= 5 && $nastroenie < 8 ) { $nastroenie_style='super';} 
	else { $nastroenie_style='green';}} else { $nastroenie_text = '-'; $nastroenie_width=$min_val; $nastroenie_style='green';}
	
$energiya = get_field('energiya');
if ( isset($energiya) ) {
	$energiya = $energiya + 5;
	$energiya_text=$energiya . '/10';
	$energiya_width=10*abs($energiya);
	if ( $energiya >= 5 && $energiya < 8 ) { $energiya_style='super';} 
	else if ( $energiya < 5 && $energiya < 3 ) { $energiya_style='green';} 
	else { $energiya_style='red';}} else { $energiya_text = '-'; $energiya_style='green'; $energiya_width=$min_val;}
	
$prinyatie_reshenij = get_field('prinyatie_reshenij');
if ( isset($prinyatie_reshenij) ) {
	if ( $prinyatie_reshenij == -2 ) { $prinyatie_reshenij_text='Трудно решать'; $prinyatie_reshenij_width=20; $prinyatie_reshenij_style='red';}
	else if ( $prinyatie_reshenij == -1 ) { $prinyatie_reshenij_text='Не хочется решать'; $prinyatie_reshenij_width=40; $prinyatie_reshenij_style='red';}
	else if ( $prinyatie_reshenij == 0 ) { $prinyatie_reshenij_text='Всё ок'; $prinyatie_reshenij_width=60; $prinyatie_reshenij_style='super';}
	else if ( $prinyatie_reshenij == 1 ) { $prinyatie_reshenij_text='Легкие решения'; $prinyatie_reshenij_width=80; $prinyatie_reshenij_style='green';}
	else { $prinyatie_reshenij_text='Импульсивные поступки'; $prinyatie_reshenij_width=100; $prinyatie_reshenij_style='red';}
	} else { $prinyatie_reshenij_text = '-'; $prinyatie_reshenij_style='green'; $prinyatie_reshenij_width=$min_val;}



$pitanie = get_field('pitanie');
if ( isset($pitanie) ) {
    $appetit = isset($pitanie['appetit']) ? $pitanie['appetit'] : null;
    $chto_ela = isset($pitanie['chto_ela']) ? $pitanie['chto_ela'] : null;
	
    $pitanie_width =$min_val;
	$pitanie_style = 'green';
	$appetit_text = '';
	$chto_ela_text = '';
	
	if ($appetit  == '-2' ) { $appetit_text = 'Забыла про еду, '; } 
	else if ($appetit  == '-1' ) { $appetit_text = 'Ела через силу, '; } 
	else if ($appetit  == '0' ) { $appetit_text = 'Нормальный аппетит, '; } 
	else { $appetit_text = 'Много ела, '; } 
	
	if ($chto_ela  == '-2' ) { $chto_ela_text = 'ничего не ела'; } 
	else if ($chto_ela  == '-1' ) { $chto_ela_text = 'ела что попало'; } 
	else if ($chto_ela  == '0' ) { $chto_ela_text = 'нормальная еда'; } 
	else { $chto_ela_text = 'ЗОЖ'; } 
	
	if ($appetit == '-2' || $chto_ela== '-2') { $pitanie_style = 'red'; $pitanie_width = $min_val; } 
	else if ($appetit == '-1' || $chto_ela== '-1') { $pitanie_style = 'red'; $pitanie_width = 33; } 
	else if ($appetit  == '0' || ($appetit  != '1' && $chto_ela >= 0) ) { $pitanie_style = 'super'; $pitanie_width = 100; }
	else { $pitanie_style = 'green'; $pitanie_width = 66; }
}


	



$chasy_sna = get_field('chasy_sna');
if ( isset($chasy_sna) ) {
	$chasy_sna_text = $chasy_sna . 'ч.';
	if ( $chasy_sna > 0 && $chasy_sna <= 6 ) { $chasy_sna_width=8.3*abs($chasy_sna); } else if ( $chasy_sna > 6 ) { $chasy_sna_width=8.3*abs($chasy_sna); } else {  $chasy_sna_width=$min_val; $chasy_sna=0; }
} else { $chasy_sna = '';}
	
$rezhim_dnya = get_field('rezhim_dnya');
if ( isset($rezhim_dnya) ) {
	if ($rezhim_dnya=="normal") { $rezhim_dnya_text = ', нормальный режим'; }
	else if ($rezhim_dnya=="bad") { $rezhim_dnya_text = ', сбитый режим'; }
	else if ($rezhim_dnya=="no") { $rezhim_dnya_text = ', без сна'; }
	else {$rezhim_dnya=$rezhim_dnya;} 
} else { $rezhim_dnya = '';}	
if ( $chasy_sna <= 5 || $chasy_sna > 9 || $rezhim_dnya == "bad" || $rezhim_dnya == "no"){
	$chasy_sna_style = 'red';
} else if ( $rezhim_dnya == "normal") {
	$chasy_sna_style = 'super';
} else {
	$chasy_sna_style = 'green';
}



$rabota = get_field('rabota');
if ($rabota){
    $obyom_raboty = isset($rabota['obyom_raboty']) ? $rabota['obyom_raboty'] : null;
    $produktovnost = isset($rabota['produktivnost']) ? $rabota['produktivnost'] : null;
    
	if ($produktovnost  == 'zero' || ($obyom_raboty != 'didnt' && $produktovnost  == 'didnt')) { $rabota_style = 'red'; } else { $rabota_style = 'green'; }
	if ($produktovnost  == 'excellent') { $rabota_text = 'Высокая продуктивность'; $rabota_width = 100; $rabota_style = 'super';} 
	else if ($produktovnost  == 'worked') { $rabota_text = 'Хорошая продуктивность'; $rabota_width = 66; $rabota_style = 'super';} 
	else if ($produktovnost  == 'difficulty') { $rabota_text = 'Работала через силу'; $rabota_width = 33;} 
	else if ($produktovnost  == 'zero') { $rabota_text = 'Не смогла'; $rabota_width =$min_val;} 
	else if ($produktovnost  == 'zero') { $rabota_text = 'Не работала'; $rabota_width =$min_val;} 
	else { $rabota_text = '-'; $rabota_width =$min_val; $rabota_style = 'red';}
	
	if ($obyom_raboty  == 'didnt' && $produktovnost  == 'didnt') { $rabota_text = 'Отдых'; $rabota_width =$min_val; $rabota_style = 'green';} 
} else {$rabota_text = '-'; $rabota_width =$min_val; $rabota_style = 'red';}



$fizra = get_field('fizra');
if ($fizra){
    $fizra_labels = [];
	foreach ($fizra as $item){
	$fizra_labels[] = isset($item['label']) ? $item['label'] : $item['value'];
	}
    $fizra_count = count($fizra_labels);
} else {    
    $fizra_labels = ['Нет']; $fizra_count = 0;
}
if ($fizra_count == 1) {
	$fizra_style = "green";
	$fizra_width = 50;
} else if ($fizra_count > 1) {
	$fizra_style = "super";
	$fizra_width = 100;
} else {
	$fizra_style = "red";
	$fizra_width =$min_val;
}


$priznaki_manii = get_field('priznaki_manii');
if ($priznaki_manii){
    $priznaki_manii_text = [];
	foreach ($priznaki_manii as $priznak_manii){
	$priznaki_manii_text[] = isset($priznak_manii['label']) ? $priznak_manii['label'] : $priznak_manii['value'];
	}
    $priznaki_manii_count = count($priznaki_manii_text);
} else {    
    $priznaki_manii_text = ['Нет']; $priznaki_manii_count = 0; $priznaki_manii_width =$min_val;
}
if ($priznaki_manii_count >= 4) {
	$priznaki_manii_style = "red";
	$priznaki_manii_width = 100;
} else if ($priznaki_manii_count == 3 ) {
	$priznaki_manii_style = "red";
	$priznaki_manii_width = 50;
} else if ($priznaki_manii_count == 2 ) {
	$priznaki_manii_style = "red";
	$priznaki_manii_width = 25;
} else if ($priznaki_manii_count == 1 ) {
	$priznaki_manii_style = "green";
	$priznaki_manii_width = 10;
} else {
	$priznaki_manii_style = "green";
	$priznaki_manii_width =$min_val;
}

$priznaki_depressii = get_field('priznaki_depressii');
if ($priznaki_depressii){
    $priznaki_depressii_text = [];
	foreach ($priznaki_depressii as $priznak_depressii){
	$priznaki_depressii_text[] = isset($priznak_depressii['label']) ? $priznak_depressii['label'] : $priznak_depressii['value'];
	}
    $priznaki_depressii_count = count($priznaki_depressii_text);
} else {    
    $priznaki_depressii_text = ['Нет']; $priznaki_depressii_count = 0; $priznaki_depressii_width =$min_val;
}
if ($priznaki_depressii_count >= 4) {
	$priznaki_depressii_style = "red";
	$priznaki_depressii_width = 100;
} else if ($priznaki_depressii_count == 3 ) {
	$priznaki_depressii_style = "red";
	$priznaki_depressii_width = 50;
} else if ($priznaki_depressii_count == 2 ) {
	$priznaki_depressii_style = "red";
	$priznaki_depressii_width = 25;
} else if ($priznaki_depressii_count == 1 ) {
	$priznaki_depressii_style = "green";
	$priznaki_depressii_width = 10;
} else {
	$priznaki_depressii_style = "green";
	$priznaki_depressii_width =$min_val;
}






$triggery = get_field('triggery');
if ($triggery){
    $triggery_text = [];
	foreach ($triggery as $trigger){
	$triggery_text[] = isset($trigger['label']) ? $trigger['label'] : $trigger['value'];
	}
    $triggery_count = count($triggery_text);
} else {    
    $triggery_text = ['Нет']; $triggery_count = 0; $triggery_width =$min_val;
}
if ($triggery_count == 1) {
	$triggery_style = "red";
	$triggery_width = 33;
} else if ($triggery_count == 2 ) {
	$triggery_style = "red";
	$triggery_width = 66;
} else if ($triggery_count > 2 ) {
	$triggery_style = "red";
	$triggery_width = 100;
} else {
	$triggery_style = "green";
	$triggery_width =$min_val;
}



$selfhelp = get_field('selfhelp');
if ($selfhelp){
    $selfhelp_text = [];
	foreach ($selfhelp as $item){
	$selfhelp_text[] = isset($item['label']) ? $item['label'] : $item['value'];
	}
    $selfhelp_count = count($selfhelp_text);
} else {    
    $selfhelp_text = ['Нет']; $selfhelp_count = 0; $selfhelp_width =$min_val;
}
$selfhelp_style = 'green';
if ($selfhelp_count == 1) {
	$selfhelp_width = 33;
} else if ($selfhelp_count == 2 ) {
	$selfhelp_width = 66;
	$selfhelp_style = 'super';
} else if ($selfhelp_count > 2 ) {
	$selfhelp_width = 100;
	$selfhelp_style = 'super';
} else {
	$selfhelp_width =$min_val;
}





/* ---------- Статистика дня (новый вид): подготовка данных ---------- */
$ds_num = function ( $v ) {
	return is_numeric( $v ) ? (float) $v : null;
};
$ds_list = function ( $arr, $field = 'label' ) {
	$out = array();
	if ( is_array( $arr ) ) {
		foreach ( $arr as $i ) {
			$out[] = is_array( $i ) ? ( isset( $i[ $field ] ) ? $i[ $field ] : $i['value'] ) : $i;
		}
	}
	return $out;
};
$ds_sign = function ( $v ) {
	$v = 0 + $v;
	return ( $v > 0 ? '+' : ( $v < 0 ? '−' : '' ) ) . str_replace( '.', ',', abs( $v ) );
};
$ds_lower = function ( $s ) {
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s ) : $s;
};
$ds_ucfirst = function ( $s ) {
	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 ) : $s;
};
$ds_chips = function ( $items, $mod = '' ) {
	if ( empty( $items ) ) {
		return '<span class="ds-none">нет</span>';
	}
	$h = '';
	foreach ( $items as $t ) {
		$h .= '<span class="ds-chip ' . $mod . '">' . esc_html( $t ) . '</span>';
	}
	return $h;
};
/* шкала-шаги: $tones — тон каждого шага (norm | good | warn | bad) */
$ds_steps = function ( $labels, $active, $tones ) {
	$h = '<div class="ds-steps">';
	$i = 0;
	foreach ( $labels as $l ) {
		$cls = $i === $active ? 'on is-' . $tones[ $i ] : '';
		$h  .= '<i class="' . $cls . '" title="' . esc_attr( $l ) . '"></i>';
		$i++;
	}
	return $h . '</div>';
};

// Полюса
$ds_dep       = (int) $ds_num( get_field( 'depressiya' ) );
$ds_man       = (int) $ds_num( get_field( 'maniya' ) );
$ds_dep_raw   = get_field( 'priznaki_depressii' );
$ds_dep_signs = $ds_list( $ds_dep_raw );
$ds_dep_vals  = $ds_list( $ds_dep_raw, 'value' );
$ds_man_signs = $ds_list( get_field( 'priznaki_manii' ) );
$ds_nrm_signs = $ds_list( get_field( 'priznaki_norm' ) );

// Ось спад — норма — подъём (коридор нормы 40–75%)
$ds_decisions = array( -2 => 'трудно решать', -1 => 'не хочется решать', 0 => 'всё ок', 1 => 'лёгкие решения', 2 => 'импульсивные поступки' );
$ds_axis      = array();
$ds_val       = array();
foreach ( array(
	array( 'nastroenie', 'Настроение', 5 ),
	array( 'energiya', 'Энергия', 5 ),
	array( 'skorost', 'Скорость', 5 ),
	array( 'prinyatie_reshenij', 'Решения', 2 ),
) as $row ) {
	list( $key, $label, $max ) = $row;
	$v              = $ds_num( get_field( $key ) );
	$ds_val[ $key ] = $v;
	$item           = array( 'label' => $label, 'pos' => null, 'zone' => 'none', 'text' => '—', 'note' => '' );
	if ( $v !== null ) {
		$pos          = max( 0, min( 100, ( $v + $max ) / ( 2 * $max ) * 100 ) );
		$item['pos']  = $pos;
		$item['zone'] = $pos < 40 ? 'low' : ( $pos > 75 ? 'high' : 'norm' );
		$item['text'] = $ds_sign( $v );
		if ( $key === 'prinyatie_reshenij' && isset( $ds_decisions[ (int) $v ] ) ) {
			$item['note'] = $ds_decisions[ (int) $v ];
		}
	}
	$ds_axis[] = $item;
}

// Тревожность (0–10, норма 0–3)
$ds_anx      = (int) $ds_num( get_field( 'trevozhnost' ) );

// Сон
$ds_sleep        = $ds_num( get_field( 'chasy_sna' ) );
$ds_regime       = get_field( 'rezhim_dnya' );
$ds_regime_names = array( 'normal' => 'нормальный режим', 'bad' => 'сбитый режим', 'no' => 'без сна' );
$ds_sleep_state  = 'ok';
if ( ( $ds_sleep !== null && ( $ds_sleep <= 5 || $ds_sleep > 9 ) ) || in_array( $ds_regime, array( 'bad', 'no' ), true ) ) {
	$ds_sleep_state = 'bad';
} elseif ( $ds_regime === 'normal' ) {
	$ds_sleep_state = 'good';
}
$ds_sleep_txt = $ds_sleep !== null ? str_replace( '.', ',', 0 + $ds_sleep ) . ' ч' : '—';

/* Сон и тревожность на общей оси (коридор нормы 40–75%, центр — 50%) */
$ds_axis_pos = function ( $pos ) {
	return array( 'pos' => $pos, 'zone' => $pos < 40 ? 'low' : ( $pos > 75 ? 'high' : 'norm' ) );
};
// сон: слева направо от «нет сна» к «пересыпу»; норма 6–9 ч (7,5 ч — центр шкалы)
$ds_sleep_row = array( 'label' => 'Сон', 'pos' => null, 'zone' => 'none', 'text' => $ds_sleep_txt, 'note' => $ds_regime_names[ $ds_regime ] ?? '' );
if ( $ds_sleep !== null ) {
	if ( $ds_sleep <= 6 ) {
		$p = $ds_sleep / 6 * 40;
	} elseif ( $ds_sleep <= 9 ) {
		$p = 40 + ( $ds_sleep - 6 ) / 3 * 35;
	} else {
		$p = min( 100, 75 + ( $ds_sleep - 9 ) / 6 * 25 );
	}
	$ds_sleep_row = array_merge( $ds_sleep_row, $ds_axis_pos( $p ) );
}
// тревожность: 0 — центр, 0–3 → 50–75%, 4–10 → 75–100%
$ds_anx_row = array_merge(
	array( 'label' => 'Тревожность', 'text' => $ds_anx . '/10', 'note' => 'норма 0–3' ),
	$ds_axis_pos( $ds_anx <= 3 ? 50 + $ds_anx * 25 / 3 : 75 + ( $ds_anx - 3 ) * 25 / 7 )
);
$ds_axis_rows = array_merge( $ds_axis, array( $ds_sleep_row, $ds_anx_row ) );

// Питание
$ds_food       = get_field( 'pitanie' );
$ds_app        = ( is_array( $ds_food ) && is_numeric( $ds_food['appetit'] ?? null ) ) ? (int) $ds_food['appetit'] : null;
$ds_eat        = ( is_array( $ds_food ) && is_numeric( $ds_food['chto_ela'] ?? null ) ) ? (int) $ds_food['chto_ela'] : null;
$ds_app_names  = array( -2 => 'Забыла про еду', -1 => 'Через силу', 0 => 'Нормальный', 1 => 'Много ела' );
$ds_eat_names  = array( -2 => 'Ничего', -1 => 'Что попало', 0 => 'Нормально', 1 => 'Разнообразно, полезно' );
$ds_app_tones  = array( 'bad', 'warn', 'norm', 'warn' );
$ds_eat_tones  = array( 'bad', 'warn', 'norm', 'good' );
$ds_food_state = 'ok';
if ( $ds_app !== null || $ds_eat !== null ) {
	if ( $ds_app < 0 || $ds_eat < 0 ) {
		$ds_food_state = 'bad';
	} elseif ( $ds_app === 0 && $ds_eat >= 0 ) {
		$ds_food_state = 'good';
	}
}

// Физра
$ds_sport       = $ds_list( get_field( 'fizra' ) );
$ds_sport_state = count( $ds_sport ) > 1 ? 'good' : ( count( $ds_sport ) === 1 ? 'ok' : 'bad' );

// Работа
$ds_work       = get_field( 'rabota' );
$ds_prod       = is_array( $ds_work ) ? ( $ds_work['produktivnost'] ?? null ) : null;
$ds_vol        = is_array( $ds_work ) ? ( $ds_work['obyom_raboty'] ?? null ) : null;
$ds_prod_names = array( 'zero' => 'Не смогла', 'difficulty' => 'Через силу', 'worked' => 'Нормальная', 'excellent' => 'Высокая' );
$ds_prod_tones = array( 'bad', 'warn', 'norm', 'good' );
$ds_vol_names  = array( 'vichodnoy' => 'Выходной', 'didnt' => 'Работы нет', 'difficulty' => 'Минимально необходимый', 'worked' => 'Нормальный режим', 'excellent' => 'Аврал' );
$ds_vol_tones  = array( 'good', 'norm', 'norm', 'norm', 'warn' );
$ds_vol_step   = isset( $ds_vol_names[ $ds_vol ] ) ? array_search( $ds_vol, array_keys( $ds_vol_names ), true ) : null;
$ds_work_step  = null;
$ds_work_text  = '—';
$ds_work_state = 'ok';
if ( $ds_prod === 'didnt' ) {
	$ds_rest       = in_array( $ds_vol, array( 'didnt', 'vichodnoy' ), true );
	$ds_work_text  = $ds_rest ? 'Отдых' : 'Не работала';
	$ds_work_state = $ds_rest ? 'ok' : 'bad';
} elseif ( isset( $ds_prod_names[ $ds_prod ] ) ) {
	$ds_work_step  = array_search( $ds_prod, array_keys( $ds_prod_names ), true );
	$ds_work_text  = $ds_prod_names[ $ds_prod ];
	$ds_work_state = in_array( $ds_prod, array( 'worked', 'excellent' ), true ) ? 'good' : ( $ds_prod === 'zero' ? 'bad' : 'ok' );
}

// План
$ds_plan       = $ds_num( get_field( 'plana_dnya' ) );
$ds_plan_state = $ds_plan === null ? 'ok' : ( $ds_plan >= 65 ? 'good' : ( $ds_plan >= 50 ? 'ok' : 'bad' ) );

// Ежедневное
$ds_daily       = get_field( 'ezhednevnoe' );
$ds_daily_obj   = get_field_object( 'ezhednevnoe' );
$ds_daily_done  = 0;
$ds_daily_total = 0;
$ds_daily_miss  = array();
foreach ( array( 'utro', 'den', 'vecher' ) as $k ) {
	$choices = array();
	if ( ! empty( $ds_daily_obj['sub_fields'] ) ) {
		foreach ( $ds_daily_obj['sub_fields'] as $sf ) {
			if ( $sf['name'] === $k && ! empty( $sf['choices'] ) ) {
				$choices = $sf['choices'];
			}
		}
	}
	if ( ! $choices ) {
		$fo      = get_field_object( 'ezhednevnoe_' . $k );
		$choices = ! empty( $fo['choices'] ) ? $fo['choices'] : array();
	}
	if ( ! $choices ) {
		continue;
	}
	$sel = ( is_array( $ds_daily ) && is_array( $ds_daily[ $k ] ?? null ) ) ? $ds_daily[ $k ] : array();
	foreach ( $choices as $val => $name ) {
		$ds_daily_total++;
		if ( in_array( $val, $sel ) ) {
			$ds_daily_done++;
		} else {
			$ds_daily_miss[] = $name;
		}
	}
}
$ds_daily_pct   = $ds_daily_total ? $ds_daily_done * 100 / $ds_daily_total : 0;
$ds_daily_state = $ds_daily_pct >= 80 ? 'good' : ( $ds_daily_pct >= 60 ? 'ok' : 'bad' );

// Триггеры / самопомощь
$ds_triggers = $ds_list( get_field( 'triggery' ) );
$ds_selfhelp = $ds_list( get_field( 'selfhelp' ) );

/* ---------- Краткая оценка ---------- */
$ds_bad  = array();
$ds_good = array();
$ds_todo = array();
$ds_risk = 0;
$ds_mood = $ds_val['nastroenie'];
$ds_enrg = $ds_val['energiya'];
$ds_spd  = $ds_val['skorost'];
$ds_dec  = $ds_val['prinyatie_reshenij'];

$ds_suicid  = in_array( 'suicidality', $ds_dep_vals, true );
$ds_up_side = $ds_man >= 2 || count( $ds_man_signs ) >= 2 || $ds_spd >= 3 || $ds_enrg >= 3 || (int) $ds_dec === 2;
$ds_dn_side = $ds_dep >= 2 || count( $ds_dep_signs ) >= 2 || ( $ds_mood !== null && $ds_mood <= -2 ) || ( $ds_enrg !== null && $ds_enrg <= -3 );

if ( $ds_suicid ) {
	$ds_bad[] = 'суицидальные мысли';
	$ds_risk += 3;
}
if ( $ds_dep ) {
	$ds_bad[] = 'депрессия ' . $ds_dep . '/5';
	$ds_risk += $ds_dep >= 3 ? 2 : 1;
}
if ( $ds_man ) {
	$ds_bad[] = 'мания ' . $ds_man . '/5';
	$ds_risk += $ds_man >= 3 ? 2 : 1;
}
if ( count( $ds_dep_signs ) >= 2 ) {
	$ds_bad[] = 'признаки депрессии: ' . $ds_lower( implode( ', ', $ds_dep_signs ) );
	$ds_risk++;
}
if ( count( $ds_man_signs ) >= 2 ) {
	$ds_bad[] = 'признаки мании: ' . $ds_lower( implode( ', ', $ds_man_signs ) );
	$ds_risk++;
}
if ( $ds_mood !== null && $ds_mood <= -2 ) {
	$ds_bad[] = 'сниженное настроение';
	$ds_risk++;
} elseif ( $ds_mood !== null && $ds_mood >= 3 ) {
	$ds_bad[] = 'приподнятое настроение';
	$ds_risk++;
}
if ( $ds_enrg !== null && $ds_enrg <= -3 ) {
	$ds_bad[] = 'мало энергии';
	$ds_risk++;
} elseif ( $ds_enrg !== null && $ds_enrg >= 3 ) {
	$ds_bad[] = 'избыток энергии';
	$ds_risk++;
}
if ( $ds_spd !== null && $ds_spd >= 3 ) {
	$ds_bad[] = 'ускорение';
	$ds_risk++;
} elseif ( $ds_spd !== null && $ds_spd <= -3 ) {
	$ds_bad[] = 'замедление';
	$ds_risk++;
}
if ( (int) $ds_dec === 2 ) {
	$ds_bad[] = 'импульсивные решения';
	$ds_risk++;
}
if ( $ds_anx >= 4 ) {
	$ds_bad[] = ( $ds_anx >= 7 ? 'сильная' : 'заметная' ) . ' тревога ' . $ds_anx . '/10';
	$ds_risk += $ds_anx >= 7 ? 2 : 1;
}
if ( $ds_sleep_state === 'bad' ) {
	$ds_bad[] = $ds_regime === 'no' ? 'ночь без сна' : ( $ds_sleep !== null && $ds_sleep > 9 ? 'пересып ' . $ds_sleep_txt : ( $ds_regime === 'bad' ? 'сбитый режим сна' : 'мало сна (' . $ds_sleep_txt . ')' ) );
	$ds_risk++;
}
if ( $ds_food_state === 'bad' ) {
	$ds_bad[] = 'питание сбито';
}
if ( count( $ds_triggers ) >= 2 ) {
	$ds_bad[] = 'несколько триггеров';
}

$ds_in_norm = array();
foreach ( $ds_axis as $a ) {
	if ( $a['zone'] === 'norm' ) {
		$ds_in_norm[] = $ds_lower( $a['label'] );
	}
}
if ( $ds_in_norm ) {
	$ds_good[] = implode( ', ', $ds_in_norm ) . ' в норме';
}
if ( ! $ds_dep && ! $ds_man ) {
	$ds_good[] = 'нет мании и депрессии';
}
if ( $ds_anx <= 3 ) {
	$ds_good[] = $ds_anx ? 'тревога низкая' : 'без тревоги';
}
if ( $ds_sleep_state === 'good' ) {
	$ds_good[] = 'сон ' . $ds_sleep_txt . ', режим в порядке';
}
if ( $ds_food_state === 'good' ) {
	$ds_good[] = 'нормальное питание';
}
if ( $ds_sport ) {
	$ds_good[] = 'физра: ' . implode( ', ', $ds_sport );
}
if ( $ds_plan !== null && $ds_plan >= 65 ) {
	$ds_good[] = 'план выполнен на ' . round( $ds_plan ) . '%';
}
if ( $ds_daily_total && $ds_daily_pct >= 80 ) {
	$ds_good[] = 'ежедневное почти всё';
}
if ( $ds_selfhelp ) {
	$ds_good[] = 'была самопомощь';
}
if ( count( $ds_nrm_signs ) >= 3 ) {
	$ds_good[] = count( $ds_nrm_signs ) . ' признаков нормы';
}

if ( $ds_suicid ) {
	$ds_todo[] = 'Суицидальные мысли — сегодня же связаться с врачом или близким человеком и открыть кризисный план.';
}
if ( $ds_up_side ) {
	$ds_todo[] = 'Снизить обороты: отложить покупки и важные решения, меньше стимуляции вечером.';
}
if ( $ds_sleep_state === 'bad' || ( $ds_up_side && $ds_regime !== 'normal' ) ) {
	$ds_todo[] = 'Выровнять сон: лечь в привычное время, без экранов за час до сна.';
}
if ( $ds_dn_side ) {
	$ds_todo[] = 'Маленькие шаги: одна простая задача, прогулка, еда по расписанию.';
}
if ( $ds_anx >= 5 ) {
	$ds_todo[] = 'Снять тревогу: дыхательная практика или техника саморегуляции.';
}
if ( $ds_triggers && ! $ds_selfhelp ) {
	$ds_todo[] = 'Были триггеры без самопомощи — выбрать одну технику и сделать её.';
}
if ( $ds_food_state === 'bad' ) {
	$ds_todo[] = 'Поесть нормально хотя бы 2–3 раза в день.';
}
if ( ! $ds_sport && ! $ds_up_side ) {
	$ds_todo[] = 'Добавить движение: хотя бы короткая прогулка.';
}
if ( $ds_dep >= 3 || $ds_man >= 3 ) {
	$ds_todo[] = 'Если состояние держится несколько дней — обсудить с врачом.';
}
if ( ! $ds_todo ) {
	$ds_todo[] = 'Сохранять текущий режим.';
}
$ds_todo = array_slice( array_unique( $ds_todo ), 0, 3 );

$ds_level = $ds_suicid || $ds_risk >= 6 ? 'bad' : ( $ds_risk >= 2 ? 'warn' : 'good' );
$ds_lead  = array(
	'good' => 'День в пределах нормы',
	'warn' => 'Есть сигналы, на которые стоит обратить внимание',
	'bad'  => 'Состояние требует внимания',
);

$podrobnosti = get_field('podrobnosti');
$statistika_v_dnevnike = get_field('statistika_v_dnevnike', 'option');
$statistika_open = '';
$statistika_arrow = 'dashicons dashicons-arrow-right';
$statistika_style='none';
if ( $statistika_v_dnevnike == 1 ) { $statistika_open = '-open'; $statistika_arrow = 'dashicons-arrow-down'; $statistika_style='block';}
?>
<nav class="dq-qnav" data-dq-nav aria-label="Шаги записи" hidden></nav>
<script>
(function () {
  var nav = document.querySelector('[data-dq-nav]');
  if (!nav) return;
  var STEPS = {
    plan:     ['Планирование', '<path d="M10 6h10M10 12h10M10 18h10"/><path d="M3.5 6l1.5 1.5L7.5 5M3.5 12l1.5 1.5 2.5-2.5M3.5 18l1.5 1.5 2.5-2.5"/>'],
    routine:  ['Рутина', '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>'],
    state:    ['Состояние', '<path d="M3 12h4l2.5-6 5 12 2.5-6H21"/>'],
    final:    ['Итоги дня', '<path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>'],
    event:    ['Событие', '<path d="M13 3L5 14h6l-1 7 8-11h-6z"/>'],
    cpReview: ['Итоги недели', '<path d="M5 21V4M5 4h12l-2.5 4.5L17 13H5"/>'],
    cpPlan:   ['План на неделю', '<rect x="4" y="5" width="16" height="15" rx="2.5"/><path d="M4 10h16M9 3v4M15 3v4"/>']
  };
  var built = '', label = null;
  document.addEventListener('dq:step', function (e) {
    var f = e.detail.flow, key = e.detail.key, sig = f.join();
    if (sig !== built) {
      built = sig;
      nav.innerHTML = f.map(function (k) {
        var s = STEPS[k] || [k, ''];
        return '<button type="button" class="dq-qnav__btn" data-go="' + k + '" title="' + s[0] + '" aria-label="' + s[0] + '"><svg viewBox="0 0 24 24" aria-hidden="true">' + s[1] + '</svg></button>';
      }).join('') + '<span class="dq-qnav__label" aria-live="polite"></span>';
      label = nav.querySelector('.dq-qnav__label');
      nav.hidden = f.length < 2;
    }
    nav.querySelectorAll('[data-go]').forEach(function (b) {
      var on = b.getAttribute('data-go') === key;
      b.classList.toggle('is-on', on);
      if (on) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current');
    });
    label.textContent = (STEPS[key] || [key])[0];
  });
  nav.addEventListener('click', function (e) {
    var b = e.target.closest('[data-go]');
    if (!b) return;
    document.dispatchEvent(new CustomEvent('dq:go', { detail: b.getAttribute('data-go') }));
  });
})();
</script>
<?php
if ( $zapis_sobytie == 'zapis' ) {
?>

<div class="statistika_accordion <?php echo $statistika_open; ?>">
<div class="title"><i class="acf-accordion-icon dashicons <?php echo $statistika_arrow; ?>"></i><label>Статистика</label></div>
<div class="accordion-content" style="display: <?php echo $statistika_style; ?>;">


<div class="statistics_day main_stat">
    <div class="item chasy_sna">
        <div class="label">Сон и режим <span><?php echo $chasy_sna_text; ?><?php echo $rezhim_dnya_text; ?></span></div>
        <div class="info"><div class="stat stat_center <?php echo $chasy_sna_style; ?>"><div class="num" style="width: <?php echo $chasy_sna_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Физра <span><?php if (!empty($fizra_labels)) { echo esc_html(implode(', ', $fizra_labels)); } ?></span></div>
        <div class="info"><div class="stat <?php echo $fizra_style; ?>"><div class="num" style="width: <?php echo $fizra_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Питание <span><?php echo $appetit_text . $chto_ela_text; ?></span></div>
        <div class="info"><div class="stat <?php echo $pitanie_style; ?>"><div class="num" style="width: <?php echo $pitanie_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Настроение <span><?php echo $nastroenie_text; ?></span></div>
        <div class="info"><div class="stat <?php echo $nastroenie_style; ?>"><div class="num" style="width: <?php echo $nastroenie_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Энергия <span><?php echo $energiya_text; ?></span></div>
        <div class="info"><div class="stat stat_center <?php echo $energiya_style; ?>"><div class="num" style="width: <?php echo $energiya_width; ?>%"></div></div></div>
	</div>
    <div class="item prinyatie_reshenij">
        <div class="label">Решения/импульсы <span><?php echo $prinyatie_reshenij_text; ?></span></div>
        <div class="info"><div class="stat stat_center <?php echo $prinyatie_reshenij_style; ?>"><div class="num" style="width: <?php echo $prinyatie_reshenij_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Тревожность <span><?php echo $trevozhnost_text; ?></span></div>
        <div class="info"><div class="stat <?php echo $trevozhnost_style; ?>"><div class="num" style="width: <?php echo $trevozhnost_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Сделано из запланированного <span><?php echo $plana_dnya; ?>%</span></div>
        <div class="info"><div class="stat <?php echo $plana_dnya_style; ?>"><div class="num" style="width: <?php echo $plana_dnya_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Сделано из ежедневного <span><?php echo $ezhednevnoe_text; ?></span></div>
        <div class="info"><div class="stat <?php echo $ezhednevnoe_style; ?>"><div class="num" style="width: <?php echo $ezhednevnoe_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Работа <span><?php echo $rabota_text; ?></span></div>
        <div class="info"><div class="stat <?php echo $rabota_style; ?>"><div class="num" style="width: <?php echo $rabota_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Мания <span><?php echo $maniya_text; ?></span></div>
        <div class="info"><div class="stat <?php echo $maniya_style; ?>"><div class="num" style="width: <?php echo $maniya_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Признаки мании <span><?php if (!empty($priznaki_manii_text)) { echo esc_html(implode(', ', $priznaki_manii_text)); } ?></span></div>
        <div class="info"><div class="stat <?php echo $priznaki_manii_style; ?>"><div class="num" style="width: <?php echo $priznaki_manii_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Депрессия <span><?php echo $depressiya_text; ?></span></div>
        <div class="info"><div class="stat <?php echo $depressiya_style; ?>"><div class="num" style="width: <?php echo $depressiya_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Признаки депрессии <span><?php if (!empty($priznaki_depressii_text)) { echo esc_html(implode(', ', $priznaki_depressii_text)); } ?></span></div>
        <div class="info"><div class="stat <?php echo $priznaki_depressii_style; ?>"><div class="num" style="width: <?php echo $priznaki_depressii_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Триггеры <span><?php if (!empty($triggery_text)) { echo esc_html(implode(', ', $triggery_text)); } ?></span></div>
        <div class="info"><div class="stat <?php echo $triggery_style; ?>"><div class="num" style="width: <?php echo $triggery_width; ?>%"></div></div></div>
	</div>
    <div class="item">
        <div class="label">Самопомощь <span><?php if (!empty($selfhelp_text)) { echo esc_html(implode(', ', $selfhelp_text)); } ?></span></div>
        <div class="info"><div class="stat  <?php echo $selfhelp_style; ?>"><div class="num" style="width: <?php echo $selfhelp_width; ?>%"></div></div></div>
	</div>
    <?php if ( $podrobnosti ) { ?>
	<div class="item">
        <div class="label">Описание дня</div>
        <div class="info text"><?php echo $podrobnosti;?></div>
	</div>
	<?php }?>
</div>

<div class="statistics_day main_stat ds">

	<div class="ds-brief is-<?php echo $ds_level; ?>">
		<p class="ds-brief-lead"><?php echo $ds_lead[ $ds_level ]; ?></p>
		<?php if ( $ds_bad ) { ?>
		<div class="ds-brief-row"><span class="ds-k">Тревожит</span><div><?php echo esc_html( $ds_ucfirst( implode( '; ', $ds_bad ) ) ); ?>.</div></div>
		<?php } ?>
		<?php if ( $ds_good ) { ?>
		<div class="ds-brief-row"><span class="ds-k">Хорошо</span><div><?php echo esc_html( $ds_ucfirst( implode( '; ', $ds_good ) ) ); ?>.</div></div>
		<?php } ?>
		<div class="ds-brief-row"><span class="ds-k">Стоит сделать</span><ul><?php foreach ( $ds_todo as $t ) { echo '<li>' . esc_html( $t ) . '</li>'; } ?></ul></div>
	</div>

	<section class="ds-sec">
		<h4 class="ds-h">Состояние</h4>

		<div class="ds-poles">
			<div class="ds-pole is-dep">
				<span class="ds-pole-num"><?php echo $ds_dep; ?></span>
				<div class="ds-pole-body">
					<span class="ds-pole-name">Депрессия</span>
					<div class="ds-seg"><?php for ( $i = 1; $i <= 5; $i++ ) { echo '<i' . ( $i <= $ds_dep ? ' class="on"' : '' ) . '></i>'; } ?></div>
				</div>
			</div>
			<div class="ds-pole is-man">
				<div class="ds-pole-body">
					<span class="ds-pole-name">Мания</span>
					<div class="ds-seg"><?php for ( $i = 1; $i <= 5; $i++ ) { echo '<i' . ( $i <= $ds_man ? ' class="on"' : '' ) . '></i>'; } ?></div>
				</div>
				<span class="ds-pole-num"><?php echo $ds_man; ?></span>
			</div>
			<div class="ds-signs is-dep"><?php echo $ds_chips( $ds_dep_signs, 'is-dep' ); ?></div>
			<div class="ds-signs is-man"><?php echo $ds_chips( $ds_man_signs, 'is-man' ); ?></div>
		</div>

		<div class="ds-axis">
			<div class="ds-row ds-row-scale">
				<span></span>
				<span class="ds-row-track"><em>спад</em><em class="n">норма</em><em>подъём</em></span>
				<span></span>
			</div>
			<?php foreach ( $ds_axis_rows as $a ) { ?>
			<div class="ds-row is-<?php echo $a['zone']; ?>">
				<span class="ds-row-name"><?php echo $a['label']; ?><?php if ( $a['note'] ) { echo '<small>' . esc_html( $a['note'] ) . '</small>'; } ?></span>
				<span class="ds-row-track">
					<?php if ( $a['pos'] !== null ) { ?>
					<i class="ds-dev" style="left: <?php echo min( 50, $a['pos'] ); ?>%; width: <?php echo abs( $a['pos'] - 50 ); ?>%"></i>
					<b class="ds-dot" style="left: <?php echo $a['pos']; ?>%"></b>
					<?php } ?>
				</span>
				<span class="ds-row-val"><?php echo $a['text']; ?></span>
			</div>
			<?php } ?>
		</div>

		<?php if ( $ds_nrm_signs ) { ?>
		<div class="ds-norm">
			<span class="ds-k">Признаки нормы</span>
			<div class="ds-signs"><?php echo $ds_chips( $ds_nrm_signs, 'is-good' ); ?></div>
		</div>
		<?php } ?>
	</section>

	<section class="ds-sec">
		<h4 class="ds-h">Тело и ритм</h4>
		<div class="ds-grid">
			<div class="ds-pair">
				<span class="ds-k">Аппетит</span><span class="ds-v"><?php echo $ds_app !== null ? $ds_app_names[ $ds_app ] : '—'; ?></span>
				<?php echo $ds_steps( $ds_app_names, $ds_app !== null ? $ds_app + 2 : null, $ds_app_tones ); ?>
			</div>
			<div class="ds-pair">
				<span class="ds-k">Что ела</span><span class="ds-v"><?php echo $ds_eat !== null ? $ds_eat_names[ $ds_eat ] : '—'; ?></span>
				<?php echo $ds_steps( $ds_eat_names, $ds_eat !== null ? $ds_eat + 2 : null, $ds_eat_tones ); ?>
			</div>
			<div class="ds-pair">
				<span class="ds-k">Продуктивность</span><span class="ds-v"><?php echo $ds_work_text; ?></span>
				<?php echo $ds_steps( $ds_prod_names, $ds_work_step === false ? null : $ds_work_step, $ds_prod_tones ); ?>
			</div>
			<div class="ds-pair">
				<span class="ds-k">Режим работы</span><span class="ds-v"><?php echo $ds_vol_names[ $ds_vol ] ?? '—'; ?></span>
				<?php echo $ds_steps( $ds_vol_names, $ds_vol_step === false ? null : $ds_vol_step, $ds_vol_tones ); ?>
			</div>
			<div class="ds-pair">
				<span class="ds-k">Физра</span><?php if ( ! $ds_sport ) { echo '<span class="ds-v">нет</span>'; } ?>
				<?php if ( $ds_sport ) { echo '<div class="ds-signs">' . $ds_chips( $ds_sport ) . '</div>'; } ?>
			</div>
		</div>
	</section>

	<section class="ds-sec">
		<h4 class="ds-h">Дела</h4>
		<div class="ds-grid">
			<div class="ds-pair">
				<span class="ds-k">Ежедневное</span><span class="ds-v"><?php echo $ds_daily_total ? $ds_daily_done . ' из ' . $ds_daily_total : '—'; ?></span>
				<div class="ds-bar is-<?php echo $ds_daily_state; ?>"><i style="width: <?php echo $ds_daily_pct; ?>%"></i></div>
				<?php if ( $ds_daily_total && $ds_daily_miss ) { ?><div class="ds-note">Не сделано: <?php echo esc_html( implode( ', ', $ds_daily_miss ) ); ?></div><?php } ?>
			</div>
			<div class="ds-pair">
				<span class="ds-k">Запланированное</span><span class="ds-v"><?php echo $ds_plan !== null ? round( $ds_plan ) . '%' : '—'; ?></span>
				<div class="ds-bar is-<?php echo $ds_plan_state; ?>"><i style="width: <?php echo (float) $ds_plan; ?>%"></i></div>
			</div>
		</div>
	</section>

	<section class="ds-sec">
		<h4 class="ds-h">Триггеры и опоры</h4>
		<div class="ds-grid ds-support">
			<div>
				<span class="ds-k">Давило</span>
				<div class="ds-signs"><?php echo $ds_chips( $ds_triggers, 'is-man' ); ?></div>
			</div>
			<div>
				<span class="ds-k">Помогло</span>
				<div class="ds-signs"><?php echo $ds_chips( $ds_selfhelp, 'is-good' ); ?></div>
			</div>
		</div>
	</section>

	<?php if ( $podrobnosti ) { ?>
	<section class="ds-sec">
		<h4 class="ds-h">Описание дня</h4>
		<div class="ds-text"><?php echo $podrobnosti; ?></div>
	</section>
	<?php } ?>

</div>


<div class="statistika_checkbox acf-true-false dark_checkbox">
<input type="checkbox" id="statistika_checkbox" <?php checked( get_field('statistika_v_dnevnike', 'option'), '1' ); ?> />
<label for="statistika_checkbox">Раскрывать статистику при загрузке страницы</label>
</div>



</div></div>
<?php } ?>
<?php } ?>

<?php get_template_part( 'inc/diary_quiz', null, array(
	'post_id'      => get_the_ID(),
	'state'        => dq_load_state( get_the_ID() ),
	'server_state' => $dq_posted,
	'error'        => $dq_error,
	'prev_plan'    => isset( $dq_prev ) ? $dq_prev : null,
) ); ?>

<?php endwhile; ?>
<?php endif; ?>

<?php get_template_part('inc/dairy_style'); ?>

<script>
// аккордеон статистики
jQuery(document).ready(function($) {
    $('.statistika_accordion .title').click(function() {
        var $accordion = $(this).closest('.statistika_accordion');
        $accordion.toggleClass('-open');
        $accordion.find('.accordion-content').slideToggle(300);
    });

    // чекбокс «раскрывать статистику»
    $('#statistika_checkbox').change(function() {
        $.post(ajaxurl, { action: 'save_statistika_setting', value: $(this).is(':checked') ? '1' : '0' });
    });
});
</script>

<?php } else { ?>
<?php get_template_part('inc/login_form'); ?>
<?php }?>





</div></div>

<?php get_footer(); ?>