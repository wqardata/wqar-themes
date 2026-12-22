<?php
/* إعدادات هذا القالب وحده. الملفان inc/site-core.php وinc/mu-rescue.php متطابقان في القوالب الثلاثة. */
if ( ! defined( 'ABSPATH' ) ) exit;
return array(
	'td'          => 'sada-radio',
	'name'        => 'إذاعة وقار',
	'repo'        => 'wqardata/wqar-themes', /* المالك/المستودع على GitHub */
	'mail'        => 'contact@wqargroup.com',
	'mail_note'   => 'تُرسل به رسائل ووردبريس، ومنها رابط استعادة كلمة السر.',
	'prefix'      => 'sdbk',
	'backups'     => 'sada-theme-backups',
	'dirkey'      => '',
	'active'      => 'sada_td_active_file',
	'restored'    => 'sada_td_restored',
	'snapshot'    => 'sada_td_snapshot',
	'backup_path' => 'sada_td_backup_path',
	'rescue_file' => 'sada-theme-rescue.php',
	'legacy'      => array(),
	'login_guard' => true,
	'page_url'    => 'wq_site_page',
	'mail_page'   => 'wq_site_mail_page', /* للبريد صفحة مستقلة: inc/mail-page.php */
	'card'        => is_admin() ? 'card' : 'sdp-card', /* في ووردبريس، وفي اللوحة /lwha */
	'btn'         => is_admin() ? 'button' : 'sdp-btn',
);
