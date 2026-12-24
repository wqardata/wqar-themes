<?php
/**
 * نافذة الاحتفال عند إتمام المساق: تهنئة + زر الشهادة + «صفحتي» + مساقات أخرى من نفس المستوى.
 * النصوص تُحرَّر من لوحة التحكم ← «مسار الترحيب» ← «نافذة إتمام المساق».
 * يطلقها assets/cstudy.js بالحدث rw:finished عند تعليم آخر درس «تم».
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_finish_on() { return (bool) rw_welcome_opts()["fin_on"]; }

/** المستوى: الحقيبة الفرعية للمساق (وإن لم توجد فالحقيبة نفسها). يعيد array( terms, courses ) */
function rw_finish_level_courses( $cid, $limit = 6 ) {
	if ( ! taxonomy_exists( 'rw_bag' ) ) { return array( array(), array() ); }
	$all = wp_get_post_terms( $cid, 'rw_bag' );
	if ( is_wp_error( $all ) || ! $all ) { return array( array(), array() ); }
	$lv  = array_values( array_filter( $all, function ( $t ) { return (int) $t->parent > 0; } ) );
	$terms = $lv ? $lv : $all;
	$posts = get_posts( array(
		'post_type'      => 'rw_course',
		'post_status'    => 'publish',
		'posts_per_page' => 30,
		'post__not_in'   => array( (int) $cid ),
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'  => true,
		'tax_query'      => array( array( 'taxonomy' => 'rw_bag', 'field' => 'term_id', 'terms' => wp_list_pluck( $terms, 'term_id' ), 'include_children' => false ) ),
	) );
	if ( $posts && ! current_user_can( 'edit_others_posts' ) ) { rw_course_lesson_ids( 0, wp_list_pluck( $posts, 'ID' ) ); }
	$out = array();
	foreach ( $posts as $p ) {
		$pr = function_exists( 'rw_course_progress' ) ? rw_course_progress( $p->ID ) : array( 'done' => 0, 'total' => 0 );
		if ( $pr['total'] > 0 && $pr['done'] >= $pr['total'] ) { continue; } /* أتمّه الطالب سابقًا */
		$out[] = $p;
		if ( count( $out ) >= $limit ) { break; }
	}
	return array( $terms, $out );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'rw_course' ) || ! is_user_logged_in() || ! rw_finish_on() ) { return; }
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'rewaq-finish', get_template_directory_uri() . '/assets/finish.css', array( 'rewaq-style' ), $v );
	wp_enqueue_script( 'rewaq-finish', get_template_directory_uri() . '/assets/finish.js', array( 'rewaq-backclose' ), $v, true );
} );

add_action( 'wp_footer', function () {
	if ( ! is_singular( 'rw_course' ) || ! is_user_logged_in() || ! rw_finish_on() ) { return; }
	$o   = rw_welcome_opts();
	$cid = get_queried_object_id();
	list( $terms, $list ) = rw_finish_level_courses( $cid );
	$prof = class_exists( 'RWM_Profile' ) ? RWM_Profile::url( 'learn' ) : '';
	$lvl  = $terms ? implode( '، ', wp_list_pluck( $terms, 'name' ) ) : '';
	$more = $terms ? get_term_link( $terms[0] ) : '';
	$cols = array( '#e8ac40', '#22bbe4', '#1f9d6b', '#0a6f8f', '#b8213f', '#7a4cc2' );
	?>
<div class="rw-fin" id="rw-fin" role="dialog" aria-modal="true" aria-labelledby="rw-fin-h" hidden>
  <div class="rw-fin__card" tabindex="-1">
    <button type="button" class="rw-fin__x" data-fin-close aria-label="إغلاق">&times;</button>
    <div class="rw-fin__party" aria-hidden="true">
      <?php for ( $k = 0; $k < 36; $k++ ) {
          echo '<i class="rw-fin__c' . ( $k % 3 === 0 ? ' is-round' : '' ) . '" style="--dx:' . ( -( 110 + ( ( $k * 53 ) % 300 ) ) ) . 'px;--dy:' . ( -( 50 + ( ( $k * 29 ) % 190 ) ) ) . 'px;--c:' . $cols[ $k % 6 ] . ';--r:' . ( ( $k * 97 ) % 720 - 360 ) . 'deg;--dl:' . number_format( ( $k % 6 ) * 0.07, 2 ) . 's"></i>';
      } ?>
    </div>
    <div class="rw-fin__ico" aria-hidden="true">🎓</div>
    <h2 id="rw-fin-h"><?php echo esc_html( $o['fin_title'] ); ?></h2>
    <p class="rw-fin__course"><?php echo esc_html( get_the_title( $cid ) ); ?></p>
    <?php if ( trim( $o['fin_text'] ) !== '' ) : ?><p class="rw-fin__lead"><?php echo esc_html( $o['fin_text'] ); ?></p><?php endif; ?>
    <div class="rw-fin__acts">
      <?php if ( (int) $o['fin_cert_on'] ) : ?><button type="button" class="rw-fin__btn" data-fin-cert hidden><?php echo esc_html( $o['fin_cert'] ); ?></button><?php endif; ?>
      <?php if ( $prof !== '' ) : ?><a class="rw-fin__btn rw-fin__btn--line" href="<?php echo esc_url( $prof ); ?>"><?php echo esc_html( $o['fin_profile'] ); ?></a><?php endif; ?>
    </div>
    <div class="rw-fin__more">
      <h3><?php echo esc_html( $o['fin_more'] ); ?><?php if ( $lvl !== '' ) : ?> <small>(<?php echo esc_html( $lvl ); ?>)</small><?php endif; ?></h3>
      <?php if ( $list ) : ?>
      <ul class="rw-fin__list">
        <?php foreach ( $list as $p ) : $th = get_the_post_thumbnail_url( $p, 'thumbnail' ); ?>
        <li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>">
          <?php echo $th ? '<img src="' . esc_url( $th ) . '" alt="" loading="lazy" width="52" height="52">' : '<span class="rw-fin__ph" aria-hidden="true"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
          <b><?php echo esc_html( get_the_title( $p ) ); ?></b><?php echo rw_new_badge( $p, true ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php else : ?><p class="rw-fin__none"><?php echo esc_html( $o['fin_none'] ); ?></p><?php endif; ?>
      <?php if ( $more && ! is_wp_error( $more ) ) : ?><a class="rw-fin__all" href="<?php echo esc_url( $more ); ?>"><?php echo esc_html( $o['fin_level_btn'] ); ?></a><?php endif; ?>
    </div>
  </div>
</div>
	<?php
}, 6 );
