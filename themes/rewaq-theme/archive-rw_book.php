<?php
/* الكتب: كلها في صفحة واحدة بترويسة متدرجة مثل المساقات، مع تصفية بالمؤلف وبحث (تعمل دون إعادة تحميل) */
get_header();
/* المؤلفون: اسم => رقم، لقائمة التصفية (الفارغ لا يُدرج) */
$rw_authors = array();
foreach ( (array) $GLOBALS['wp_query']->posts as $rw_p ) {
	$a = trim( (string) get_post_meta( $rw_p->ID, '_rw_author', true ) );
	if ( $a !== '' && ! isset( $rw_authors[ $a ] ) ) { $rw_authors[ $a ] = 0; }
}
ksort( $rw_authors, SORT_LOCALE_STRING );
$i = 0; foreach ( $rw_authors as $a => $_ ) { $rw_authors[ $a ] = ++$i; }
/* الاستعلام يجلب كل الكتب بلا ترقيم، فالعدد الصحيح هو post_count */
$rw_bn = (int) $GLOBALS['wp_query']->post_count;
get_template_part( 'template-parts/page-hero', null, array( 'title' => (string) rw_lh( 'lh_books_title' ), 'icon' => rw_book_title_icon(), 'sub' => (string) rw_lh( 'lh_books_sub' ), 'count' => rw_lh_count_html( $rw_bn, array( 'كتاب', 'كتابان', 'كتب', 'كتابًا' ) ) ) );
?>
<div class="rw-page"><div class="rw-wrap">
  <?php if ( have_posts() ) : ?>
    <form class="rw-search rw-vfilter" role="search" data-rw-filters data-noun="كتاب" onsubmit="return false">
      <?php if ( $rw_authors ) : ?>
      <label class="rw-search__field">
        <span class="screen-reader-text">المؤلف</span>
        <select data-key="author">
          <option value="">كل المؤلفين</option>
          <?php foreach ( $rw_authors as $a => $n ) : ?><option value="<?php echo (int) $n; ?>"><?php echo esc_html( $a ); ?></option><?php endforeach; ?>
        </select>
      </label>
      <?php endif; ?>
      <label class="rw-search__field rw-search__field--q">
        <span class="screen-reader-text">بحث</span>
        <input type="search" name="bq" autocomplete="off" placeholder="ابحث في الكتب أو المؤلفين…">
      </label>
    </form>
    <p class="rw-filters__n" aria-live="polite"></p>
    <div class="rw-grid<?php echo rw_setting( 'arc_layout' ) === 'list' ? ' rw-grid--list' : ''; ?>" style="--rw-cols:<?php echo (int) rw_setting( 'arc_cols' ); ?>">
      <?php while ( have_posts() ) : the_post(); get_template_part( 'template-parts/book-card', null, array( 'label' => 'تصفح الكتاب', 'author_ids' => $rw_authors ) ); endwhile; ?>
    </div>
    <p class="rw-empty rw-filters__none" hidden>لا توجد كتب تطابق هذا الاختيار.</p>
  <?php else : ?>
    <p class="rw-empty">لا توجد كتب منشورة بعد.</p>
  <?php endif; ?>
</div></div>
<?php get_footer();
