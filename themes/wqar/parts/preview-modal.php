<?php /* نافذة المعاينة المنبثقة: تدعم الكتاب (PDF/Drive) والغلاف (صورة أو PDF) والروابط الخارجية في القائمة، مع تبويبات وتكبير */
if (!empty($GLOBALS['wqar_pv_printed'])) return; /* تُطبع مرة واحدة في الصفحة */
$GLOBALS['wqar_pv_printed'] = true; ?>
<div class="pv" id="wqar-preview" role="dialog" aria-modal="true" aria-labelledby="wqar-pv-title" hidden>
	<div class="pv__box">
		<header class="pv__bar">
			<div class="pv__head">
				<strong class="pv__title" id="wqar-pv-title"></strong>
				<div class="pv__tabs" role="tablist" aria-label="نوع المعاينة"></div>
			</div>
			<div class="pv__tools">
				<div class="pv__zoom" hidden>
					<button type="button" class="pv__tool pv__zoom-out" aria-label="تصغير"><?php echo wqar_icon('minus'); ?></button>
					<span class="pv__zlab">100%</span>
					<button type="button" class="pv__tool pv__zoom-in" aria-label="تكبير"><?php echo wqar_icon('plus'); ?></button>
				</div>
				<a class="pv__tool pv__dl" href="#" download title="تحميل" aria-label="تحميل"><?php echo wqar_icon('download'); ?></a>
				<a class="pv__tool pv__open" href="#" target="_blank" rel="noopener" title="فتح في صفحة مستقلة" aria-label="فتح في صفحة مستقلة"><?php echo wqar_icon('external'); ?><span class="pv__open-t">فتح في صفحة مستقلة</span></a>
				<button type="button" class="pv__tool pv__close" aria-label="إغلاق">&times;</button>
			</div>
		</header>
		<p class="pv__hint" hidden>بعض المواقع تمنع عرضها داخل نافذة. إن لم تظهر الصفحة فاضغط «فتح في صفحة مستقلة».</p>
		<div class="pv__stage">
			<div class="pv__loading" aria-hidden="true"><span class="pv__spin"></span></div>
			<iframe class="pv__frame" title="معاينة" allow="fullscreen"></iframe>
			<div class="pv__imgwrap" hidden><img class="pv__img" alt=""></div>
		</div>
	</div>
</div>
