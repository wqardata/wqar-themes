<?php
/* إعدادات هذا القالب وحده. الملفان inc/site-core.php وinc/mu-rescue.php متطابقان في القوالب الثلاثة. */
if ( ! defined( 'ABSPATH' ) ) exit;
return array(
	'td'          => 'rewaq',
	'name'        => 'رواق العلم',
	'repo'        => 'wqardata/wqar-themes', /* المالك/المستودع على GitHub */
	'mail'        => 'contact@wqargroup.com',
	'mail_note'   => 'يُرسل به رابط استعادة كلمة السر للأعضاء. قبل تأكيد وصول رسالة التجربة تبقى الاستعادة بالأسئلة الأمنية كما هي، وبعد التأكيد تصير برابط يصل إلى بريد العضو.',
	'prefix'      => 'rwbk',
	'backups'     => 'rewaq-theme-backups',
	'dirkey'      => '',
	'active'      => 'rw_td_active_file',
	'restored'    => 'rw_td_restored',
	'snapshot'    => 'rw_td_snapshot',
	'backup_path' => 'rw_td_backup_path',
	'rescue_file' => 'rw-theme-rescue.php',
	'legacy'      => array( 'rw-recover' ),
	'login_guard' => false,
	'page_url'    => 'wq_site_page',
	'mail_page'   => 'wq_site_mail_page', /* للبريد صفحة مستقلة: inc/panel-mail.php */
	'card'        => 'rwp-card',
	'btn'         => 'rwp-btn',
);
