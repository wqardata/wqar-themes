<?php get_header(); ?>
<section class="section section--archive section--404">
	<div class="wrap">
		<h1 class="section__title">الصفحة غير موجودة</h1>
		<p>ربما تغيّر الرابط أو حُذفت الصفحة. جرّب البحث أو ارجع للرئيسية.</p>
		<?php echo wqar_search_form(); ?>
		<p><a class="btn btn--gold" href="<?php echo esc_url(home_url('/')); ?>">العودة للرئيسية</a></p>
	</div>
</section>
<?php get_footer(); ?>
