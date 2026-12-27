<?php
/* صفحة المساق: ترويسة بعنوان المساق؛ بطاقات (المحاضر والفئة، عن المساق، المنهج) وشريط جانبي (الصورة والسعر والاشتراك). عند فتح درس ينتقل المنهج إلى اليمين وتظهر واجهة الدرس. الدروس تُفتح داخل الصفحة نفسها */
get_header();
while ( have_posts() ) : the_post();
	$cid    = get_the_ID();
	$secs   = rw_course_sections( $cid );
	$n      = rw_course_counts( $cid );
	$dur    = rw_course_total_label( $cid );
	$all    = rw_course_lessons( $cid );
	$groups = get_the_terms( $cid, 'rw_group' );
	$subbed = rw_is_subscribed( $cid );
	$prog   = rw_course_progress( $cid );
	$donei  = $prog['ids'];
	$grd    = rw_can_see_grades( $cid ) ? rw_course_grades( $cid ) : array( 'n' => 0, 'items' => array() ); /* درجات الطالب في الاختبارات */
	$state  = rw_access_state( $cid );
	$opts   = rw_opts( $cid );
	$rating = rw_course_rating( $cid );
	$stu    = rw_course_students_total( $cid );
	$full   = rw_course_is_full( $cid );
	$price  = trim( (string) get_post_meta( $cid, '_rw_price', true ) );
	$levels = rw_levels();
	$level  = (string) get_post_meta( $cid, '_rw_level', true );
	$access = rw_access_label( $opts );
	$is_open = rw_course_is_open( $cid );
	$first_open = rw_first_open_lesson( $cid ); /* أول درس متاح للزائر (مساق مفتوح أو درس معاينة) */

	/* الدرس المفتوح من ?lesson= (يجب أن يكون من دروس هذا المساق) */
	$cur = null;
	$want = isset( $_GET['lesson'] ) ? (int) $_GET['lesson'] : 0;
	foreach ( $all as $l ) { if ( (int) $l->ID === $want ) { $cur = $l; break; } }

	/* زر «تابع»: أول درس لم يُنجز */
	$resume = $all ? $all[0] : null;
	foreach ( $all as $l ) { if ( ! in_array( (int) $l->ID, $donei, true ) ) { $resume = $l; break; } }
?>
<article class="rw-course">
  <?php $hero_img = has_post_thumbnail() ? get_the_post_thumbnail_url( $cid, 'large' ) : ''; ?>
  <header class="rw-chero rw-chero--slim<?php echo $hero_img ? ' rw-chero--img' : ''; ?>"<?php echo $hero_img ? ' style="--rw-hero-img:url(\'' . esc_url( $hero_img ) . '\')"' : ''; ?>>
    <div class="rw-wrap rw-chero__course<?php echo has_post_thumbnail() ? ' has-cover' : ''; ?>">
      <?php if ( has_post_thumbnail() ) : ?><div class="rw-chero__cover"><?php the_post_thumbnail( 'large' ); ?></div><?php endif; ?>
      <div class="rw-chero__main">
        <?php $mode = (string) get_post_meta( $cid, '_rw_mode', true ); $modes = array( 'complete' => rw_cd_label( 'mode_complete' ), 'renewing' => rw_cd_label( 'mode_renew' ) ); ?>
        <div class="rw-chero__titlerow">
          <h1><?php the_title(); ?></h1>
          <?php if ( isset( $modes[ $mode ] ) && rw_cd_bool( 'show_mode', true ) ) : ?><span class="rw-cmode rw-cmode--<?php echo esc_attr( $mode ); ?>" title="وضع المساق"><?php echo esc_html( $modes[ $mode ] ); ?></span><?php endif; ?>
        </div>
        <div class="rw-cs-card">
  <?php if ( $price !== '' ) : ?><p class="rw-cs-price"><?php echo rw_price_html( $cid ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
            <?php if ( $is_open ) : ?><p class="rw-muted rw-cs-note"><?php echo esc_html( rw_cd_label( 'note_open' ) ); ?></p><?php elseif ( $first_open ) : ?><p class="rw-muted rw-cs-note"><?php echo esc_html( rw_cd_label( 'note_preview' ) ); ?></p><?php endif; ?>
  
            <div class="rw-cs-cta">
              <?php if ( ! $subbed && $first_open && $all ) : ?>
                <a class="rw-btn rw-cs-cta__main" data-lesson="<?php echo (int) $first_open->ID; ?>" href="<?php echo esc_url( rw_lesson_url( $cid, $first_open->ID ) ); ?>"><?php echo esc_html( rw_cd_label( $is_open ? 'btn_start' : 'btn_trial' ) ); ?></a>
              <?php endif; ?>
              <?php $sub_cls = ( ! $subbed && $first_open ) ? 'rw-btn rw-btn--line rw-cs-cta__main' : 'rw-btn rw-cs-cta__main'; ?>
              <?php if ( $subbed ) : ?>
                <?php if ( $resume ) : ?><a class="rw-btn rw-cs-cta__main" data-lesson="<?php echo (int) $resume->ID; ?>" href="<?php echo esc_url( rw_lesson_url( $cid, $resume->ID ) ); ?>"><?php echo esc_html( rw_cd_label( $prog['done'] ? 'btn_continue' : 'btn_begin' ) ); ?></a><?php endif; ?>
                <button type="button" class="rw-btn rw-cs-cta__main rw-unsub rw-unsub--cta" data-course="<?php echo (int) $cid; ?>"><?php echo esc_html( rw_cd_label( 'btn_unsub' ) ); ?></button>
              <?php elseif ( $state === 'expired' || $state === 'finished' ) : ?>
                <?php if ( $opts['repurchase'] ) { echo rw_subscribe_button( $cid, $sub_cls, rw_cd_label( 'btn_resubscribe' ) ); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
              <?php elseif ( $full ) : ?>
                <span class="rw-muted rw-cs-cta__main">اكتمل العدد الأقصى للطلاب</span>
              <?php elseif ( $all ) : ?>
                <?php echo rw_subscribe_button( $cid, $sub_cls, $is_open ? rw_cd_label( 'btn_subscribe_open' ) : '', $is_open ? rw_cd_label( 'btn_login_open' ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
              <?php endif; ?>
              <button type="button" class="rw-share" data-title="<?php echo esc_attr( get_the_title() ); ?>" data-url="<?php echo esc_url( get_permalink() ); ?>" aria-label="مشاركة المساق" title="مشاركة"><svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/></svg></button>
            </div>
            <?php if ( $state === 'expired' || $state === 'finished' ) : ?><p class="rw-notice"><?php echo $state === 'expired' ? 'انتهت مدة وصولك إلى هذا المساق.' : 'أنهيت هذا المساق.'; ?></p><?php endif; ?>
  
            <ul class="rw-cs-meta">
              <?php if ( $level !== '' && isset( $levels[ $level ] ) ) : ?><li><span>المستوى</span><b><?php echo esc_html( $levels[ $level ] ); ?></b></li><?php endif; ?>
              <?php if ( $n['lessons'] ) : ?><li><span>الدروس</span><b><?php echo (int) $n['lessons']; ?> درسًا</b></li><?php endif; ?>
              <?php if ( $n['quizzes'] ) : ?><li><span>الاختبارات</span><b><?php echo (int) $n['quizzes']; ?></b></li><?php endif; ?>
              <?php if ( $secs ) : ?><li><span>الوحدات</span><b><?php echo count( $secs ); ?></b></li><?php endif; ?>
              <?php if ( $dur ) : ?><li><span>المدة</span><b><?php echo esc_html( $dur ); ?></b></li><?php endif; ?>
              <?php if ( $stu ) : ?><li><span>الطلاب</span><b><?php echo (int) $stu; ?></b></li><?php endif; ?>
              <?php if ( $access !== '' ) : ?><li><span>مدة الوصول</span><b><?php echo esc_html( $access ); ?></b></li><?php endif; ?>
              <?php if ( $opts['off_on'] ) : ?><li><span>النوع</span><b>دورة حضورية</b></li><?php endif; ?>
              <?php if ( $grd['n'] ) : ?><li class="rw-cs-gradeli"><button type="button" class="rw-gcap" data-rw-grades-open aria-haspopup="dialog" aria-controls="rw-gmodal" title="عرض نتائجك في الاختبارات"><span>درجتك</span><b data-rw-grade><?php echo esc_html( rw_grade_summary_text( $grd ) ); ?></b></button></li><?php endif; ?>
              <?php if ( $subbed && $prog['total'] ) : ?><li><span>تقدّمك</span><b data-rw-progress>أنجزت <?php echo (int) $prog['done']; ?> من <?php echo (int) $prog['total']; ?></b></li><?php endif; ?>
            </ul>
        </div>
      </div>
    </div>
  </header>

  <div class="rw-wrap rw-course__body">
    <div class="rw-cstudy rw-cs<?php echo $cur ? ' has-lesson' : ''; ?>">

      <div class="rw-cs-info rw-box">
        <?php if ( $opts['show_author'] ) : ?>
        <div class="rw-cs-info__c">
          <img class="rw-avatar" src="<?php echo esc_url( get_avatar_url( (int) get_post_field( 'post_author', $cid ), array( 'size' => 96 ) ) ); ?>" alt="" width="48" height="48">
          <div><small><?php echo esc_html( rw_cd_label( 'lbl_author' ) ); ?></small><b><?php echo esc_html( rw_course_instructor( $cid ) ); ?></b></div>
        </div>
        <?php endif; ?>
        <?php /* المجموعة والحقيبة تظهران دائمًا لتبقى البطاقة من ثلاثة أعمدة؛ وإن لم يُحدَّد شيء تظهر شرطة */ ?>
        <div class="rw-cs-info__c">
          <span class="rw-cs-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg></span>
          <div><small><?php echo esc_html( rw_cd_label( 'lbl_group' ) ); ?></small><b><?php $gl = array(); if ( $groups && ! is_wp_error( $groups ) ) { foreach ( $groups as $gr ) { $gl[] = '<a href="' . esc_url( get_term_link( $gr ) ) . '">' . esc_html( $gr->name ) . '</a>'; } } echo $gl ? implode( '، ', $gl ) : '—'; // phpcs:ignore WordPress.Security.EscapeOutput ?></b></div>
        </div>
        <?php $bags = get_the_terms( $cid, 'rw_bag' ); ?>
        <div class="rw-cs-info__c">
          <span class="rw-cs-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 10a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v9a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 19zM9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7M5 13h14M10 13v2h4v-2"/></svg></span>
          <div><small><?php echo esc_html( rw_cd_label( 'lbl_bag' ) ); ?></small><b><?php $bl = array(); if ( $bags && ! is_wp_error( $bags ) ) { $seen_rb = array(); foreach ( $bags as $bg ) { $rb = get_term( rw_bag_root_id( (int) $bg->term_id ), 'rw_bag' ); if ( ! $rb || is_wp_error( $rb ) ) { $rb = $bg; } if ( isset( $seen_rb[ $rb->term_id ] ) ) { continue; } $seen_rb[ $rb->term_id ] = 1; $bl[] = '<a href="' . esc_url( get_term_link( $rb ) ) . '">' . esc_html( $rb->name ) . '</a>'; } /* الحقيبة الأصل فقط دون مستوياتها */ } echo $bl ? implode( '، ', $bl ) : '—'; // phpcs:ignore WordPress.Security.EscapeOutput ?></b></div>
        </div>
      </div>

      <?php $about = trim( get_the_content() ) !== '' || has_excerpt(); ?>
      <?php if ( $about ) : ?>
      <section class="rw-cs-about rw-box">
        <h2><?php echo esc_html( rw_cd_label( 'about_title' ) ); ?></h2>
        <div class="rw-content"><?php if ( trim( get_the_content() ) !== '' ) { $rw_ab = apply_filters( 'the_content', get_the_content() ); echo function_exists( 'rw_lesson_fix_drive_iframes' ) ? rw_lesson_fix_drive_iframes( $rw_ab, get_the_title() ) : $rw_ab; } else { echo '<p>' . esc_html( get_the_excerpt() ) . '</p>'; } ?></div>
      </section>
      <?php endif; ?>

      <section class="rw-cs-curr rw-curr rw-box" aria-label="<?php echo esc_attr( rw_cd_label( 'curr_title' ) ); ?>">
        <h2><?php echo esc_html( rw_cd_label( 'curr_title' ) ); ?></h2>
        <?php if ( $subbed && $prog['total'] ) : ?><p class="rw-cs-prog" data-rw-progress>أنجزت <?php echo (int) $prog['done']; ?> من <?php echo (int) $prog['total']; ?></p><?php endif; ?>
        <?php if ( ! $secs ) : ?>
          <p class="rw-empty">لم تُضف دروس لهذا المساق بعد.</p>
        <?php else :
			/* القسم الذي وصل إليه الطالب: أول قسم فيه درس لم يُنجَز (أو الأخير إن أنجز الكل). يُوسَّع وحده ما دام لديه تقدّم ولم يفتح درسًا بعينه */
			$reach = -1;
			if ( ! $cur && is_user_logged_in() && $donei && rw_setting( 'curr_open' ) === 'first' ) {
				foreach ( $secs as $rsi => $rsec ) {
					foreach ( $rsec['items'] as $rl ) { if ( ! in_array( (int) $rl->ID, $donei, true ) ) { $reach = $rsi; break 2; } }
				}
				if ( $reach < 0 ) { $reach = count( $secs ) - 1; }
			}
			foreach ( $secs as $si => $sec ) :
			$has_cur = false;
			foreach ( $sec['items'] as $l ) { if ( $cur && (int) $l->ID === (int) $cur->ID ) { $has_cur = true; } }
			$mode = rw_setting( 'curr_open' );
			$open = $cur ? ( $has_cur || $mode === 'all' ) : ( $reach >= 0 ? $si === $reach : ( $mode === 'all' || ( $mode === 'first' && $si === 0 ) ) );
		?>
          <details class="rw-sec"<?php echo $open ? ' open' : ''; ?>>
            <summary><span><?php echo esc_html( $sec['title'] !== '' ? $sec['title'] : 'الوحدة ' . ( $si + 1 ) ); ?></span><small><?php echo count( $sec['items'] ); ?></small></summary>
            <ol class="rw-lessons">
              <?php foreach ( $sec['items'] as $l ) :
				$kind   = rw_lesson_display_kind( $l->ID );
				$locked = ! rw_can_view_lesson( $l );
				$isdone = in_array( (int) $l->ID, $donei, true );
			  ?>
                <li<?php echo ( $cur && (int) $l->ID === (int) $cur->ID ) ? ' class="is-current"' : ''; ?> data-lesson="<?php echo (int) $l->ID; ?>">
                  <a href="<?php echo esc_url( rw_lesson_url( $cid, $l->ID ) ); ?>" data-lesson="<?php echo (int) $l->ID; ?>">
                    <?php echo rw_tick_html( $l->ID, $isdone ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                    <?php if ( $kind !== 'text' ) { echo rw_kind_icon( $kind ); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
                    <span class="rw-lessons__t"><?php echo esc_html( get_the_title( $l ) ); ?></span>
                    <?php echo rw_grade_badge_html( $l->ID, $grd ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                    <?php if ( $locked ) : ?><span class="rw-lockic" title="للمشتركين" aria-label="للمشتركين"><svg viewBox="0 0 24 24"><path d="M6 11h12v9H6zM8.5 11V8a3.5 3.5 0 0 1 7 0v3"/></svg></span><?php endif; ?>
                  </a>
                </li>
              <?php endforeach; ?>
            </ol>
          </details>
        <?php endforeach; endif; ?>
      </section>

      <section id="rw-viewer" class="rw-viewer rw-cs-viewer rw-box" aria-live="polite"<?php echo $cur ? '' : ' hidden'; ?>><?php if ( $cur ) { echo rw_lesson_viewer_html( $cur ); // phpcs:ignore WordPress.Security.EscapeOutput
      } ?></section>

      <div class="rw-extras rw-cs-extras">
        <?php echo rw_course_certificate_html( $cid ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <?php echo rw_course_extras_html( $cid ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        <?php echo rw_course_materials_html( $cid ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      </div>

    </div>
  </div>
<?php $rw_gh = rw_course_grades_html( $cid ); if ( $rw_gh !== '' ) : /* نتائج الاختبارات: نافذة منبثقة تُفتح من كبسولة الدرجة */ ?>
<div class="rw-gmodal" id="rw-gmodal" role="dialog" aria-modal="true" aria-label="نتائجك في الاختبارات" hidden>
  <div class="rw-gmodal__card" tabindex="-1">
    <button type="button" class="rw-gmodal__x" data-rw-gclose aria-label="إغلاق">&times;</button>
    <?php echo $rw_gh; // phpcs:ignore WordPress.Security.EscapeOutput ?>
  </div>
</div>
<?php endif; ?>
</article>
<?php endwhile; get_footer();
