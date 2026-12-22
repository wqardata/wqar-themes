<?php
/**
 * الدراسة داخل صفحة المساق (بلا LearnPress): الاشتراك مجاني بضغطة زر، والدروس تُفتح داخل صفحة المساق نفسها.
 * - الاشتراك والإنجاز يُحفظان في جداول قاعدة بيانات الأعضاء (inc/members) فلا يعتمدان على المتصفح ولا على LearnPress.
 * - الدرس لا يُعرض إلا للمشترك أو إن كان «معاينة» أو لمن يحرر المساق، والفحص يتم في الخادم.
 * - روابط الدروس القديمة تُحوَّل إلى صفحة المساق (?lesson=ID).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- حالة المستخدم ---------- */
function rw_user_done_ids() {
	$uid = get_current_user_id();
	return $uid ? RWM_Repo::user_done_ids( $uid ) : array();
}
/** مشترك وله حق الوصول الآن (تُراعى مدة الوصول والحظر بعد الإنهاء: inc/course-settings.php) */
function rw_is_subscribed( $course_id ) { return rw_access_state( $course_id ) === 'ok'; }

/** هل المساق مفتوح للزوار دون تسجيل؟ (الإعداد العام لكل المساقات، أو خيار المساق نفسه) */
function rw_course_is_open( $course_id ) {
	if ( rw_setting( 'guest_open' ) ) { return true; }
	$o = rw_opts( $course_id );
	return ! empty( $o['open'] );
}

function rw_can_view_lesson( $lesson ) {
	$cid = (int) $lesson->post_parent;
	if ( current_user_can( 'edit_post', $cid ) ) { return true; }
	if ( $cid && get_post_status( $cid ) !== 'publish' ) { return false; } /* مساق مسودة أو محذوف: دروسه ليست متاحة */
	/* مساق محمي بكلمة سر: لا تُعرض دروسه (ولا اختباراته) قبل إدخالها، وإلا كانت الحماية على الوصف وحده */
	if ( $cid && post_password_required( $cid ) ) { return false; }
	if ( rw_course_is_open( $cid ) ) { return true; } /* لا يوجد شرط للتسجيل */
	if ( in_array( get_post_meta( $lesson->ID, '_rw_preview', true ), array( '1', 'yes', 'on' ), true ) ) { return true; }
	return rw_is_subscribed( $cid );
}

/** زر «تم»: لأي مستخدم مسجّل دخوله يحق له مشاهدة الدرس (مشترك، أو محرّر، أو درس معاينة، أو مساق بلا شرط تسجيل) */
function rw_can_mark_done( $lesson ) {
	return is_user_logged_in() && $lesson && $lesson->post_parent && rw_can_view_lesson( $lesson );
}

/** أول درس يستطيع المستخدم الحالي (ولو كان زائرًا) مشاهدته دون اشتراك؛ null إن لم يوجد */
function rw_first_open_lesson( $course_id ) {
	foreach ( rw_course_lessons( $course_id ) as $l ) {
		if ( rw_can_view_lesson( $l ) ) { return $l; }
	}
	return null;
}

/** تقدّم المستخدم في المساق: array( done, total, done_ids ) */
function rw_course_progress( $course_id ) {
	$ids  = rw_course_lesson_ids( $course_id );
	$done = array_values( array_intersect( $ids, rw_user_done_ids() ) );
	return array( 'done' => count( $done ), 'total' => count( $ids ), 'ids' => $done );
}

function rw_lesson_url( $course_id, $lesson_id ) {
	return add_query_arg( 'lesson', (int) $lesson_id, get_permalink( $course_id ) );
}

/* ---------- عناصر العرض ---------- */
function rw_tick_html( $id, $done ) {
	return '<span class="rw-tick' . ( $done ? ' is-done' : '' ) . '" data-lesson="' . (int) $id . '" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>';
}

/** زر الاشتراك (أو رابط تسجيل الدخول للزائر) */
function rw_subscribe_button( $course_id, $class = 'rw-btn', $label = '', $guest_label = '' ) {
	if ( is_user_logged_in() ) {
		return '<button type="button" class="' . esc_attr( $class ) . ' rw-sub" data-course="' . (int) $course_id . '">' . esc_html( $label !== '' ? $label : rw_cd_label( 'btn_subscribe' ) ) . '</button>';
	}
	/* زر «سجّل لتتابع تقدّمك» (المساق المفتوح) يفتح نافذة الحساب نفسها التي تفتحها أيقونة الترويسة؛ والرابط يبقى احتياطًا إن تعذّر تشغيل الجافاسكربت */
	$h = '<a class="' . esc_attr( $class ) . '" href="' . esc_url( wp_login_url( get_permalink( $course_id ) ) ) . '"' . ( $guest_label !== '' ? ' data-account-open aria-haspopup="dialog"' : '' ) . '>' . esc_html( $guest_label !== '' ? $guest_label : rw_cd_label( 'btn_login' ) ) . '</a>';
	/* التسجيل من صفحة الموقع (inc/members/class-register.php) ويعود الزائر إلى المساق بعد التسجيل */
	$reg = RWM_Register::url( get_permalink( $course_id ) );
	if ( $reg !== '' ) {
		$h .= ' <a class="rw-sublink" href="' . esc_url( $reg ) . '">' . esc_html( rw_cd_label( 'btn_register' ) ) . '</a>';
	} elseif ( get_option( 'users_can_register' ) ) {
		$h .= ' <a class="rw-sublink" href="' . esc_url( wp_registration_url() ) . '">' . esc_html( rw_cd_label( 'btn_register' ) ) . '</a>';
	}
	return $h;
}

/** منطقة الدرس: العنوان والمحتوى وزر «تم» والتنقل؛ أو بطاقة القفل لغير المشترك */
/** ملفات الدرس المرفقة (المستوردة من LearnPress): تظهر لمن يحق له مشاهدة الدرس */
function rw_lesson_files_html( $lesson_id ) {
	$f = json_decode( (string) get_post_meta( $lesson_id, '_rw_files', true ), true );
	if ( ! is_array( $f ) || ! $f ) { return ''; }
	$h = '<section class="rw-xinfo rw-xinfo--mat"><h3>' . ( function_exists( 'rw_att_icon' ) ? rw_att_icon() : '' ) . 'مرفقات</h3><ul>';
	foreach ( $f as $m ) {
		if ( empty( $m['u'] ) ) { continue; }
		$h .= '<li><a href="' . esc_url( $m['u'] ) . '" target="_blank" rel="noopener" download>' . esc_html( isset( $m['t'] ) && $m['t'] !== '' ? $m['t'] : rw_mat_default_title( $m['u'] ) ) . '</a></li>';
	}
	return $h . '</ul></section>';
}

/** يستخرج أول مشغّل Google Drive مضمّن من محتوى درس قديم؛ يعيد array( html المشغّل أو '', المحتوى بعد إزالته ) */
function rw_lesson_take_drive_player( $body, $title = '', $native = true ) {
	if ( $body === '' || ! preg_match_all( '~<iframe\b[^>]*>\s*(?:</iframe>)?~i', $body, $all, PREG_OFFSET_CAPTURE ) ) { return array( '', $body ); }
	foreach ( $all[0] as $hit ) {
		if ( ! preg_match( '~\bsrc\s*=\s*(["\'])([^"\']*)\1~i', $hit[0], $sm ) ) { continue; }
		$src = html_entity_decode( $sm[2], ENT_QUOTES, 'UTF-8' );
		if ( rw_drive_id( $src ) === '' ) { continue; }
		$html = $native ? rw_drive_video_html( $src, $title ) : rw_drive_audio_html( $src, $title ); /* درس صوتي: مشغّل الصوت */
		if ( $html === '' ) {
			$html = '<div class="rw-embed rw-embed--drive"><iframe src="' . esc_url( rw_embed_url( $src ) ) . '" allow="autoplay" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr( $title ) . '"></iframe></div>';
		}
		$rest = substr( $body, 0, $hit[1] ) . substr( $body, $hit[1] + strlen( $hit[0] ) );
		for ( $i = 0; $i < 3; $i++ ) { /* أغلفة فارغة خلّفها المشغّل المحذوف */
			$rest = preg_replace( array( '~<figure\b[^>]*>\s*</figure>~i', '~<div\b[^>]*>\s*</div>~i', '~<p>(?:\s|&nbsp;|<br\s*/?>)*</p>~i' ), '', $rest );
		}
		return array( $html, trim( $rest ) );
	}
	return array( '', $body );
}

/** يوحّد أي iframe لملف Drive داخل محتوى الدرس: مشغّل المتصفح الكامل إن وُجد مفتاح API، وإلا /preview (ويحذف u/0 وview).
 *  لا يمس غير Drive. */
function rw_lesson_fix_drive_iframes( $html, $title = '' ) {
	$html = (string) $html;
	if ( $html === '' || stripos( $html, 'drive.google.com' ) === false ) { return $html; }
	return preg_replace_callback( '~<iframe\b[^>]*?\bsrc\s*=\s*(["\'])([^"\']*)\1[^>]*>\s*(?:</iframe>)?~i', function ( $m ) use ( $title ) {
		$src = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );
		if ( rw_drive_id( $src ) === '' ) { return $m[0]; }
		$nat = rw_drive_video_html( $src, $title );
		if ( $nat !== '' ) { return $nat; }
		return '<iframe src="' . esc_url( rw_embed_url( $src ) ) . '" allow="autoplay; fullscreen" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr( $title ) . '"></iframe>';
	}, $html );
}

/** من محتوى الدرس: الكتل التي فيها مرفقات فقط (روابط، إطارات، object/embed، صوت/فيديو، شورتكودات وسائط)، دون نصوص الوصف */
function rw_lesson_keep_attachments( $html ) {
	$html = (string) $html;
	if ( trim( $html ) === '' ) { return ''; }
	$sc = '~\[(?:rw_media|audio|video|embed|playlist|gallery)\b~i';
	if ( ! class_exists( 'DOMDocument' ) ) {
		return preg_match_all( '~<a\b[^>]*>.*?</a>|<iframe\b[^>]*>\s*(?:</iframe>)?|<(?:object|embed|audio|video)\b.*?(?:</(?:object|audio|video)>|/?>)|\[(?:rw_media|audio|video|embed)\b[^\]]*\]~is', $html, $m ) ? implode( '', $m[0] ) : '';
	}
	$prev = libxml_use_internal_errors( true );
	$d    = new DOMDocument();
	$d->loadHTML( '<?xml encoding="utf-8"?><div id="rwroot">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	$xp   = new DOMXPath( $d );
	$root = $xp->query( '//div[@id="rwroot"]' )->item( 0 );
	if ( ! $root ) { return ''; }
	$out = '';
	foreach ( iterator_to_array( $root->childNodes ) as $n ) {
		if ( $n->nodeType === XML_TEXT_NODE ) { if ( preg_match( $sc, $n->nodeValue ) ) { $out .= trim( $n->nodeValue ); } continue; }
		if ( $n->nodeType !== XML_ELEMENT_NODE ) { continue; }
		$self = in_array( strtolower( $n->nodeName ), array( 'a', 'iframe', 'object', 'embed', 'audio', 'video' ), true );
		if ( $self || $xp->query( './/a|.//iframe|.//object|.//embed|.//audio|.//video', $n )->length || preg_match( $sc, $n->textContent ) ) { $out .= $d->saveHTML( $n ); }
	}
	return $out;
}

/** أيقونة تنزيل أعلى يسار مشغّل الفيديو أو الصوت في الدرس: لروابط Drive والملفات المباشرة فقط (لا يوتيوب ولا فيميو) */
function rw_lesson_media_dl_btn( $lesson_id, $kind ) {
	if ( ! in_array( $kind, array( 'video', 'audio' ), true ) || ! function_exists( 'rw_dl_url' ) ) { return ''; }
	$url = trim( (string) get_post_meta( $lesson_id, '_rw_media_url', true ) );
	if ( $url === '' ) { return ''; }
	$path = wp_parse_url( $url, PHP_URL_PATH );
	$ext  = is_string( $path ) ? strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) : '';
	if ( rw_drive_id( $url ) === '' && ! in_array( $ext, array( 'mp4', 'webm', 'mov', 'm4v', 'mp3', 'm4a', 'ogg', 'oga', 'wav', 'aac' ), true ) ) { return ''; }
	return '<a class="rw-dl rw-dl--media" href="' . esc_url( rw_dl_url( $url ) ) . '" download aria-label="تنزيل المادة" title="تنزيل المادة"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19h14"/></svg></a>';
}

function rw_lesson_viewer_html( $lesson ) {
	$cid  = (int) $lesson->post_parent;
	list( $prev, $next ) = rw_lesson_neighbors( $lesson );
	$out  = '<h2 class="rw-viewer__title">' . esc_html( get_the_title( $lesson ) ) . '</h2>';

	if ( ! rw_can_view_lesson( $lesson ) ) {
		$out .= '<div class="rw-lock"><p>هذا الدرس متاح للمشتركين في المساق. الاشتراك مجاني.</p><p>' . rw_subscribe_button( $cid ) . '</p></div>';
	} else {
		$kind  = rw_lesson_kind( $lesson->ID );
		$media = rw_lesson_render( $lesson->ID );
		$body  = trim( (string) $lesson->post_content );
		/* درس قديم: مشغّل Drive مضمّن داخل المحتوى يُنقل تحت العنوان مباشرة بحجم مناسب ويُزال من المحتوى */
		if ( $media === '' && $kind !== 'quiz' ) {
			list( $media, $body ) = rw_lesson_take_drive_player( $body, get_the_title( $lesson ), $kind !== 'audio' );
		}
		if ( $media !== '' ) { $out .= '<div class="rw-lesson__media">' . $media . rw_lesson_media_dl_btn( $lesson->ID, $kind ) . '</div>'; }
		$out .= rw_lesson_materials_html( $lesson ); /* ملفات المساق المسندة لهذا الدرس تحت المشغّل مباشرة */
		if ( $kind === 'quiz' ) { $out .= rw_lesson_quiz_html( $lesson->ID ); }
		/* زر «عرض الوصف» في محرر الدرس: إن لم يُفعَّل لا يُعرض صندوق المحتوى إطلاقًا */
		/* درس نوعه المحفوظ «نص» (قديم/مستورد) لكن فيه مشغّل: يُعامل كدرس وسائط، فصندوق المحتوى مخفي ما لم يُفعَّل زره */
		$dk = ( $kind === 'text' && $media !== '' ) ? 'video' : $kind;
		if ( function_exists( 'rw_lesson_show_desc' ) && ! rw_lesson_show_desc( $lesson->ID, $dk, $lesson->post_content ) ) {
			/* الوصف مخفي: تبقى المرفقات وحدها (أي كتلة فيها رابط أو إطار أو ملف/وسائط مضمّنة أو شورتكود وسائط)، وإن لم توجد فلا يظهر شيء */
			$keep = rw_lesson_keep_attachments( $body );
			$body = $keep;
		}
		/* المحتوى الذي لا يبقى فيه إلا فراغات أو أغلفة فارغة (&nbsp; وما شابه) لا يُعرض في صندوق فارغ */
		$plain = trim( str_replace( array( "\xC2\xA0", "\xE2\x80\x8B" ), ' ', html_entity_decode( wp_strip_all_tags( $body ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( $plain === '' && ! preg_match( '~<(img|video|audio|table|hr)\b~i', $body ) ) { $body = ''; }
		if ( $body !== '' ) { $out .= '<div class="rw-content rw-lesson__content">' . rw_link_content_images( rw_preview_filelinks( $kind !== 'audio' ? rw_lesson_fix_drive_iframes( apply_filters( 'the_content', $body ), get_the_title( $lesson ) ) : apply_filters( 'the_content', $body ) ) ) . '</div>'; }
		$out .= rw_lesson_files_html( $lesson->ID );
		if ( $kind !== 'quiz' ) { /* أسئلة مضافة مع الدرس: تُعرض تحت محتواه مباشرة */
			$lq = rw_lesson_quiz_html( $lesson->ID );
			if ( $lq !== '' ) { $out .= '<section class="rw-lesson__quiz"><h3 class="rw-lesson__qh">سؤال الدرس:</h3>' . $lq . '</section>'; }
		}
		$done_html = '';
		if ( rw_can_mark_done( $lesson ) ) {
			$done = in_array( (int) $lesson->ID, rw_user_done_ids(), true );
			$lock = ! $done && function_exists( 'rw_lesson_needs_pass' ) && rw_lesson_needs_pass( $lesson ); /* النجاح في اختبار الدرس شرط لتعليمه «تم» (إعداد المساق) */
			$done_html = '<button type="button" class="rw-done' . ( $done ? ' is-done' : '' ) . ( $lock ? ' is-locked' : '' ) . '" data-lesson="' . (int) $lesson->ID . '" aria-pressed="' . ( $done ? 'true' : 'false' ) . '"' . ( $lock ? ' data-needpass="1" title="انجح في اختبار الدرس أولًا"' : '' ) . '>' . esc_html( rw_cd_label( 'btn_done' ) ) . '</button>';
		}
	}

	$done_html = isset( $done_html ) ? $done_html : '';
	$out .= '<nav class="rw-lesson__nav" aria-label="التنقل بين الدروس">';
	$out .= $prev ? '<a class="rw-btn rw-btn--line rw-lnav__prev" data-lesson="' . (int) $prev->ID . '" href="' . esc_url( rw_lesson_url( $cid, $prev->ID ) ) . '" aria-label="' . esc_attr( rw_cd_label( 'btn_prev' ) ) . '" title="' . esc_attr( rw_cd_label( 'btn_prev' ) ) . '"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16M14 6l6 6-6 6"/></svg></a>' : '<span></span>';
	$out .= $done_html;
	$out .= $next ? '<a class="rw-btn rw-lnav__next" data-lesson="' . (int) $next->ID . '" href="' . esc_url( rw_lesson_url( $cid, $next->ID ) ) . '" aria-label="' . esc_attr( rw_cd_label( 'btn_next' ) ) . '" title="' . esc_attr( rw_cd_label( 'btn_next' ) ) . '"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12H4M10 6l-6 6 6 6"/></svg></a>' : '<span></span>';
	$out .= '</nav>';
	/* معاينات الملفات المضمّنة في نص الدرس: لا تُحمَّل عند فتح الدرس بل حين تقترب من الشاشة (assets/lesson.js)، فلا تتزاحم عدة عارضات PDF */
	$out = preg_replace_callback( '~<div class="rw-file__pv">.*?</div>~s', function ( $m ) {
		return preg_replace( '~<iframe\b([^>]*?)\ssrc=~i', '<iframe$1 data-src=', $m[0] );
	}, $out );
	return $out;
}

/* ---------- Ajax ---------- */
function rw_ajax_lesson() {
	$l = get_post( isset( $_GET['id'] ) ? (int) $_GET['id'] : 0 );
	if ( ! $l || $l->post_type !== 'rw_lesson' || ! $l->post_parent ) { wp_send_json_error( null, 404 ); }
	$c = get_post( (int) $l->post_parent );
	if ( ! $c || $c->post_type !== 'rw_course' ) { wp_send_json_error( null, 404 ); }
	if ( ( $l->post_status !== 'publish' || $c->post_status !== 'publish' ) && ! current_user_can( 'edit_post', $c->ID ) ) { wp_send_json_error( null, 404 ); }
	nocache_headers();
	wp_send_json_success( array( 'id' => (int) $l->ID, 'html' => rw_lesson_viewer_html( $l ) ) );
}
add_action( 'wp_ajax_rw_lesson', 'rw_ajax_lesson' );
add_action( 'wp_ajax_nopriv_rw_lesson', 'rw_ajax_lesson' );

add_action( 'wp_ajax_rw_subscribe', function () {
	check_ajax_referer( 'rw_study', 'nonce' );
	$cid = isset( $_POST['course'] ) ? (int) $_POST['course'] : 0;
	$c   = get_post( $cid );
	if ( ! $c || $c->post_type !== 'rw_course' || $c->post_status !== 'publish' ) { wp_send_json_error( null, 404 ); }
	if ( post_password_required( $c ) && ! current_user_can( 'edit_post', $c->ID ) ) { wp_send_json_error( array( 'msg' => 'هذا المساق محمي بكلمة سر.' ), 403 ); }
	$uid   = get_current_user_id();
	$was   = RWM_Repo::is_enrolled( $uid, $cid );
	$o     = rw_opts( $cid );
	$state = rw_access_state( $cid );
	/* من ألغى اشتراكه ثم عاد: مدته محسوبة من اشتراكه الأول، وإلا كان الإلغاء وإعادة الاشتراك يجددها بلا حد */
	$keep = null;
	if ( ! $was && $o['block_end'] && $o['dur_n'] > 0 && ( $first = RWM_Repo::cancelled_ts( $uid, $cid ) ) ) {
		$u = rw_dur_units();
		if ( time() > $first + $o['dur_n'] * $u[ $o['dur_u'] ][1] ) { $was = true; $state = 'expired'; } else { $keep = $first; }
	}
	if ( ! $was || $state !== 'ok' ) {
		if ( $was ) { /* إعادة اشتراك بعد انتهاء المدة أو إنهاء المساق */
			if ( ! $o['repurchase'] ) { wp_send_json_error( array( 'msg' => 'انتهى وصولك إلى هذا المساق ولا تُتاح إعادة الاشتراك فيه.' ), 403 ); }
			$choice = isset( $_POST['reset'] ) ? sanitize_key( wp_unslash( $_POST['reset'] ) ) : '';
			if ( $o['repurchase_act'] === 'ask' && $choice === '' ) { wp_send_json_success( array( 'ask' => 1 ) ); }
			if ( $o['repurchase_act'] === 'reset' || ( $o['repurchase_act'] === 'ask' && $choice === '1' ) ) {
				RWM_Repo::clear_course_progress( $uid, $cid );
			}
		} elseif ( $o['max'] > 0 && rw_course_students( $cid ) >= $o['max'] ) {
			wp_send_json_error( array( 'msg' => 'اكتمل العدد الأقصى للطلاب في هذا المساق.' ), 403 );
		}
		RWM_Repo::enroll( $uid, $cid, $keep ); /* اشتراك جديد أو إعادة اشتراك: الحالة نشط ووقت الاشتراك الآن */
	}

	/* نعود للدرس الذي كان مفتوحًا، وإلا لأول درس لم يُنجز */
	$list = rw_course_lessons( $cid );
	$ids  = wp_list_pluck( $list, 'ID' );
	$want = isset( $_POST['lesson'] ) ? (int) $_POST['lesson'] : 0;
	if ( ! in_array( $want, array_map( 'intval', $ids ), true ) ) {
		$done = rw_user_done_ids();
		$want = 0;
		foreach ( $ids as $id ) { if ( ! in_array( (int) $id, $done, true ) ) { $want = (int) $id; break; } }
		if ( ! $want && $ids ) { $want = (int) $ids[0]; }
	}
	wp_send_json_success( array( 'url' => $want ? rw_lesson_url( $cid, $want ) : get_permalink( $cid ) ) );
} );

/* إلغاء الاشتراك: يُزال المساق من اشتراكات المستخدم، ويبقى سجل إنجازه فيعود كما كان إن اشترك ثانيةً */
add_action( 'wp_ajax_rw_unsubscribe', function () {
	check_ajax_referer( 'rw_study', 'nonce' );
	$cid = isset( $_POST['course'] ) ? (int) $_POST['course'] : 0;
	if ( get_post_type( $cid ) !== 'rw_course' ) { wp_send_json_error( null, 404 ); }
	RWM_Repo::cancel( get_current_user_id(), $cid );
	wp_send_json_success( array( 'url' => get_permalink( $cid ) ) );
} );

add_action( 'wp_ajax_rw_done', function () {
	check_ajax_referer( 'rw_study', 'nonce' );
	$l = get_post( isset( $_POST['lesson'] ) ? (int) $_POST['lesson'] : 0 );
	if ( ! $l || $l->post_type !== 'rw_lesson' || ! $l->post_parent || ! rw_can_mark_done( $l ) ) { wp_send_json_error( null, 403 ); }
	$uid  = get_current_user_id();
	$on   = ! RWM_Repo::is_lesson_done( $uid, $l->ID );
	if ( $on && rw_lesson_needs_pass( $l ) ) { wp_send_json_error( array( 'msg' => 'انجح في اختبار هذا الدرس أولًا ثم علّمه منجزًا.' ), 403 ); }
	RWM_Repo::set_lesson_done( $uid, $l->ID, (int) $l->post_parent, $on );
	$p = rw_course_progress( (int) $l->post_parent );
	RWM_Repo::set_completed( $uid, (int) $l->post_parent, $p['total'] > 0 && $p['done'] >= $p['total'] );
	wp_send_json_success( array( 'done' => $on, 'count' => $p['done'], 'total' => $p['total'], 'complete' => rw_course_cert_ready( (int) $l->post_parent ) ) );
} );

/* ---------- منع تسريب محتوى الدروس عبر خلاصات RSS ----------
 * الدرس نوع عام، فكان /?post_type=rw_lesson&feed=rss2 يعرض نص كل درس منشور (ومنها دروس المشتركين) دون أي تحقق. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_feed() ) { return; }
	if ( in_array( 'rw_lesson', (array) $q->get( 'post_type' ), true ) ) { $q->set_404(); $q->set( 'post__in', array( 0 ) ); }
} );
$rw_lesson_feed_guard = function ( $content ) {
	$p = get_post();
	return ( $p && $p->post_type === 'rw_lesson' && ! rw_can_view_lesson( $p ) ) ? '' : $content;
};
add_filter( 'the_content_feed', $rw_lesson_feed_guard, 99 );
add_filter( 'the_excerpt_rss', $rw_lesson_feed_guard, 99 );

/* ---------- الروابط القديمة للدروس → صفحة المساق ---------- */
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'rw_lesson' ) ) { return; }
	$l = get_queried_object();
	if ( $l && $l->post_parent && get_post_type( $l->post_parent ) === 'rw_course' ) {
		wp_safe_redirect( rw_lesson_url( $l->post_parent, $l->ID ), 302 );
		exit;
	}
}, 5 );

/* ---------- السكربتات ---------- */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'rw_course' ) ) { return; }
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_script( 'rewaq-lesson', get_template_directory_uri() . '/assets/lesson.js', array( 'rewaq-backclose' ), $v, true );
	wp_enqueue_script( 'rewaq-cstudy', get_template_directory_uri() . '/assets/cstudy.js', array( 'rewaq-lesson', 'rewaq-backclose' ), $v, true );
	wp_enqueue_script( 'rewaq-cert', get_template_directory_uri() . '/assets/cert.js', array( 'rewaq-cstudy' ), $v, true );
	wp_enqueue_script( 'rewaq-materials', get_template_directory_uri() . '/assets/materials.js', array( 'rewaq-backclose' ), $v, true );
	wp_localize_script( 'rewaq-cstudy', 'RWC', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => is_user_logged_in() ? wp_create_nonce( 'rw_study' ) : '',
		'url'   => get_permalink( get_queried_object_id() ),
		'confirm'  => (bool) rw_setting( 'confirm_done' ),
		'finish'   => (string) rw_setting( 'finish_url' ),
		'cert'     => array( 'name' => rw_cd_label( 'cert_name' ), 'edit' => rw_cd_label( 'cert_edit' ), 'pledge' => rw_setting( 'cert_pledge_on' ) ? array(
			'title' => (string) rw_setting( 'cert_pledge_title' ), 'text' => (string) rw_setting( 'cert_pledge_text' ),
			'check' => (string) rw_setting( 'cert_pledge_check' ), 'next' => (string) rw_setting( 'cert_pledge_next' ),
		) : null ),
	) );
}, 20 );
