<?php
/* إعدادات هذا القالب وحده. الملفان inc/site-core.php وinc/mu-rescue.php متطابقان في قوالب المواقع كلها. */
if ( ! defined( 'ABSPATH' ) ) exit;
return array(
	'td'          => 'wqar-kids',
	'name'        => 'عالم الصغار',
	'repo'        => 'wqardata/wqar-themes', /* المالك/المستودع على GitHub */
	'mail'        => 'contact@wqargroup.com',
	'mail_note'   => 'تُرسل به رسائل ووردبريس، ومنها رابط استعادة كلمة السر.',
	'prefix'      => 'wkbk',
	'backups'     => 'wqar-kids-backups',
	'dirkey'      => '',
	'active'      => 'wk_td_active_file',
	'restored'    => 'wk_td_restored',
	'snapshot'    => 'wk_td_snapshot',
	'backup_path' => 'wk_td_backup_path',
	'rescue_file' => 'wk-theme-rescue.php',
	'legacy'      => array( 'wk-recover' ), /* رابط الإنقاذ قبل 3.9 */
	'login_guard' => true,
	'page_url'    => 'wq_site_page',
	'mail_page'   => 'wq_site_mail_page', /* للبريد صفحة مستقلة: inc/lwha-mail.php */
	'card'        => 'wkl-card',
	'btn'         => 'wkl-btn',
);
