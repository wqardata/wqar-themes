<?php
/**
 * صفحة الدراسة (درس LearnPress): فيديو/محتوى الدرس + شريط التنقل والإكمال + قائمة دروس المساق جانبًا.
 * تُحمَّل من الفلتر template_include في functions.php، ولا تظهر إلا للدروس.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'LP_Global' ) || ! class_exists( 'LearnPress' ) ) { return; }
$rw_user   = learn_press_get_current_user();
$rw_course = learn_press_get_course();
$rw_item   = LP_Global::course_item();
if ( ! $rw_course || ! $rw_item ) {
	get_header();
	echo '<div class="rw-page"><div class="rw-wrap"><p class="rw-empty">تعذّر تحميل الدرس.</p></div></div>';
	get_footer();
	return;
}

$rw_cid      = $rw_course->get_id();
$rw_iid      = $rw_item->get_id();
$rw_logged   = is_user_logged_in();
$rw_can_c    = $rw_user->can_view_content_course( $rw_cid );
$rw_can_i    = $rw_user->can_view_item( $rw_iid, $rw_can_c );
$rw_enrolled = $rw_logged && $rw_user->has_enrolled_course( $rw_cid );
$rw_done     = $rw_logged && $rw_user->has_completed_item( $rw_iid, $rw_cid );
$rw_next     = (int) $rw_course->get_next_item();
$rw_prev     = (int) $rw_course->get_prev_item();

/* قائمة الدروس مع حالة الإكمال */
$rw_sections = array();
$rw_total    = 0;
$rw_count    = 0;
foreach ( (array) $rw_course->get_sections() as $rw_sec ) {
	$rows = array();
	$open = false;
	foreach ( (array) $rw_sec->get_items() as $it ) {
		$id   = $it->get_id();
		$ok   = $rw_logged && $rw_user->has_completed_item( $id, $rw_cid );
		$cur  = ( $id === $rw_iid );
		$open = $open || $cur;
		$rw_total++;
		if ( $ok ) { $rw_count++; }
		$rows[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'url' => $rw_course->get_item_link( $id ), 'done' => $ok, 'cur' => $cur );
	}
	$rw_sections[] = array( 'title' => $rw_sec->get_title(), 'rows' => $rows, 'open' => $open );
}
$rw_pct = $rw_total ? round( $rw_count / $rw_total * 100 ) : 0;
$rw_uname = $rw_logged ? wp_get_current_user()->display_name : '';
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'rw-study-body' ); ?>>
<?php wp_body_open(); ?>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="rw-s-home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8M5 10v10h14V10M10 20v-6h4v6"/></symbol>
  <symbol id="rw-s-r" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
  <symbol id="rw-s-l" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
  <symbol id="rw-s-check" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></symbol>
  <symbol id="rw-s-up" viewBox="0 0 24 24"><path d="M6 15l6-6 6 6"/></symbol>
</svg>

<div class="rw-study">
<header class="rw-study__top">
  <a class="rw-study__home" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="الرئيسية"><svg class="rw-si"><use href="#rw-s-home"/></svg></a>
  <div class="rw-study__tt">
    <b><?php echo esc_html( get_the_title( $rw_cid ) ); ?></b>
    <span><?php echo esc_html( get_the_title( $rw_iid ) ); ?></span>
  </div>
  <div class="rw-study__user">
    <?php if ( $rw_logged ) : ?>
      <span>مرحبًا، <?php echo esc_html( $rw_uname ); ?></span>
      <div class="rw-study__av" aria-hidden="true"><?php echo esc_html( mb_substr( $rw_uname, 0, 1 ) ); ?></div>
    <?php else : ?>
      <a class="rw-btn rw-btn--line" href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>">تسجيل الدخول</a>
    <?php endif; ?>
  </div>
</header>

<div class="rw-study__body">
  <main class="rw-study__main">
    <?php if ( $rw_next ) : ?>
    <a class="rw-study__nx" href="<?php echo esc_url( $rw_course->get_item_link( $rw_next ) ); ?>">
      <span class="rw-study__c"><svg class="rw-si"><use href="#rw-s-r"/></svg></span>
      <span>الدرس التالي<b><?php echo esc_html( get_the_title( $rw_next ) ); ?></b></span>
    </a>
    <?php endif; ?>

    <h1 class="rw-study__lt"><?php echo esc_html( get_the_title( $rw_iid ) ); ?></h1>

    <div class="rw-study__content">
    <?php
    /* نعرض محتوى الدرس عبر هوكات LearnPress نفسها (المحتوى، المرفقات، زر إنهاء المساق، رسائل النظام، الإضافات).
       نزيل فقط العنوان وزر الإكمال الافتراضيين لأن للصفحة عنوانها وزرها. الإزالة تخص هذا الطلب فقط. */
    $rw_tpl = LearnPress::instance()->template( 'course' );
    remove_action( 'learn-press/before-content-item-summary/lp_lesson', $rw_tpl->func( 'item_lesson_title' ), 10 );
    remove_action( 'learn-press/after-content-item-summary/lp_lesson', $rw_tpl->func( 'item_lesson_complete_button' ), 11 );

    do_action( 'learn-press/before-course-item-content' );
    if ( $rw_can_i->flag ) {
    	do_action( 'learn-press/course-item-content', $rw_user, $rw_course, $rw_item, $rw_item, $rw_can_c, $rw_can_i );
    } else {
    	learn_press_get_template( 'single-course/content-protected.php', array( 'can_view_item' => $rw_can_i, 'course' => $rw_course ) );
    }
    do_action( 'learn-press/after-course-item-content', $rw_user, $rw_course, $rw_item, $rw_can_c, $rw_can_i );
    ?>
    </div>

    <div class="rw-study__bar">
      <?php if ( $rw_prev ) : ?>
        <a class="rw-study__ar" href="<?php echo esc_url( $rw_course->get_item_link( $rw_prev ) ); ?>" aria-label="الدرس السابق"><svg class="rw-si"><use href="#rw-s-r"/></svg></a>
      <?php else : ?><span class="rw-study__ar is-off" aria-hidden="true"><svg class="rw-si"><use href="#rw-s-r"/></svg></span><?php endif; ?>

      <div class="rw-study__mid">
        <?php if ( $rw_done ) : ?>
          <span class="rw-study__dd"><svg class="rw-si"><use href="#rw-s-check"/></svg>تم إكمال الدرس</span>
        <?php elseif ( $rw_enrolled && $rw_can_i->flag ) : ?>
          <form method="post" name="learn-press-form-complete-lesson" class="learn-press-form form-button"
            action="<?php echo esc_url( add_query_arg( array( 'complete-lesson' => '' ), LP_Settings::url_handle_lp_ajax() ) ); ?>"
            data-title="إكمال الدرس" data-confirm="<?php echo esc_attr( 'هل تريد إكمال الدرس "' . get_the_title( $rw_iid ) . '"؟' ); ?>">
            <?php do_action( 'learn-press/lesson/before-complete-button' ); ?>
            <input type="hidden" name="lesson_id" value="<?php echo (int) $rw_iid; ?>">
            <input type="hidden" name="course_id" value="<?php echo (int) $rw_cid; ?>">
            <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>">
            <input type="hidden" name="lp-load-ajax" value="user_complete_lesson">
            <button type="submit" class="rw-study__btn lp-btn-complete-item"><svg class="rw-si"><use href="#rw-s-check"/></svg>إكمال الدرس</button>
            <?php do_action( 'learn-press/lesson/after-complete-button' ); ?>
          </form>
        <?php endif; ?>
      </div>

      <?php if ( $rw_next ) : ?>
        <a class="rw-study__ar" href="<?php echo esc_url( $rw_course->get_item_link( $rw_next ) ); ?>" aria-label="الدرس التالي"><svg class="rw-si"><use href="#rw-s-l"/></svg></a>
      <?php else : ?><span class="rw-study__ar is-off" aria-hidden="true"><svg class="rw-si"><use href="#rw-s-l"/></svg></span><?php endif; ?>
    </div>
  </main>

  <aside class="rw-study__side" aria-label="قائمة الدروس">
    <div class="rw-study__pg"><span>التقدم</span><span><b><?php echo (int) $rw_count; ?></b> / <?php echo (int) $rw_total; ?> درسًا</span></div>
    <div class="rw-study__pb" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $rw_pct; ?>"><i style="width:<?php echo (int) $rw_pct; ?>%"></i></div>

    <?php foreach ( $rw_sections as $n => $sec ) : $sid = 'rw-u' . $n; ?>
      <button type="button" class="rw-study__un<?php echo $sec['open'] ? '' : ' is-cl'; ?>" aria-expanded="<?php echo $sec['open'] ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $sid ); ?>">
        <span><?php echo esc_html( $sec['title'] ); ?></span><svg class="rw-si"><use href="#rw-s-up"/></svg>
      </button>
      <div class="rw-study__ls" id="<?php echo esc_attr( $sid ); ?>"<?php echo $sec['open'] ? '' : ' hidden'; ?>>
        <?php foreach ( $sec['rows'] as $r ) : ?>
          <a href="<?php echo esc_url( $r['url'] ); ?>"<?php echo $r['cur'] ? ' class="is-cur" aria-current="page"' : ''; ?>>
            <span class="rw-study__ck<?php echo $r['done'] ? ' is-on' : ''; ?>"><svg class="rw-si"><use href="#rw-s-check"/></svg></span>
            <span><?php echo esc_html( $r['title'] ); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </aside>
</div>
</div>
<?php wp_footer(); ?>
</body>
</html>
