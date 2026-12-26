<?php
/**
 * قالب رواق العلم
 */
if ( ! defined( 'ABSPATH' ) ) exit;

require_once get_template_directory() . '/inc/settings.php';
require_once get_template_directory() . '/inc/lessons-admin.php';
require_once get_template_directory() . '/inc/site-core.php'; /* التحديث والبريد وصفحة الإنقاذ وحماية الدخول */
function wq_site_page() { return rwp_url( 'theme' ); }
require_once get_template_directory() . '/inc/theme-download.php'; /* تحميل القالب (zip) من لوحة التحكم */
require_once get_template_directory() . '/inc/video.php';
require_once get_template_directory() . '/inc/video-colors.php';
require_once get_template_directory() . '/inc/audio-article.php';
require_once get_template_directory() . '/inc/book.php';
require_once get_template_directory() . '/inc/library-menu.php'; /* قائمة «المكتبة»: الكتب والدقائق والصوتيات في قائمة واحدة */
require_once get_template_directory() . '/inc/book-pages.php'; /* جلب عدد الصفحات تلقائيًا من رابط الكتاب */
require_once get_template_directory() . '/inc/book-import.php'; /* استيراد الكتب من المقالات */
require_once get_template_directory() . '/inc/video-import.php';
require_once get_template_directory() . '/inc/import.php';
require_once get_template_directory() . '/inc/builder.php';
require_once get_template_directory() . '/inc/courses-admin.php';
require_once get_template_directory() . '/inc/materials-admin.php'; /* صفحة الملفات المرفقة تحت المساقات */
require_once get_template_directory() . '/inc/fab.php';
require_once get_template_directory() . '/inc/pwa.php';
require_once get_template_directory() . '/inc/app-bridge.php'; /* رواق داخل تطبيق وقار */
require_once get_template_directory() . '/inc/bags.php';
require_once get_template_directory() . '/inc/security.php'; /* تحصينات أمنية: رؤوس، REST، أسماء المستخدمين، حد الدخول */
require_once get_template_directory() . '/inc/privacy.php'; /* خصوصية الموقع */
require_once get_template_directory() . '/inc/welcome.php'; /* مسار الترحيب: نافذة «مساعد التعلم» */
require_once get_template_directory() . '/inc/finish.php'; /* نافذة إتمام المساق */
require_once get_template_directory() . '/inc/home.php';
require_once get_template_directory() . '/inc/search.php';
require_once get_template_directory() . '/inc/course-view.php';
require_once get_template_directory() . '/inc/course-study.php';
require_once get_template_directory() . '/inc/course-settings.php';
require_once get_template_directory() . '/inc/quiz-grades.php'; /* درجات الاختبارات: تصحيح وحفظ في الخادم وشرط النجاح */
require_once get_template_directory() . '/inc/site-colors.php';
require_once get_template_directory() . '/inc/site-fonts.php';
require_once get_template_directory() . '/inc/google-prefill.php'; /* تعبئة الاسم والبريد من حساب جوجل */
require_once get_template_directory() . '/inc/image-protect.php'; /* حماية الصور من الاستخدام المباشر والنسخ */
require_once get_template_directory() . '/inc/tax-hero.php';
require_once get_template_directory() . '/inc/social-preview.php'; /* معاينة المشاركة الكبيرة (Open Graph / Twitter Card) */
require_once get_template_directory() . '/inc/card-button.php'; /* زر العرض في بطاقات المساقات والمجموعات والحقائب */
require_once get_template_directory() . '/inc/new-badge.php'; /* شارة «جديد» على الحديث وتكبير الغلاف */
require_once get_template_directory() . '/inc/course-colors.php';
require_once get_template_directory() . '/inc/course-design.php';
require_once get_template_directory() . '/inc/header-footer.php';
require_once get_template_directory() . '/inc/footer-row.php'; /* التذييل الموحّد في سطر واحد */
require_once get_template_directory() . '/inc/short-links.php';
require_once get_template_directory() . '/inc/customizer-organize.php'; /* ترتيب لوحة التخصيص: تجميع المتعلقات في لوحات */
require_once get_template_directory() . '/inc/members/members.php'; /* قاعدة بيانات الأعضاء: الاشتراك والتقدم في جداول مخصصة (يجب أن يسبق استخدام RWM_Repo وقت التشغيل فقط) */
require_once get_template_directory() . '/inc/panel.php'; /* لوحة الموقع /lwha: كل الإعدادات مرتبة حسب الموضوع */
require_once get_template_directory() . '/inc/account.php'; /* أيقونة الحساب ونافذتها الزجاجية في الترويسة */

/**
 * خريطة أنواع المحتوى. في المرحلة الانتقالية تشير إلى أنواع LearnPress،
 * وعند الانتقال للإضافة المخصصة نغيّر القيم هنا فقط.
 * تأكد من أسماء الأنواع الفعلية في موقعك (لوحة الإدارة أو wp post-type list).
 */
function rw_types() {
	/* المساقات الافتراضية هي مساقات الثيم (rw_course) وتصنيفاتها (rw_group, rw_bag)؛ ولا يُعاد لـ LearnPress إلا بالفلتر rw_types */
	return apply_filters( 'rw_types', array(
		'course' => 'rw_course',   // المساقات
		'quick'  => 'rw_video',    // الدقائق (وحدة الفيديو)
		'book'   => 'book',        // الكتب
		'group_tax'    => 'rw_group', // مجموعات المساقات (تصنيف موضوعي)
		'audience_tax' => 'rw_bag',   // الحقائب (تصنيف فئوي)
	) );
}

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'rewaq', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 240, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	register_nav_menus( array( 'primary' => 'القائمة الرئيسية', 'footer' => 'قائمة الفوتر' ) );
} );

/** ملفات مشغّلات Drive (فيديو وصوت): ملفات ثابتة بلا أي عمل على الخادم. آمنة إن استُدعيت أكثر من مرة */
function rw_players_enqueue() {
	$u = get_template_directory_uri() . '/assets/';
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_script( 'rewaq-drive-video', $u . 'drive-video.js', array(), $v, true );
	/* مشغّل Drive الخاص (أزرار مخصصة فوق وسم video) */
	wp_enqueue_style( 'rewaq-drive-player', $u . 'drive-player.css', array( 'rewaq-style' ), $v );
	wp_enqueue_script( 'rewaq-drive-player', $u . 'drive-player.js', array(), $v, true );
	/* مشغّل صوت Drive (منقول من وقار): يعمل في صفحة الصوتي وفي دروس المساقات الصوتية */
	wp_enqueue_style( 'rewaq-drive-audio', $u . 'drive-audio.css', array( 'rewaq-style' ), $v );
	wp_enqueue_script( 'rewaq-drive-audio', $u . 'drive-audio.js', array(), $v, true );
}

add_action( 'wp_enqueue_scripts', function () {
	rw_fonts_enqueue();
	wp_enqueue_style( 'rewaq-style', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	/* زر «رجوع» في الجوال يغلق النافذة المنبثقة المفتوحة أولًا (يعتمد عليه كل ما يفتح نافذة) */
	wp_register_script( 'rewaq-backclose', get_template_directory_uri() . '/assets/backclose.js', array(), wp_get_theme()->get( 'Version' ), true );
	wp_enqueue_script( 'rewaq-chrome', get_template_directory_uri() . '/assets/chrome.js', array( 'rewaq-backclose' ), wp_get_theme()->get( 'Version' ), true );
	if ( is_singular( 'rw_book' ) ) { wp_enqueue_script( 'rewaq-materials', get_template_directory_uri() . '/assets/materials.js', array( 'rewaq-backclose' ), wp_get_theme()->get( 'Version' ), true ); } /* نافذة معاينة ملفات الكتاب */
	/* المشغّلات لا تلزم في الرئيسية والقوائم والبحث وصفحة الخطأ؛ وإن ظهر فيها مشغّل حُمّلت ملفاته معه (rw_players_enqueue) */
	if ( ! ( is_front_page() || is_home() || is_search() || is_404() || is_post_type_archive() ) ) { rw_players_enqueue(); }
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular( array( 'rw_video', 'rw_audio' ) ) ) {
		wp_enqueue_script( 'rewaq-video', get_template_directory_uri() . '/assets/video.js', array(), wp_get_theme()->get( 'Version' ), true );
	}
} );

/** جلب عناصر نوع معين */
function rw_query( $post_type, $count = 4, $orderby = 'newest' ) {
	if ( ! post_type_exists( $post_type ) ) {
		return null;
	}
	$args = array(
		'post_type'      => $post_type,
		'posts_per_page' => $count,
		'post_status'    => 'publish',
		'no_found_rows'  => true,
	);
	switch ( $orderby ) {
		case 'oldest':
			$args['orderby'] = 'date';
			$args['order']   = 'ASC';
			break;
		case 'views':
			/* الأكثر مشاهدة: العناصر بلا مشاهدات (بلا ميتا) تأتي في الآخر ثم الأحدث */
			$args['meta_query'] = array(
				'relation' => 'OR',
				'rw_v'     => array( 'key' => '_rw_views', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ),
				array( 'key' => '_rw_views', 'compare' => 'NOT EXISTS' ),
			);
			$args['orderby'] = array( 'rw_v' => 'DESC', 'date' => 'DESC' );
			break;
		case 'random':
			$args['orderby'] = 'rand';
			break;
		default:
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
	}
	return new WP_Query( $args );
}

/** رابط أرشيف نوع معين */
function rw_archive_url( $post_type ) {
	$url = get_post_type_archive_link( $post_type );
	return $url ? $url : home_url( '/' );
}

/** قسم في الصفحة الرئيسية */
function rw_section( $title, $post_type, $btn_label, $card_label ) {
	$q = rw_query( $post_type, 4 );
	echo '<section class="rw-section"><div class="rw-wrap">';
	echo '<div class="rw-section__head"><h2>' . esc_html( $title ) . '</h2>';
	if ( $q ) {
		echo '<a href="' . esc_url( rw_archive_url( $post_type ) ) . '">' . esc_html( $btn_label ) . '</a>';
	}
	echo '</div>';
	if ( $q && $q->have_posts() ) {
		echo '<div class="rw-grid">';
		while ( $q->have_posts() ) {
			$q->the_post();
			if ( $post_type === 'rw_video' ) {
				get_template_part( 'template-parts/video-card' );
			} else {
				get_template_part( 'template-parts/card', null, array( 'label' => $card_label ) );
			}
		}
		echo '</div>';
		wp_reset_postdata();
	} else {
		echo '<p class="rw-empty">لا يوجد محتوى في هذا القسم بعد.</p>';
	}
	echo '</div></section>';
}

/** قسم يعرض مصطلحات تصنيف (للمجموعات والحقائب) */
function rw_terms_section( $title, $taxonomy, $btn_label, $more_url = '', $more_label = '' ) {
	echo '<section class="rw-section"><div class="rw-wrap"><div class="rw-section__head"><h2>' . esc_html( $title ) . '</h2>';
	if ( $more_url && $more_label ) {
		echo '<a href="' . esc_url( $more_url ) . '">' . esc_html( $more_label ) . '</a>';
	}
	echo '</div>';
	$terms = taxonomy_exists( $taxonomy ) ? get_terms( array( 'taxonomy' => $taxonomy, 'number' => 4, 'hide_empty' => false ) ) : array();
	if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
		echo '<div class="rw-grid">';
		foreach ( $terms as $t ) {
			$link   = get_term_link( $t );
			$img_id = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
			echo '<article class="rw-card">';
			if ( $img_id ) {
				echo wp_get_attachment_image( $img_id, 'medium_large', false, array( 'class' => 'rw-card__img', 'loading' => 'lazy' ) );
			} else {
				echo '<div class="rw-card__img"></div>';
			}
			echo '<div class="rw-card__body"><h3 class="rw-card__title"><a href="' . esc_url( $link ) . '">' . esc_html( $t->name ) . '</a></h3>';
			echo '<a class="rw-btn rw-btn--line" href="' . esc_url( $link ) . '">' . esc_html( $btn_label ) . '</a></div></article>';
		}
		echo '</div>';
	} else {
		echo '<p class="rw-empty">لا يوجد محتوى في هذا القسم بعد.</p>';
	}
	echo '</div></section>';
}

/**
 * تصنيف الحقائب (فئوي): يُسجَّل هنا مؤقتًا، وينتقل لاحقًا إلى الإضافة المخصصة.
 * المجموعات (موضوعي) تستخدم course_category الموجود في LearnPress.
 */
add_action( 'init', function () {
	$types = rw_types();
	if ( ! post_type_exists( $types['course'] ) || taxonomy_exists( $types['audience_tax'] ) ) {
		return;
	}
	register_taxonomy( $types['audience_tax'], $types['course'], array(
		'labels' => array(
			'name'          => 'الحقائب',
			'singular_name' => 'حقيبة',
			'add_new_item'  => 'إضافة حقيبة',
			'edit_item'     => 'تعديل الحقيبة',
			'menu_name'     => 'الحقائب',
		),
		'hierarchical'      => true,
		'public'            => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'bag' ),
	) );
}, 20 );

/** صورة الغلاف لمصطلحات المجموعات والحقائب */
function rw_image_taxonomies() {
	$t = rw_types();
	return array( $t['group_tax'], $t['audience_tax'] );
}
add_action( 'admin_init', function () {
	foreach ( rw_image_taxonomies() as $tax ) {
		add_action( "{$tax}_add_form_fields", function () {
			echo '<div class="form-field"><label>صورة الغلاف</label>';
			echo '<input type="hidden" name="rw_term_image" class="rw-term-image" value="">';
			echo '<button type="button" class="button rw-pick">اختيار صورة</button> <span class="rw-name"></span></div>';
		} );
		add_action( "{$tax}_edit_form_fields", function ( $term ) {
			$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			echo '<tr class="form-field"><th>صورة الغلاف</th><td>';
			echo '<input type="hidden" name="rw_term_image" class="rw-term-image" value="' . esc_attr( $id ) . '">';
			if ( $id ) { echo wp_get_attachment_image( $id, array( 120, 120 ) ) . '<br>'; }
			echo '<button type="button" class="button rw-pick">اختيار صورة</button> <span class="rw-name"></span></td></tr>';
		} );
		$save = function ( $term_id ) {
			if ( isset( $_POST['rw_term_image'] ) && current_user_can( 'manage_categories' ) ) {
				update_term_meta( $term_id, 'thumbnail_id', absint( $_POST['rw_term_image'] ) );
			}
		};
		add_action( "created_{$tax}", $save );
		add_action( "edited_{$tax}", $save );
	}
} );
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_register_script( 'rewaq-term-image', '', array( 'jquery' ), '0.1.0', true );
	wp_enqueue_script( 'rewaq-term-image' );
	wp_add_inline_script( 'rewaq-term-image', <<<'JS'
jQuery(function($){$(document).on('click','.rw-pick',function(e){e.preventDefault();var b=$(this),f=wp.media({multiple:false});f.on('select',function(){var a=f.state().get('selection').first().toJSON();b.siblings('.rw-term-image').val(a.id);b.siblings('.rw-name').text(a.filename);});f.open();});});
JS
	);
} );

/**
 * صفحة الدراسة: عند فتح درس (lp_lesson) داخل مساق LearnPress نستبدل قالب LearnPress
 * بقالب study-lesson.php. الاختبارات وبقية أنواع العناصر تبقى على قالب LearnPress الأصلي.
 */
function rw_is_study_page() {
	/* خط أمان: لا نتدخل إلا إذا كان LearnPress فعّالًا بكل ما نحتاجه، ويمكن تعطيل الصفحة بالفلتر rw_study_enabled */
	if ( ! apply_filters( 'rw_study_enabled', true )
		|| ! class_exists( 'LP_Global' ) || ! class_exists( 'LearnPress' ) || ! class_exists( 'LP_Settings' )
		|| ! function_exists( 'learn_press_get_course' ) || ! function_exists( 'learn_press_get_current_user' )
		|| ! defined( 'LP_COURSE_CPT' ) || ! is_singular( LP_COURSE_CPT ) ) {
		return false;
	}
	$item = LP_Global::course_item();
	return $item && get_post_type( $item->get_id() ) === 'lp_lesson';
}
/** صفحة المساق نفسها (لا الدروس): نفس شروط الأمان، ويمكن تعطيلها بالفلتر rw_course_page_enabled */
function rw_is_course_page() {
	if ( ! apply_filters( 'rw_course_page_enabled', true )
		|| ! class_exists( 'LP_Global' ) || ! class_exists( 'LearnPress' )
		|| ! function_exists( 'learn_press_get_course' ) || ! function_exists( 'learn_press_get_current_user' )
		|| ! defined( 'LP_COURSE_CPT' ) || ! is_singular( LP_COURSE_CPT )
		|| LP_Global::course_item() || post_password_required() ) {
		return false;
	}
	return true;
}
add_filter( 'template_include', function ( $template ) {
	/* لا نغيّر القالب إلا في الدروس وصفحة المساق وبعد التأكد من وجود الملف؛ غير ذلك يبقى قالب LearnPress كما هو */
	$dir = get_template_directory();
	if ( rw_is_study_page() && file_exists( $dir . '/study-lesson.php' ) ) { return $dir . '/study-lesson.php'; }
	if ( rw_is_course_page() && file_exists( $dir . '/study-course.php' ) ) { return $dir . '/study-course.php'; }
	return $template;
}, 99999 );

add_action( 'wp_enqueue_scripts', function () {
	if ( rw_is_study_page() ) {
		wp_enqueue_script( 'rewaq-study', get_template_directory_uri() . '/assets/study.js', array(), wp_get_theme()->get( 'Version' ), true );
	}
}, 20 );

add_action( 'wp_enqueue_scripts', function () {
	if ( rw_is_course_page() ) {
		wp_enqueue_script( 'rewaq-course', get_template_directory_uri() . '/assets/course.js', array(), wp_get_theme()->get( 'Version' ), true );
	}
}, 20 );

/**
 * توافق Elementor: يعمل الأمر تلقائيًا فقط إذا كان Elementor مفعّلًا، ولا يمس صفحات LearnPress.
 * - الصفحات المبنية بـ Elementor تُعرض بعرض كامل دون عنوان القالب ولا صندوقه (Elementor يتحكم بالتصميم).
 * - مواقع Elementor Pro (الترويسة/التذييل/القوالب) تُحترم إن وُجدت، وإلا يُستخدم تصميم القالب.
 */
function rw_is_elementor_page() {
	if ( ! class_exists( '\\Elementor\\Plugin' ) || ! is_singular() ) {
		return false;
	}
	try {
		$doc = \Elementor\Plugin::$instance->documents->get( get_queried_object_id() );
		return $doc && $doc->is_built_with_elementor();
	} catch ( Throwable $e ) {
		return false;
	}
}
add_filter( 'body_class', function ( $c ) {
	if ( rw_is_elementor_page() ) { $c[] = 'rw-elementor'; }
	return $c;
} );
function rw_elementor_location( $loc ) {
	return function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( $loc );
}

/* تاريخ موحّد في كل القالب: «9 ديسمبر 2025» (أسماء الأشهر بلغة الموقع والأرقام 0-9)، بدل صيغة إعدادات ووردبريس العامة */
function rw_date( $post = null ) {
	return get_the_date( 'j F Y', $post );
}
