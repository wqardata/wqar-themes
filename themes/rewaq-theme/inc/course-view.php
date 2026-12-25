<?php
/**
 * عرض المساق المستورد/المبني في الواجهة: أدوات مساعدة (دروس، وحدات، إحصاءات، اختبار).
 * القوالب: archive-rw_course.php و single-rw_course.php
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** دروس المساق مرتبة. المنشورة للزوار، وكل الحالات لمن يحق له تحرير المساق (معاينة المسودات) */
function rw_course_lessons( $course_id ) {
	static $cache = array();
	$can = current_user_can( 'edit_post', $course_id );
	$key = $course_id . ( $can ? 'a' : 'p' );
	if ( ! isset( $cache[ $key ] ) ) {
		$cache[ $key ] = get_posts( array(
			'post_type' => 'rw_lesson', 'post_parent' => $course_id, 'post_status' => $can ? array( 'publish', 'draft', 'pending', 'private' ) : 'publish',
			'posts_per_page' => -1, 'orderby' => 'menu_order ID', 'order' => 'ASC', 'no_found_rows' => true,
		) );
	}
	return $cache[ $key ];
}

/**
 * أرقام دروس المساق فقط (للعدّ والمدة والتقدم) دون تحميل نصوصها: بطاقة المساق كانت تحمّل نص كل دروسه.
 * $prime: مساقات قائمة كاملة تُجلب دروسها دفعة واحدة.
 */
function rw_course_lesson_ids( $course_id, $prime = array() ) {
	static $cache = array();
	$base = array( 'post_type' => 'rw_lesson', 'posts_per_page' => -1, 'orderby' => 'menu_order ID', 'order' => 'ASC', 'no_found_rows' => true );
	if ( $prime ) {
		$need = array();
		foreach ( array_map( 'intval', $prime ) as $c ) { if ( ! isset( $cache[ $c . 'p' ] ) ) { $need[] = $c; } }
		if ( $need ) {
			$map = get_posts( $base + array( 'post_parent__in' => $need, 'post_status' => 'publish', 'fields' => 'id=>parent' ) );
			foreach ( $need as $c ) { $cache[ $c . 'p' ] = array(); }
			foreach ( (array) $map as $lid => $c ) { $cache[ (int) $c . 'p' ][] = (int) $lid; }
			if ( $map ) { update_meta_cache( 'post', array_keys( $map ) ); }
		}
		return array();
	}
	$can = current_user_can( 'edit_post', $course_id );
	$key = (int) $course_id . ( $can ? 'a' : 'p' );
	if ( ! isset( $cache[ $key ] ) ) {
		$cache[ $key ] = array_map( 'intval', get_posts( $base + array( 'post_parent' => (int) $course_id, 'post_status' => $can ? array( 'publish', 'draft', 'pending', 'private' ) : 'publish', 'fields' => 'ids' ) ) );
		if ( $cache[ $key ] ) { update_meta_cache( 'post', $cache[ $key ] ); }
	}
	return $cache[ $key ];
}

/* أي قائمة مساقات في الموقع: دروسها وصورها تُجلب باستعلام واحد لكل نوع بدل استعلامات لكل بطاقة */
add_filter( 'the_posts', function ( $posts, $q ) {
	if ( is_admin() || count( $posts ) < 2 || ! in_array( $q->get( 'fields' ), array( '', 'all' ), true ) || ! is_object( $posts[0] ) || $posts[0]->post_type !== 'rw_course' ) { return $posts; }
	$ids = wp_list_pluck( $posts, 'ID' );
	update_meta_cache( 'post', $ids );
	$th = array_filter( array_map( 'intval', array_map( 'get_post_thumbnail_id', $ids ) ) );
	if ( $th ) { _prime_post_caches( $th, false, true ); }
	if ( ! current_user_can( 'edit_others_posts' ) ) { rw_course_lesson_ids( 0, $ids ); }
	return $posts;
}, 10, 2 );

/** الوحدات: كل وحدة عنوان + دروسها */
function rw_course_sections( $course_id ) {
	$secs = array();
	foreach ( rw_course_lessons( $course_id ) as $l ) {
		$so = (int) get_post_meta( $l->ID, '_rw_section_order', true );
		if ( ! isset( $secs[ $so ] ) ) {
			$secs[ $so ] = array( 'title' => (string) get_post_meta( $l->ID, '_rw_section', true ), 'items' => array() );
		}
		$secs[ $so ]['items'][] = $l;
	}
	ksort( $secs );
	return array_values( $secs );
}

function rw_lesson_kind( $id ) {
	$k = (string) get_post_meta( $id, '_rw_kind', true );
	return isset( rw_lesson_types()[ $k ] ) ? $k : 'text';
}

/**
 * نوع الدرس كما يُعرض في القوائم (الأيقونة): النوع المحفوظ إن لم يكن «نص»،
 * وإلا نستنتجه من الرابط داخل محتوى الدرس: صوت أو فيديو (روابط درايف ويوتيوب وفيميو وSoundCloud والملفات المباشرة).
 * رابط درايف لا يكشف نوع الملف بذاته، فنسأل Drive API عن mimeType إن وُجد المفتاح (مرة واحدة ويُحفظ)،
 * وإلا نستدل من كلمات العنوان والمحتوى (صوت، استماع، mp3…)، والأصل فيديو.
 */
function rw_lesson_display_kind( $id ) {
	static $cache = array();
	$id = (int) $id;
	if ( isset( $cache[ $id ] ) ) { return $cache[ $id ]; }
	$kind = rw_lesson_kind( $id );
	if ( $kind !== 'text' ) { return $cache[ $id ] = $kind; }

	$content = (string) get_post_field( 'post_content', $id );
	$media   = trim( (string) get_post_meta( $id, '_rw_media_url', true ) );
	$hay     = $content . ' ' . $media;
	$found   = '';

	if ( preg_match( '~\[rw_media[^\]]*type=["\']audio~i', $hay ) ) {
		$found = 'audio';
	} elseif ( preg_match( '~\[rw_media[^\]]*type=["\']video~i', $hay ) ) {
		$found = 'video';
	} elseif ( preg_match( '~<audio\b|\.(?:mp3|m4a|oga|ogg|wav|aac)(?:[?#"\'\s<]|$)|soundcloud\.com|\[audio\b~i', $hay ) ) {
		$found = 'audio';
	} elseif ( preg_match( '~<video\b|\.(?:mp4|webm|mov|m4v)(?:[?#"\'\s<]|$)|youtube\.com|youtu\.be|vimeo\.com|\[video\b~i', $hay ) ) {
		$found = 'video';
	} elseif ( preg_match( '~https?://drive\.google\.com/[^\s"\'<>]+~i', $hay, $m ) && rw_drive_id( html_entity_decode( $m[0] ) ) !== '' ) {
		$did  = rw_drive_id( html_entity_decode( $m[0] ) );
		$mime = (string) get_post_meta( $id, '_rw_drive_mime', true );
		if ( $mime === '' && function_exists( 'rw_fetch_drive_mime' ) && rw_drive_api_key() !== '' && ! get_transient( 'rw_mime_try_' . $id ) ) {
			set_transient( 'rw_mime_try_' . $id, 1, HOUR_IN_SECONDS );
			if ( ! wp_next_scheduled( 'rw_fetch_mime_job', array( $id, $did ) ) ) { wp_schedule_single_event( time(), 'rw_fetch_mime_job', array( $id, $did ) ); } /* في الخلفية: الزائر لا ينتظر Google */
		}
		if ( strpos( $mime, 'audio/' ) === 0 ) { $found = 'audio'; }
		elseif ( strpos( $mime, 'video/' ) === 0 ) { $found = 'video'; }
		else {
			$words = get_the_title( $id ) . ' ' . wp_strip_all_tags( $content );
			$found = preg_match( '~صوت|استماع|استمع|بودكاست|محاضرة صوتية|audio|podcast|mp3|m4a~iu', $words ) ? 'audio' : 'video';
		}
	}
	return $cache[ $id ] = ( $found !== '' ? $found : 'text' );
}

function rw_lesson_kind_label( $id ) { return rw_lesson_types()[ rw_lesson_kind( $id ) ]; }

/** مجموع المدة بالثواني من القيم mm:ss أو hh:mm:ss أو دقائق */
function rw_course_total_seconds( $course_id ) {
	$t = 0;
	foreach ( rw_course_lesson_ids( $course_id ) as $lid ) {
		$d = trim( rw_ar_digits( (string) get_post_meta( $lid, '_rw_duration', true ) ) );
		if ( $d === '' ) continue;
		if ( strpos( $d, ':' ) !== false ) {
			$p = array_reverse( array_map( 'intval', explode( ':', $d ) ) );
			$t += ( $p[0] ?? 0 ) + ( $p[1] ?? 0 ) * 60 + ( $p[2] ?? 0 ) * 3600;
		} elseif ( preg_match( '/^([0-9]+(?:\.[0-9]+)?)\s*([a-z]*)/i', $d, $m ) ) {
			/* أرقام مجردة = دقائق؛ والمستورد من LearnPress قد يأتي مثل «30 minute» أو «2 hour» */
			$mult = array( 'h' => 3600, 'hour' => 3600, 'hours' => 3600, 'd' => 86400, 'day' => 86400, 'days' => 86400, 'w' => 604800, 'week' => 604800, 'weeks' => 604800, 's' => 1, 'second' => 1, 'seconds' => 1 );
			$u    = strtolower( $m[2] );
			$t   += (float) $m[1] * ( isset( $mult[ $u ] ) ? $mult[ $u ] : 60 );
		}
	}
	return (int) round( $t );
}

function rw_course_total_label( $course_id ) {
	$s = rw_course_total_seconds( $course_id );
	if ( $s <= 0 ) return '';
	$h = floor( $s / 3600 ); $m = floor( ( $s % 3600 ) / 60 );
	return $h > 0 ? sprintf( '%d ساعة و%d دقيقة', $h, $m ) : sprintf( '%d دقيقة', max( 1, $m ) );
}

/** عدد الدروس (بدون الاختبارات) والاختبارات */
function rw_course_counts( $course_id ) {
	$n = array( 'lessons' => 0, 'quizzes' => 0 );
	foreach ( rw_course_lesson_ids( $course_id ) as $lid ) {
		if ( rw_lesson_kind( $lid ) === 'quiz' ) { $n['quizzes']++; } else { $n['lessons']++; }
	}
	return $n;
}

/** الدرس السابق والتالي داخل المساق (الرقم وحده، دون تحميل نصوص الدروس كلها مع كل درس يُفتح) */
function rw_lesson_neighbors( $lesson ) {
	$list = array_values( rw_course_lesson_ids( (int) $lesson->post_parent ) );
	$i    = array_search( (int) $lesson->ID, array_map( 'intval', $list ), true );
	if ( $i === false ) { return array( null, null ); }
	return array(
		isset( $list[ $i - 1 ] ) ? (object) array( 'ID' => (int) $list[ $i - 1 ] ) : null,
		isset( $list[ $i + 1 ] ) ? (object) array( 'ID' => (int) $list[ $i + 1 ] ) : null,
	);
}

/** يطبع الاختبار: الأسئلة كأزرار اختيار، والتصحيح في المتصفح (assets/lesson.js) */
function rw_lesson_quiz_html( $id ) {
	$q = json_decode( (string) get_post_meta( $id, '_rw_quiz', true ), true );
	if ( ! is_array( $q ) || empty( $q['qs'] ) ) return '';
	/* الإجابات الصحيحة وشرحها لا تُطبع في الصفحة: التصحيح في الخادم (inc/quiz-grades.php) والمسجّل تُحفظ نتيجته */
	$uid  = get_current_user_id();
	$best = $uid ? RWM_Repo::lesson_grade( $uid, $id ) : null;
	$lp   = get_post( $id );
	$srv  = $uid && $lp && function_exists( 'rw_can_mark_done' ) && rw_can_mark_done( $lp );
	/* آخر محاولة محفوظة: تُعرض محلولة عند إعادة تحميل الصفحة بدل أن يبدأ الاختبار من جديد */
	$state = '';
	if ( $srv && $best && ! empty( $best['picks'] ) ) {
		$picks = json_decode( $best['picks'], true );
		if ( is_array( $picks ) ) {
			$tr = (int) ( $q['tries'] ?? 0 ); $sh = (string) ( $q['show'] ?? 'always' );
			$reveal = $sh === 'always' || ( $sh === 'pass' && ( $best['passed'] || ( $tr && $best['attempts'] >= $tr ) ) );
			$bt = rw_quiz_total( $id ); $rows = array();
			foreach ( $q['qs'] as $i => $it ) {
				$pk = isset( $picks[ $i ] ) ? (int) $picks[ $i ] : -1;
				$rows[] = array( 'right' => $pk === (int) $it['ans'], 'ans' => (int) $it['ans'], 'why' => (string) ( $it['why'] ?? '' ) );
			}
			$last = min( (int) $best['last'], $bt );
			$state = array( 'picks' => array_map( 'intval', $picks ), 'reveal' => $reveal, 'rows' => $reveal ? $rows : array(), 'score' => $last, 'total' => $bt, 'passed' => $bt && round( $last * 100 / $bt ) >= (int) ( $q['pass'] ?? 60 ) );
		}
	}
	$h = '<form class="rw-quiz" data-id="' . (int) $id . '" data-pass="' . (int) ( $q['pass'] ?? 60 ) . '" data-show="' . esc_attr( $q['show'] ?? 'always' ) . '" data-time="' . (int) ( $q['time'] ?? 0 ) . '" data-tries="' . (int) ( $q['tries'] ?? 0 ) . '"' . ( $srv ? ' data-srv="1" data-used="' . ( $best ? (int) $best['attempts'] : 0 ) . '"' : '' ) . ( $state ? ' data-state="' . esc_attr( wp_json_encode( $state ) ) . '"' : '' ) . ' novalidate>';
	foreach ( $q['qs'] as $i => $it ) {
		$h .= '<fieldset class="rw-quiz__q" data-pts="' . max( 1, (int) ( $it['pts'] ?? 1 ) ) . '"><legend>' . ( $i + 1 ) . '. ' . esc_html( $it['q'] ) . ' <small class="rw-quiz__pts">(' . max( 1, (int) ( $it['pts'] ?? 1 ) ) . ' درجة)</small></legend>';
		foreach ( $it['opts'] as $oi => $o ) {
			$h .= '<label class="rw-quiz__o"><input type="radio" name="q' . (int) $i . '" value="' . (int) $oi . '"> <span>' . esc_html( $o ) . '</span></label>';
		}
		$h .= '<p class="rw-quiz__why" hidden></p></fieldset>';
	}
	$h .= '<div class="rw-quiz__acts"><button type="submit" class="rw-btn"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 12.5l5 5L19.5 7"/></svg><span>تسليم</span></button><button type="reset" class="rw-btn rw-btn--line"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1M3.5 4.5v4.5H8"/></svg><span>إعادة</span></button></div><p class="rw-quiz__res" aria-live="polite"></p></form>';
	return $h;
}

/**
 * مزامنة حالة الدروس مع المساق: الدروس تُنشأ مسودات حين يكون المساق مسودة (الاستيراد والمنشئ)،
 * فإذا نُشر المساق بعدها بقيت مسودات ولم يرها الزوار (المشرف وحده يرى المسودات). هنا تُنشر دروسه معه.
 */
function rw_publish_course_lessons( $course_id ) {
	$ids = get_posts( array(
		'post_type' => 'rw_lesson', 'post_parent' => $course_id, 'post_status' => array( 'draft', 'pending' ),
		'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true,
	) );
	foreach ( $ids as $id ) {
		if ( get_post_meta( $id, '_rw_hold', true ) === '1' ) { continue; } /* مسودة بقرار المحرر */
		if ( get_the_title( $id ) === '' ) { continue; } /* الدرس بلا عنوان يبقى مسودة حتى يُسمّى */
		wp_update_post( array( 'ID' => (int) $id, 'post_status' => 'publish' ) );
	}
	return count( $ids );
}

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( $post->post_type === 'rw_course' && $new === 'publish' && $old !== 'publish' ) {
		rw_publish_course_lessons( $post->ID );
	}
}, 10, 3 );

/* إصلاح لمرة واحدة للمساقات المنشورة أصلًا ودروسها ما زالت مسودات */
add_action( 'admin_init', function () {
	if ( get_option( 'rw_lessons_sync_v1' ) || ! current_user_can( 'manage_options' ) ) { return; }
	$courses = get_posts( array( 'post_type' => 'rw_course', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) );
	foreach ( $courses as $cid ) { rw_publish_course_lessons( $cid ); }
	update_option( 'rw_lessons_sync_v1', 1, false );
} );

/** أيقونة نوع الدرس (SVG) */
function rw_kind_icon( $kind ) {
	$p = array(
		'video' => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10.5l5-3v9l-5-3z"/>',
		'audio' => '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><path d="M4 15h3v5H5.5A1.5 1.5 0 0 1 4 18.5zM20 15h-3v5h1.5a1.5 1.5 0 0 0 1.5-1.5z"/>',
		'file' => '<path d="M7 3h7l5 5v13H7zM14 3v5h5M12 11.5v5M9.5 14l2.5 2.5 2.5-2.5"/>',
		'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 8"/>',
		'quiz' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.6 2.6 0 1 1 3.9 2.2c-.9.5-1.4 1-1.4 2M12 17.2h.01"/>',
		'text' => '<path d="M5 6V4.5h14V6M12 4.5V19.5M9 19.5h6"/>'
	);
	$kind = isset( $p[ $kind ] ) ? $kind : 'text';
	return '<span class="rw-kico rw-kico--' . esc_attr( $kind ) . '" aria-hidden="true"><svg viewBox="0 0 24 24">' . $p[ $kind ] . '</svg></span>';
}

/**
 * الشورتكود [rw_media url="…" type="video|audio"]: يُدرجه زر «إضافة وسائط» في محرر الدرس.
 * يعرض رابط Drive كمشغّل، وملف الصوت أو الفيديو المرفوع بمشغّل المتصفح، ويوتيوب/فيميو وغيرهما عبر oEmbed.
 */
add_shortcode( 'rw_media', function ( $atts ) {
	$a   = shortcode_atts( array( 'url' => '', 'type' => '' ), $atts, 'rw_media' );
	$url = esc_url_raw( trim( $a['url'] ) );
	if ( $url === '' ) { return ''; }
	$type = in_array( $a['type'], array( 'audio', 'video' ), true ) ? $a['type'] : '';
	$path = wp_parse_url( $url, PHP_URL_PATH );
	$ext  = is_string( $path ) ? strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) : '';
	if ( $type === '' ) { $type = in_array( $ext, array( 'mp3', 'm4a', 'ogg', 'oga', 'wav', 'aac' ), true ) ? 'audio' : 'video'; }

	if ( function_exists( 'rw_drive_id' ) && rw_drive_id( $url ) !== '' ) {
		if ( $type === 'video' && function_exists( 'rw_drive_video_html' ) ) { $nat = rw_drive_video_html( $url, 'وسائط' ); if ( $nat !== '' ) { return $nat; } }
		if ( $type === 'audio' && function_exists( 'rw_drive_audio_html' ) ) { return rw_drive_audio_html( $url, 'وسائط' ); }
		return '<div class="rw-embed rw-embed--' . esc_attr( $type ) . '"><iframe src="' . esc_url( rw_embed_url( $url ) ) . '" allow="autoplay; fullscreen" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="وسائط"></iframe></div>';
	}
	if ( in_array( $ext, array( 'mp3', 'm4a', 'ogg', 'oga', 'wav', 'aac' ), true ) ) {
		return '<audio class="rw-audio" controls preload="metadata" src="' . esc_url( $url ) . '"></audio>';
	}
	if ( in_array( $ext, array( 'mp4', 'webm', 'ogv', 'm4v', 'mov' ), true ) ) {
		return '<div class="rw-embed"><video controls playsinline preload="metadata" src="' . esc_url( $url ) . '"></video></div>';
	}
	$embed = rw_oembed( $url );
	if ( $embed ) { return '<div class="rw-embed">' . $embed . '</div>'; }
	return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a>';
} );

/**
 * معاينة تلقائية لروابط الملفات (الزر الذي يُدرجه «إضافة وسائط» بصنف rw-filelink): تُعرض معاينة الملف فوق زر التحميل.
 * Drive: معاينة Drive نفسها (PDF وWord وPowerPoint وExcel وغيرها). PDF: معاينة المتصفح. صورة وصوت وفيديو: مشغّل مباشر.
 * Word وPowerPoint وExcel المرفوعة: عارض Google (يعمل للروابط العامة فقط). غير ذلك (zip…): زر التحميل فقط.
 */
function rw_file_preview_html( $url ) {
	$path = wp_parse_url( $url, PHP_URL_PATH );
	$ext  = is_string( $path ) ? strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) : '';
	if ( function_exists( 'rw_drive_id' ) && rw_drive_id( $url ) !== '' ) {
		return '<iframe src="' . esc_url( rw_embed_url( $url ) ) . '" loading="lazy" allow="fullscreen" referrerpolicy="no-referrer-when-downgrade" title="معاينة الملف"></iframe>';
	}
	if ( $ext === 'pdf' ) {
		return '<iframe src="' . esc_url( $url ) . '" loading="lazy" title="معاينة الملف"></iframe>';
	}
	if ( in_array( $ext, array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg' ), true ) ) {
		return '<img src="' . esc_url( $url ) . '" alt="" loading="lazy">';
	}
	if ( in_array( $ext, array( 'mp3', 'm4a', 'ogg', 'oga', 'wav', 'aac' ), true ) ) {
		return '<audio class="rw-audio" controls preload="metadata" src="' . esc_url( $url ) . '"></audio>';
	}
	if ( in_array( $ext, array( 'mp4', 'webm', 'ogv', 'm4v', 'mov' ), true ) ) {
		return '<video controls playsinline preload="metadata" src="' . esc_url( $url ) . '"></video>';
	}
	if ( in_array( $ext, array( 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx' ), true ) ) {
		return '<iframe src="' . esc_url( 'https://docs.google.com/gview?embedded=1&url=' . rawurlencode( $url ) ) . '" loading="lazy" title="معاينة الملف"></iframe>';
	}
	return '';
}

/** رابط تحميل مباشر للملف: ملفات Google Drive عبر uc?export=download، وغيرها الرابط نفسه */
function rw_file_download_url( $url ) {
	$id = function_exists( 'rw_drive_id' ) ? rw_drive_id( $url ) : '';
	return $id !== '' ? 'https://drive.google.com/uc?export=download&id=' . rawurlencode( $id ) : $url;
}

/** أيقونة تحميل أعلى يسار معاينة المادة (موضع فيزيائي ثابت) */
function rw_file_download_btn( $url ) {
	return '<a class="rw-dl" href="' . esc_url( rw_file_download_url( $url ) ) . '" target="_blank" rel="noopener" download aria-label="تحميل المادة" title="تحميل المادة"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19h14"/></svg></a>';
}

function rw_preview_filelinks( $html ) {
	if ( strpos( $html, 'rw-filelink' ) === false ) { return $html; }
	return preg_replace_callback( '~(?:<p>\s*)?(<a\b[^>]*\brw-filelink\b[^>]*>.*?</a>)(?:\s*</p>)?~is', function ( $m ) {
		if ( ! preg_match( '~\bhref=(["\'])(.*?)\1~i', $m[1], $h ) ) { return $m[0]; }
		$pv = rw_file_preview_html( html_entity_decode( $h[2] ) );
		if ( $pv === '' ) { return '<p>' . $m[1] . '</p>'; }
		$raw = html_entity_decode( $h[2] );
		return '<div class="rw-file"><div class="rw-file__pv">' . $pv . rw_file_download_btn( $raw ) . '</div>' . $m[1] . '</div>';
	}, $html );
}

/** شارة «متجدد» على غلاف بطاقة المساق (الرئيسية وصفحة المساقات): تظهر فقط للمساق الذي وضعه «متجدد» */
function rw_course_card_badge( $id ) {
	if ( get_post_type( $id ) !== 'rw_course' || (string) get_post_meta( $id, '_rw_mode', true ) !== 'renewing' ) { return ''; }
	if ( function_exists( 'rw_cd_bool' ) && ! rw_cd_bool( 'show_mode', true ) ) { return ''; }
	$label = function_exists( 'rw_cd_label' ) ? rw_cd_label( 'mode_renew' ) : 'متجدد';
	return '<span class="rw-card__badge"><span>' . esc_html( $label ) . '</span></span>';
}


/* ===== عدّاد المشاهدات للمساقات والتصنيفات (للترتيب «الأكثر مشاهدة» في الصفحة الرئيسية) ===== */
add_action( 'template_redirect', function () {
	$is_course = is_singular( 'rw_course' );
	$is_term   = is_tax( array( 'rw_bag', 'rw_group' ) );
	if ( ( ! $is_course && ! $is_term ) || is_preview() ) { return; }
	if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) { return; }
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	if ( $ua === '' || preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|headless/i', $ua ) ) { return; }
	$id = get_queried_object_id();
	if ( ! $id ) { return; }
	if ( $is_course ) {
		rw_count_view( $id );
	} else {
		rw_count_view( $id, 'term' );
	}
} );
