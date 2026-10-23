
	
<?php if ( is_page_template( 'page-main.php' ) ) : ?>
<nav class="zl-dock" aria-label="Быстрый доступ">
	<a class="diary_link" href="<?php echo esc_url( zl_diary_link() ); ?>">Дневник</a>
	<a href="<?php echo esc_url( home_url( '/lfk/' ) ); ?>">Чек-листы</a>
	<a href="<?php echo esc_url( zl_ex_archive_url() ); ?>" aria-label="Поиск — все упражнения и тесты" title="Все упражнения и тесты"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="2.5"/><rect x="13" y="3" width="8" height="8" rx="2.5"/><rect x="3" y="13" width="8" height="8" rx="2.5"/><rect x="13" y="13" width="8" height="8" rx="2.5"/></svg></a>
</nav>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
