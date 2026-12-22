<?php
/* صفحة كل المجموعات */
get_header();
get_template_part( 'template-parts/tax-list', null, array( 'tax' => 'rw_group' ) );
get_footer();
