<?php
/**
 * استيراد المساقات من LearnPress إلى أنواع محتوى خاصة بالقالب.
 *
 * مبدأ الأمان: القراءة فقط من LearnPress. لا يكتب هذا الملف في أي مقال أو ميتا أو جدول يخص LearnPress،
 * ولا يضيف أي نوع أو تصنيف إلى أنواع LearnPress (حتى لا تتغير عدّادات تصنيفاتها).
 * كل ما يُنشأ نسخٌ جديدة في الأنواع rw_course / rw_lesson والتصنيفين rw_group / rw_bag،
 * وكل نسخة تحمل الميتا _rw_src_id برقم أصلها، فلا تتكرر عند إعادة الاستيراد، ويمكن حذفها جميعًا بزر واحد.
 * الأنواع الجديدة لها مسارها المستقل /wlearn/ (انظر rw_slugs)، والنسخ تُنشأ مسودات فلا تظهر للزوار حتى تنشرها.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- الروابط: مسار رواق مستقل تمامًا عن LearnPress ----------
 * LearnPress يستخدم /courses/ و/lessons/ و/quizzes/ و/course-category/. مساقات رواق تعيش تحت /wlearn/:
 *   /wlearn/                      أرشيف المساقات
 *   /wlearn/{مساق}/               صفحة المساق
 *   /wlearn/{مساق}/{درس}/         صفحة الدرس (ضمن مساقه فقط)
 *   /wlearn-group/{اسم}/  و  /wlearn-bag/{اسم}/   المجموعات والحقائب
 * يمكن تغيير الأسماء بالفلتر rw_slugs. وإن تطابق اسم مع مسار LearnPress أُضيف له -rw تلقائيًا. */
function rw_slugs() {
	$s  = apply_filters( 'rw_slugs', array( 'course' => 'wlearn', 'group' => 'wlearn-group', 'bag' => 'wlearn-bag', 'tag' => 'wlearn-tag' ) );
	$lp = array();
	foreach ( array( 'lp_course', 'lp_lesson', 'lp_quiz' ) as $t ) {
		$o = get_post_type_object( $t );
		if ( $o && ! empty( $o->rewrite['slug'] ) ) { $lp[] = trim( $o->rewrite['slug'], '/' ); }
	}
	foreach ( array( 'course_category', 'course_tag', 'course_audience' ) as $t ) {
		$o = get_taxonomy( $t );
		if ( $o && ! empty( $o->rewrite['slug'] ) ) { $lp[] = trim( $o->rewrite['slug'], '/' ); }
	}
	foreach ( $s as $k => $v ) {
		$s[ $k ] = sanitize_title( $v );
		if ( in_array( $s[ $k ], $lp, true ) ) { $s[ $k ] .= '-rw'; }
	}
	return $s;
}

add_action( 'init', function () {
	$sl = rw_slugs();
	register_post_type( 'rw_course', array(
		'labels'             => array( 'name' => 'المساقات', 'singular_name' => 'مساق', 'menu_name' => 'المساقات', 'all_items' => 'كل المساقات', 'edit_item' => 'تعديل المساق' ),
		'public'             => true,
		'exclude_from_search'=> true,
		'show_ui'            => true,
		'show_in_menu'       => 'rw-courses',
		'has_archive'        => $sl['course'],
		'show_in_rest'       => true, /* المحرر العصري (الكتل) */
		'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ),
		'rewrite'            => array( 'slug' => $sl['course'], 'with_front' => false ),
		'taxonomies'         => array( 'rw_group', 'rw_bag', 'rw_tag' ),
	) );
	if ( ! has_filter( 'wp_insert_post_data', 'rw_lesson_parent_guard' ) ) { add_filter( 'wp_insert_post_data', 'rw_lesson_parent_guard', 10, 2 ); }
	register_post_type( 'rw_lesson', array(
		'labels'             => array( 'name' => 'الدروس', 'singular_name' => 'درس', 'menu_name' => 'الدروس', 'all_items' => 'كل الدروس', 'edit_item' => 'تعديل الدرس' ),
		'public'             => true,
		'exclude_from_search'=> true,
		'has_archive'        => false,
		'show_ui'            => true,
		'show_in_menu'       => 'rw-courses',
		'show_in_rest'       => true,
		'supports'           => array( 'title', 'editor', 'page-attributes' ),
		'rewrite'            => false, /* الرابط يُبنى يدويًا أدناه: /wlearn/{مساق}/{درس}/ */
		'query_var'          => 'rw_lesson',
	) );
	foreach ( array( 'rw_group' => array( 'المجموعات', $sl['group'] ), 'rw_bag' => array( 'الحقائب التعليمية', $sl['bag'] ) ) as $tax => $d ) {
		$lab = array( 'name' => $d[0], 'singular_name' => $d[0] );
		if ( $tax === 'rw_group' ) {
			$lab = array( 'name' => 'المجموعات', 'singular_name' => 'مجموعة', 'menu_name' => 'المجموعات', 'all_items' => 'كل المجموعات', 'add_new_item' => 'إضافة مجموعة', 'edit_item' => 'تعديل المجموعة', 'new_item_name' => 'اسم المجموعة الجديدة', 'search_items' => 'بحث في المجموعات', 'not_found' => 'لا توجد مجموعات.' );
		}
		if ( $tax === 'rw_bag' ) {
			$lab = array( 'name' => 'الحقائب التعليمية', 'singular_name' => 'حقيبة تعليمية', 'menu_name' => 'الحقائب التعليمية', 'all_items' => 'كل الحقائب', 'add_new_item' => 'إضافة حقيبة تعليمية', 'edit_item' => 'تعديل الحقيبة', 'new_item_name' => 'اسم الحقيبة الجديدة', 'search_items' => 'بحث في الحقائب', 'not_found' => 'لا توجد حقائب.' );
		}
		register_taxonomy( $tax, 'rw_course', array(
			'labels'       => $lab,
			'hierarchical' => true,
			'public'       => true,
			'show_ui'      => true,
			'show_in_menu' => true,
			'rewrite'      => array( 'slug' => $d[1], 'with_front' => false ),
		) );
	}
	/* الوسوم: تصنيف غير هرمي، يُملأ من course_tag في LearnPress ويمكن تعديله من شاشة تحرير المساق */
	register_taxonomy( 'rw_tag', 'rw_course', array(
		'labels'            => array( 'name' => 'الوسوم', 'singular_name' => 'وسم', 'menu_name' => 'الوسوم', 'all_items' => 'كل الوسوم', 'add_new_item' => 'إضافة وسم', 'edit_item' => 'تعديل الوسم', 'search_items' => 'بحث في الوسوم', 'popular_items' => 'الوسوم الشائعة', 'separate_items_with_commas' => 'افصل بين الوسوم بفاصلة', 'add_or_remove_items' => 'إضافة أو إزالة وسوم', 'choose_from_most_used' => 'اختر من الأكثر استخدامًا', 'not_found' => 'لا توجد وسوم' ),
		'hierarchical'      => false,
		'public'            => true,
		'show_ui'           => true,
		'show_in_menu'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => $sl['tag'], 'with_front' => false ),
	) );
}, 20 );

/* المحرر العصري (الكتل) لأنواع رواق، حتى لو كانت إضافة المحرر الكلاسيكي مفعّلة */
add_filter( 'use_block_editor_for_post_type', function ( $use, $type ) {
	return in_array( $type, array( 'rw_course', 'rw_lesson' ), true ) ? true : $use;
}, 1000, 2 );

add_filter( 'query_vars', function ( $v ) { $v[] = 'rw_course_slug'; return $v; } );

add_action( 'init', function () {
	$c = rw_slugs()['course'];
	/* درس: يُستثنى ما يحجزه ووردبريس تحت المساق (feed/embed/page...) كي لا يتعارض */
	add_rewrite_rule(
		'^' . preg_quote( $c, '#' ) . '/([^/]+)/(?!feed$|embed$|trackback$|page$|comment-page-|amp$)([^/]+)/?$',
		'index.php?post_type=rw_lesson&rw_lesson=$matches[2]&name=$matches[2]&rw_course_slug=$matches[1]',
		'top'
	);
}, 21 );

add_filter( 'post_type_link', function ( $link, $post ) {
	if ( $post->post_type !== 'rw_lesson' ) { return $link; }
	$course = $post->post_parent ? get_post( $post->post_parent ) : null;
	if ( ! $course || $course->post_name === '' || $post->post_name === '' || in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) ) {
		return add_query_arg( array( 'post_type' => 'rw_lesson', 'p' => $post->ID ), home_url( '/' ) );
	}
	return home_url( user_trailingslashit( rw_slugs()['course'] . '/' . $course->post_name . '/' . $post->post_name ) );
}, 10, 2 );

/* الدرس لا يُعرض إلا تحت مساقه الصحيح، وغير ذلك 404 */
add_action( 'template_redirect', function () {
	$cs = get_query_var( 'rw_course_slug' );
	if ( $cs && is_singular( 'rw_lesson' ) ) {
		$p = get_post( get_queried_object_id() );
		$c = $p && $p->post_parent ? get_post( $p->post_parent ) : null;
		if ( ! $c || $c->post_name !== $cs ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}
} );

/* تحديث قواعد الروابط مرة واحدة عند أول تشغيل أو عند تغيّر الإعدادات (لا يمس بيانات LearnPress) */
add_action( 'init', function () {
	$sig = md5( wp_json_encode( rw_slugs() ) . '|v1' );
	if ( get_option( 'rw_routes_sig' ) !== $sig ) {
		flush_rewrite_rules( false );
		update_option( 'rw_routes_sig', $sig, false );
	}
}, 99 );

/* ---------- صفحة الإدارة ---------- */
add_action( 'admin_menu', function () {
	/* أداة ترحيل تُستخدم مرة واحدة: صارت آخر عنصر في قائمة «المساقات» بدل قائمة رئيسية مستقلة.
	   الرابط admin.php?page=rw-import لم يتغير. */
	add_submenu_page( 'rw-courses', 'استيراد من LearnPress', 'استيراد LearnPress', 'manage_options', 'rw-import', 'rw_import_page' );
}, 40 );

function rw_import_source_ids() {
	if ( ! post_type_exists( 'lp_course' ) ) {
		return array();
	}
	return get_posts( array(
		'post_type'      => 'lp_course',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	) );
}

function rw_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$ids   = rw_import_source_ids();
	$done  = (int) ( new WP_Query( array( 'post_type' => 'rw_course', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1 ) ) )->found_posts;
	$n_c   = rw_import_count( 'rw_course' );
	$n_l   = rw_import_count( 'rw_lesson' );
	$nonce = wp_create_nonce( 'rw_import' );
	?>
	<div class="wrap" dir="rtl">
	<h1>استيراد المساقات من LearnPress</h1>
	<?php if ( ! $ids ) : ?>
		<div class="notice notice-warning"><p>لم يُعثر على مساقات LearnPress (أو أن LearnPress غير مفعّل).</p></div>
	<?php else : ?>
		<p>عدد مساقات LearnPress: <b><?php echo (int) count( $ids ); ?></b> — المستورد حاليًا: <b><?php echo (int) $done; ?></b></p>
		<p>الاستيراد <b>قراءة فقط</b> من LearnPress: لا يعدّل أي مساق أو درس أو جدول أو إعداد فيه، وإنما ينشئ نسخًا مستقلة (مسودات غير ظاهرة للزوار) يمكن حذفها كلها لاحقًا.</p>
		<table class="form-table"><tbody>
			<tr><th>حالة النسخ</th><td>
				<label><input type="radio" name="rw_st" value="draft" checked> مسودة (الأسلم)</label><br>
				<label><input type="radio" name="rw_st" value="same"> مثل حالة الأصل</label></td></tr>
			<tr><th>المستورد سابقًا</th><td>
				<label><input type="checkbox" id="rw_upd"> تحديث النسخ الموجودة من الأصل (يستبدل تعديلاتك اليدوية عليها)</label></td></tr>
		</tbody></table>
		<p>
			<button class="button" id="rw_dry">معاينة بدون كتابة</button>
			<button class="button button-primary" id="rw_go">بدء الاستيراد</button>
			<button class="button" id="rw_files" title="يضيف الملفات المرفقة للمساقات المستوردة سابقًا دون أن يمس محتواها أو تعديلاتك">استيراد الملفات المرفقة فقط</button>
			<button class="button" id="rw_tags" title="يضيف وسوم LearnPress إلى المساقات المستوردة سابقًا دون أن يمس محتواها أو تعديلاتك أو وسومك اليدوية">استيراد الوسوم فقط</button>
			
		</p>
		<div style="margin:18px 0;padding:14px 16px;background:#fff;border:1px solid #d63638;border-inline-start-width:4px;max-width:760px">
			<h3 style="margin:0 0 6px;color:#b32d2e">حذف المستورد لإعادة الاستيراد</h3>
			<p style="margin:0 0 8px">يحذف نهائيًا <b><?php echo (int) $n_c; ?></b> مساقًا و<b><?php echo (int) $n_l; ?></b> درسًا مستوردًا (كل ما يحمل علامة الاستيراد). <b>لا يمس LearnPress</b> ولا المساقات والدروس التي أنشأتها يدويًا. بعد الحذف اضغط «بدء الاستيراد» لإعادة الاستيراد من جديد.</p>
			<p style="margin:0 0 10px"><label><input type="checkbox" id="rw_del_terms"> حذف المجموعات والحقائب الفارغة أيضًا (تُعاد عند الاستيراد)</label></p>
			<button class="button" id="rw_del" style="color:#b32d2e;border-color:#b32d2e">حذف كل ما استُورد</button>
		</div>
		<pre id="rw_log" style="background:#fff;border:1px solid #ccd0d4;padding:12px;max-height:420px;overflow:auto;direction:rtl;white-space:pre-wrap"></pre>
		<script>
		(function(){
			var ids=<?php echo wp_json_encode( array_map( 'intval', $ids ) ); ?>, nonce=<?php echo wp_json_encode( $nonce ); ?>, ajax=<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
			var log=document.getElementById('rw_log'), busy=false;
			function say(t){log.textContent+=t+"\n";log.scrollTop=log.scrollHeight;}
			function post(d){var f=new FormData();for(var k in d)f.append(k,d[k]);f.append('nonce',nonce);return fetch(ajax,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json();});}
			function run(dry,files,tags){
				if(busy)return;busy=true;log.textContent='';
				var st=document.querySelector('input[name=rw_st]:checked').value,upd=document.getElementById('rw_upd').checked?1:0,i=0;
				say(tags?(dry?'— معاينة الوسوم (لن يُكتب شيء) —':'— استيراد الوسوم —'):files?'— استيراد الملفات المرفقة —':(dry?'— معاينة (لن يُكتب شيء) —':'— بدء الاستيراد —'));
				(function next(){
					if(i>=ids.length){say('انتهى.');busy=false;return;}
					var id=ids[i++];
					post(tags?{action:'rw_import_tags',id:id,dry:dry?1:0}:files?{action:'rw_import_files',id:id,dry:dry?1:0}:{action:'rw_import_course',id:id,dry:dry?1:0,upd:upd,st:st}).then(function(j){
						say('['+i+'/'+ids.length+'] '+((j&&j.data&&j.data.msg)||'رد غير متوقع'));next();
					}).catch(function(){say('['+i+'/'+ids.length+'] فشل الاتصال بالمساق '+id);next();});
				})();
			}
			document.getElementById('rw_dry').onclick=function(){run(true);};
			document.getElementById('rw_go').onclick=function(){if(confirm('بدء استيراد '+ids.length+' مساقًا؟'))run(false);};
			document.getElementById('rw_files').onclick=function(){run(false,true);};
			document.getElementById('rw_tags').onclick=function(){if(confirm('إضافة وسوم LearnPress إلى المساقات المستوردة؟ لن تُحذف أي وسوم موجودة.'))run(false,false,true);};
			document.getElementById('rw_del').onclick=function(){
				if(busy)return;
				var terms=document.getElementById('rw_del_terms').checked?1:0;
				if(!confirm('سيُحذف نهائيًا كل ما استُورد (مساقات ودروس النسخ فقط) ولا يمكن التراجع. لن يُمس LearnPress. متابعة؟'))return;
				busy=true;log.textContent='— بدء الحذف —\n';var total=0;
				(function step(){
					post({action:'rw_import_purge',terms:terms}).then(function(j){
						if(!j||!j.success){say('تعذّر الحذف (رد غير متوقع).');busy=false;return;}
						total+=j.data.n;say('حُذف '+total+' عنصرًا… المتبقي '+j.data.left);
						if(j.data.left>0&&j.data.n>0){step();}
						else{say(j.data.msg||'تم الحذف.');say('لم يُمس LearnPress. يمكنك الآن الضغط على «بدء الاستيراد».');busy=false;setTimeout(function(){location.reload();},2500);}
					}).catch(function(){say('فشل الاتصال أثناء الحذف، أعد المحاولة (يُكمل من حيث توقف).');busy=false;});
				})();
			};
		})();
		</script>
	<?php endif; ?>
	</div>
	<?php
}

/* ---------- المنطق ---------- */
function rw_import_find( $src_id, $type, $course_new_id = 0 ) {
	$meta = array( array( 'key' => '_rw_src_id', 'value' => (int) $src_id ) );
	if ( $course_new_id ) {
		$meta[] = array( 'key' => '_rw_course_id', 'value' => (int) $course_new_id );
	}
	$f = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => $meta, 'no_found_rows' => true ) );
	return $f ? (int) $f[0] : 0;
}

/** يحوّل مصطلحات الأصل إلى مصطلحات في تصنيفاتنا (بالاسم)، وينسخ صورة الغلاف كمرجع فقط */
function rw_import_terms( $src_id, $src_tax, $dst_tax ) {
	if ( ! taxonomy_exists( $src_tax ) ) { return array(); }
	$terms = get_the_terms( $src_id, $src_tax );
	if ( ! $terms || is_wp_error( $terms ) ) { return array(); }
	$out = array();
	foreach ( $terms as $t ) {
		$e = term_exists( $t->name, $dst_tax );
		if ( ! $e ) {
			$e = wp_insert_term( $t->name, $dst_tax, array( 'description' => $t->description ) );
			if ( is_wp_error( $e ) ) { continue; }
			update_term_meta( (int) $e['term_id'], '_rw_imported', 1 ); /* علامة: أنشأه الاستيراد (يحذفه «حذف المستورد» فقط) */
			$img = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
			if ( $img ) { update_term_meta( (int) $e['term_id'], 'thumbnail_id', $img ); }
		}
		$out[] = (int) ( is_array( $e ) ? $e['term_id'] : $e );
	}
	return $out;
}

/* ---------- الملفات المرفقة (إضافة Course Material في LearnPress) ----------
 * تُخزَّن في الجدول {prefix}learnpress_materials: (file_id, item_id, item_type, file_name, file_type, file_url, method, orders).
 * item_id = رقم المساق أو الدرس الأصلي. قراءة فقط. مرفقات المساق تُضاف إلى «ملفات مرفقة» في إعدادات المساق (_rw_opts)،
 * ومرفقات الدرس تُحفظ في ميتا الدرس _rw_files وتُعرض أسفل الدرس. لا تتكرر عند إعادة التشغيل (المقارنة بالرابط). */
function rw_import_mat_url( $m ) {
	$u = trim( (string) $m->rw_path );
	if ( $u === '' ) { return array( '', true ); }
	if ( preg_match( '#^https?://#i', $u ) || $m->rw_method === 'external' ) {
		return array( esc_url_raw( $u ), true );
	}
	$up  = wp_upload_dir();
	$rel = ltrim( preg_replace( '#^.*?wp-content/uploads/#', '', str_replace( '\\', '/', $u ) ), '/' );
	$pre = array( '', 'learnpress/course-materials/', 'learnpress/materials/', 'learnpress/', 'lp-materials/', 'course-materials/' );
	foreach ( $pre as $p ) {
		if ( file_exists( $up['basedir'] . '/' . $p . $rel ) ) { return array( $up['baseurl'] . '/' . $p . $rel, true ); }
	}
	/* بحث بالاسم داخل مجلدات LearnPress ثم مكتبة الوسائط */
	$base = basename( $rel );
	foreach ( array( 'learnpress', 'lp-materials', 'course-materials' ) as $d ) {
		$root = $up['basedir'] . '/' . $d;
		if ( is_dir( $root ) ) {
			$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
			foreach ( $it as $f ) {
				if ( $f->isFile() && $f->getFilename() === $base ) {
					return array( $up['baseurl'] . str_replace( '\\', '/', substr( $f->getPathname(), strlen( $up['basedir'] ) ) ), true );
				}
			}
		}
	}
	global $wpdb;
	$aid = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s LIMIT 1", '%' . $wpdb->esc_like( $base ) ) );
	if ( $aid && wp_get_attachment_url( (int) $aid ) ) { return array( wp_get_attachment_url( (int) $aid ), true ); }
	return array( $up['baseurl'] . '/' . $rel, false ); /* لم يُعثر على الملف فعليًا */
}

/** يكتشف جدول المرفقات في LearnPress (يختلف اسمه وأعمدته بين الإصدارات): learnpress_files / learnpress_materials ... */
function rw_import_mat_table() {
	global $wpdb;
	static $cache = null;
	if ( $cache !== null ) { return $cache; }
	$cache = array( 'table' => '', 'cols' => array(), 'seen' => array() );
	$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%learnpress%' ) );
	foreach ( (array) $tables as $t ) {
		$cols = $wpdb->get_col( "SHOW COLUMNS FROM `{$t}`", 0 );
		$cache['seen'][ $t ] = $cols;
		$path = '';
		foreach ( array( 'file_path', 'file_url', 'file_link', 'url', 'path' ) as $c ) { if ( in_array( $c, $cols, true ) ) { $path = $c; break; } }
		if ( $path && in_array( 'item_id', $cols, true ) ) {
			$cache['table'] = $t;
			$cache['cols']  = array(
				'path'   => $path,
				'name'   => in_array( 'file_name', $cols, true ) ? 'file_name' : '',
				'method' => in_array( 'method', $cols, true ) ? 'method' : '',
				'order'  => in_array( 'orders', $cols, true ) ? 'orders' : ( in_array( 'item_order', $cols, true ) ? 'item_order' : '' ),
				'id'     => in_array( 'file_id', $cols, true ) ? 'file_id' : ( in_array( 'id', $cols, true ) ? 'id' : 'item_id' ),
			);
			break;
		}
	}
	return $cache;
}

/** يقرأ مرفقات مساق ودروسه من LearnPress. يعيد array( 'course' => [..], 'lessons' => [ src_lesson_id => [..] ], 'missing' => n ) */
function rw_import_mat_read( $src_id, $lesson_src_ids ) {
	global $wpdb;
	$out = array( 'course' => array(), 'lessons' => array(), 'missing' => 0, 'table' => '', 'found' => 0, 'seen' => array() );
	$mt  = rw_import_mat_table();
	$out['seen'] = array_keys( $mt['seen'] );
	if ( $mt['table'] === '' ) { return $out; }
	$out['table'] = $mt['table'];
	$c   = $mt['cols'];
	$ids = array_values( array_unique( array_map( 'intval', array_merge( array( (int) $src_id ), (array) $lesson_src_ids ) ) ) );
	$in  = implode( ',', $ids );
	$ord = $c['order'] ? "`{$c['order']}` ASC, " : '';
	$rows = $wpdb->get_results( "SELECT * FROM `{$mt['table']}` WHERE item_id IN ({$in}) ORDER BY {$ord}`{$c['id']}` ASC" );
	foreach ( (array) $rows as $m ) {
		$m->rw_path   = isset( $m->{$c['path']} ) ? (string) $m->{$c['path']} : '';
		$m->rw_method = ( $c['method'] && isset( $m->{$c['method']} ) ) ? (string) $m->{$c['method']} : '';
		list( $url, $found ) = rw_import_mat_url( $m );
		if ( $url === '' ) { continue; }
		$out['found']++;
		if ( ! $found ) { $out['missing']++; }
		$name = ( $c['name'] && isset( $m->{$c['name']} ) ) ? trim( (string) $m->{$c['name']} ) : '';
		if ( $name === '' ) { $name = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ); }
		$row = array( 't' => mb_substr( sanitize_text_field( $name ), 0, 200 ), 'u' => $url, 'm' => ( $m->rw_method === 'external' ) ? 'url' : 'upload' );
		if ( (int) $m->item_id === (int) $src_id ) { $out['course'][] = $row; }
		else { $out['lessons'][ (int) $m->item_id ][] = $row; }
	}
	return $out;
}

/** يضيف الملفات إلى المساق المستورد $cid ودروسه (دون تكرار). يعيد نصًا موجزًا. */
function rw_import_files( $src_id, $cid, $dry ) {
	$lesson_src = array();
	$lessons    = get_posts( array( 'post_type' => 'rw_lesson', 'post_status' => 'any', 'post_parent' => (int) $cid, 'posts_per_page' => -1, 'no_found_rows' => true ) );
	$map        = array(); /* src lesson id => new lesson id */
	foreach ( $lessons as $l ) {
		$sid = (int) get_post_meta( $l->ID, '_rw_src_id', true );
		if ( $sid ) { $map[ $sid ] = (int) $l->ID; $lesson_src[] = $sid; }
	}
	$r = rw_import_mat_read( $src_id, $lesson_src );
	$n_c = 0; $n_l = 0;

	/* مرفقات المساق → _rw_opts['materials'] */
	if ( $r['course'] ) {
		$o = json_decode( (string) get_post_meta( $cid, '_rw_opts', true ), true );
		$o = is_array( $o ) ? $o : array();
		$cur = ( isset( $o['materials'] ) && is_array( $o['materials'] ) ) ? $o['materials'] : array();
		$have = wp_list_pluck( $cur, 'u' );
		foreach ( $r['course'] as $row ) {
			if ( in_array( $row['u'], $have, true ) || count( $cur ) >= 50 ) { continue; }
			$cur[] = $row; $have[] = $row['u']; $n_c++;
		}
		if ( $n_c && ! $dry ) {
			$o['materials'] = $cur;
			update_post_meta( $cid, '_rw_opts', wp_slash( wp_json_encode( $o, JSON_UNESCAPED_UNICODE ) ) );
		}
	}
	/* مرفقات الدروس → _rw_files */
	foreach ( $r['lessons'] as $sid => $rows ) {
		if ( empty( $map[ $sid ] ) ) { continue; }
		$lid  = $map[ $sid ];
		$cur  = json_decode( (string) get_post_meta( $lid, '_rw_files', true ), true );
		$cur  = is_array( $cur ) ? $cur : array();
		$have = wp_list_pluck( $cur, 'u' );
		$add  = 0;
		foreach ( $rows as $row ) {
			if ( in_array( $row['u'], $have, true ) ) { continue; }
			$cur[] = $row; $have[] = $row['u']; $add++;
		}
		if ( $add ) {
			$n_l += $add;
			if ( ! $dry ) { update_post_meta( $lid, '_rw_files', wp_slash( wp_json_encode( $cur, JSON_UNESCAPED_UNICODE ) ) ); }
		}
	}
	$msg = sprintf( 'ملفات: %d للمساق، %d للدروس', $n_c, $n_l );
	if ( $r['table'] === '' ) {
		$msg .= ' — لم أجد جدول مرفقات في LearnPress. الجداول الموجودة: ';
		$seen = array();
		foreach ( rw_import_mat_table()['seen'] as $t => $cols ) { $seen[] = $t . ' [' . implode( ',', $cols ) . ']'; }
		$msg .= $seen ? implode( ' | ', $seen ) : 'لا شيء';
	} elseif ( $r['found'] === 0 ) {
		global $wpdb;
		$tot = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$r['table']}`" );
		$ex  = $wpdb->get_row( "SELECT * FROM `{$r['table']}` LIMIT 1", ARRAY_A );
		$msg .= ' (الجدول ' . $r['table'] . ': ' . $tot . ' صفًا إجمالًا، لا مرفقات لهذا المساق. مثال صف: ' . ( $ex ? wp_json_encode( $ex, JSON_UNESCAPED_UNICODE ) : 'لا شيء' ) . ')';
	}
	if ( $r['missing'] ) { $msg .= sprintf( ' (تنبيه: %d ملف لم يُعثر عليه على القرص، أُضيف رابطه المتوقع)', $r['missing'] ); }
	return $msg;
}

function rw_import_course( $src_id, $dry, $update, $status_mode ) {
	global $wpdb;
	$src = get_post( $src_id );
	if ( ! $src || $src->post_type !== 'lp_course' ) {
		return 'المعرّف ' . $src_id . ' ليس مساقًا.';
	}
	$t_sec  = $wpdb->prefix . 'learnpress_sections';
	$t_item = $wpdb->prefix . 'learnpress_section_items';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_sec ) ) !== $t_sec ) {
		return 'جداول LearnPress غير موجودة.';
	}
	/* قراءة فقط */
	$sections = $wpdb->get_results( $wpdb->prepare( "SELECT section_id, section_name, section_order FROM {$t_sec} WHERE section_course_id = %d ORDER BY section_order ASC, section_id ASC", $src_id ) );
	$plan = array();
	foreach ( (array) $sections as $s ) {
		$items = $wpdb->get_results( $wpdb->prepare( "SELECT item_id, item_type FROM {$t_item} WHERE section_id = %d ORDER BY item_order ASC, section_item_id ASC", $s->section_id ) );
		$plan[] = array( 's' => $s, 'items' => (array) $items );
	}
	$n_les = 0; $n_quiz = 0; $skip = 0;
	foreach ( $plan as $p ) {
		foreach ( $p['items'] as $it ) {
			if ( $it->item_type === 'lp_lesson' ) { $n_les++; }
			elseif ( $it->item_type === 'lp_quiz' ) { $n_quiz++; }
			else { $skip++; }
		}
	}
	$title  = get_the_title( $src_id );
	$exists = rw_import_find( $src_id, 'rw_course' );
	$sum    = sprintf( '«%s»: %d وحدة، %d درس، %d اختبار (عنوان فقط)%s', $title, count( $plan ), $n_les, $n_quiz, $skip ? "، يُتخطى {$skip} عنصر من نوع آخر" : '' );

	if ( $exists && ! $update ) { return $sum . ' — موجود مسبقًا، تُرك كما هو.'; }
	if ( $dry ) { return $sum . ( $exists ? ' — سيُحدَّث.' : ' — سيُنشأ.' ); }

	$status = ( $status_mode === 'same' && in_array( $src->post_status, array( 'publish', 'draft', 'pending', 'private' ), true ) ) ? $src->post_status : 'draft';
	$arr = array(
		'post_type'    => 'rw_course',
		'post_title'   => wp_slash( $src->post_title ),
		'post_content' => wp_slash( $src->post_content ),
		'post_excerpt' => wp_slash( $src->post_excerpt ),
		'post_status'  => $status,
		'post_name'    => $src->post_name,
		'post_date'    => $src->post_date,
		'post_author'  => (int) $src->post_author,
	);
	if ( $exists ) { $arr['ID'] = $exists; }
	$cid = wp_insert_post( $arr, true );
	if ( is_wp_error( $cid ) ) { return $sum . ' — فشل: ' . $cid->get_error_message(); }
	update_post_meta( $cid, '_rw_src_id', (int) $src_id );
	update_post_meta( $cid, '_rw_imported_at', current_time( 'mysql' ) );
	$thumb = (int) get_post_thumbnail_id( $src_id );
	if ( $thumb ) { update_post_meta( $cid, '_thumbnail_id', $thumb ); } /* مرجع إلى نفس الصورة، لا نسخ ولا تعديل */
	$dur = get_post_meta( $src_id, '_lp_duration', true );
	if ( $dur !== '' ) { update_post_meta( $cid, '_rw_duration', $dur ); }
	wp_set_object_terms( $cid, rw_import_terms( $src_id, 'course_category', 'rw_group' ), 'rw_group' );
	wp_set_object_terms( $cid, rw_import_terms( $src_id, 'course_audience', 'rw_bag' ), 'rw_bag' );
	wp_set_object_terms( $cid, rw_import_terms( $src_id, 'course_tag', 'rw_tag' ), 'rw_tag' );

	$order = 0; $made = 0;
	foreach ( $plan as $si => $p ) {
		foreach ( $p['items'] as $it ) {
			if ( ! in_array( $it->item_type, array( 'lp_lesson', 'lp_quiz' ), true ) ) { continue; }
			$ip = get_post( (int) $it->item_id );
			if ( ! $ip || $ip->post_type !== $it->item_type ) { continue; }
			$is_quiz = $it->item_type === 'lp_quiz';
			$lid     = rw_import_find( $ip->ID, 'rw_lesson', $cid );
			$la = array(
				'post_type'    => 'rw_lesson',
				'post_title'   => wp_slash( $ip->post_title ),
				'post_content' => wp_slash( $ip->post_content ),
				'post_status'  => $status === 'draft' ? 'draft' : 'publish',
				'post_name'    => $ip->post_name,
				'post_parent'  => $cid,
				'menu_order'   => ++$order,
				'post_author'  => (int) $ip->post_author,
			);
			if ( $lid ) { $la['ID'] = $lid; }
			$lid = wp_insert_post( $la, true );
			if ( is_wp_error( $lid ) ) { continue; }
			update_post_meta( $lid, '_rw_src_id', (int) $ip->ID );
			update_post_meta( $lid, '_rw_course_id', $cid );
			update_post_meta( $lid, '_rw_kind', $is_quiz ? 'quiz' : 'text' );
			update_post_meta( $lid, '_rw_section', $p['s']->section_name );
			update_post_meta( $lid, '_rw_section_order', $si + 1 );
			update_post_meta( $lid, '_rw_order', $order );
			$ld = get_post_meta( $ip->ID, '_lp_duration', true );
			if ( $ld !== '' ) { update_post_meta( $lid, '_rw_duration', $ld ); }
			$pv = get_post_meta( $ip->ID, '_lp_preview', true );
			if ( $pv !== '' ) { update_post_meta( $lid, '_rw_preview', $pv ); }
			$made++;
		}
	}
	return $sum . ' — ' . ( $exists ? 'حُدِّث' : 'أُنشئ' ) . " ({$made} عنصرًا). " . rw_import_files( $src_id, $cid, false );
}

add_action( 'wp_ajax_rw_import_course', function () {
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( isset( $_POST['nonce'] ) ? $_POST['nonce'] : '', 'rw_import' ) ) {
		wp_send_json_error( array( 'msg' => 'غير مصرّح.' ), 403 );
	}
	@set_time_limit( 120 );
	try {
		$msg = rw_import_course(
			absint( isset( $_POST['id'] ) ? $_POST['id'] : 0 ),
			! empty( $_POST['dry'] ),
			! empty( $_POST['upd'] ),
			( isset( $_POST['st'] ) && $_POST['st'] === 'same' ) ? 'same' : 'draft'
		);
	} catch ( Throwable $e ) {
		$msg = 'خطأ: ' . $e->getMessage();
	}
	wp_send_json_success( array( 'msg' => $msg ) );
} );

/** استيراد الملفات المرفقة فقط للمساقات المستوردة سابقًا (لا يمس عناوين ولا محتوى ولا تعديلات يدوية) */
add_action( 'wp_ajax_rw_import_files', function () {
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( isset( $_POST['nonce'] ) ? $_POST['nonce'] : '', 'rw_import' ) ) {
		wp_send_json_error( array( 'msg' => 'غير مصرّح.' ), 403 );
	}
	@set_time_limit( 120 );
	$src = absint( isset( $_POST['id'] ) ? $_POST['id'] : 0 );
	$dry = ! empty( $_POST['dry'] );
	try {
		$cid = rw_import_find( $src, 'rw_course' );
		$msg = $cid ? '«' . get_the_title( $cid ) . '»: ' . rw_import_files( $src, $cid, $dry ) : 'المساق ' . $src . ' لم يُستورد بعد.';
	} catch ( Throwable $e ) {
		$msg = 'خطأ: ' . $e->getMessage();
	}
	wp_send_json_success( array( 'msg' => $msg ) );
} );

/** استيراد وسوم course_tag فقط لمساق مستورد سابقًا: تُضاف إلى وسومه الحالية ولا تُحذف وسوم أضفتها يدويًا، ولا يُمس أي شيء آخر */
function rw_import_tags_only( $src_id, $cid, $dry ) {
	if ( ! taxonomy_exists( 'course_tag' ) ) { return 'تصنيف الوسوم (course_tag) غير موجود في LearnPress.'; }
	$src_terms = get_the_terms( $src_id, 'course_tag' );
	if ( ! $src_terms || is_wp_error( $src_terms ) ) { return 'لا وسوم في الأصل.'; }
	$names = wp_list_pluck( $src_terms, 'name' );
	if ( $dry ) { return 'سيُضاف ' . count( $names ) . ' وسم: ' . implode( '، ', $names ); }
	$ids = rw_import_terms( $src_id, 'course_tag', 'rw_tag' );
	if ( $ids ) { wp_set_object_terms( $cid, $ids, 'rw_tag', true ); }
	return 'أُضيف ' . count( $ids ) . ' وسم: ' . implode( '، ', $names );
}

add_action( 'wp_ajax_rw_import_tags', function () {
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( isset( $_POST['nonce'] ) ? $_POST['nonce'] : '', 'rw_import' ) ) {
		wp_send_json_error( array( 'msg' => 'غير مصرّح.' ), 403 );
	}
	@set_time_limit( 120 );
	$src = absint( isset( $_POST['id'] ) ? $_POST['id'] : 0 );
	$dry = ! empty( $_POST['dry'] );
	try {
		$cid = rw_import_find( $src, 'rw_course' );
		$msg = $cid ? '«' . get_the_title( $cid ) . '»: ' . rw_import_tags_only( $src, $cid, $dry ) : 'المساق ' . $src . ' لم يُستورد بعد.';
	} catch ( Throwable $e ) {
		$msg = 'خطأ: ' . $e->getMessage();
	}
	wp_send_json_success( array( 'msg' => $msg ) );
} );

/** عدد النسخ المستوردة من نوع معيّن (التي تحمل _rw_src_id) */
function rw_import_count( $type ) {
	return (int) ( new WP_Query( array( 'post_type' => $type, 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_rw_src_id', 'no_found_rows' => false ) ) )->found_posts;
}

/** حذف النسخ المستوردة فقط (rw_lesson ثم rw_course اللذان يحملان _rw_src_id)، على دفعات حتى لا ينتهي وقت التنفيذ */
add_action( 'wp_ajax_rw_import_purge', function () {
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( isset( $_POST['nonce'] ) ? $_POST['nonce'] : '', 'rw_import' ) ) {
		wp_send_json_error( array( 'msg' => 'غير مصرّح.' ), 403 );
	}
	@set_time_limit( 120 );
	$batch = 40; $n = 0; $msg = '';
	foreach ( array( 'rw_lesson', 'rw_course' ) as $type ) {
		if ( $n >= $batch ) { break; }
		$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'posts_per_page' => $batch - $n, 'fields' => 'ids', 'meta_key' => '_rw_src_id', 'no_found_rows' => true ) );
		foreach ( $ids as $id ) {
			if ( wp_delete_post( $id, true ) ) { $n++; }
		}
		if ( $ids ) { break; } /* ننهي الدروس كلها قبل المساقات */
	}
	$left = rw_import_count( 'rw_lesson' ) + rw_import_count( 'rw_course' );
	if ( $left === 0 && ! empty( $_POST['terms'] ) ) {
		$t = 0;
		foreach ( array( 'rw_group', 'rw_bag', 'rw_tag' ) as $tax ) {
			/* فقط ما أنشأه الاستيراد (عليه العلامة _rw_imported): كان يُحذف كل تصنيف فارغ، ومنه ما أنشأه المدير يدويًا.
			   التصنيفات المستوردة قبل إضافة العلامة لا تُحذف تلقائيًا؛ احذفها يدويًا إن أردت. */
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'fields' => 'all', 'meta_key' => '_rw_imported', 'meta_value' => '1' ) );
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				if ( (int) $term->count === 0 && wp_delete_term( $term->term_id, $tax ) ) { $t++; }
			}
		}
		$msg = "حُذف {$t} تصنيفًا فارغًا.";
	}
	wp_send_json_success( array( 'n' => $n, 'left' => $left, 'msg' => $msg ) );
} );

/**
 * الدرس يُربط بمساق يملك المستخدم تحريره فقط. نموذج التحرير في ووردبريس وREST يقبلان parent_id لأي منشور،
 * فكان كاتب يستطيع إلحاق درسه بمساق غيره فيظهر في منهجه ويعطّل شهادته. (الاستيراد من سطر الأوامر أو المهام المجدولة مستثنى.)
 */
function rw_lesson_parent_guard( $data, $postarr ) {
	if ( ! isset( $data['post_type'] ) || $data['post_type'] !== 'rw_lesson' ) { return $data; }
	if ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) { return $data; }
	$id  = ! empty( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
	$old = $id ? (int) wp_get_post_parent_id( $id ) : 0;
	$new = isset( $data['post_parent'] ) ? (int) $data['post_parent'] : 0;
	if ( $new === $old ) { return $data; }
	if ( $new && get_post_type( $new ) === 'rw_course' && current_user_can( 'edit_post', $new ) ) { return $data; }
	$data['post_parent'] = $old;
	return $data;
}
