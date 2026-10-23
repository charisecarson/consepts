<?php /* Template Name: Трекер задач */
acf_form_head();
get_header(); ?>

<?php $the_ID = ! empty( $_GET['utm_postid'] ) ? absint( $_GET['utm_postid'] ) : get_queried_object_id(); ?>

<div class="container single edit_diary">

<?php
	$thumb = wp_get_attachment_image_src( get_post_thumbnail_id( $the_ID ), 'medium' );
	$url   = $thumb ? $thumb[0] : 'https://zenlib.iqblog.ru/wp-content/uploads/2026/01/m-_psy_zenlib_img_novaya-papka_zagruzheno_freepik__enhance__5341e4.jpg';
	echo '<div class="thumbnail" style="background-image:url(' . esc_url( $url ) . ')">';
	if ( is_user_logged_in() ) { echo '<a href="' . get_edit_post_link( $the_ID ) . '" class="edit_link"><span class="icon-Edit_2"></span></a>'; }
	echo '</div>';
?>

<div class="content">

<?php if ( is_user_logged_in() ) { ?>

<div class="breadcrumbs" style="margin-bottom: 0;">
<div style="display: flex; flex-direction: row; align-items: center; gap: 10px;"><span class="icon-arrow-left"></span> <a href="https://zenlib.iqblog.ru/task/">Все цели и задачи</a></div>
</div>

<div class="page_title"><h1><?php echo get_the_title( $the_ID ); ?></h1></div>

<div class="tt-summary" id="tt-summary" hidden>
	<div class="tt-total">
		<div class="tt-total__num"><b id="tt-done">0</b><span>/<i id="tt-all">0</i></span></div>
		<div class="tt-total__label">задач выполнено</div>
		<button type="button" class="tt-hide" id="tt-hide" aria-pressed="false">Скрыть выполненные</button>
	</div>
	<div class="tt-bar"><i id="tt-bar"></i></div>
	<div class="tt-blocks" id="tt-blocks"></div>
</div>

<div class="tresklist_form" id="tt-form">
	<?php while ( have_posts() ) : the_post(); ?>
	<?php acf_form( array(
		'post_id'      => $the_ID,
		'post_title'   => false,
		'post_content' => false,
		'post_type'    => 'page',
		'submit_value' => 'Сохранить изменения',
		'return'       => '',
	) ); ?>
	<?php endwhile; ?>
</div>

<?php } else { ?>
<?php get_template_part( 'inc/login_form' ); ?>
<?php } ?>

<?php get_template_part( 'inc/tasktracker_style' ); ?>

<script>
(function () {
	var form = document.getElementById('tt-form');
	var box = document.getElementById('tt-summary');
	if (!form || !box) return;

	var KEY_STATUS = 'field_6982890661b7a';
	var KEY_TITLE = 'field_6982892861b7b';
	var KEY_BLOCK = 'field_6982888661b76';
	var STORE = 'zl_tt_hide';
	var hideBtn = document.getElementById('tt-hide');
	var hide = false;
	try { hide = localStorage.getItem(STORE) === '1'; } catch (e) {}

	function layouts() {
		return Array.prototype.filter.call(form.querySelectorAll('.acf-flexible-content > .values > .layout'), function (l) {
			return !l.classList.contains('acf-clone');
		});
	}
	function val(layout, key) {
		var el = layout.querySelector('[name*="' + key + '"]');
		return el ? el.value.trim() : '';
	}

	function render() {
		var groups = [], cur = null, done = 0, all = 0;
		layouts().forEach(function (l) {
			var type = l.getAttribute('data-layout');
			if (type === 'block_zadach') {
				cur = { title: val(l, KEY_BLOCK) || 'Без названия', el: l, done: 0, all: 0 };
				groups.push(cur);
				return;
			}
			if (type !== 'zadacha') return;
			var cb = l.querySelector('input[type="checkbox"][name*="' + KEY_STATUS + '"]');
			var isDone = !!(cb && cb.checked);
			var handle = l.querySelector('.acf-fc-layout-handle');
			var title = val(l, KEY_TITLE);
			l.classList.toggle('tt-done', isDone);
			if (handle) {
				if (title) handle.setAttribute('data-zagolovok', title); else handle.removeAttribute('data-zagolovok');
			}
			if (!cur) { cur = { title: 'Без блока', el: l, done: 0, all: 0 }; groups.push(cur); }
			cur.all++; all++;
			if (isDone) { cur.done++; done++; }
		});

		box.hidden = !all;
		document.getElementById('tt-done').textContent = done;
		document.getElementById('tt-all').textContent = all;
		document.getElementById('tt-bar').style.width = (all ? Math.round(done * 100 / all) : 0) + '%';

		var wrap = document.getElementById('tt-blocks');
		wrap.innerHTML = '';
		groups.forEach(function (g) {
			if (!g.all) return;
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'tt-block' + (g.done === g.all ? ' is-full' : '');
			b.innerHTML = '<span class="tt-block__t"></span><span class="tt-block__n">' + g.done + '/' + g.all + '</span><span class="tt-block__bar"><i style="width:' + Math.round(g.done * 100 / g.all) + '%"></i></span>';
			b.querySelector('.tt-block__t').textContent = g.title;
			b.addEventListener('click', function () { g.el.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
			wrap.appendChild(b);
		});

		form.classList.toggle('tt-hide-done', hide);
		hideBtn.setAttribute('aria-pressed', hide ? 'true' : 'false');
		hideBtn.textContent = hide ? 'Показать выполненные' : 'Скрыть выполненные';
	}

	hideBtn.addEventListener('click', function () {
		hide = !hide;
		try { localStorage.setItem(STORE, hide ? '1' : '0'); } catch (e) {}
		render();
	});

	var timer;
	function later(ms) { clearTimeout(timer); timer = setTimeout(render, typeof ms === 'number' ? ms : 60); }
	form.addEventListener('change', later);
	form.addEventListener('input', later);
	form.addEventListener('click', later);

	function hook() {
		if (window.acf && acf.addAction) {
			acf.addAction('append', function () { later(400); });
			acf.addAction('remove', function () { later(600); });
		}
		render();
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', hook); else hook();
	render();
})();
</script>

</div></div>

<?php get_footer(); ?>
