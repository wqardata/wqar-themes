<?php
/**
 * مسار الترحيب: نافذة منبثقة من زر «مساعد التعلم» في الصفحة الرئيسية، تقود الزائر خطوة بخطوة إلى الحقيبة المناسبة.
 *  1 ترحيب  →  2 كيف تحب أن تبدأ؟  →  3 العلم الضروري (من البداية)  أو  4 اختيار حقيبة تخصصية  →  5 توصية (تثبيت التطبيق + التسجيل)  →  6 دعاء قصير ثم الانتقال للحقيبة.
 * كل النصوص قابلة للتحرير من لوحة التحكم ← «مسار الترحيب».
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const RW_WELCOME_OPT = 'rw_welcome_opts';

function rw_welcome_defaults() {
	return array(
		'enabled'      => 1,
		'hero_new'     => 'ابدأ رحلتك',
		'hero_back'    => 'تابع رحلتك',
		'ret_title'    => 'مرحبًا بعودتك',
		'ret_text'     => 'سعداء برؤيتك من جديد. تابع دراستك من صفحتك حيث توقفت، ويمكنك في أي وقت اختيار مسار جديد.',
		'ret_btn'      => 'صفحتي',
		'ret_redo'     => 'البدء من جديد',
		'ret_cont'     => 'متابعة',
		'ret_back'     => 'رجوع',
		'ret_pick'     => 'اختر المساق الذي تريد متابعته',
		'ret_confirm'  => 'هل أنت متأكد من رغبتك في إلغاء رحلتك الحالية؟',
		'ret_lv_none'  => 'لا توجد مساقات منشورة في هذا المستوى بعد.',
		'fin_on'       => 1,
		'fin_title'    => 'مبارك! أتممت المساق',
		'fin_text'     => 'جعل الله هذا العلم حجة لك، وزادك علمًا ونفعًا.',
		'fin_cert_on'  => 1,
		'fin_cert'     => 'احصل على شهادتك',
		'fin_profile'  => 'صفحتي',
		'fin_more'     => 'تابع مع مساقات من مستواك',
		'fin_none'     => 'أتممتَ كل مساقات هذا المستوى. بارك الله فيك!',
		'fin_level_btn'=> 'عرض كل مساقات المستوى',
		'logo'         => 0,
		'logo_w'       => 120,
		's1_title'     => 'أهلًا بك في رواق العلم',
		's1_text'      => 'سنرافقك في خطوات قصيرة نختار فيها البداية المناسبة لك، ثم نفتح لك الحقيبة التي تبدأ بها رحلتك في طلب العلم.',
		's2_title'     => 'كيف تحب أن تبدأ؟',
		's2_text'      => 'اختر ما يناسبك، ويمكنك العودة وتغيير اختيارك في أي وقت.',
		'opt_begin'    => 'من البداية',
		'opt_begin_d'  => 'موصى به للمبتدئ: تبدأ بالعلم الضروري الذي لا يسع المسلم جهله.',
		'opt_spec'     => 'دراسة حقيبة تخصصية',
		'opt_spec_d'   => 'تختار المجال الذي تريد التعمق فيه مباشرة.',
		's3_title'     => 'حقيبة العلم الضروري',
		's3_text'      => 'هذه نقطة البداية المناسبة لك. اضغط على الحقيبة لتحديدها ثم تابع.',
		's3_bag'       => 0,
		's4_title'     => 'في أي حقيبة تريد أن تبدأ؟',
		's4_text'      => 'اختر الحقيبة التي تريد دراستها.',
		's4_bags'      => array(),
		's5_title'     => 'توصية قبل الانطلاق',
		's5_text'      => 'لتتابع رحلتك بسهولة وتحتفظ بتقدمك في كل درس، ننصحك بالخطوتين التاليتين.',
		'install_lbl'  => 'ثبّت التطبيق على جهازك',
		'install_btn'  => 'تثبيت التطبيق',
		'install_done' => 'تم تثبيت التطبيق',
		'install_hint' => 'افتح قائمة المتصفح واختر «تثبيت التطبيق» أو «إضافة إلى الشاشة الرئيسية».',
		'reg_lbl'      => 'سجّل لمتابعة تقدمك',
		'reg_btn'      => 'إنشاء حساب',
		'reg_done'     => 'أنت مسجّل',
		's6_text'      => 'وفقك الله، وسدد خطاك',
		's6_secs'      => 3,
		'btn_next'     => 'التالي',
		'btn_prev'     => 'السابق',
		'btn_go'       => 'ابدأ الرحلة',
	);
}

function rw_welcome_opts() {
	$o = get_option( RW_WELCOME_OPT, array() );
	return array_merge( rw_welcome_defaults(), is_array( $o ) ? $o : array() );
}
const RW_WELCOME_META = 'rw_welcome_choice';
/** آخر اختيار محفوظ للمستخدم المسجّل: array( mode, bag ) أو null */
function rw_welcome_saved() {
	if ( ! is_user_logged_in() ) { return null; }
	$v = get_user_meta( get_current_user_id(), RW_WELCOME_META, true );
	return ( is_array( $v ) && ! empty( $v['bag'] ) ) ? $v : null;
}
/** نص زر الرئيسية: «ابدأ رحلتك» أو «تابع رحلتك» (يكمله السكربت لغير المسجّل من ذاكرة المتصفح) */
function rw_welcome_hero_label() {
	$o = rw_welcome_opts();
	return rw_welcome_saved() ? (string) $o['hero_back'] : (string) $o['hero_new'];
}
add_action( 'wp_ajax_rw_welcome_save', function () {
	check_ajax_referer( 'rw_welcome', 'n' );
	$mode = isset( $_POST['mode'] ) && $_POST['mode'] === 'spec' ? 'spec' : 'begin';
	$bag  = isset( $_POST['bag'] ) ? absint( $_POST['bag'] ) : 0;
	if ( $bag && term_exists( $bag, 'rw_bag' ) ) { update_user_meta( get_current_user_id(), RW_WELCOME_META, array( 'mode' => $mode, 'bag' => $bag ) ); }
	wp_send_json_success();
} );
function rw_welcome_on() { return (bool) rw_welcome_opts()['enabled']; }

/* ================= لوحة التحكم ================= */
add_action( 'admin_menu', function () {
	/* كانت قائمة رئيسية بأيقونة «المساقات» نفسها وموضع «الأعضاء» نفسه؛ صارت فرعية تحت «المساقات».
	   الرابط admin.php?page=rw-welcome لم يتغير. */
	add_submenu_page( 'rw-courses', 'مسار الترحيب', 'مسار الترحيب', 'manage_options', 'rw-welcome', 'rw_welcome_admin_page' );
}, 26 );

add_action( 'admin_post_rw_welcome_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'غير مصرّح' ); }
	check_admin_referer( 'rw_welcome_save' );
	$d   = rw_welcome_defaults();
	$in  = isset( $_POST['w'] ) && is_array( $_POST['w'] ) ? wp_unslash( $_POST['w'] ) : array();
	$out = array();
	foreach ( $d as $k => $def ) {
		if ( in_array( $k, array( 'enabled', 'fin_on', 'fin_cert_on' ), true ) ) { $out[ $k ] = empty( $in[ $k ] ) ? 0 : 1; continue; }
		if ( $k === 'enabled' ) { $out[ $k ] = empty( $in[ $k ] ) ? 0 : 1; continue; }
		if ( $k === 's4_bags' ) { $out[ $k ] = isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? array_values( array_unique( array_map( 'absint', $in[ $k ] ) ) ) : array(); continue; }
		if ( $k === 'logo' ) { $id = absint( $in[ $k ] ?? 0 ); $out[ $k ] = ( $id && wp_attachment_is_image( $id ) ) ? $id : 0; continue; }
		if ( $k === 'logo_w' ) { $out[ $k ] = max( 40, min( 400, absint( $in[ $k ] ?? 120 ) ) ); continue; }
		if ( $k === 's3_bag' ) { $out[ $k ] = absint( $in[ $k ] ?? 0 ); continue; }
		if ( $k === 's6_secs' ) { $out[ $k ] = max( 1, min( 10, absint( $in[ $k ] ?? 3 ) ) ); continue; }
		$v = $in[ $k ] ?? $def;
		$out[ $k ] = in_array( $k, array( 's1_text', 'ret_text', 'fin_text', 'fin_none', 's2_text', 's3_text', 's4_text', 's5_text', 'opt_begin_d', 'opt_spec_d', 'install_hint' ), true ) ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
	}
	update_option( RW_WELCOME_OPT, $out );
	wp_safe_redirect( add_query_arg( array( 'page' => 'rw-welcome', 'saved' => 1 ), admin_url( 'admin.php' ) ) );
	exit;
} );

function rw_welcome_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$o    = rw_welcome_opts();
	$bags = taxonomy_exists( 'rw_bag' ) ? get_terms( array( 'taxonomy' => 'rw_bag', 'hide_empty' => false, 'orderby' => 'name' ) ) : array();
	$bags = is_wp_error( $bags ) ? array() : $bags;
	$txt  = function ( $k, $label, $area = false ) use ( $o ) {
		echo '<tr><th scope="row"><label for="w_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( $area ) { echo '<textarea class="large-text" rows="3" id="w_' . esc_attr( $k ) . '" name="w[' . esc_attr( $k ) . ']">' . esc_textarea( (string) $o[ $k ] ) . '</textarea>'; }
		else { echo '<input type="text" class="large-text" id="w_' . esc_attr( $k ) . '" name="w[' . esc_attr( $k ) . ']" value="' . esc_attr( (string) $o[ $k ] ) . '">'; }
		echo '</td></tr>';
	};
	$h = function ( $t ) { echo '</tbody></table><h2 style="margin-top:28px">' . esc_html( $t ) . '</h2><table class="form-table" role="presentation"><tbody>'; };
	echo '<div class="wrap" dir="rtl"><h1>مسار الترحيب</h1>';
	if ( isset( $_GET['saved'] ) ) { echo '<div class="notice notice-success is-dismissible"><p>تم الحفظ.</p></div>'; }
	echo '<p>نافذة منبثقة تُفتح من زر «مساعد التعلم» في الصفحة الرئيسية، وتقود الزائر خطوة بخطوة إلى الحقيبة المناسبة. عدّل كل النصوص هنا.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="rw_welcome_save">';
	wp_nonce_field( 'rw_welcome_save' );
	echo '<table class="form-table" role="presentation"><tbody>';
	echo '<tr><th scope="row">التفعيل</th><td><label><input type="checkbox" name="w[enabled]" value="1"' . checked( (int) $o['enabled'], 1, false ) . '> فتح المسار عند الضغط على زر «مساعد التعلم» (إن عُطّل يعود الزر إلى رابطه المعتاد)</label></td></tr>';
	$h( 'نص الزر في الصفحة الرئيسية' );
	$txt( 'hero_new', 'للمستخدم الجديد أو غير المسجّل' ); $txt( 'hero_back', 'لمن سبق أن حدد خياراته' );
	$h( 'نافذة العائد (لمن سبق أن حدد خياراته)' );
	$txt( 'ret_title', 'العنوان' ); $txt( 'ret_text', 'النص', true ); $txt( 'ret_btn', 'نص زر صفحة المتابعة' ); $txt( 'ret_redo', 'نص خيار «البدء من جديد» (لا يمسح تقدمه في صفحتي)' ); $txt( 'ret_cont', 'نص زر «متابعة» (يفتح مساقات المستوى)' ); $txt( 'ret_back', 'نص زر الرجوع من نافذة المساقات' ); $txt( 'ret_pick', 'عنوان نافذة المساقات غير المكتملة (للمسجَّل في مساقات)' ); $txt( 'ret_confirm', 'رسالة التأكيد قبل «البدء من جديد»' ); $txt( 'ret_lv_none', 'رسالة عند عدم وجود مساقات في المستوى' );
	$h( 'نافذة إتمام المساق' );
	echo '<tr><th scope="row">التفعيل</th><td><label><input type="checkbox" name="w[fin_on]" value="1"' . checked( (int) $o['fin_on'], 1, false ) . '> تظهر نافذة تهنئة عند إتمام الطالب آخر درس في المساق</label></td></tr>';
	$txt( 'fin_title', 'عنوان التهنئة' ); $txt( 'fin_text', 'نص التهنئة', true );
	echo '<tr><th scope="row">زر الشهادة</th><td><label><input type="checkbox" name="w[fin_cert_on]" value="1"' . checked( (int) $o['fin_cert_on'], 1, false ) . '> إظهار الزر (يظهر فقط إن كانت الشهادة مفعّلة للمساق)</label></td></tr>';
	$txt( 'fin_cert', 'نص زر الشهادة' ); $txt( 'fin_profile', 'نص زر صفحتي' );
	$txt( 'fin_more', 'عنوان مساقات المستوى' ); $txt( 'fin_none', 'نص عند عدم وجود مساقات أخرى في المستوى', true ); $txt( 'fin_level_btn', 'نص رابط عرض كل مساقات المستوى' );
	$h( 'الشعار' );
	$lid = (int) $o['logo']; $lurl = $lid ? (string) wp_get_attachment_image_url( $lid, 'medium' ) : '';
	echo '<tr><th scope="row">شعار النافذة</th><td><input type="hidden" id="rw_wz_logo" name="w[logo]" value="' . $lid . '">'
		. '<div id="rw_wz_logo_prev" style="margin-bottom:8px">' . ( $lurl ? '<img src="' . esc_url( $lurl ) . '" style="max-width:160px;max-height:120px;background:#eee;padding:6px;border-radius:8px">' : '' ) . '</div>'
		. '<button type="button" class="button" id="rw_wz_logo_pick">اختيار الشعار</button> <button type="button" class="button" id="rw_wz_logo_del"' . ( $lid ? '' : ' style="display:none"' ) . '>إزالة</button>'
		. '<p class="description">يظهر في الخطوة الأولى. إن لم تختر شعارًا تظهر أيقونة نجمة.</p></td></tr>';
	echo '<tr><th scope="row"><label for="w_logo_w">عرض الشعار (بكسل)</label></th><td><input type="number" min="40" max="400" id="w_logo_w" name="w[logo_w]" value="' . (int) $o['logo_w'] . '" class="small-text"></td></tr>';
	$h( 'الخطوة 1: الترحيب' );
	$txt( 's1_title', 'العنوان' ); $txt( 's1_text', 'نص الترحيب', true );
	$h( 'الخطوة 2: كيف تحب أن تبدأ؟' );
	$txt( 's2_title', 'العنوان' ); $txt( 's2_text', 'نص مساعد', true );
	$txt( 'opt_begin', 'الخيار الأول' ); $txt( 'opt_begin_d', 'وصف الخيار الأول', true );
	$txt( 'opt_spec', 'الخيار الثاني' ); $txt( 'opt_spec_d', 'وصف الخيار الثاني', true );
	$h( 'الخطوة 3: العلم الضروري (لمن اختار «من البداية»)' );
	$txt( 's3_title', 'العنوان' ); $txt( 's3_text', 'نص مساعد', true );
	echo '<tr><th scope="row"><label for="w_s3_bag">الحقيبة المعروضة</label></th><td><select id="w_s3_bag" name="w[s3_bag]"><option value="0">— اختر حقيبة العلم الضروري —</option>';
	foreach ( $bags as $b ) { echo '<option value="' . (int) $b->term_id . '"' . selected( (int) $o['s3_bag'], (int) $b->term_id, false ) . '>' . esc_html( rw_term_path_text( $b ) ) . '</option>'; }
	echo '</select><p class="description">إن تركتها فارغة يبحث المسار عن حقيبة اسمها «العلم الضروري»، وإلا يعرض أول حقيبة.</p></td></tr>';
	$h( 'الخطوة 4: اختيار حقيبة تخصصية' );
	$txt( 's4_title', 'العنوان' ); $txt( 's4_text', 'نص مساعد', true );
	echo '<tr><th scope="row">الحقائب المعروضة</th><td><div style="max-height:220px;overflow:auto;border:1px solid #c3c4c7;background:#fff;padding:8px 12px;max-width:520px">';
	foreach ( $bags as $b ) {
		if ( (int) $b->parent !== 0 ) { continue; }
		echo '<label style="display:block;margin:4px 0"><input type="checkbox" name="w[s4_bags][]" value="' . (int) $b->term_id . '"' . checked( in_array( (int) $b->term_id, array_map( 'intval', (array) $o['s4_bags'] ), true ), true, false ) . '> ' . esc_html( $b->name ) . '</label>';
	}
	echo '</div><p class="description">اتركها كلها غير محددة لعرض كل الحقائب الرئيسية.</p></td></tr>';
	$h( 'الخطوة 5: التوصية' );
	$txt( 's5_title', 'العنوان' ); $txt( 's5_text', 'نص التوصية', true );
	$txt( 'install_lbl', 'عنوان بند التثبيت' ); $txt( 'install_btn', 'زر التثبيت' ); $txt( 'install_done', 'نص بعد التثبيت (مع علامة ✓)' ); $txt( 'install_hint', 'تلميح عند تعذر التثبيت التلقائي', true );
	$txt( 'reg_lbl', 'عنوان بند التسجيل' ); $txt( 'reg_btn', 'زر التسجيل' ); $txt( 'reg_done', 'نص بعد التسجيل (مع علامة ✓)' );
	$h( 'الخطوة 6: الدعاء والانتقال' );
	$txt( 's6_text', 'النص المبهج (يُقسم عند الفاصلة «،» إلى سطرين)' );
	echo '<tr><th scope="row"><label for="w_s6_secs">المدة بالثواني</label></th><td><input type="number" min="1" max="10" id="w_s6_secs" name="w[s6_secs]" value="' . (int) $o['s6_secs'] . '" class="small-text"></td></tr>';
	$h( 'الأزرار' );
	$txt( 'btn_next', 'التالي' ); $txt( 'btn_prev', 'السابق' ); $txt( 'btn_go', 'الزر الأخير (الخطوة 5)' );
	echo '</tbody></table>';
	submit_button( 'حفظ التغييرات' );
	echo '</form></div>';
	?>
<script>
window.addEventListener('load',function(){
var pick=document.getElementById('rw_wz_logo_pick'),del=document.getElementById('rw_wz_logo_del'),inp=document.getElementById('rw_wz_logo'),pv=document.getElementById('rw_wz_logo_prev'),fr;
if(!pick)return;
pick.addEventListener('click',function(e){e.preventDefault();
if(!window.wp||!wp.media){alert('تعذر تحميل مكتبة الوسائط. أعد تحميل الصفحة.');return;}
if(!fr){fr=wp.media({title:'شعار نافذة الترحيب',library:{type:'image'},multiple:false,button:{text:'استخدام الصورة'}});
fr.on('select',function(){var a=fr.state().get('selection').first().toJSON();inp.value=a.id;var u=(a.sizes&&a.sizes.medium)?a.sizes.medium.url:a.url;pv.innerHTML='<img src="'+u+'" style="max-width:160px;max-height:120px;background:#eee;padding:6px;border-radius:8px">';del.style.display='';});}
fr.open();});
del.addEventListener('click',function(){inp.value=0;pv.innerHTML='';del.style.display='none';});
});
</script>
	<?php
}
add_action( 'admin_enqueue_scripts', function ( $hook ) { if ( isset( $_GET['page'] ) && $_GET['page'] === 'rw-welcome' ) { wp_enqueue_media(); } } );

/** قائمة مساقات (عناصر li ضمن ul) مع صورة وحالة التقدم للمسجَّل */
function rw_welcome_courses_ul( $posts ) {
	$h = '<ul class="rw-wz__lvl">';
	foreach ( $posts as $p ) {
		$th = get_the_post_thumbnail_url( $p, 'thumbnail' );
		$pr = function_exists( 'rw_course_progress' ) && is_user_logged_in() ? rw_course_progress( $p->ID ) : array( 'done' => 0, 'total' => 0 );
		$st = '';
		if ( $pr['total'] > 0 && $pr['done'] > 0 && $pr['done'] < $pr['total'] ) { $st = '<em>' . (int) round( $pr['done'] * 100 / $pr['total'] ) . '٪</em>'; }
		$h .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">'
			. ( $th ? '<img src="' . esc_url( $th ) . '" alt="" loading="lazy" width="48" height="48">' : '<span class="rw-wz__ph" aria-hidden="true"></span>' )
			. '<b>' . esc_html( get_the_title( $p ) ) . '</b>' . rw_new_badge( $p, true ) . $st . '</a></li>';
	}
	return $h . '</ul>';
}

/** آخر مساق أتمّه المستخدم (معرّفه) أو 0 */
function rw_welcome_last_completed() {
	if ( ! is_user_logged_in() || ! class_exists( 'RWM_Repo' ) || ! function_exists( 'rw_course_progress' ) ) { return 0; }
	$uid = get_current_user_id(); $stats = RWM_Repo::course_stats( $uid ); $best = 0; $bt = -1;
	foreach ( RWM_Repo::user_course_ids( $uid ) as $cid ) {
		$c = get_post( $cid );
		if ( ! $c || $c->post_type !== 'rw_course' || $c->post_status !== 'publish' ) { continue; }
		$p = rw_course_progress( $cid );
		if ( $p['total'] < 1 || $p['done'] < $p['total'] ) { continue; }
		$t = isset( $stats[ $cid ]['last'] ) ? (int) strtotime( $stats[ $cid ]['last'] . ' UTC' ) : 0;
		if ( $t > $bt ) { $bt = $t; $best = (int) $cid; }
	}
	return $best;
}

/**
 * نافذة «متابعة» حين لا توجد مساقات غير مكتملة:
 *  1) من أتمّ مساقًا: مساقات المستوى نفسه (غير المكتملة).
 *  2) وإلا: مساقات المستوى الأول من الحقيبة التي اختارها في «ابدأ رحلتك».
 * تُعيد array( العنوان، HTML )
 */
function rw_welcome_level_html( $bag_id ) {
	$o    = rw_welcome_opts();
	$none = function () use ( $o ) { return '<p class="rw-wz__empty">' . esc_html( $o['ret_lv_none'] ) . '</p>'; };

	/* 1) مستوى آخر مساق أتمّه */
	$cid = rw_welcome_last_completed();
	if ( $cid && function_exists( 'rw_finish_level_courses' ) ) {
		list( $terms, $list ) = rw_finish_level_courses( $cid, 40 );
		if ( $terms ) {
			$name = implode( '، ', wp_list_pluck( $terms, 'name' ) );
			if ( $list ) { return array( $name, rw_welcome_courses_ul( $list ) ); }
			$link = get_term_link( $terms[0] );
			return array( $name, '<p class="rw-wz__empty">' . esc_html( $o['fin_none'] ) . '</p>' . ( ! is_wp_error( $link ) ? '<p><a class="rw-wz__all" href="' . esc_url( $link ) . '">' . esc_html( $o['fin_level_btn'] ) . '</a></p>' : '' ) );
		}
	}

	/* 2) المستوى الأول من الحقيبة المختارة */
	$bag = taxonomy_exists( 'rw_bag' ) ? get_term( (int) $bag_id, 'rw_bag' ) : null;
	if ( ! $bag || is_wp_error( $bag ) ) { return array( '', $none() ); }
	$q = function ( $tid, $children ) {
		return get_posts( array( 'post_type' => 'rw_course', 'post_status' => 'publish', 'posts_per_page' => 40, 'no_found_rows' => true,
			'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'tax_query' => array( array( 'taxonomy' => 'rw_bag', 'field' => 'term_id', 'terms' => (int) $tid, 'include_children' => $children ) ) ) );
	};
	$kids = get_terms( array( 'taxonomy' => 'rw_bag', 'parent' => $bag->term_id, 'hide_empty' => false ) );
	$kids = is_wp_error( $kids ) ? array() : $kids;
	usort( $kids, function ( $a, $b ) { return strnatcasecmp( $a->name, $b->name ); } ); /* المستوى 1 ثم 2 ثم 10 */
	foreach ( $kids as $k ) {
		$ps = $q( $k->term_id, true );
		if ( $ps ) { return array( $bag->name . ' — ' . $k->name, rw_welcome_courses_ul( $ps ) ); }
	}
	$ps = $q( $bag->term_id, false ); /* حقيبة بلا مستويات: مساقاتها مباشرة */
	return array( $bag->name, $ps ? rw_welcome_courses_ul( $ps ) : $none() );
}
/** مساقات المستخدم المسجَّل التي لم تكتمل (الأحدث نشاطًا أولًا)، مع رابط الدرس التالي. تُعيد HTML أو '' إن لم توجد */
function rw_welcome_resume_html() {
	if ( ! is_user_logged_in() || ! class_exists( 'RWM_Repo' ) || ! function_exists( 'rw_course_progress' ) ) { return ''; }
	$uid   = get_current_user_id();
	$stats = RWM_Repo::course_stats( $uid );
	$rows  = array();
	foreach ( RWM_Repo::user_course_ids( $uid ) as $cid ) {
		$c = get_post( $cid );
		if ( ! $c || $c->post_type !== 'rw_course' || $c->post_status !== 'publish' ) { continue; }
		if ( function_exists( 'rw_access_state' ) && rw_access_state( $cid ) !== 'ok' ) { continue; } /* انتهى وصوله أو محظور */
		$p = rw_course_progress( $cid );
		if ( $p['total'] > 0 && $p['done'] >= $p['total'] ) { continue; } /* مكتمل */
		$next = 0; $doneS = array_flip( $p['ids'] );
		foreach ( rw_course_lesson_ids( $cid ) as $l ) { if ( ! isset( $doneS[ (int) $l ] ) ) { $next = (int) $l; break; } }
		$last = isset( $stats[ $cid ]['last'] ) ? (int) strtotime( $stats[ $cid ]['last'] . ' UTC' ) : 0;
		$rows[] = array( 'c' => $c, 'p' => $p, 'url' => $next ? rw_lesson_url( $cid, $next ) : get_permalink( $cid ), 'last' => $last );
	}
	if ( ! $rows ) { return ''; }
	usort( $rows, function ( $a, $b ) { return $b['last'] <=> $a['last']; } );
	$h = '<ul class="rw-wz__lvl">';
	foreach ( $rows as $r ) {
		$th  = get_the_post_thumbnail_url( $r['c'], 'thumbnail' );
		$pct = $r['p']['total'] > 0 ? (int) floor( $r['p']['done'] * 100 / $r['p']['total'] ) : 0;
		$h  .= '<li><a href="' . esc_url( $r['url'] ) . '">'
			. ( $th ? '<img src="' . esc_url( $th ) . '" alt="" loading="lazy" width="48" height="48">' : '<span class="rw-wz__ph" aria-hidden="true"></span>' )
			. '<b>' . esc_html( get_the_title( $r['c'] ) ) . '</b><em>' . (int) $pct . '٪</em></a></li>';
	}
	return $h . '</ul>';
}
add_action( 'wp_ajax_rw_welcome_level', 'rw_welcome_level_ajax' );
add_action( 'wp_ajax_nopriv_rw_welcome_level', 'rw_welcome_level_ajax' );
function rw_welcome_level_ajax() {
	if ( is_user_logged_in() ) { check_ajax_referer( 'rw_welcome', 'n' ); } /* الزائر: قراءة عامة، وصفحته قد تكون محفوظة أطول من عمر الرمز */
	$resume = rw_welcome_resume_html(); /* مسجَّل في مساقات لم تكتمل: يختار منها ما يتابعه */
	if ( $resume !== '' ) {
		$o = rw_welcome_opts();
		wp_send_json_success( array( 'name' => (string) $o['ret_pick'], 'html' => $resume ) );
	}
	$sv  = rw_welcome_saved();
	$bag = $sv ? (int) $sv['bag'] : absint( $_POST['bag'] ?? 0 ); /* المسجّل: من حسابه؛ الزائر: من متصفحه */
	list( $name, $html ) = rw_welcome_level_html( $bag );
	wp_send_json_success( array( 'name' => $name, 'html' => $html ) );
}

/* ================= الواجهة ================= */
function rw_welcome_bag_data( $term ) {
	$img = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	return array(
		'id'    => (int) $term->term_id,
		'name'  => $term->name,
		'url'   => (string) get_term_link( $term ),
		'desc'  => wp_trim_words( wp_strip_all_tags( term_description( $term->term_id, $term->taxonomy ) ), 18 ),
		'img'   => $img ? (string) wp_get_attachment_image_url( $img, 'thumbnail' ) : '',
		'count' => function_exists( 'rw_term_course_count' ) ? rw_term_course_count( $term ) : (int) $term->count,
	);
}

function rw_welcome_essential_bag( $o ) {
	if ( ! taxonomy_exists( 'rw_bag' ) ) { return null; }
	if ( (int) $o['s3_bag'] ) { $t = get_term( (int) $o['s3_bag'], 'rw_bag' ); if ( $t && ! is_wp_error( $t ) ) { return $t; } }
	$all = get_terms( array( 'taxonomy' => 'rw_bag', 'hide_empty' => false, 'parent' => 0, 'orderby' => 'id' ) );
	if ( is_wp_error( $all ) || ! $all ) { return null; }
	foreach ( $all as $t ) { if ( mb_strpos( $t->name, 'الضروري' ) !== false ) { return $t; } }
	return $all[0];
}

function rw_welcome_card( $b, $name, $type ) {
	$thumb = $b['img'] ? '<img src="' . esc_url( $b['img'] ) . '" alt="" loading="lazy" width="56" height="56">' : '<span class="rw-wz__ph" aria-hidden="true"></span>';
	return '<label class="rw-wz__opt rw-wz__opt--bag"><input type="radio" name="' . esc_attr( $name ) . '" value="' . (int) $b['id'] . '" data-url="' . esc_url( $b['url'] ) . '" data-type="' . esc_attr( $type ) . '">'
		. '<span class="rw-wz__optin">' . $thumb . '<span class="rw-wz__optx"><b>' . esc_html( $b['name'] ) . '</b>'
		. ( $b['desc'] !== '' ? '<small>' . esc_html( $b['desc'] ) . '</small>' : '' )
		. ( $b['count'] > 0 ? '<em>' . esc_html( number_format_i18n( $b['count'] ) ) . ' مساق</em>' : '' )
		. '</span><i class="rw-wz__tick" aria-hidden="true"></i></span></label>';
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() || ! rw_welcome_on() ) { return; }
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'rewaq-welcome', get_template_directory_uri() . '/assets/welcome.css', array( 'rewaq-style' ), $v );
	wp_enqueue_script( 'rewaq-welcome', get_template_directory_uri() . '/assets/welcome.js', array( 'rewaq-backclose' ), $v, true );
} );

add_action( 'wp_footer', function () {
	if ( ! is_front_page() || ! rw_welcome_on() ) { return; }
	$o   = rw_welcome_opts();
	$e   = function ( $k ) use ( $o ) { return esc_html( (string) $o[ $k ] ); };
	$ess = rw_welcome_essential_bag( $o );
	$list = array();
	if ( taxonomy_exists( 'rw_bag' ) ) {
		$sel  = array_map( 'intval', (array) $o['s4_bags'] );
		$args = array( 'taxonomy' => 'rw_bag', 'hide_empty' => false, 'orderby' => 'name' );
		if ( $sel ) { $args['include'] = $sel; } else { $args['parent'] = 0; }
		$list = get_terms( $args );
		$list = is_wp_error( $list ) ? array() : $list;
	}
	$here = home_url( '/' );
	$prof = class_exists( 'RWM_Profile' ) ? RWM_Profile::url( 'learn' ) : '';
	$reg  = class_exists( 'RWM_Register' ) ? RWM_Register::url( $here ) : '';
	if ( $reg === '' && get_option( 'users_can_register' ) ) { $reg = wp_registration_url(); }
	$sv  = rw_welcome_saved();
	$cfg = array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'rw_welcome' ), 'saved' => $sv ? array( 'mode' => $sv['mode'], 'bag' => (int) $sv['bag'] ) : null, 'back' => (string) $o['hero_back'], 'secs' => (int) $o['s6_secs'], 'loggedIn' => is_user_logged_in(), 'pwa' => function_exists( 'rw_pwa_on' ) && rw_pwa_on() );
	?>
<div class="rw-wz" id="rw-wz" role="dialog" aria-modal="true" aria-labelledby="rw-wz-h" data-cfg="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>" hidden>
  <div class="rw-wz__card">
    <button type="button" class="rw-wz__x" data-wz-close aria-label="إغلاق">&times;</button>
    <div class="rw-wz__dots" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
    <div class="rw-wz__view">

      <section class="rw-wz__p" data-step="1">
        <?php $lid = (int) $o['logo']; if ( $lid && wp_attachment_is_image( $lid ) ) : ?>
        <div class="rw-wz__logo"><?php echo wp_get_attachment_image( $lid, 'medium', false, array( 'alt' => get_bloginfo( 'name' ), 'style' => 'width:' . (int) $o['logo_w'] . 'px', 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
        <?php else : ?><div class="rw-wz__ico" aria-hidden="true">✦</div><?php endif; ?>
        <h2 id="rw-wz-h"><?php echo $e( 's1_title' ); ?></h2>
        <p class="rw-wz__lead"><?php echo $e( 's1_text' ); ?></p>
      </section>

      <section class="rw-wz__p" data-step="2">
        <h2><?php echo $e( 's2_title' ); ?></h2>
        <p class="rw-wz__lead"><?php echo $e( 's2_text' ); ?></p>
        <div class="rw-wz__opts">
          <label class="rw-wz__opt"><input type="radio" name="rwz_mode" value="begin"><span class="rw-wz__optin"><span class="rw-wz__optx"><b><?php echo $e( 'opt_begin' ); ?></b><small><?php echo $e( 'opt_begin_d' ); ?></small></span><i class="rw-wz__tick" aria-hidden="true"></i></span></label>
          <label class="rw-wz__opt"><input type="radio" name="rwz_mode" value="spec"><span class="rw-wz__optin"><span class="rw-wz__optx"><b><?php echo $e( 'opt_spec' ); ?></b><small><?php echo $e( 'opt_spec_d' ); ?></small></span><i class="rw-wz__tick" aria-hidden="true"></i></span></label>
        </div>
      </section>

      <section class="rw-wz__p" data-step="3">
        <h2><?php echo $e( 's3_title' ); ?></h2>
        <p class="rw-wz__lead"><?php echo $e( 's3_text' ); ?></p>
        <div class="rw-wz__opts"><?php echo $ess ? rw_welcome_card( rw_welcome_bag_data( $ess ), 'rwz_ess', 'begin' ) : '<p class="rw-wz__empty">لم تُحدَّد حقيبة العلم الضروري بعد.</p>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
      </section>

      <section class="rw-wz__p" data-step="4">
        <h2><?php echo $e( 's4_title' ); ?></h2>
        <p class="rw-wz__lead"><?php echo $e( 's4_text' ); ?></p>
        <div class="rw-wz__opts">
          <?php foreach ( $list as $t ) { echo rw_welcome_card( rw_welcome_bag_data( $t ), 'rwz_spec', 'spec' ); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
          <?php if ( ! $list ) : ?><p class="rw-wz__empty">لا توجد حقائب بعد.</p><?php endif; ?>
        </div>
      </section>

      <section class="rw-wz__p" data-step="5">
        <h2><?php echo $e( 's5_title' ); ?></h2>
        <p class="rw-wz__lead"><?php echo $e( 's5_text' ); ?></p>
        <ul class="rw-wz__tips">
          <li class="rw-wz__tip" data-tip="install" hidden>
            <span class="rw-wz__tipt"><?php echo $e( 'install_lbl' ); ?></span>
            <button type="button" class="rw-wz__tbtn" data-rw-install data-wz-install><?php echo $e( 'install_btn' ); ?></button>
            <span class="rw-wz__done" hidden><i aria-hidden="true">✓</i> <?php echo $e( 'install_done' ); ?></span>
            <small class="rw-wz__hint" hidden><?php echo $e( 'install_hint' ); ?></small>
          </li>
          <li class="rw-wz__tip<?php echo is_user_logged_in() ? ' is-done' : ''; ?>" data-tip="reg">
            <span class="rw-wz__tipt"><?php echo $e( 'reg_lbl' ); ?></span>
            <?php if ( is_user_logged_in() ) : ?>
              <span class="rw-wz__done"><i aria-hidden="true">✓</i> <?php echo $e( 'reg_done' ); ?></span>
            <?php elseif ( $reg !== '' ) : ?>
              <a class="rw-wz__tbtn" href="<?php echo esc_url( $reg ); ?>" data-wz-reg><?php echo $e( 'reg_btn' ); ?></a>
            <?php endif; ?>
          </li>
        </ul>
      </section>
    </div>

    <div class="rw-wz__ret" data-wz-ret>
      <?php $lid = (int) $o['logo']; if ( $lid && wp_attachment_is_image( $lid ) ) : ?>
      <div class="rw-wz__logo"><?php echo wp_get_attachment_image( $lid, 'medium', false, array( 'alt' => get_bloginfo( 'name' ), 'style' => 'width:' . (int) $o['logo_w'] . 'px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
      <?php else : ?><div class="rw-wz__ico" aria-hidden="true">✦</div><?php endif; ?>
      <h2><?php echo $e( 'ret_title' ); ?></h2>
      <p class="rw-wz__lead"><?php echo $e( 'ret_text' ); ?></p>
      <div class="rw-wz__rbtns">
        <button type="button" class="rw-wz__go" data-wz-cont><?php echo $e( 'ret_cont' ); ?></button>
        <?php if ( $prof !== '' ) : ?><a class="rw-wz__go" href="<?php echo esc_url( $prof ); ?>"><?php echo $e( 'ret_btn' ); ?></a><?php endif; ?>
      </div>
      <button type="button" class="rw-wz__redo" data-wz-redo data-confirm="<?php echo esc_attr( $o['ret_confirm'] ); ?>"><?php echo $e( 'ret_redo' ); ?></button>
    </div>
    <div class="rw-wz__lv" data-wz-lv hidden>
      <h2 data-wz-lvt></h2>
      <div class="rw-wz__lvbody" data-wz-lvb aria-live="polite"></div>
      <button type="button" class="rw-wz__redo" data-wz-lvback><?php echo $e( 'ret_back' ); ?></button>
    </div>
    <div class="rw-wz__nav">
      <button type="button" class="rw-wz__prev" data-wz-prev hidden><?php echo $e( 'btn_prev' ); ?></button>
      <button type="button" class="rw-wz__next" data-wz-next data-next="<?php echo $e( 'btn_next' ); ?>" data-go="<?php echo $e( 'btn_go' ); ?>"><?php echo $e( 'btn_next' ); ?></button>
    </div>
    <div class="rw-wz__fin" data-wz-fin hidden aria-live="polite">
      <div class="rw-wz__party" aria-hidden="true">
        <svg class="rw-wz__popper" viewBox="0 0 64 64" width="64" height="64"><path d="M6 58 22 14l28 28z" fill="#e8ac40"/><path d="M6 58 14 36l14 14z" fill="#cf9528"/><path d="M20 40l12 12M30 24l18 18" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".7"/></svg>
        <?php
        $cols = array( '#e8ac40', '#22bbe4', '#1f9d6b', '#0a6f8f', '#b8213f', '#7a4cc2' );
        for ( $k = 0; $k < 36; $k++ ) {
            $dx = -( 110 + ( ( $k * 53 ) % 300 ) );   /* نحو اليسار */
            $dy = -( 50 + ( ( $k * 29 ) % 190 ) );    /* وللأعلى */
            echo '<i class="rw-wz__c' . ( $k % 3 === 0 ? ' is-round' : '' ) . '" style="--dx:' . $dx . 'px;--dy:' . $dy . 'px;--c:' . $cols[ $k % 6 ] . ';--r:' . ( ( $k * 97 ) % 720 - 360 ) . 'deg;--dl:' . number_format( ( $k % 6 ) * 0.07, 2 ) . 's"></i>';
        }
        ?>
      </div>
      <?php
      $parts = preg_split( '/\s*(?:،|,|\R)\s*/u', trim( (string) $o['s6_text'] ), 2 );
      ?>
      <p class="rw-wz__dua">
        <span class="rw-wz__l1"><?php echo esc_html( $parts[0] ) . ( isset( $parts[1] ) && $parts[1] !== '' ? '،' : '' ); ?></span>
        <?php if ( isset( $parts[1] ) && $parts[1] !== '' ) : ?><span class="rw-wz__l2"><?php echo esc_html( $parts[1] ); ?></span><?php endif; ?>
      </p>
    </div>
  </div>

</div>
	<?php
}, 5 ); /* قبل pwa.js كي يجد بند التثبيت في الصفحة */
