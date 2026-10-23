<?php get_header(); ?>
<div class="container">
<div id="content">
<div id="main">
<ul class="sp-grid">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
<li>
<a href="<?php echo get_permalink() ?>"><?php the_post_thumbnail('full-thumb'); ?></a>
<?php the_title(); ?>
<?php the_content(); ?>
</li>
<?php endwhile; ?>
</ul>
<?php solopine_pagination(); ?>
<?php endif; ?>
</div>
</div>
</div>

<?php get_footer(); ?>