<?php
/* صفحة كل الحقائب */
get_header();
get_template_part( 'template-parts/tax-list', null, array( 'tax' => 'rw_bag' ) );
get_footer();
