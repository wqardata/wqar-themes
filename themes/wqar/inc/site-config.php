<?php
/* إعدادات هذا القالب وحده. الملفان inc/site-core.php وinc/mu-rescue.php متطابقان في القوالب الثلاثة. */
if ( ! defined( 'ABSPATH' ) ) exit;
return array(
	'td'          => 'wqar',
	'name'        => 'وقار',
	'repo'        => 'wqardata/wqar-themes', /* المالك/المستودع على GitHub */
	'mail'        => 'contact@wqargroup.com',
	'mail_note'   => 'تُرسل به رسائل ووردبريس، ومنها رابط استعادة كلمة السر.',
	'prefix'      => 'wqbk',
	'backups'     => 'wqar-theme-backups',
	'dirkey'      => 'wqar_td_bdir_key',
	'active'      => 'wqar_td_active_file',
	'restored'    => 'wqar_td_restored',
	'snapshot'    => 'wqar_td_snapshot',
	'backup_path' => 'wqar_td_backup_path',
	'rescue_file' => 'wqar-theme-rescue.php',
	'legacy'      => array(),
	'login_guard' => true,
	'page_url'    => 'wq_site_page',
	'mail_page'   => 'wq_site_mail_page', /* للبريد صفحة مستقلة: inc/panel-mail.php */
	'card'        => 'wqp-card',
	'btn'         => 'wqp-btn',
);
