<?php
/**
 * الإعدادات العامة لإدارة التعليم: صفحة واحدة (المساقات ‹ الإعدادات العامة) تُحفظ في الخيار rw_settings.
 * القراءة في أي مكان: rw_setting( 'key' ).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_settings_defaults() {
	return array(
		'guest_open'     => true,       /* كل المساقات مفتوحة للزوار دون تسجيل (يمكن تعطيله) */
		'review'         => false,      /* مراجعة المساقات قبل نشرها */
		'confirm_done'   => false,      /* نافذة تأكيد قبل تعليم الدرس «تم» */
		'finish_url'     => '',         /* إعادة توجيه عند إتمام المساق */
		'arc_layout'     => 'grid',     /* grid | list */
		'arc_cols'       => 4,          /* عدد الأعمدة في الشبكة */
		'arc_per_page'   => 0,          /* 0 = حسب إعداد ووردبريس */
		'arc_pagination' => 'numbers',  /* numbers | more */
		'thumb_w'        => 0,          /* 0 = الحجم الافتراضي */
		'thumb_h'        => 0,
		'curr_open'      => 'first',    /* first | all | none */
		'cert_on'        => false,      /* شهادة إتمام افتراضية لكل المساقات (يمكن تخصيصها أو تعطيلها لكل مساق) */
		'cert_id'        => 0,
		'cert_pledge_on'    => true,    /* نافذة تعهد قبل كتابة الاسم على الشهادة */
		'cert_pledge_title' => 'تعهّد',
		'cert_pledge_text'  => 'أتعهّد بأن الاسم الذي سأكتبه هو اسمي الحقيقي كما أرغب بظهوره على الشهادة، وأنني أتممت المساق بنفسي.',
		'cert_pledge_check' => 'أقرّ وأوافق على ما ورد أعلاه.',
		'cert_pledge_next'  => 'التالي',
		'cert_layers'    => null,       /* طبقات النصوص؛ null = الافتراضية (الاسم + المساق + التاريخ) */
	);
}

function rw_settings_all() {
	$s = get_option( 'rw_settings', array() );
	return array_merge( rw_settings_defaults(), is_array( $s ) ? $s : array() );
}

function rw_setting( $key ) {
	$s = rw_settings_all();
	return isset( $s[ $key ] ) ? $s[ $key ] : null;
}

function rw_settings_clean( $in ) {
	$d = rw_settings_defaults();
	$o = array();
	$o['guest_open']   = ! empty( $in['guest_open'] );
	$o['review']       = ! empty( $in['review'] );
	$o['confirm_done'] = ! empty( $in['confirm_done'] );
	$o['finish_url']   = esc_url_raw( trim( isset( $in['finish_url'] ) ? (string) $in['finish_url'] : '' ) );
	$o['arc_layout']   = ( isset( $in['arc_layout'] ) && $in['arc_layout'] === 'list' ) ? 'list' : 'grid';
	$o['arc_cols']     = max( 2, min( 5, (int) ( isset( $in['arc_cols'] ) ? $in['arc_cols'] : $d['arc_cols'] ) ) );
	$o['arc_per_page'] = max( 0, min( 60, (int) ( isset( $in['arc_per_page'] ) ? $in['arc_per_page'] : 0 ) ) );
	$o['arc_pagination'] = ( isset( $in['arc_pagination'] ) && $in['arc_pagination'] === 'more' ) ? 'more' : 'numbers';
	$o['thumb_w']      = max( 0, min( 2000, (int) ( isset( $in['thumb_w'] ) ? $in['thumb_w'] : 0 ) ) );
	$o['thumb_h']      = max( 0, min( 2000, (int) ( isset( $in['thumb_h'] ) ? $in['thumb_h'] : 0 ) ) );
	$o['curr_open']    = ( isset( $in['curr_open'] ) && in_array( $in['curr_open'], array( 'first', 'all', 'none' ), true ) ) ? $in['curr_open'] : 'first';
	$o['cert_on']    = ! empty( $in['cert_on'] );
	$cid             = isset( $in['cert_id'] ) ? (int) $in['cert_id'] : 0;
	$o['cert_id']    = ( $cid > 0 && wp_attachment_is_image( $cid ) ) ? $cid : 0;
	$o['cert_pledge_on'] = ! empty( $in['cert_pledge_on'] );
	foreach ( array( 'cert_pledge_title' => 80, 'cert_pledge_check' => 200, 'cert_pledge_next' => 40 ) as $k => $max ) {
		$v = mb_substr( sanitize_text_field( isset( $in[ $k ] ) ? (string) $in[ $k ] : '' ), 0, $max );
		$o[ $k ] = $v !== '' ? $v : $d[ $k ];
	}
	$v = mb_substr( sanitize_textarea_field( isset( $in['cert_pledge_text'] ) ? (string) $in['cert_pledge_text'] : '' ), 0, 1000 );
	$o['cert_pledge_text'] = $v !== '' ? $v : $d['cert_pledge_text'];
	/* null = الطبقات الافتراضية (الاسم + المساق + التاريخ): لا تتحول إلى قائمة فارغة إن لم تُرسَل */
	$o['cert_layers'] = ( ! isset( $in['cert_layers'] ) || $in['cert_layers'] === null || $in['cert_layers'] === '' ) ? null : rw_cert_layers_clean( $in['cert_layers'] );
	return $o;
}

/** الشهادة العامة كما يحتاجها المنشئ (للمعاينة ولنسخها إلى مساق يخصّصها) */
function rw_builder_global_cert() {
	$s  = rw_settings_all();
	$id = (int) $s['cert_id'];
	return array(
		'on' => ! empty( $s['cert_on'] ) && $id > 0 && wp_attachment_is_image( $id ),
		'id' => $id, 'url' => $id > 0 ? (string) wp_get_attachment_image_url( $id, 'large' ) : '',
		'layers' => is_array( $s['cert_layers'] ) ? rw_cert_layers_clean( $s['cert_layers'] ) : rw_cert_layers_default(),
		'settingsUrl' => admin_url( 'admin.php?page=rw-settings' ),
	);
}

/* أدوات صفحة الإعدادات: معرض الوسائط + معاينة موضع الاسم */
add_action( 'admin_enqueue_scripts', function () {
	if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'rw-settings' ) { return; }
	wp_enqueue_media();
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_script( 'rewaq-cert-editor', get_template_directory_uri() . '/assets/cert-editor.js', array( 'jquery' ), $v, true );
	wp_enqueue_script( 'rewaq-cert-settings', get_template_directory_uri() . '/assets/cert-settings.js', array( 'jquery', 'rewaq-cert-editor' ), $v, true );
} );

/* ---------- الصفحة ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'rw-courses', 'الإعدادات العامة', 'الإعدادات العامة', 'manage_options', 'rw-settings', 'rw_settings_page' );
}, 30 );

add_action( 'admin_post_rw_save_settings', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مصرّح.', 403 ); }
	check_admin_referer( 'rw_save_settings' );
	$in = isset( $_POST['rw'] ) && is_array( $_POST['rw'] ) ? wp_unslash( $_POST['rw'] ) : array();
	/* لوحة الموقع تعرض أجزاء الصفحة في أقسام مختلفة: ما لم يُرسَل من الأجزاء يبقى كما هو */
	if ( ! empty( $_POST['rw_parts'] ) ) { $in = array_merge( rw_settings_all(), $in ); }
	update_option( 'rw_settings', rw_settings_clean( $in ) );
	/* مفتاحا Google Drive: يُخزَّنان كما كانا في «تخصيص» (theme_mod) فلا يتأثر ما حُفظ سابقًا */
	if ( isset( $_POST['rw_drive'] ) && is_array( $_POST['rw_drive'] ) ) {
		$dr = wp_unslash( $_POST['rw_drive'] );
		foreach ( array( 'key' => 'rw_drive_api_key', 'pub' => 'rw_drive_api_key_public' ) as $f => $mod ) {
			if ( isset( $dr[ $f ] ) && is_scalar( $dr[ $f ] ) ) { set_theme_mod( $mod, trim( sanitize_text_field( (string) $dr[ $f ] ) ) ); }
		}
	}
	wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=rw-settings' ) ) );
	exit;
} );

/**
 * $parts: null = الصفحة كاملة (لوحة ووردبريس)، أو قائمة أجزاء تعرضها لوحة الموقع في أقسامها:
 * general (عام)، cert (الشهادة)، archive (أرشيف المساقات)، curriculum (المنهاج)، drive (Google Drive)، security (الأمان).
 */
function rw_settings_page( $parts = null ) {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$s = rw_settings_all();
	$want = function ( $p ) use ( $parts ) { return ! is_array( $parts ) || in_array( $p, $parts, true ); };
	$row = function ( $label, $ctl, $desc = '' ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $ctl . ( $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	};
	$chk = function ( $k, $text ) use ( $s ) {
		return '<input type="hidden" name="rw[' . esc_attr( $k ) . ']" value="">'
			. '<label><input type="checkbox" name="rw[' . esc_attr( $k ) . ']" value="1"' . checked( ! empty( $s[ $k ] ), true, false ) . '> ' . esc_html( $text ) . '</label>';
	};
	$sel = function ( $k, $opts ) use ( $s ) {
		$h = '<select name="rw[' . esc_attr( $k ) . ']">';
		foreach ( $opts as $v => $t ) { $h .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $s[ $k ], (string) $v, false ) . '>' . esc_html( $t ) . '</option>'; }
		return $h . '</select>';
	};
	$num = function ( $k, $min, $max, $w = 90 ) use ( $s ) {
		return '<input type="number" name="rw[' . esc_attr( $k ) . ']" value="' . esc_attr( $s[ $k ] ) . '" min="' . (int) $min . '" max="' . (int) $max . '" style="width:' . (int) $w . 'px">';
	};
	?>
	<div class="wrap" dir="rtl">
	<?php if ( ! is_array( $parts ) ) : ?><h1>الإعدادات العامة لإدارة التعليم</h1><?php endif; ?>
	<?php if ( isset( $_GET['updated'] ) ) : ?><div class="notice notice-success is-dismissible"><p>تم حفظ الإعدادات.</p></div><?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="rw_save_settings">
		<?php wp_nonce_field( 'rw_save_settings' ); ?>
		<?php if ( is_array( $parts ) ) : ?><input type="hidden" name="rw_parts" value="<?php echo esc_attr( implode( ',', $parts ) ); ?>"><?php endif; ?>

		<?php if ( $want( 'general' ) ) : ?>
		<h2 class="title">عام</h2>
		<table class="form-table" role="presentation"><tbody>
		<?php
		$row( 'عرض المساقات للزوار', $chk( 'guest_open', 'السماح لأي زائر بمشاهدة كل المساقات ودروسها دون تسجيل.' ), 'عند التفعيل تُفتح كل المساقات للجميع، والتسجيل اختياري لحفظ التقدّم. عند التعطيل يُطبَّق خيار «عرض المساق للزوار دون تسجيل» في إعدادات كل مساق على حدة.' );
		$row( 'مراجعة المساقات', $chk( 'review', 'سيتم مراجعة المساقات التي ينشئها المدرّبون أولًا.' ), 'عند التفعيل يُحفظ كل مساق ينشره مدرّب «بانتظار المراجعة» حتى يوافق عليه مدير الموقع.' );
		$row( 'نافذة تأكيد منبثقة', $chk( 'confirm_done', 'إظهار نافذة منبثقة للتأكيد قبل تعليم الدرس «تم».' ) );
		$row( 'إعادة التوجيه عند الانتهاء من المساق', '<input type="url" class="regular-text" dir="ltr" name="rw[finish_url]" value="' . esc_attr( $s['finish_url'] ) . '" placeholder="https://example.com/thanks">', 'يُوجَّه الطالب إلى هذا الرابط عند إنجاز آخر درس. اتركه فارغًا لبقائه في صفحة المساق. (إن كانت شهادة الإتمام مفعّلة للمساق فتظهر الشهادة بدل التوجيه.)' );
		?>
		</tbody></table>
		<?php endif; ?>

		<?php if ( $want( 'cert' ) ) : ?>
		<h2 class="title">شهادة الإتمام (افتراضية لكل المساقات)</h2>
		<table class="form-table" role="presentation"><tbody>
		<?php
		$cid_ = (int) $s['cert_id'];
		$curl = ( $cid_ > 0 && wp_attachment_is_image( $cid_ ) ) ? (string) wp_get_attachment_image_url( $cid_, 'large' ) : '';
		$row( 'تفعيل الشهادة', $chk( 'cert_on', 'تفعيل شهادة الإتمام لكل المساقات.' ), 'تُطبَّق على كل مساق يتبع الإعدادات العامة. ولكل مساق أن يخصّص شهادته أو يعطّلها من إعدادات المساق ‹ شهادة الإتمام.' );
		$layers = is_array( $s['cert_layers'] ) ? rw_cert_layers_clean( $s['cert_layers'] ) : rw_cert_layers_default();
		$row( 'الشهادة',
			'<input type="hidden" name="rw[cert_id]" id="rw-cert-id" value="' . esc_attr( $cid_ ) . '">'
			. '<input type="hidden" name="rw[cert_layers]" id="rw-cert-layers" value="' . esc_attr( wp_json_encode( $layers, JSON_UNESCAPED_UNICODE ) ) . '">'
			. '<div id="rw-cert-editor" data-url="' . esc_attr( $curl ) . '"></div>',
			'النصوص تُكتب فوق صورة فارغة. المتغيّرات: {student} اسم الطالب، {course} اسم المساق، {date} تاريخ الإصدار، {instructor} المدرّب.' );
		$row( 'نافذة التعهّد', $chk( 'cert_pledge_on', 'إظهار نافذة تعهّد قبل إصدار الشهادة وقبل تعديل الاسم بعد إصدارها.' ), 'يقرأ الطالب النص ويحدّد مربع الإقرار ثم يضغط «التالي» لينتقل إلى كتابة الاسم.' );
		$row( 'عنوان النافذة', '<input type="text" class="regular-text" name="rw[cert_pledge_title]" value="' . esc_attr( $s['cert_pledge_title'] ) . '" maxlength="80">' );
		$row( 'نص التعهّد', '<textarea name="rw[cert_pledge_text]" rows="4" class="large-text" maxlength="1000">' . esc_textarea( $s['cert_pledge_text'] ) . '</textarea>' );
		$row( 'عبارة مربع الإقرار', '<input type="text" class="regular-text" name="rw[cert_pledge_check]" value="' . esc_attr( $s['cert_pledge_check'] ) . '" maxlength="200">' );
		$row( 'نص زر الانتقال', '<input type="text" class="regular-text" name="rw[cert_pledge_next]" value="' . esc_attr( $s['cert_pledge_next'] ) . '" maxlength="40">' );
		?>
		</tbody></table>
		<?php endif; ?>

		<?php if ( $want( 'archive' ) ) : ?>
		<h2 class="title">أرشيف المساقات</h2>
		<table class="form-table" role="presentation"><tbody>
		<?php
		$row( 'تخطيط صفحة الأرشيف', $sel( 'arc_layout', array( 'grid' => 'شبكة', 'list' => 'قائمة' ) ), 'عرض المساقات في صفحة الأرشيف.' );
		$row( 'عدد الأعمدة (الشبكة)', $num( 'arc_cols', 2, 5 ), 'على الشاشات الصغيرة يتقلّص تلقائيًا.' );
		$row( 'المساقات لكل صفحة', $num( 'arc_per_page', 0, 60 ), 'لم يعد يؤثر في صفحات الحقائب والمجموعات؛ فهي تعرض كل مساقاتها في صفحة واحدة.' );
		$row( 'نوع ترقيم الصفحات', $sel( 'arc_pagination', array( 'numbers' => 'أرقام الصفحات', 'more' => 'تحميل المزيد' ) ), 'غير مستعمل حاليًا: الحقائب والمجموعات بلا ترقيم.' );
		$row( 'أبعاد الصورة المصغّرة', $num( 'thumb_w', 0, 2000, 80 ) . ' × ' . $num( 'thumb_h', 0, 2000, 80 ) . ' px', 'ضع 0 للحجم الافتراضي. تُقصّ الصورة لتطابق الأبعاد، وتنطبق على الصور المرفوعة بعد الحفظ (أو بعد إعادة توليد المصغّرات بإضافة مثل Regenerate Thumbnails).' );
		?>
		</tbody></table>
		<?php endif; ?>

		<?php if ( $want( 'curriculum' ) ) : ?>
		<h2 class="title">إعدادات المنهاج</h2>
		<table class="form-table" role="presentation"><tbody>
		<?php
		$row( 'عرض المنهاج', $sel( 'curr_open', array( 'first' => 'توسيع القسم الأول (ولمن لديه تقدّم: القسم الذي وصل إليه)', 'all' => 'توسيع كل الأقسام', 'none' => 'طيّ كل الأقسام' ) ), 'يُطبَّق على قائمة الدروس في صفحة المساق (القسم الذي فيه الدرس الحالي يُفتح دائمًا).' );
		?>
		</tbody></table>
		<?php endif; ?>

		<?php if ( $want( 'drive' ) ) : ?>
		<h2 class="title">Google Drive</h2>
		<table class="form-table" role="presentation"><tbody>
		<?php
		$row( 'مفتاح Google Drive API',
			'<input type="text" class="regular-text" dir="ltr" autocomplete="off" spellcheck="false" name="rw_drive[key]" value="' . esc_attr( get_theme_mod( 'rw_drive_api_key', '' ) ) . '">',
			'اختياري: يجلب مدة الفيديو ونوع الملف تلقائيًا ويحسّن تشغيل ملفات Drive في الدروس والدقائق العلمية. يُستخدم في الخادم فقط.' );
		$row( 'مفتاح المتصفح لمشغّل الفيديو',
			'<input type="text" class="regular-text" dir="ltr" autocomplete="off" spellcheck="false" name="rw_drive[pub]" value="' . esc_attr( get_theme_mod( 'rw_drive_api_key_public', '' ) ) . '">',
			'يظهر في صفحات الموقع. يُنصح بمفتاح مقيَّد بنطاق الموقع (HTTP referrers) ومحصور في Drive API. إن تُرك فارغًا يُستخدم المفتاح أعلاه.' );
		?>
		</tbody></table>
		<?php endif; ?>

		<?php if ( $want( 'security' ) ) : ?>
		<h2 class="title">الأمان</h2>
		<table class="form-table" role="presentation"><tbody>
		<?php
		$seen = function_exists( 'rw_sec_ip' ) ? rw_sec_ip() : '';
		$cf   = ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] );
		$row( 'عنوانك كما يراه الموقع',
			'<code dir="ltr">' . esc_html( $seen !== '' ? $seen : '—' ) . '</code>' . ( $cf ? ' <span class="description">(عبر Cloudflare)</span>' : '' ),
			'قارنه بعنوانك الحقيقي (ابحث في جوجل عن: what is my ip). إن تطابقا فحدود محاولات الدخول والاستعادة تعمل لكل زائر على حدة. '
			. 'إن اختلفا وظهر عنوان ثابت لا يخصك (عنوان وسيط أو شبكة توزيع)، فكل الزوار يُعاملون كعنوان واحد ويلزم ضبط الفلتر rw_client_ip.' );
		?>
		</tbody></table>
		<?php endif; ?>

		<?php if ( ! is_array( $parts ) || array_diff( $parts, array( 'security' ) ) ) { submit_button( 'حفظ التغييرات' ); } /* قسم الأمان للعرض فقط */ ?>
	</form>
	</div>
	<?php
}

/* ---------- التطبيق ---------- */
/** أبعاد صورة بطاقة المساق */
add_action( 'after_setup_theme', function () {
	$w = (int) rw_setting( 'thumb_w' ); $h = (int) rw_setting( 'thumb_h' );
	if ( $w > 0 && $h > 0 ) { add_image_size( 'rw_card', $w, $h, false ); /* بلا قصّ: الصورة تُعرض كاملة */ }
}, 20 );
function rw_card_image_size() {
	return 'medium_large'; /* حجم غير مقصوص، فلا تُقصّ أطراف الغلاف مهما كانت أبعاده */
}

/** عدد المساقات في الصفحة */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) { return; }
	if ( $q->is_post_type_archive( array( 'rw_course', 'rw_book' ) ) ) {
		$q->set( 'posts_per_page', -1 ); /* كل المساقات في صفحة واحدة، والتصفية بالمجموعات والحقائب في الأعلى */
		$q->set( 'no_found_rows', true );
		return;
	}
	if ( $q->is_tax( array( 'rw_group', 'rw_bag', 'rw_tag' ) ) ) {
		/* المساق مستبعد من البحث (exclude_from_search)، وووردبريس يستبعد مثل هذه الأنواع تلقائيًا في أرشيف التصنيفات؛ فنحدّد نوعه صراحةً */
		$q->set( 'post_type', 'rw_course' );
	}
	if ( $q->is_tax( array( 'rw_group', 'rw_bag' ) ) ) {
		/* صفحات الحقائب والمجموعات تعرض كل مساقاتها في صفحة واحدة بلا ترقيم */
		$q->set( 'posts_per_page', -1 );
		$q->set( 'nopaging', true );
		$q->set( 'no_found_rows', true );
	}
} );

/* «تحميل المزيد» أُلغي: الحقائب والمجموعات تعرض كل شيء في صفحة واحدة */

/** مراجعة المساقات: غير المدير لا ينشر مباشرةً (يُستعمل في inc/builder.php) */
function rw_review_required() {
	return (bool) rw_setting( 'review' ) && ! current_user_can( 'manage_options' );
}
