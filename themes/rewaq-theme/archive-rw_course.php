<?php
/* المساقات: كلها في صفحة واحدة، وفي الأعلى تصفية بالمجموعات والحقائب (قائمتان وبحث، تعمل دون إعادة تحميل) */
get_header();
$rw_filters = array();
foreach ( array( 'rw_group' => 'المجموعة', 'rw_bag' => 'الحقيبة' ) as $tax => $label ) {
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true, 'orderby' => 'name' ) );
	if ( ! is_wp_error( $terms ) && $terms ) {
		if ( $tax === 'rw_bag' ) { /* المستويات الفرعية تتبع أمّها وتُكتب «الحقيبة › المستوى» */
			$paths = array(); foreach ( $terms as $t ) { $paths[ $t->term_id ] = rw_term_path_text( $t ); }
			uasort( $paths, function ( $a, $b ) { return strcmp( $a, $b ); } );
			$by = array(); foreach ( $terms as $t ) { $by[ $t->term_id ] = $t; }
			$sorted = array(); foreach ( $paths as $id => $p ) { $by[ $id ]->name = $p; $sorted[] = $by[ $id ]; }
			$terms = $sorted;
		}
		$rw_filters[ $tax ] = array( $label, $terms );
	}
}
?>
<?php
/* الاستعلام يجلب كل المساقات (posts_per_page = -1 مع no_found_rows)، فـ found_posts صفر دائمًا؛ العدد الصحيح هو post_count */
$rw_cn = (int) $GLOBALS['wp_query']->post_count;
$rw_sub = (string) rw_lh( 'lh_courses_sub' );
get_template_part( 'template-parts/page-hero', null, array( 'title' => (string) rw_lh( 'lh_courses_title' ), 'icon' => rw_cap_icon(), 'sub' => $rw_sub, 'count' => rw_lh_count_html( $rw_cn, array( 'مساق', 'مساقان', 'مساقات', 'مساقًا' ) ) ) );
?>
<div class="rw-page"><div class="rw-wrap">
  <?php if ( have_posts() ) : ?>
    <form class="rw-search rw-vfilter" role="search" data-rw-filters onsubmit="return false">
      <?php foreach ( $rw_filters as $tax => $f ) : $key = $tax === 'rw_group' ? 'groups' : 'bags'; ?>
      <label class="rw-search__field">
        <span class="screen-reader-text"><?php echo esc_html( $f[0] ); ?></span>
        <select data-key="<?php echo esc_attr( $key ); ?>">
          <option value=""><?php echo esc_html( $tax === 'rw_group' ? 'كل المجموعات' : 'كل الحقائب' ); ?></option>
          <?php foreach ( $f[1] as $t ) : ?><option value="<?php echo (int) $t->term_id; ?>"><?php echo esc_html( $t->name ); ?></option><?php endforeach; ?>
        </select>
      </label>
      <?php endforeach; ?>
      <label class="rw-search__field rw-search__field--q">
        <span class="screen-reader-text">بحث</span>
        <input type="search" name="cq" autocomplete="off" placeholder="ابحث في المساقات…">
      </label>
    </form>
    <p class="rw-filters__n" aria-live="polite"></p>
    <div class="rw-grid<?php echo rw_setting( 'arc_layout' ) === 'list' ? ' rw-grid--list' : ''; ?>" style="--rw-cols:<?php echo (int) rw_setting( 'arc_cols' ); ?>">
      <?php while ( have_posts() ) : the_post(); get_template_part( 'template-parts/course-card' ); endwhile; ?>
    </div>
    <p class="rw-empty rw-filters__none" hidden>لا توجد مساقات تطابق هذا الاختيار.</p>
  <?php else : ?>
    <p class="rw-empty">لا توجد مساقات منشورة بعد.</p>
  <?php endif; ?>
</div></div>
<?php get_footer();
