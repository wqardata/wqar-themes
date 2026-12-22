<?php
/**
 * تعبئة الاسم والبريد تلقائيًا من حساب جوجل المسجَّل في المتصفح (Google Identity Services).
 * الإعداد: المظهر ← تخصيص ← «تسجيل بحساب جوجل» ← معرّف العميل (Client ID).
 * بدون المعرّف يبقى الإكمال التلقائي العادي للمتصفح (autocomplete) فقط.
 * التعبئة للراحة فقط: لا تُسجَّل الدخول ولا تُنشئ حسابًا، والتحقق الفعلي يتم في الخادم كالمعتاد عند الإرسال.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'rw_gprefill', array( 'title' => 'تعبئة من حساب جوجل', 'priority' => 61, 'description' => 'يملأ الاسم والبريد في نموذج التسجيل من حساب جوجل المسجَّل في متصفح الزائر. أنشئ «معرّف عميل OAuth» (Web) من console.cloud.google.com ← APIs & Services ← Credentials، وأضف نطاق موقعك ضمن Authorized JavaScript origins.' ) );
	$wp->add_setting( 'rw_google_client_id', array( 'default' => '', 'sanitize_callback' => function ( $v ) { $v = trim( (string) $v ); return preg_match( '/^[A-Za-z0-9._\-]+\.apps\.googleusercontent\.com$/', $v ) ? $v : ''; } ) );
	$wp->add_control( 'rw_google_client_id', array( 'section' => 'rw_gprefill', 'type' => 'text', 'label' => 'معرّف العميل (Client ID)', 'input_attrs' => array( 'dir' => 'ltr', 'placeholder' => '123456-abc.apps.googleusercontent.com' ) ) );
} );

/** يطبع زر/نافذة جوجل وسكربت التعبئة داخل نموذج التسجيل */
function rw_gp_render() {
	$cid = (string) get_theme_mod( 'rw_google_client_id', '' );
	if ( $cid === '' ) { return; }
	?>
	<div class="rw-reg__gp" data-rw-gp style="grid-column:1/-1;margin:0 0 14px">
		<div data-rw-gp-btn style="display:flex;justify-content:center"></div>
		<p class="rw-reg__hint" data-rw-gp-msg hidden style="text-align:center;margin:8px 0 0"></p>
	</div>
	<script>
	(function () {
		var f = document.querySelector('[data-rw-reg]'), cid = <?php echo wp_json_encode( $cid ); ?>;
		if (!f) { return; }
		var msg = f.querySelector('[data-rw-gp-msg]');
		function fill(name, v) {
			var el = f.querySelector('[name="' + name + '"]');
			if (el && v) { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); }
		}
		function onCred(r) {
			try {
				var p = JSON.parse(decodeURIComponent(atob(r.credential.split('.')[1].replace(/-/g, '+').replace(/_/g, '/')).split('').map(function (c) { return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2); }).join('')));
				fill('rwm_name', p.name); fill('rwm_email', p.email);
				if (msg) { msg.textContent = 'تمت تعبئة الاسم والبريد من حساب جوجل. راجعهما قبل المتابعة.'; msg.hidden = false; }
			} catch (e) {}
		}
		var s = document.createElement('script');
		s.src = 'https://accounts.google.com/gsi/client'; s.async = true; s.defer = true;
		s.onload = function () {
			if (!window.google || !google.accounts || !google.accounts.id) { return; }
			google.accounts.id.initialize({ client_id: cid, callback: onCred, auto_select: false, cancel_on_tap_outside: true });
			google.accounts.id.renderButton(f.querySelector('[data-rw-gp-btn]'), { type: 'standard', theme: 'outline', size: 'large', text: 'continue_with', shape: 'pill', locale: 'ar', width: 280 });
			google.accounts.id.prompt();
		};
		document.head.appendChild(s);
	})();
	</script>
	<?php
}
