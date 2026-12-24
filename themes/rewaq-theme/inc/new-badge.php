<?php
/**
 * شارة «جديد» على المساقات والكتب والدقائق الحديثة، وتكبير الغلاف الناعم عند المرور بالمؤشر.
 * اللوحة ← «الصفحات والبطاقات» ← «شارة «جديد» وحركة الغلاف»: لكل نوع مفتاحه ومدته، والنص مشترك.
 * تُحسب الشارة من وقت النشر عند عرض الصفحة، فتختفي وحدها بلا مهمة مجدولة.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** نوع المحتوى => [مفتاح الإعداد، الاسم في اللوحة]. الإعدادات: rw_new_{المفتاح}_show وrw_new_{المفتاح}_days */
function rw_new_types() {
	return array(
		'rw_course' => array( 'course', 'المساقات' ),
		'rw_book'   => array( 'book', 'الكتب' ),
		'rw_video'  => array( 'video', 'الدقائق العلمية' ),
	);
}

/** المدة بالأيام: 1 إلى 365، والفارغ = 14 */
function rw_new_days( $v ) {
	return is_numeric( $v ) ? min( 365, max( 1, (int) $v ) ) : 14;
}

/** نص الشارة إن كان المحتوى جديدًا، وإلا فارغ. الوقت بتوقيت UTC، والمستقبل لا يُعدّ جديدًا */
function rw_new_text( $post = null ) {
	$p = get_post( $post );
	$t = rw_new_types();
	if ( ! $p || ! isset( $t[ $p->post_type ] ) ) { return ''; }
	$k = $t[ $p->post_type ][0];
	if ( ! get_theme_mod( 'rw_new_' . $k . '_show', true ) ) { return ''; }
	$at  = (int) get_post_time( 'U', true, $p );
	$age = time() - $at;
	if ( $at <= 0 || $age < 0 || $age >= rw_new_days( get_theme_mod( 'rw_new_' . $k . '_days', 14 ) ) * DAY_IN_SECONDS ) { return ''; }
	return trim( (string) get_theme_mod( 'rw_new_text', 'جديد' ) );
}

/** الشارة نفسها: على الغلاف، أو داخل سطر في القوائم الصغيرة ($inline) */
function rw_new_badge( $post = null, $inline = false ) {
	$x = rw_new_text( $post );
	return $x === '' ? '' : '<span class="rw-new' . ( $inline ? ' rw-new--in' : '' ) . '"><span>' . esc_html( $x ) . '</span></span>';
}

/* صفحات الزوار المحفوظة في ذاكرة الاستضافة تُجدَّد عند منتصف الليل، فلا تبقى شارة انتهت مدتها.
   يحدد مدة الحفظ فقط ولا يجعل صفحة قابلة للحفظ، ومع ذلك نتجنب صفحات المسجّلين والصفحات الممنوع حفظها. */
add_action( 'template_redirect', function () {
	if ( is_admin() || is_user_logged_in() || is_feed() || is_robots() || is_404() || is_preview() ) { return; }
	if ( ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) || ( is_singular() && post_password_required() ) ) { return; }
	$n = new DateTimeImmutable( 'now', wp_timezone() );
	do_action( 'litespeed_control_set_ttl', max( 60, $n->modify( 'tomorrow' )->getTimestamp() - $n->getTimestamp() ), 'rewaq new badge' );
}, 99 );

add_filter( 'body_class', function ( $c ) {
	if ( get_theme_mod( 'rw_cover_zoom', true ) ) { $c[] = 'rw-czoom'; }
	return $c;
} );

/* ---------- الإعدادات ---------- */
add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'rw_newbadge', array(
		'title'       => 'شارة «جديد» وحركة الغلاف',
		'priority'    => 34,
		'description' => 'تظهر الشارة وحدها على ما نُشر حديثًا في كل القوائم، ثم تختفي وحدها بعد المدة. لكل نوع مفتاحه ومدته، والنص للجميع.',
	) );
	$bool = function ( $v ) { return (bool) $v; };
	$add  = function ( $id, $def, $san, $args ) use ( $wp ) {
		$wp->add_setting( $id, array( 'default' => $def, 'sanitize_callback' => $san ) );
		$wp->add_control( $id, array_merge( array( 'section' => 'rw_newbadge' ), $args ) );
	};
	$add( 'rw_new_text', 'جديد', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'نص الشارة (فارغ = بلا شارة)', 'input_attrs' => array( 'maxlength' => 20 ) ) );
	foreach ( rw_new_types() as $t ) {
		$add( 'rw_new_' . $t[0] . '_show', true, $bool, array( 'type' => 'checkbox', 'label' => 'إظهار الشارة على ' . $t[1] ) );
		$add( 'rw_new_' . $t[0] . '_days', 14, 'rw_new_days', array( 'type' => 'number', 'label' => 'مدتها على ' . $t[1] . ' (بالأيام)', 'input_attrs' => array( 'min' => 1, 'max' => 365 ) ) );
	}
	$add( 'rw_cover_zoom', true, $bool, array( 'type' => 'checkbox', 'label' => 'تكبير ناعم لغلاف المساق والكتاب عند المرور بالمؤشر' ) );
} );

/* بعد حفظ هذه الإعدادات تُحدَّث الصفحات المحفوظة في ذاكرة الاستضافة فورًا */
add_action( 'customize_save_after', function ( $m ) {
	foreach ( array_keys( (array) $m->unsanitized_post_values() ) as $id ) {
		if ( strpos( $id, 'rw_new_' ) === 0 || $id === 'rw_cover_zoom' ) { do_action( 'litespeed_purge_all' ); return; }
	}
} );
