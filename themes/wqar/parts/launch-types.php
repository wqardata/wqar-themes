<?php
$wqar_types = array_values(array_unique(array_filter(array_column($args, 'desc'), 'strlen')));
if (count($wqar_types) > 1 && count($wqar_types) < 9) : /* التصفية بالنوع كما في المتجر، من أنواع الألعاب المضافة نفسها */ ?>
<div class="nh-types" role="group" aria-label="نوع اللعبة" hidden>
	<button type="button" aria-pressed="true" data-type="">الكل</button>
	<?php foreach ($wqar_types as $wqar_t) : ?><button type="button" aria-pressed="false" data-type="<?php echo esc_attr($wqar_t); ?>"><?php echo esc_html($wqar_t); ?></button><?php endforeach; ?>
</div>
<?php endif; ?>
