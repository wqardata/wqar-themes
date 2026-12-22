<?php
/**
 * صفحة المساق (LearnPress): ترويسة بخلفية غامقة، شريط المحاضر والتصنيف، وصف المساق والمنهج،
 * وبطاقة جانبية بالغلاف وزر البدء وبيانات المساق. أزرار التسجيل والشراء تأتي من LearnPress نفسه.
 * تُحمَّل من template_include في functions.php ولا تُستخدم إلا في صفحة المساق (لا الدروس).
 */
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! class_exists( 'LP_Global' ) || ! class_exists( 'LearnPress' ) ) { return; }

$rw_course = learn_press_get_course();
$rw_user   = learn_press_get_current_user();
if ( ! $rw_course ) { get_header(); get_footer(); return; }

$cid    = $rw_course->get_id();
$author = (int) get_post_field( 'post_author', $cid );
$aname  = get_the_author_meta( 'display_name', $author );
$abio   = get_the_author_meta( 'description', $author );
$cats   = get_the_terms( $cid, 'course_category' );
$cat    = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : '';
$thumb  = get_the_post_thumbnail_url( $cid, 'large' );
$excerpt = has_excerpt( $cid ) ? get_the_excerpt( $cid ) : '';

/* بيانات مختصرة تُقرأ من LearnPress دون تعديل */
$units = array( 'minute' => 'دقيقة', 'hour' => 'ساعة', 'day' => 'يومًا', 'week' => 'أسبوعًا' );
$dur   = trim( (string) get_post_meta( $cid, '_lp_duration', true ) );
if ( preg_match( '/^(\d+)\s*(minute|hour|day|week)s?$/i', $dur, $m ) && (int) $m[1] > 0 ) {
	$dur = number_format_i18n( (int) $m[1] ) . ' ' . $units[ strtolower( $m[2] ) ];
} else { $dur = ''; }
$levels = array( 'all' => 'لجميع المستويات', 'beginner' => 'مبتدئ', 'intermediate' => 'متوسط', 'expert' => 'متقدم' );
$lv     = strtolower( (string) get_post_meta( $cid, '_lp_level', true ) );
$level  = isset( $levels[ $lv ] ) ? $levels[ $lv ] : '';
$n_les  = (int) $rw_course->count_items( 'lp_lesson' );
$n_quiz = (int) $rw_course->count_items( 'lp_quiz' );
$n_std  = method_exists( $rw_course, 'get_total_user_enrolled' ) ? (int) $rw_course->get_total_user_enrolled() : 0;
$meta   = array(
	'المستوى'  => $level,
	'المدة'    => $dur,
	'الدروس'   => $n_les ? number_format_i18n( $n_les ) . ' درسًا' : '',
	'الاختبارات' => $n_quiz ? number_format_i18n( $n_quiz ) : '',
	'الطلاب'   => $n_std ? number_format_i18n( $n_std ) : '',
);

/* المنهج */
$enrolled = is_user_logged_in() && $rw_user->has_enrolled_or_finished( $cid );
$secs     = array();
foreach ( (array) $rw_course->get_sections() as $s ) {
	$rows = array();
	foreach ( (array) $s->get_items() as $it ) {
		$id     = $it->get_id();
		$open   = $enrolled || ( method_exists( $it, 'is_preview' ) && $it->is_preview() );
		$rows[] = array( 'title' => get_the_title( $id ), 'url' => $open ? $rw_course->get_item_link( $id ) : '', 'quiz' => get_post_type( $id ) === 'lp_quiz' );
	}
	$secs[] = array( 'title' => $s->get_title(), 'rows' => $rows );
}

get_header();
?>
<article class="rw-crs">
<?php do_action( 'learn-press/before-single-course' ); ?>
<header class="rw-crs__hero"<?php echo $thumb ? ' style="--rw-hero:url(' . esc_url( $thumb ) . ')"' : ''; ?>>
  <div class="rw-wrap">
    <h1><?php echo esc_html( get_the_title( $cid ) ); ?></h1>
    <?php if ( $excerpt ) : ?><p><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
  </div>
</header>

<div class="rw-wrap rw-crs__wrap">
  <div class="rw-crs__main">
    <div class="rw-crs__facts">
      <div class="rw-crs__fact">
        <?php echo get_avatar( $author, 56, '', '', array( 'class' => 'rw-crs__av' ) ); ?>
        <span><small>المحاضر</small><b><?php echo esc_html( $aname ); ?></b></span>
      </div>
      <div class="rw-crs__fact">
        <span class="rw-crs__ic" aria-hidden="true"><svg viewBox="0 0 24 24" class="rw-si"><path d="M4 8h16v11H4zM9 8V6a3 3 0 0 1 6 0v2"/></svg></span>
        <span><small>الفئة</small><b><?php echo $cat ? esc_html( $cat ) : 'غير محددة'; ?></b></span>
      </div>
    </div>

    <section class="rw-crs__box rw-prose">
      <h2>عن المساق</h2>
      <?php echo apply_filters( 'the_content', get_post_field( 'post_content', $cid ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
    </section>

    <?php if ( $secs ) : ?>
    <section class="rw-crs__box">
      <h2>منهج المساق</h2>
      <?php foreach ( $secs as $i => $s ) : ?>
        <details class="rw-crs__sec"<?php echo $i === 0 ? ' open' : ''; ?>>
          <summary><span><?php echo esc_html( $s['title'] ); ?></span><small><?php echo esc_html( number_format_i18n( count( $s['rows'] ) ) ); ?></small></summary>
          <ul>
          <?php foreach ( $s['rows'] as $r ) : ?>
            <li class="<?php echo $r['url'] ? '' : 'is-lock'; ?>">
              <?php if ( $r['url'] ) : ?><a href="<?php echo esc_url( $r['url'] ); ?>"><?php echo esc_html( $r['title'] ); ?></a>
              <?php else : ?><span><?php echo esc_html( $r['title'] ); ?></span><?php endif; ?>
              <?php if ( $r['quiz'] ) : ?><em>اختبار</em><?php endif; ?>
            </li>
          <?php endforeach; ?>
          </ul>
        </details>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
  </div>

  <aside class="rw-crs__side">
    <div class="rw-crs__card">
      <?php if ( $thumb ) : ?><img class="rw-crs__cover" src="<?php echo esc_url( $thumb ); ?>" alt=""><?php endif; ?>
      <div class="rw-crs__price"><?php echo wp_kses_post( $rw_course->get_price_html() ); ?></div>
      <div class="rw-crs__cta">
        <?php learn_press_get_template( 'single-course/buttons' ); /* التسجيل/الشراء/المتابعة/الإنهاء من LearnPress */ ?>
        <button type="button" class="rw-crs__share" id="rw-share-c" data-url="<?php echo esc_url( get_permalink( $cid ) ); ?>" data-title="<?php echo esc_attr( get_the_title( $cid ) ); ?>" aria-label="مشاركة"><svg viewBox="0 0 24 24" class="rw-si"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 10.5l6.8-4M8.6 13.5l6.8 4"/></svg></button>
      </div>
      <dl class="rw-crs__meta">
        <?php foreach ( $meta as $k => $v ) : if ( $v === '' ) continue; ?>
          <div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div>
        <?php endforeach; ?>
      </dl>
    </div>
    <?php if ( $aname ) : ?>
    <div class="rw-crs__card rw-crs__ins">
      <h2>معلومات المحاضر</h2>
      <div class="rw-crs__fact"><?php echo get_avatar( $author, 56, '', '', array( 'class' => 'rw-crs__av' ) ); ?><b><?php echo esc_html( $aname ); ?></b></div>
      <?php if ( $abio ) : ?><p><?php echo esc_html( $abio ); ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
  </aside>
</div>
<?php do_action( 'learn-press/after-single-course' ); ?>
</article>
<?php get_footer();
