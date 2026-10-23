<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#F4F3E8">
	<link rel="profile" href="http://gmpg.org/xfn/11" />
	<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>" />
	<?php wp_head(); ?>
	<?php
	// Ссылка на дневник настроения — используется и в других шаблонах
	global $diary_today_link;
	$diary_today_link = zl_diary_link();
	?>
</head>

<body <?php body_class(); ?>>
<?php if ( function_exists( 'wp_body_open' ) ) wp_body_open(); ?>

<header id="top-bar" class="zl-top">
	<div class="container">
		<a class="logo zl-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="ZenLib — на главную">ZENLIB</a>
		<nav class="zl-mode" aria-label="Режимы и меню">
			<?php if ( is_page_template( 'page-main.php' ) ) : ?>
			<div class="zl-mode-tabs" role="tablist" aria-label="Режим главной">
				<button type="button" id="zl-mode-work" role="tab" aria-selected="true" aria-controls="zl-work" data-home-mode="work" aria-label="Работа" title="Работа"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="3"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7M3 13h18"/></svg></button>
				<button type="button" id="zl-mode-me" role="tab" aria-selected="false" tabindex="-1" aria-controls="zl-me" data-home-mode="me" aria-label="Я" title="Я"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.6 3.6-5.5 7-5.5s6.2 1.9 7 5.5"/></svg></button>
			</div>
			<?php else : ?>
			<div class="zl-mode-tabs">
				<a href="<?php echo esc_url( home_url( '/#zl-work' ) ); ?>" aria-label="Работа" title="Работа"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="3"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7M3 13h18"/></svg></a>
				<a href="<?php echo esc_url( home_url( '/#zl-me' ) ); ?>" aria-label="Я" title="Я"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.6 3.6-5.5 7-5.5s6.2 1.9 7 5.5"/></svg></a>
			</div>
			<?php endif; ?>
			<button type="button" id="show_menu_icon" class="show_menu" data-menu-open="my" aria-label="Открыть меню" title="Меню" aria-controls="navbar" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
		</nav>
		<button type="button" class="zl-palette-next" data-palette-next aria-label="Следующая цветовая схема"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M20 12a8 8 0 1 0-2.3 5.7"/></svg></button>
	</div>
</header>

<div id="navbar" class="zl-menu" role="dialog" aria-modal="true" aria-label="Меню">
	<div class="container">
		<div class="main_menu_block">

			<div class="zl-menu__head">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="zl-logo" aria-label="ZenLib — на главную"><?php echo zl_logo(); ?></a>
				<button type="button" id="close_menu" class="mobile_menu_close" aria-label="Закрыть меню"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
			</div>

			<div class="zl-menu__tabs" role="tablist" aria-label="Разделы меню">
				<button type="button" role="tab" data-menu-tab="lib" aria-selected="true">Библиотека</button>
				<button type="button" role="tab" data-menu-tab="my" aria-selected="false">Моё</button>
			</div>

			<div class="zl-menu__panel" data-menu-panel="lib" role="tabpanel">
				<div class="main_menu_item filter">
					<h5 class="navbar_title">Библиотека</h5>
					<a class="zl-btn" href="<?php echo esc_url( zl_ex_archive_url() ); ?>">Упражнения и тесты</a>
				</div>
			</div>

			<div class="zl-menu__panel" data-menu-panel="my" role="tabpanel" hidden>
				<?php if ( is_user_logged_in() ) : ?>
					<div class="main_menu_item">
						<h5 class="navbar_title">Практики</h5>
						<a class="zl-btn" href="<?php echo esc_url( home_url( '/history/' ) ); ?>">История практик</a>
					</div>
					<div class="main_menu_item">
						<h5 class="navbar_title">Дела</h5>
						<?php zl_tools_grid( 'deals' ); ?>
					</div>
					<div class="main_menu_item">
						<h5 class="navbar_title">Под рукой</h5>
						<?php zl_tools_grid(); ?>
					</div>
				<?php endif; ?>

				<div class="main_menu_item dnevnik">
					<h5 class="navbar_title">Дневники</h5>
					<?php wp_nav_menu( array( 'container' => false, 'theme_location' => 'diary-menu', 'menu_class' => 'menu' ) ); ?>
				</div>

				<?php if ( is_user_logged_in() ) : ?>
				<div class="main_menu_item dnevnik">
					<h5 class="navbar_title">Остальное</h5>
					<?php wp_nav_menu( array( 'container' => false, 'theme_location' => 'main-menu', 'menu_class' => 'menu' ) ); ?>
				</div>
				<?php endif; ?>
			</div>

			<div class="zl-menu__foot"><?php wp_loginout( get_permalink() ); ?></div>

		</div>
	</div>
</div>


