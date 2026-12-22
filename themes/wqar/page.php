<?php get_header();
while (have_posts()) : the_post();
	/* صفحة بلا محتوى وبلا قالب (مثل صفحة «الإصدارات» التي لم يُضبط لها قالب «قائمة الإصدارات») تعرض قائمة الإصدارات بدل صفحة فارغة */
	$wqar_pc = get_the_content();
	if (trim(wp_strip_all_tags($wqar_pc)) === '' && !preg_match('~<(img|iframe|video|audio|form|svg|object|embed)\b|<!-- wp:[^>]*/-->~i', $wqar_pc) && !is_front_page()) {
		get_template_part('parts/releases-list');
		continue;
	} ?>
<section class="section">
	<div class="wrap prose"><h1><?php the_title(); ?></h1><?php the_content(); ?></div>
</section>
<?php endwhile; get_footer(); ?>
