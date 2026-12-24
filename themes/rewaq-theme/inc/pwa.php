<?php
/**
 * تثبيت الموقع كتطبيق على الهاتف (PWA): ملف manifest وعامل خدمة بسيط ونافذة زجاجية تدعو الزائر للتثبيت.
 * الإعدادات: المظهر ← تخصيص ← «تثبيت التطبيق».
 * الملفان يُخدَمان ديناميكيًا من الروابط ?rw_pwa=manifest و ?rw_pwa=sw و ?rw_pwa=icon فلا حاجة لتحديث الروابط الدائمة.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function rw_pwa_on() { return (bool) get_theme_mod( 'rw_pwa_show', true ); }

function rw_pwa_url( $what ) { return add_query_arg( 'rw_pwa', $what, home_url( '/' ) ); }

/** أيقونة التطبيق: أيقونة الموقع إن وُجدت، وإلا شعار الموقع، وإلا أيقونة مولّدة بحرف من الاسم */
function rw_pwa_icons() {
	$icon = (string) get_site_icon_url( 512 );
	if ( $icon !== '' ) {
		return array(
			array( 'src' => (string) get_site_icon_url( 192 ), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $icon, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
		);
	}
	/* بلا أيقونة موقع: صورتا PNG ثابتتان 192 و512 (يشترطهما كروم ليعدّ الموقع قابلًا للتثبيت) */
	$base = get_template_directory_uri() . '/assets/';
	return array(
		array( 'src' => $base . 'pwa-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
		array( 'src' => $base . 'pwa-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
		array( 'src' => $base . 'pwa-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
	);
}

function rw_pwa_color( $key, $fallback ) {
	$c = sanitize_hex_color( (string) get_theme_mod( 'rw_' . $key, '' ) );
	return $c ? $c : $fallback;
}

add_action( 'template_redirect', function () {
	$w = isset( $_GET['rw_pwa'] ) ? sanitize_key( wp_unslash( $_GET['rw_pwa'] ) ) : '';
	if ( $w === '' || ! rw_pwa_on() ) { return; }
	if ( $w === 'hide' ) { /* سفاري يمحو ما تحفظه الصفحة بنفسها بعد 7 أيام، ولا يمحو ما يحفظه الموقع */
		$d = isset( $_GET['d'] ) ? min( 400, absint( $_GET['d'] ) ) : 0;
		status_header( 204 );
		nocache_headers();
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		setcookie( 'rw_pwa_hide', '1', array( 'expires' => $d ? time() + $d * DAY_IN_SECONDS : 1, 'path' => wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/', 'secure' => is_ssl(), 'samesite' => 'Lax' ) );
		exit;
	}
	header( 'Cache-Control: public, max-age=' . ( $w === 'sw' ? 3600 : 86400 ) ); /* لا يُشغَّل ووردبريس كاملًا من أجلها مع كل زيارة */
	header( 'X-LiteSpeed-Cache-Control: public,max-age=86400' );
	if ( $w === 'manifest' ) {
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		echo wp_json_encode( array(
			'name'             => get_bloginfo( 'name' ),
			'short_name'       => wp_html_excerpt( get_bloginfo( 'name' ), 12, '' ),
			'description'      => get_bloginfo( 'description' ),
			'id'               => home_url( '/' ),
			'start_url'        => home_url( '/' ),
			'scope'            => home_url( '/' ),
			'display'          => 'standalone',
			'launch_handler'   => array( 'client_mode' => array( 'navigate-existing', 'auto' ) ), /* أي رابط يُفتح من خارج التطبيق يعرض في نافذة التطبيق المفتوحة بدل نافذة جديدة */
			'dir'              => 'rtl',
			'lang'             => 'ar',
			'background_color' => '#f6fbfd',
			'theme_color'      => '#064b61',
			'prefer_related_applications' => false,
			'related_applications' => array( array( 'platform' => 'webapp', 'url' => rw_pwa_url( 'manifest' ) ) ), /* يتيح سؤال المتصفح: هل التطبيق مثبّت؟ */
			'icons'            => rw_pwa_icons(),
		), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}
	if ( $w === 'sw' ) {
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: ' . ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ) );
		echo "self.addEventListener('install',function(){self.skipWaiting();});\n"
			. "self.addEventListener('activate',function(e){e.waitUntil(self.clients.claim());});\n"
			. "self.addEventListener('fetch',function(){});\n";
		exit;
	}
	if ( $w === 'icon' ) {
		$ch = function_exists( 'mb_substr' ) ? mb_substr( trim( get_bloginfo( 'name' ) ), 0, 1 ) : 'ر';
		header( 'Content-Type: image/svg+xml; charset=utf-8' );
		echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect width="512" height="512" fill="#064b61"/><circle cx="256" cy="256" r="190" fill="#0a6f8f"/><text x="256" y="320" font-size="230" font-family="Tajawal,Arial,sans-serif" font-weight="800" fill="#fff" text-anchor="middle">' . esc_html( $ch ) . '</text></svg>';
		exit;
	}
} );

/* يلتقط حدث التثبيت مبكرًا (قبل أن يُنفَّذ pwa.js) حتى لو أخّرته إضافة كاش أو تحسين */
add_action( 'wp_head', function () {
	if ( ! rw_pwa_on() ) { return; }
	echo '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1">window.rwBIP=null;window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();window.rwBIP=e;});</script>' . "\n";
}, 2 );

add_filter( 'script_loader_tag', function ( $tag, $handle ) {
	if ( $handle !== 'rewaq-pwa' ) { return $tag; }
	return preg_replace( '/<script(\s[^>]*\ssrc=)/', '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1"$1', $tag, 1 );
}, 10, 2 );

add_action( 'wp_head', function () {
	if ( ! rw_pwa_on() ) { return; }
	echo '<link rel="manifest" href="' . esc_url( rw_pwa_url( 'manifest' ) ) . '">' . "\n";
	echo '<meta name="theme-color" content="#064b61">' . "\n";
	echo '<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
	echo '<meta name="apple-mobile-web-app-title" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	$ic = (string) get_site_icon_url( 180 );
	if ( $ic === '' ) { $ic = get_template_directory_uri() . '/assets/pwa-192.png'; }
	echo '<link rel="apple-touch-icon" href="' . esc_url( $ic ) . '">' . "\n";
}, 3 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! rw_pwa_on() ) { return; }
	wp_enqueue_script( 'rewaq-pwa', get_template_directory_uri() . '/assets/pwa.js', array( 'rewaq-backclose' ), wp_get_theme()->get( 'Version' ), true );
	wp_localize_script( 'rewaq-pwa', 'RWPWA', array(
		'sw'    => rw_pwa_url( 'sw' ),
		'scope' => (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ),
		'delay' => max( 0, (int) get_theme_mod( 'rw_pwa_delay', 4 ) ) * 1000,
		'days'  => max( 1, (int) get_theme_mod( 'rw_pwa_days', 7 ) ),
		'daysIos' => max( 1, (int) get_theme_mod( 'rw_pwa_days_ios', 30 ) ),
	) );
} );

add_action( 'wp_footer', function () {
	if ( ! rw_pwa_on() ) { return; }
	$name  = get_bloginfo( 'name' );
	$title = (string) get_theme_mod( 'rw_pwa_title', 'ثبّت التطبيق على هاتفك' );
	$text  = (string) get_theme_mod( 'rw_pwa_text', 'وصول أسرع إلى مساقاتك ودروسك من شاشتك الرئيسية، وتجربة أنسب بملء الشاشة.' );
	$logo  = (string) get_site_icon_url( 128 );
	if ( $logo === '' && get_theme_mod( 'custom_logo' ) ) { $logo = (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'thumbnail' ); }
	if ( $logo === '' ) { $logo = get_template_directory_uri() . '/assets/pwa-192.png'; }
	?>
<div class="rw-pwa" id="rw-pwa" role="dialog" aria-modal="true" aria-labelledby="rw-pwa-t" hidden>
  <div class="rw-pwa__card">
    <button type="button" class="rw-pwa__x" data-pwa-close aria-label="إغلاق">&times;</button>
    <img class="rw-pwa__logo" src="<?php echo esc_url( $logo ); ?>" alt="" width="64" height="64">
    <h2 id="rw-pwa-t"><?php echo esc_html( $title ); ?></h2>
    <p class="rw-pwa__txt"><?php echo esc_html( $text ); ?></p>
    <div class="rw-pwa__ios" data-pwa-ios hidden>
      <div data-pwa-iph>
        <p>لتثبيت <?php echo esc_html( $name ); ?> على آيفون وآيباد:</p>
        <ol>
          <li>اضغط زر المشاركة <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V3M8 7l4-4 4 4M5 11v9h14v-9"/></svg> في المتصفح</li>
          <li>اختر «إضافة إلى الشاشة الرئيسية»</li>
        </ol>
      </div>
      <div data-pwa-mac hidden>
        <p>لتثبيت <?php echo esc_html( $name ); ?> على ماك (سفاري):</p>
        <ol>
          <li>من قائمة «ملف» اختر «إضافة إلى Dock»</li>
          <li>اضغط «إضافة» ليظهر التطبيق في الـ Dock</li>
        </ol>
      </div>
    </div>
    <div class="rw-pwa__ios" data-pwa-desk hidden>
      <p>لتثبيت <?php echo esc_html( $name ); ?> على حاسوبك:</p>
      <ol>
        <li>اضغط أيقونة التثبيت في شريط العنوان أعلى المتصفح</li>
        <li>أو من القائمة ⋮ اختر «حفظ ومشاركة» ثم «تثبيت الصفحة كتطبيق»</li>
      </ol>
    </div>
    <div class="rw-pwa__ios" data-pwa-and hidden>
      <p>لتثبيت <?php echo esc_html( $name ); ?> على أندرويد:</p>
      <ol>
        <li>افتح قائمة المتصفح ⋮ (أعلى الشاشة)</li>
        <li>اختر «تثبيت التطبيق» أو «إضافة إلى الشاشة الرئيسية»</li>
      </ol>
    </div>
    <div class="rw-pwa__act">
      <button type="button" class="rw-pwa__go" data-pwa-install>تثبيت التطبيق</button>
      <button type="button" class="rw-pwa__later rw-pwa__had" data-pwa-had hidden>ثبّته من قبل</button>
      <button type="button" class="rw-pwa__later" data-pwa-close>ليس الآن</button>
    </div>
  </div>
</div>
	<?php
}, 5 ); /* قبل طباعة سكربتات الفوتر (20) كي تكون النافذة في الصفحة عند تشغيل pwa.js */

add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'rw_pwa', array( 'title' => 'تثبيت التطبيق (نافذة زجاجية)', 'priority' => 41 ) );
	$add = function ( $id, $def, $san, $args ) use ( $wp ) {
		$wp->add_setting( $id, array( 'default' => $def, 'sanitize_callback' => $san ) );
		$wp->add_control( $id, array_merge( array( 'section' => 'rw_pwa' ), $args ) );
	};
	$add( 'rw_pwa_show', true, function ( $v ) { return (bool) $v; }, array( 'type' => 'checkbox', 'label' => 'تفعيل نافذة تثبيت التطبيق على الهاتف' ) );
	$add( 'rw_pwa_title', 'ثبّت التطبيق على هاتفك', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'العنوان' ) );
	$add( 'rw_pwa_text', 'وصول أسرع إلى مساقاتك ودروسك من شاشتك الرئيسية، وتجربة أنسب بملء الشاشة.', 'sanitize_textarea_field', array( 'type' => 'textarea', 'label' => 'النص' ) );
	$add( 'rw_pwa_delay', 4, 'absint', array( 'type' => 'number', 'label' => 'تظهر بعد كم ثانية' ) );
	$add( 'rw_pwa_days', 7, 'absint', array( 'type' => 'number', 'label' => 'عند الضغط على «ليس الآن» تُخفى كم يومًا' ) );
	$add( 'rw_pwa_days_ios', 30, 'absint', array( 'type' => 'number', 'label' => 'وعلى آيفون وسفاري كم يومًا (لا يخبران الموقع أن التطبيق مثبّت)' ) );
} );
