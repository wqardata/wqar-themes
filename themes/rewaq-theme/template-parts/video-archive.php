<?php
/* شبكة المقاطع: عنوان، أزرار تصنيف، شبكة بطاقات، ترقيم الصفحات */
$rw_audio = is_post_type_archive( 'rw_audio' );
$rw_terms = $rw_audio ? array() : get_terms( array( 'taxonomy' => 'rw_video_cat', 'hide_empty' => true ) );
$rw_cur   = is_tax( 'rw_video_cat' ) ? get_queried_object_id() : 0;
?>
<?php
$rw_vn = (int) $GLOBALS['wp_query']->found_posts;
$rw_title = is_tax( 'rw_video_cat' ) ? single_term_title( '', false ) : ( $rw_audio ? 'صوتيات' : (string) rw_lh( 'lh_videos_title' ) );
$rw_sub   = ( ! is_tax( 'rw_video_cat' ) && ! $rw_audio ) ? (string) rw_lh( 'lh_videos_sub' ) : '';
get_template_part( 'template-parts/page-hero', null, array( 'title' => $rw_title, 'icon' => ( $rw_audio ? '' : rw_video_title_icon() ), 'sub' => $rw_sub, 'count' => rw_lh_count_html( $rw_vn, $rw_audio ? array( 'ملف صوتي', 'ملفان صوتيان', 'ملفات صوتية', 'ملفًا صوتيًا' ) : array( 'مقطع', 'مقطعان', 'مقاطع', 'مقطعًا' ) ) ) );
?>
<div class="rw-page"><div class="rw-wrap">
	<?php
	$rw_cur_slug = '';
	if ( $rw_cur ) { $t0 = get_term( $rw_cur, 'rw_video_cat' ); $rw_cur_slug = ( $t0 && ! is_wp_error( $t0 ) ) ? $t0->slug : ''; }
	$rw_q = isset( $_GET['vq'] ) ? sanitize_text_field( wp_unslash( $_GET['vq'] ) ) : '';
	?>
	<form class="rw-search rw-vfilter" role="search" method="get" action="<?php echo esc_url( get_post_type_archive_link( $rw_audio ? 'rw_audio' : 'rw_video' ) ); ?>">
		<?php if ( ! is_wp_error( $rw_terms ) && ! empty( $rw_terms ) ) : ?>
		<label class="rw-search__field">
			<span class="screen-reader-text">التصنيف</span>
			<?php
			wp_dropdown_categories( array(
				'taxonomy'         => 'rw_video_cat',
				'name'             => 'rw_video_cat',
				'value_field'      => 'slug',
				'selected'         => $rw_cur_slug,
				'show_option_all'  => 'كل التصنيفات',
				'hierarchical'     => true,
				'hide_empty'       => true,
				'orderby'          => 'name',
				'echo'             => true,
			) );
			?>
		</label>
		<?php endif; ?>
		<label class="rw-search__field rw-search__field--q">
			<span class="screen-reader-text">بحث</span>
			<input type="search" name="vq" autocomplete="off" value="<?php echo esc_attr( $rw_q ); ?>" placeholder="ابحث في الدقائق…">
		</label>
	</form>
	<?php
	/* روابط كل تصنيف: تُستخدم للتنقل الداخلي دون إعادة تحميل الصفحة */
	$rw_urls = array( '' => get_post_type_archive_link( $rw_audio ? 'rw_audio' : 'rw_video' ) );
	if ( ! is_wp_error( $rw_terms ) ) {
		foreach ( (array) $rw_terms as $t ) { $l = get_term_link( $t ); if ( ! is_wp_error( $l ) ) { $rw_urls[ $t->slug ] = $l; } }
	}
	?>
	<div class="rw-vresults">
	<?php if ( have_posts() ) : ?>
		<div class="rw-vgrid">
			<?php while ( have_posts() ) : the_post(); get_template_part( 'template-parts/video-card' ); endwhile; ?>
		</div>
	<?php else : ?>
		<p class="rw-empty"><?php echo $rw_audio ? 'لا توجد ملفات صوتية بعد.' : 'لا توجد فيديوهات بعد.'; ?></p>
	<?php endif; ?>
	</div>
	<script>(function(){
		var f=document.querySelector('.rw-vfilter');if(!f)return;
		var sel=f.querySelector('select'),q=f.querySelector('input[type=search]'),box=document.querySelector('.rw-vresults');
		var urls=<?php echo wp_json_encode( $rw_urls ); ?>;
		if(!box)return;
		f.addEventListener('submit',function(e){e.preventDefault();});
		var none,cards,txt;
		/* توحيد الحروف: يتجاهل التشكيل والهمزات وتاء مربوطة/هاء وياء/ألف مقصورة */
		function norm(t){return String(t||'').toLowerCase().replace(/[ً-ْـ]/g,'').replace(/[إأآٱ]/g,'ا').replace(/ى/g,'ي').replace(/ة/g,'ه').replace(/\s+/g,' ').trim();}
		function run(){
			if(!none)return;
			var v=q?norm(q.value):'',n=0;
			cards.forEach(function(c,i){var show=!v||txt[i].indexOf(v)>-1;c.hidden=!show;if(show)n++;});
			none.hidden=n>0||!cards.length;
		}
		function setup(){
			var grid=box.querySelector('.rw-vgrid');
			cards=grid?[].slice.call(grid.querySelectorAll('.rw-vcard')):[];
			txt=cards.map(function(c){var h=c.querySelector('.rw-vcard__title');return norm(h?h.textContent:c.textContent);});
			none=document.createElement('p');none.className='rw-empty';none.textContent='لا نتائج مطابقة.';none.hidden=true;box.appendChild(none);
			run();
		}
		var seq=0;
		/* تحميل التصنيف داخليًا: نجلب الصفحة ونستبدل العنوان والنتائج فقط */
		function load(url,push){
			var my=++seq;box.classList.add('is-loading');box.setAttribute('aria-busy','true');
			fetch(url,{credentials:'same-origin'}).then(function(r){if(!r.ok)throw 0;return r.text();}).then(function(t){
				if(my!==seq)return;
				var d=new DOMParser().parseFromString(t,'text/html'),nb=d.querySelector('.rw-vresults');
				if(!nb)throw 0;
				box.innerHTML=nb.innerHTML;
				var hh=document.querySelector('.rw-lhero'),nhh=d.querySelector('.rw-lhero');
				if(hh&&nhh)hh.innerHTML=nhh.innerHTML;
				if(d.title)document.title=d.title;
				var ns=d.querySelector('.rw-vfilter select');if(sel&&ns)sel.value=ns.value;
				if(push)history.pushState({rwv:1},'',url);
				box.classList.remove('is-loading');box.removeAttribute('aria-busy');
				setup();
			}).catch(function(){if(my===seq)location.href=url;});
		}
		if(sel&&window.history&&history.pushState&&window.fetch){
			history.replaceState({rwv:1},'',location.href);
			sel.addEventListener('change',function(){var u=urls[sel.value];if(u)load(u,true);else sel.form.submit();});
			window.addEventListener('popstate',function(){load(location.href,false);});
		}else if(sel){sel.addEventListener('change',function(){sel.form.submit();});}
		if(q)q.addEventListener('input',run);
		setup();
	})();</script>
</div></div>
