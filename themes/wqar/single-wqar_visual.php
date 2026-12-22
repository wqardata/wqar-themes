<?php
/* صفحة عرض المرئي/الصوتي بتصميم يشبه يوتيوب: مشغّل كبير + عنوان + شريط معلومات + وصف، ومقاطع مقترحة جانبًا */
get_header();
while (have_posts()) : the_post();
	$wqar_mid    = get_the_ID();
	$wqar_mtype  = get_post_type();
	$wqar_audio  = $wqar_mtype === 'wqar_audio';
	$wqar_view   = wqar_media_render($wqar_mid, true); /* تشغيل تلقائي عند فتح صفحة الفيديو */
	$wqar_mviews = wqar_views($wqar_mid);
	$wqar_mdur   = wqar_media_duration($wqar_mid);
	$wqar_mth    = wqar_media_thumb($wqar_mid);
	$wqar_murl   = wqar_locked($wqar_mid) ? '' : trim((string) get_post_meta($wqar_mid, '_wqar_media_url', true));
	$wqar_mpath  = wp_parse_url($wqar_murl, PHP_URL_PATH);
	$wqar_mext   = is_string($wqar_mpath) ? strtolower(pathinfo($wqar_mpath, PATHINFO_EXTENSION)) : '';
	/* التنزيل متاح لروابط Drive والملفات المباشرة فقط (لا يوتيوب ولا فيميو ولا ساوند كلاود) */
	$wqar_can_dl = $wqar_murl !== '' && (wqar_drive_id($wqar_murl) !== '' || in_array($wqar_mext, ['mp4', 'webm', 'mov', 'm4v', 'mp3', 'm4a', 'ogg', 'wav'], true));
	$wqar_likes  = wqar_likes($wqar_mid);
	$wqar_info   = [];
	if ($wqar_mviews > 0) $wqar_info[] = number_format_i18n($wqar_mviews) . ' مشاهدة';
	$wqar_info[] = get_the_date();
	$wqar_more = new WP_Query([
		'post_type'           => $wqar_mtype,
		'post_status'         => 'publish',
		'post__not_in'        => [$wqar_mid],
		'posts_per_page'      => 10,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	]); ?>
<article class="yt">
	<div class="wrap yt__wrap">
		<div class="yt__main">
			<?php if ($wqar_view !== '' || $wqar_mth !== '') : ?><div class="yt__player<?php echo $wqar_audio ? ' yt__player--audio' : ''; ?>">
				<?php if ($wqar_view !== '') : ?>
					<?php echo $wqar_view; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php elseif ($wqar_mth !== '') : ?>
					<div class="media-embed"><img src="<?php echo esc_url($wqar_mth); ?>" alt="" referrerpolicy="no-referrer"><?php if ($wqar_mdur !== '') : ?><span class="vcard__dur"><?php echo esc_html($wqar_mdur); ?></span><?php endif; ?></div>
				<?php endif; ?>
			</div><?php endif; ?>
			<h1 class="yt__title"><?php the_title(); ?></h1>
			<div class="yt__bar">
				<p class="yt__info"><?php echo esc_html(implode(' • ', $wqar_info)); ?></p>
				<div class="yt__actions">
					<button type="button" class="yt__btn yt__btn--like" id="yt-like" data-id="<?php echo (int) $wqar_mid; ?>" data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-count="<?php echo (int) $wqar_likes; ?>" aria-pressed="false">
						<?php echo wqar_icon('heart'); ?><span class="yt__btn-t">إعجاب</span><span class="yt__count" id="yt-like-n"><?php echo $wqar_likes > 0 ? esc_html(number_format_i18n($wqar_likes)) : ''; ?></span>
					</button>
					<button type="button" class="yt__btn" id="yt-share" data-url="<?php echo esc_url(get_permalink()); ?>" data-title="<?php echo esc_attr(get_the_title()); ?>"><?php echo wqar_icon('share'); ?><span class="yt__btn-t">مشاركة</span></button>
					<?php if ($wqar_can_dl) : ?>
					<a class="yt__btn" href="<?php echo esc_url(wqar_dl_url($wqar_murl)); ?>" download data-track="download" data-item="<?php echo esc_attr(get_the_title()); ?>"><?php echo wqar_icon('download'); ?><span class="yt__btn-t">تنزيل</span></a>
					<?php endif; ?>
				</div>
			</div>
			<?php if (has_excerpt() || trim(get_the_content()) !== '') : ?>
			<div class="yt__desc">
				<?php if (has_excerpt()) : ?><p class="yt__lead"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
				<?php if (trim(get_the_content()) !== '') : ?><div class="prose"><?php the_content(); ?></div><?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php if ($wqar_more->have_posts()) : ?>
		<aside class="yt__side" aria-label="مقاطع مقترحة">
			<div class="yt-panel">
				<div class="yt-panel__head">
					<h2 class="yt-panel__title">مقاطع مقترحة</h2>
					<span class="yt-panel__btns">
						<button type="button" class="yt-panel__btn" id="yt-up" aria-label="للأعلى"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 15l6-6 6 6"/></svg></button>
						<button type="button" class="yt-panel__btn" id="yt-down" aria-label="للأسفل"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></button>
					</span>
				</div>
				<div class="yt-panel__list" id="yt-list">
			<?php while ($wqar_more->have_posts()) : $wqar_more->the_post();
				$wqar_sid = get_the_ID();
				$wqar_sth = wqar_media_thumb($wqar_sid);
				$wqar_sd  = wqar_media_duration($wqar_sid);
				$wqar_sv  = wqar_views($wqar_sid);
				$wqar_sm  = [get_the_date()];
				if ($wqar_sv > 0) array_unshift($wqar_sm, number_format_i18n($wqar_sv) . ' مشاهدة'); ?>
			<a class="yt-item" href="<?php the_permalink(); ?>">
				<span class="yt-item__thumb">
					<?php if ($wqar_sth !== '') : ?><img src="<?php echo esc_url($wqar_sth); ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?>
					<?php if ($wqar_sd !== '') : ?><span class="vcard__dur"><?php echo esc_html($wqar_sd); ?></span><?php endif; ?>
				</span>
				<span class="yt-item__body">
					<span class="yt-item__title"><?php the_title(); ?></span>
					<span class="yt-item__meta"><?php echo esc_html(implode(' • ', $wqar_sm)); ?></span>
				</span>
			</a>
			<?php endwhile; wp_reset_postdata(); ?>
				</div>
			</div>
		</aside>
		<?php endif; ?>
	</div>
</article>
<script>
/* تشغيل الفيديو مباشرة: يحاول بالصوت أولًا، وإن منعه المتصفح يشغّله صامتًا */
(function () {
	var v = document.querySelector('[data-wqar-autoplay]');
	if (!v) return;
	/* فيديو Drive: إن لم يبدأ التحميل أو حدث خطأ، نعرض مشغّل Drive المضمّن بدلًا منه */
	var box = v.parentNode, raw = box && box.getAttribute('data-wqar-fallback'), fb = null;
	if (raw) { try { fb = JSON.parse(raw); } catch (e) {} }
	if (fb) {
		var done = false, t;
		/* بديل نظيف: غلاف الفيديو + زر تشغيل، ولا يُحمَّل مشغّل Drive (بطبقته المعتمة) إلا عند الضغط */
		var swap = function () {
			if (done) return; done = true; clearTimeout(t);
			var dsrc = firstSrc || v.currentSrc || v.getAttribute('src') || '';
			var dmode = dsrc.indexOf('googleapis.com') > -1 ? 'mode=API-key' : 'mode=usercontent (no key reached the page: clear cache?)';
			var dbg = 'direct video failed: err1=' + (firstErr || '-') + ' err2=' + (v.error ? v.error.code + ':' + (v.error.message || '') : 'none') + ' network=' + v.networkState + ' ready=' + v.readyState + ' ' + dmode;
			try { console.warn('[wqar] ' + dbg); } catch (e) {}
			box.innerHTML = '';
			var b = document.createElement('button');
			b.type = 'button'; b.className = 'media-facade'; b.setAttribute('aria-label', 'تشغيل: ' + (fb.title || ''));
			b.style.backgroundImage = 'url("' + fb.thumb + '")';
			b.innerHTML = '<span class="media-facade__btn" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>';
			if (fb.dur) { var dd = document.createElement('span'); dd.className = 'vcard__dur'; dd.textContent = fb.dur; b.appendChild(dd); }
			b.addEventListener('click', function () {
				var f = document.createElement('iframe');
				f.src = fb.embed; f.allow = 'autoplay; fullscreen'; f.allowFullscreen = true; f.title = fb.title || '';
				box.innerHTML = ''; box.appendChild(f);
			});
			box.appendChild(b);
		};
		/* المصدر الأول (مفتاح API) ثم الرابط المباشر البديل، وإن فشلا يظهر مشغّل Drive */
		var altTried = false, firstSrc = '', firstErr = '';
		var fail = function () {
			if (done) return;
			if (fb.alt && !altTried) {
				altTried = true; clearTimeout(t); firstSrc = v.currentSrc || v.getAttribute('src') || '';
				firstErr = v.error ? v.error.code + ':' + (v.error.message || '') : 'none';
				v.removeAttribute('crossorigin');
				v.src = fb.alt; v.load();
				var q = v.play(); if (q && q.catch) q.catch(function () {});
				t = setTimeout(function () { if (v.readyState < 1) fail(); }, 9000);
				return;
			}
			swap();
		};
		v.addEventListener('error', fail);
		v.addEventListener('loadedmetadata', function () { done = true; clearTimeout(t); });
		t = setTimeout(function () { if (v.readyState < 1) fail(); }, 9000);
		if (v.error) { fail(); return; }
	}
	var p = v.play();
	if (p && p.catch) p.catch(function () { if (!v.parentNode || !v.isConnected) return; if (v.tagName === 'AUDIO') return; v.muted = true; var q = v.play(); if (q && q.catch) q.catch(function () {}); });
})();
<?php if ($wqar_mdur === '') : ?>
/* لا مدة محفوظة بعد: يقرؤها المتصفح من الملف نفسه عند توفر بياناته ويحفظها فتظهر في الصفحة والبطاقات */
(function () {
	var m = document.querySelector('[data-wqar-autoplay]');
	if (!m) return;
	var sent = false;
	function send() {
		if (sent || !isFinite(m.duration) || m.duration < 1) return;
		sent = true;
		var fd = new FormData(); fd.append('action', 'wqar_save_dur'); fd.append('id', '<?php echo (int) $wqar_mid; ?>'); fd.append('secs', Math.round(m.duration));
		fetch(<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () {});
	}
	m.addEventListener('loadedmetadata', send);
	m.addEventListener('durationchange', send);
	if (m.readyState >= 1) send();
})();
<?php endif; ?>
(function () {
	var list = document.getElementById('yt-list');
	['yt-up', 'yt-down'].forEach(function (id, n) {
		var btn = document.getElementById(id);
		if (!btn || !list) return;
		btn.addEventListener('click', function () { list.scrollBy({ top: (n ? 1 : -1) * list.clientHeight * 0.8, behavior: 'smooth' }); });
	});
	var lk = document.getElementById('yt-like');
	if (lk) {
		var key = 'wqar_liked_' + lk.getAttribute('data-id'), n = parseInt(lk.getAttribute('data-count'), 10) || 0;
		var cnt = document.getElementById('yt-like-n');
		var liked = false;
		try { liked = localStorage.getItem(key) === '1'; } catch (e) {}
		var paint = function () { lk.classList.toggle('is-on', liked); lk.setAttribute('aria-pressed', liked ? 'true' : 'false'); cnt.textContent = n > 0 ? n.toLocaleString('ar-EG') : ''; };
		paint();
		lk.addEventListener('click', function () {
			liked = !liked; n = Math.max(0, n + (liked ? 1 : -1)); paint();
			try { liked ? localStorage.setItem(key, '1') : localStorage.removeItem(key); } catch (e) {}
			var fd = new FormData(); fd.append('action', 'wqar_like'); fd.append('id', lk.getAttribute('data-id')); fd.append('like', liked ? '1' : '0');
			fetch(lk.getAttribute('data-ajax'), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { if (j && j.success && j.data) { n = j.data.count; paint(); } }).catch(function () {});
		});
	}
	var b = document.getElementById('yt-share');
	if (!b) return;
	b.addEventListener('click', function () {
		var u = b.getAttribute('data-url'), t = b.getAttribute('data-title');
		if (navigator.share) { navigator.share({ title: t, url: u }).catch(function () {}); return; }
		var t = b.querySelector('.yt__btn-t'); var done = function () { var o = t.textContent; t.textContent = 'تم نسخ الرابط'; setTimeout(function () { t.textContent = o; }, 1800); };
		if (navigator.clipboard) { navigator.clipboard.writeText(u).then(done); }
		else { var i = document.createElement('input'); i.value = u; document.body.appendChild(i); i.select(); document.execCommand('copy'); document.body.removeChild(i); done(); }
	});
})();
</script>
<?php
endwhile;
get_footer();
