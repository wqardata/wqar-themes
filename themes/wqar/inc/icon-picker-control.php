<?php
if (!defined('ABSPATH')) exit;

/* منتقي أيقونات مرئي في المظهر ← تخصيص: شبكة أيقونات يضغط عليها المحرر بدل رفع صورة.
   يُحمَّل هذا الملف داخل customize_register فقط (عندما يكون WP_Customize_Control متاحًا). */
class WQAR_Icon_Picker_Control extends WP_Customize_Control {
	public $type = 'wqar_icon_picker';
	/* عرض خيار «الافتراضي» (أيقونة الحساب الأصلية) في أول الشبكة */
	public $allow_default = false;

	public function render_content() {
		$name = '_customize-wqar-ip-' . $this->id;
		$cur  = (string) $this->value();
		?>
		<?php if ($this->label) : ?><span class="customize-control-title"><?php echo esc_html($this->label); ?></span><?php endif; ?>
		<?php if ($this->description) : ?><span class="description customize-control-description"><?php echo wp_kses_post($this->description); ?></span><?php endif; ?>
		<div class="wqar-ip" role="radiogroup">
			<?php if ($this->allow_default) : ?>
			<label class="wqar-ip__i wqar-ip__def" title="الأيقونة الافتراضية">
				<input type="radio" name="<?php echo esc_attr($name); ?>" value="" <?php $this->link(); checked($cur, ''); ?>>
				<span>افتراضي</span>
			</label>
			<?php endif; ?>
			<?php foreach (wqar_icon_library() as $key => $it) : ?>
			<label class="wqar-ip__i" title="<?php echo esc_attr($it['label']); ?>">
				<input type="radio" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($key); ?>" <?php $this->link(); checked($cur, $key); ?>>
				<span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><?php echo $it['svg']; // phpcs:ignore WordPress.Security.EscapeOutput ?></svg><em class="screen-reader-text"><?php echo esc_html($it['label']); ?></em></span>
			</label>
			<?php endforeach; ?>
		</div>
		<?php
	}
}

add_action('customize_controls_print_styles', function () { ?>
<style>
.wqar-ip { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px; }
.wqar-ip__i { position: relative; margin: 0; cursor: pointer; }
.wqar-ip__i input { position: absolute; opacity: 0; width: 100%; height: 100%; margin: 0; cursor: pointer; }
.wqar-ip__i span { display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border: 1px solid #c3c4c7; border-radius: 6px; background: #fff; color: #1d2327; transition: background .15s, border-color .15s; }
.wqar-ip__i svg { width: 20px; height: 20px; fill: currentColor; pointer-events: none; }
.wqar-ip__i:hover span { border-color: #2271b1; }
.wqar-ip__i input:focus-visible + span { box-shadow: 0 0 0 2px #2271b1; }
.wqar-ip__i input:checked + span { background: #2271b1; border-color: #2271b1; color: #fff; }
.wqar-ip__def span { width: auto; padding: 0 10px; font-size: 12px; }
</style>
<?php });
