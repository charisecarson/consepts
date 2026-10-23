<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zl_ex_illustration_choices() {
	return array( 'library' => 'Библиотека', 'calendar' => 'План дел', 'heart' => 'Поддержка', 'breath' => 'Дыхание', 'body' => 'Тело', 'senses' => 'Ощущения', 'observe' => 'Наблюдение', 'thoughts' => 'Мысли', 'scenarios' => 'Три сценария', 'emotions' => 'Эмоции', 'steps' => 'Шаги', 'write' => 'Письмо', 'checkup' => 'Чекап', 'needs' => 'Потребности', 'wheel' => 'Колесо эмоций', 'leaves' => 'Листья', 'jar' => 'Аквариум', 'ideas' => 'Банка идей', 'shopping' => 'Покупки', 'plant' => 'Растение', 'moon' => 'Перед сном', 'release' => 'Разрядка', 'shake' => 'Встряхнуться', 'compass' => 'Компас', 'pause' => 'Пауза', 'moments' => 'Хорошие моменты', 'circle' => 'Круг влияния', 'relax' => 'Расслабление', 'sort' => 'Разбор', 'draw' => 'Рисование' );
}

function zl_ex_post_illustration( $id ) {
	$choice = get_post_meta( $id, 'ex_illustration', true );
	if ( is_string( $choice ) && isset( zl_ex_illustration_choices()[ $choice ] ) ) {
		return $choice;
	}
	$widgets = array( 'body-map' => 'body', 'depression' => 'checkup', 'checkup' => 'checkup', 'needs' => 'needs', 'emotion-wheel' => 'wheel', 'grounding' => 'senses', 'cocoon' => 'senses', 'anchors' => 'senses', 'dissociation' => 'body', 'pmr' => 'relax', 'heavy' => 'relax', 'shuffle' => 'moon', 'evening' => 'moon', 'shake' => 'shake', 'energy-release' => 'release', 'glitter-jar' => 'jar', 'leaves' => 'leaves', 'idea-bank' => 'ideas', 'purchase' => 'shopping', 'distortions' => 'thoughts', 'thought-analysis' => 'thoughts', 'three-scenarios' => 'scenarios', 'thought-sort' => 'sort', 'task-sort' => 'sort', 'bedtime-unload' => 'moon', 'guilt-compass' => 'compass', 'self-compassion' => 'heart', 'three-moments' => 'moments', 'values-compass' => 'compass', 'circle-of-influence' => 'circle', 'impulse-pause' => 'pause', 'quit-smoking' => 'pause', 'focus-plant' => 'plant', 'tiny-step' => 'steps', 'action-start' => 'steps', 'pleasant-plan' => 'calendar' );
	$widget = get_post_meta( $id, 'ex_widget', true );
	if ( is_string( $widget ) && isset( $widgets[ $widget ] ) ) {
		return $widgets[ $widget ];
	}
	$shelves = zl_ex_post_shelves( $id );
	$shelf = $shelves ? reset( $shelves ) : 'observe';
	return 'write' === $shelf && in_array( (int) $id, array( 523, 585, 643 ), true ) ? 'draw' : zl_ex_shelves()[ $shelf ][2];
}

function zl_ex_illustration( $key, $size = 28 ) {
	$drawings = array(
		'library' => '<path class="wash" d="M12 18h17v36H12zM35 12h16v42H35z"/><path d="M12 18h17v36H12zM35 12h16v42H35zM8 56h48M17 25h7M40 20h6M17 45h7"/><path class="accent" d="M40 27h6v14h-6z"/>',
		'heart' => '<path class="wash" d="M32 49C13 38 11 30 16 24c5-6 12-4 16 1 4-5 11-7 16-1 5 6 3 14-16 25z"/><path d="M32 49C13 38 11 30 16 24c5-6 12-4 16 1 4-5 11-7 16-1 5 6 3 14-16 25zM12 45l-5 4 12 9h26l12-9-5-4M26 13l-2-5M38 13l2-5"/><circle class="accent" cx="44" cy="28" r="3"/>',
		'breath' => '<circle class="wash" cx="32" cy="32" r="23"/><circle cx="32" cy="32" r="23"/><path d="M32 17a15 15 0 1 0 15 15M32 9v8M10 32h7M32 47v8"/><circle class="accent drift" cx="32" cy="17" r="4"/><path d="M42 10l4 4 4-1"/>',
		'body' => '<circle class="wash" cx="32" cy="29" r="22"/><circle cx="32" cy="12" r="6"/><path d="M24 23q8-5 16 0l5 15M24 23l-5 15M27 24v17l-5 15M37 24v17l5 15M27 35h10"/><circle class="accent" cx="32" cy="29" r="4"/><path d="M12 17l-3 4M52 17l3 4M12 43l-3-4M52 43l3-4"/>',
		'senses' => '<path class="wash" d="M7 32q25-31 50 0-25 31-50 0z"/><path d="M7 32q25-31 50 0-25 31-50 0z"/><circle cx="32" cy="32" r="10"/><circle class="accent" cx="32" cy="32" r="4"/><path d="M19 14l-3-5M32 11V5M45 14l3-5M21 52l-3 4M43 52l3 4"/>',
		'observe' => '<path class="wash" d="M18 50q-4-6 3-10-5-2-2-6 7-8 12-11 6-4 11 1 4 5-3 8-4 2-9 1"/><path d="M18 50q-4-6 3-10-5-2-2-6 7-8 12-11 6-4 11 1 4 5-3 8-4 2-9 1M10 51q18 11 43-2M16 42q13 7 30-1"/><circle cx="33" cy="13" r="5"/><circle class="accent" cx="46" cy="37" r="3"/>',
		'scenarios' => '<path class="wash" d="M8 12h48v40H8z"/><path d="M32 55V40q0-12-20-25M32 40V12M32 40q0-12 20-25"/><circle cx="12" cy="12" r="5"/><circle cx="52" cy="12" r="5"/><circle class="accent drift" cx="32" cy="10" r="6"/>',
		'thoughts' => '<path class="wash" d="M17 40a10 10 0 0 1-1-20 14 14 0 0 1 26-2 11 11 0 0 1 4 22z"/><path d="M17 40a10 10 0 0 1-1-20 14 14 0 0 1 26-2 11 11 0 0 1 4 22M21 27q4-8 8 0t8 0M23 46l-4 5"/><circle cx="15" cy="56" r="3"/><circle class="accent" cx="45" cy="28" r="4"/>',
		'emotions' => '<path class="wash" d="M7 41q7-29 15-5t15-5 20 6v14H7z"/><path d="M7 41q7-29 15-5t15-5 20 6M8 53h48M13 15l3-4M26 17V9M40 15l-3-4"/><circle class="accent drift" cx="39" cy="27" r="4"/>',
		'calendar' => '<rect class="wash" x="9" y="14" width="46" height="42" rx="7"/><rect x="9" y="14" width="46" height="42" rx="7"/><path d="M9 26h46M21 8v12M43 8v12M17 36h6M29 36h6M41 36h6M17 46h6M29 46h6"/><path class="accent" d="m40 45 3 3 6-7"/>',
		'steps' => '<path class="wash" d="M9 52h12V41h12V29h12V17h10v35z"/><path d="M9 52h12V41h12V29h12V17h10M9 58h46M16 29l17-17M24 12h9v9"/><circle class="accent" cx="39" cy="23" r="4"/>',
		'write' => '<path class="wash" d="M12 13h30v43H12z"/><path d="M12 13h30v43H12zM19 23h14M19 31h8M19 45h14M30 37l18-23 7 6-18 23-9 5zM45 18l7 6"/><path class="accent" d="M48 14l7 6 3-4q1-3-2-5l-2-2q-3-1-5 2z"/>',
		'checkup' => '<rect class="wash" x="14" y="13" width="36" height="43" rx="5"/><rect x="14" y="13" width="36" height="43" rx="5"/><path d="M25 13V8h14v5M22 30l5 5 9-12M22 44h20M22 49h12"/><circle class="accent" cx="46" cy="25" r="4"/>',
		'needs' => '<circle class="wash" cx="32" cy="33" r="22"/><circle cx="32" cy="33" r="22"/><path d="M32 11v22l19 11M32 33L13 44M20 23l3 2M41 23l-3 2M28 43q4 4 8 0"/><path class="accent" d="M32 11a22 22 0 0 1 19 33L32 33z"/>',
		'wheel' => '<circle class="wash" cx="32" cy="32" r="23"/><circle cx="32" cy="32" r="23"/><circle cx="32" cy="32" r="9"/><path d="M32 9v14M32 41v14M9 32h14M41 32h14M16 16l10 10M38 38l10 10M16 48l10-10M38 26l10-10"/><circle class="accent" cx="32" cy="32" r="4"/>',
		'leaves' => '<path class="wash" d="M21 27Q14 8 39 8q5 24-18 19z"/><path d="M21 27Q14 8 39 8q5 24-18 19zM20 29l13-15M30 21l-1-7M27 23l7-1M6 38q10-7 20 0t20 0 12 0M6 48q10-7 20 0t20 0 12 0"/><path class="accent drift" d="M42 27q12-5 12 7-12 7-12-7z"/>',
		'ideas' => '<path class="wash" d="M20 20h24l7 9v22q0 6-6 6H19q-6 0-6-6V29z"/><path d="M20 20h24l7 9v22q0 6-6 6H19q-6 0-6-6V29zM19 15h26v5H19zM22 38l15-3 3 14-15 3zM27 40l6-1M28 44l6-1"/><path class="accent drift" d="M29 4l12 3-2 10-12-3z"/>',
		'shopping' => '<path class="wash" d="M17 22h30l5 34H12z"/><path d="M17 22h30l5 34H12zM24 25V16a8 8 0 0 1 16 0v9"/><rect class="accent" x="31" y="33" width="23" height="15" rx="3"/><path d="M37 40h3M44 40h4M21 48h5"/>',
		'jar' => '<rect class="wash" x="10" y="10" width="44" height="44" rx="9"/><rect x="10" y="10" width="44" height="44" rx="9"/><circle cx="21" cy="38" r="4"/><circle cx="39" cy="42" r="5"/><circle cx="40" cy="23" r="3"/><circle class="accent drift" cx="28" cy="25" r="4"/>',
		'plant' => '<path class="wash" d="M20 38h24l-4 19H24zM31 31Q12 30 13 14q21 0 18 17z"/><path d="M20 38h24l-4 19H24zM32 38V21M31 31Q12 30 13 14q21 0 18 17zM32 23Q31 6 50 7q0 17-18 16zM23 43h18"/><path class="accent" d="M32 23Q31 6 50 7q0 17-18 16z"/>',
		'moon' => '<path class="wash" d="M35 7A22 22 0 1 0 55 38 22 22 0 0 1 35 7z"/><path d="M35 7A22 22 0 1 0 55 38 22 22 0 0 1 35 7zM43 11v8M39 15h8M12 52h17M16 57h20"/><path class="accent drift" d="M48 24l2 4 5 1-4 3 1 5-4-3-4 3 1-5-4-3 5-1z"/>',
		'shake' => '<circle class="wash" cx="32" cy="32" r="24"/><path d="M5 32l5-10 7 20 7-20 8 20 8-20 7 20 7-20 5 10"/><circle class="accent" cx="5" cy="32" r="3"/>',
		'release' => '<circle class="wash" cx="32" cy="32" r="18"/><path d="M19 23l-9-7M18 35H6M22 47l-8 8M43 23l10-7M46 35h12M43 47l8 8"/><path class="accent" d="M35 12L21 35h11l-3 17 15-25H33z"/>',
		'compass' => '<circle class="wash" cx="32" cy="34" r="22"/><circle cx="32" cy="34" r="22"/><path d="M27 12V6h10v6M32 17v4M32 47v4M15 34h4M45 34h4M24 42l8-22 8 22-8-5z"/><path class="accent" d="M32 20l8 22-8-5z"/>',
		'pause' => '<circle class="wash" cx="32" cy="32" r="23"/><circle cx="32" cy="32" r="23"/><path d="M8 9l5 4M51 9l5 4M8 55l5-4M51 55l5-4"/><rect class="accent" x="23" y="22" width="6" height="20" rx="2"/><rect x="35" y="22" width="6" height="20" rx="2"/>',
		'moments' => '<path class="wash" d="M8 23h17v25H8zM39 18h17v30H39z"/><path d="M8 23h17v25H8zM39 18h17v30H39zM22 11h20v38H22zM9 54h47M27 36l4 3 6-8"/><circle class="accent drift" cx="32" cy="23" r="5"/>',
		'circle' => '<circle class="wash" cx="32" cy="32" r="15"/><circle cx="32" cy="32" r="24" stroke-dasharray="2 5"/><circle cx="32" cy="32" r="15"/><path d="M25 32h14M32 25v14M50 14l5-5"/><circle class="accent" cx="32" cy="32" r="4"/>',
		'relax' => '<path class="wash" d="M10 43q10-14 22 0t22 0v10H10z"/><path d="M10 43q10-14 22 0t22 0M10 53h44M17 25q15-12 30 0M22 18q10-8 20 0M19 36l-6-4M45 36l6-4"/><circle class="accent drift" cx="32" cy="29" r="5"/>',
		'sort' => '<rect class="wash" x="8" y="10" width="21" height="17" rx="3"/><rect x="8" y="10" width="21" height="17" rx="3"/><rect x="35" y="37" width="21" height="17" rx="3"/><path d="M14 16h9M14 21h5M41 43h9M41 48h5M39 16h12v12M46 23l5 5 5-5M25 48H13V36M8 41l5-5 5 5"/><circle class="accent" cx="39" cy="16" r="3"/>',
		'draw' => '<path class="wash" d="M9 14h29v40H9z"/><path d="M9 14h29v40H9zM15 44q0-16 9-6t9-5M43 38l9-26 6 2-9 26M43 38q-7 3-2 12 10-5 8-10z"/><circle class="accent" cx="23" cy="25" r="5"/>',
	);
	$drawing = isset( $drawings[ $key ] ) ? $drawings[ $key ] : $drawings['observe'];
	return '<svg class="zl-ex-illustration" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $drawing . '</svg>';
}







