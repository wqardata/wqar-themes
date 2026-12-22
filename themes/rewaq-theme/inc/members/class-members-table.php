<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class RWM_Members_Table extends WP_List_Table {
	public function __construct() {
		parent::__construct( array( 'singular' => 'member', 'plural' => 'members', 'ajax' => false ) );
	}

	public function get_columns() {
		return array(
			'full_name'     => 'الاسم',
			'user_email'    => 'البريد',
			'gender'        => 'النوع',
			'phone'         => 'الجوال',
			'courses'       => 'المساقات',
			'lessons'       => 'الدروس المنجزة',
			'status'        => 'الحالة',
			'created_at'    => 'تاريخ التسجيل',
			'last_login_at' => 'آخر دخول',
		);
	}
	protected function get_sortable_columns() {
		return array(
			'full_name'     => array( 'full_name', false ),
			'created_at'    => array( 'created_at', true ),
			'last_login_at' => array( 'last_login_at', true ),
		);
	}

	protected function extra_tablenav( $which ) {
		if ( $which !== 'top' ) { return; }
		$cur = isset( $_GET['course'] ) ? absint( $_GET['course'] ) : 0;
		$st  = isset( $_GET['mstatus'] ) ? sanitize_key( $_GET['mstatus'] ) : '';
		echo '<div class="alignleft actions"><select name="course"><option value="0">كل المساقات</option>';
		foreach ( get_posts( array( 'post_type' => 'rw_course', 'numberposts' => 200, 'post_status' => 'any', 'orderby' => 'title', 'order' => 'ASC' ) ) as $c ) {
			printf( '<option value="%d"%s>%s</option>', $c->ID, selected( $cur, $c->ID, false ), esc_html( get_the_title( $c ) ) );
		}
		echo '</select> <select name="mstatus"><option value="">كل الحالات</option>';
		foreach ( array( 'active' => 'نشط', 'suspended' => 'موقوف' ) as $k => $l ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $st, $k, false ), esc_html( $l ) );
		}
		echo '</select> <input type="submit" class="button" value="تصفية"></div>';
	}

	public function prepare_items() {
		global $wpdb;
		$per  = 20;
		$page = $this->get_pagenum();
		$m = RWM_Repo::t( 'members' );
		$e = RWM_Repo::t( 'enrollments' );
		$p = RWM_Repo::t( 'progress' );

		$where = array( '1=1' );
		$args  = array();

		$s = isset( $_REQUEST['s'] ) ? trim( wp_unslash( $_REQUEST['s'] ) ) : '';
		if ( $s !== '' ) {
			$like    = '%' . $wpdb->esc_like( $s ) . '%';
			$where[] = '(m.full_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s OR m.phone LIKE %s)';
			array_push( $args, $like, $like, $like, $like );
		}
		$st = isset( $_GET['mstatus'] ) ? sanitize_key( $_GET['mstatus'] ) : '';
		if ( in_array( $st, array( 'active', 'suspended' ), true ) ) {
			$where[] = 'm.status = %s';
			$args[]  = $st;
		}
		$cid = isset( $_GET['course'] ) ? absint( $_GET['course'] ) : 0;
		if ( $cid ) {
			$where[] = "EXISTS (SELECT 1 FROM $e ex WHERE ex.user_id = m.user_id AND ex.course_id = %d AND ex.status <> 'cancelled')";
			$args[]  = $cid;
		}
		$w = implode( ' AND ', $where );

		$orders = array( 'full_name' => 'm.full_name', 'created_at' => 'm.created_at', 'last_login_at' => 'm.last_login_at' );
		$ob  = isset( $_GET['orderby'], $orders[ $_GET['orderby'] ] ) ? $orders[ $_GET['orderby'] ] : 'm.created_at';
		$dir = ( isset( $_GET['order'] ) && strtolower( $_GET['order'] ) === 'asc' ) ? 'ASC' : 'DESC';

		$count_sql = "SELECT COUNT(*) FROM $m m INNER JOIN {$wpdb->users} u ON u.ID = m.user_id WHERE $w";
		$total     = (int) $wpdb->get_var( $args ? $wpdb->prepare( $count_sql, $args ) : $count_sql );

		$sql = "SELECT m.*, u.user_email, u.user_login,
			(SELECT COUNT(*) FROM $e e WHERE e.user_id = m.user_id AND e.status <> 'cancelled') AS courses,
			(SELECT COUNT(*) FROM $p p WHERE p.user_id = m.user_id) AS lessons
			FROM $m m INNER JOIN {$wpdb->users} u ON u.ID = m.user_id
			WHERE $w ORDER BY $ob $dir LIMIT %d OFFSET %d";
		$q_args = array_merge( $args, array( $per, ( $page - 1 ) * $per ) );

		$this->items = (array) $wpdb->get_results( $wpdb->prepare( $sql, $q_args ), ARRAY_A );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => $per ) );
	}

	protected function column_default( $item, $col ) {
		switch ( $col ) {
			case 'full_name':
				$name = $item['full_name'] !== '' ? $item['full_name'] : $item['user_login'];
				$link = wp_nonce_url( admin_url( 'admin-post.php?action=rwm_reset_link&uid=' . (int) $item['user_id'] ), 'rwm_reset_link_' . (int) $item['user_id'] );
				return '<strong><a href="' . esc_url( RWM_Admin::member_url( (int) $item['user_id'] ) ) . '">' . esc_html( $name ) . '</a></strong>'
					. $this->row_actions( array( 'view' => '<a href="' . esc_url( RWM_Admin::member_url( (int) $item['user_id'] ) ) . '">عرض البيانات</a>', 'reset' => '<a href="' . esc_url( $link ) . '">إصدار رابط إعادة تعيين كلمة السر</a>' ) );
			case 'user_email': return esc_html( $item['user_email'] );
			case 'gender':
				$g = RWM_Register::genders();
				$k = (string) get_user_meta( (int) $item['user_id'], 'rwm_gender', true );
				return isset( $g[ $k ] ) ? esc_html( $g[ $k ] ) : '—';
			case 'phone':      return esc_html( $item['phone'] );
			case 'courses':    return (int) $item['courses'];
			case 'lessons':    return (int) $item['lessons'];
			case 'status':     return $item['status'] === 'suspended' ? 'موقوف' : 'نشط';
			case 'created_at':
			case 'last_login_at':
				if ( empty( $item[ $col ] ) ) { return '—'; }
				return esc_html( get_date_from_gmt( $item[ $col ], 'Y/m/d H:i' ) );
		}
		return '';
	}
}
