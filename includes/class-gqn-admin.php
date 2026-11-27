<?php
/**
 * Quick capture screen, dashboard widget and admin bar link.
 *
 * @package GlassQuickNotes
 */

defined( 'ABSPATH' ) || exit;

class GQN_Admin {

	const PAGE = 'glass-quick-notes';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_gqn_add', array( __CLASS__, 'add' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'widget' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'bar' ), 80 );
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . GQN_Core::CPT, __( 'Quick note', 'glass-quick-notes' ), __( 'Quick note', 'glass-quick-notes' ), 'publish_posts', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function assets( $hook ) {
		if ( false !== strpos( (string) $hook, self::PAGE ) || 'index.php' === $hook ) {
			wp_enqueue_style( 'gqn-admin', GQN_URL . 'assets/admin.css', array(), GQN_VERSION );
		}
	}

	public static function bar( $bar ) {
		if ( ! current_user_can( 'publish_posts' ) ) {
			return;
		}
		$bar->add_node( array( 'id' => 'gqn-new', 'parent' => 'new-content', 'title' => __( 'Quick note', 'glass-quick-notes' ), 'href' => admin_url( 'edit.php?post_type=' . GQN_Core::CPT . '&page=' . self::PAGE ) ) );
	}

	public static function widget() {
		if ( current_user_can( 'publish_posts' ) ) {
			wp_add_dashboard_widget( 'gqn_widget', __( 'Quick Note', 'glass-quick-notes' ), function () {
				self::form( 'dashboard' );
			} );
		}
	}

	private static function form( $from ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="gqn-form">';
		wp_nonce_field( 'gqn_add' );
		echo '<input type="hidden" name="action" value="gqn_add"><input type="hidden" name="from" value="' . esc_attr( $from ) . '">';
		echo '<label class="screen-reader-text" for="gqn-text-' . esc_attr( $from ) . '">' . esc_html__( 'Note', 'glass-quick-notes' ) . '</label>';
		echo '<textarea id="gqn-text-' . esc_attr( $from ) . '" name="text" rows="4" maxlength="' . esc_attr( (string) GQN_Core::MAX ) . '" placeholder="' . esc_attr__( 'What is on your mind? Use #hashtags', 'glass-quick-notes' ) . '" style="width:100%"></textarea>';
		echo '<p><select name="status" style="max-width:200px"><option value="publish">' . esc_html__( 'Public', 'glass-quick-notes' ) . '</option><option value="private">' . esc_html__( 'Private', 'glass-quick-notes' ) . '</option></select> <button class="button button-primary gl-btn" type="submit">' . esc_html__( 'Post note', 'glass-quick-notes' ) . '</button></p></form>';
	}

	public static function page() {
		if ( ! current_user_can( 'publish_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'glass-quick-notes' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$m = isset( $_GET['gqn_msg'] ) ? sanitize_key( wp_unslash( $_GET['gqn_msg'] ) ) : '';
		echo '<div class="wrap"><div class="gl-wrap"><h1>' . esc_html__( 'Quick note', 'glass-quick-notes' ) . '</h1><p class="gl-sub">' . esc_html__( 'Write a short note. It appears on your notes page and RSS feed.', 'glass-quick-notes' ) . '</p>';
		if ( 'ok' === $m ) {
			echo '<div class="gl-note ok">' . esc_html__( 'Note posted.', 'glass-quick-notes' ) . '</div>';
		} elseif ( 'empty' === $m ) {
			echo '<div class="gl-note err">' . esc_html__( 'Write something first.', 'glass-quick-notes' ) . '</div>';
		} elseif ( 'long' === $m ) {
			echo '<div class="gl-note err">' . esc_html__( 'That note is too long (5000 characters max).', 'glass-quick-notes' ) . '</div>';
		}
		echo '<div class="gl-card">';
		self::form( 'page' );
		echo '</div><div class="gl-card"><h2>' . esc_html__( 'Your notes page and feed', 'glass-quick-notes' ) . '</h2><p>' . esc_html__( 'Notes page:', 'glass-quick-notes' ) . ' <a href="' . esc_url( get_post_type_archive_link( GQN_Core::CPT ) ) . '" target="_blank" rel="noopener">' . esc_html( get_post_type_archive_link( GQN_Core::CPT ) ) . '</a><br>' . esc_html__( 'RSS feed:', 'glass-quick-notes' ) . ' <a href="' . esc_url( get_post_type_archive_feed_link( GQN_Core::CPT ) ) . '" target="_blank" rel="noopener">' . esc_html( get_post_type_archive_feed_link( GQN_Core::CPT ) ) . '</a><br>' . esc_html__( 'Shortcode:', 'glass-quick-notes' ) . ' <code>[glass_notes limit="10"]</code></p></div>';
		$q = new WP_Query( array( 'post_type' => GQN_Core::CPT, 'post_status' => array( 'publish', 'private' ), 'posts_per_page' => 8, 'no_found_rows' => true ) );
		echo '<div class="gl-card"><h2>' . esc_html__( 'Latest', 'glass-quick-notes' ) . '</h2>';
		if ( ! $q->have_posts() ) {
			echo '<p class="gl-sub">' . esc_html__( 'No notes yet.', 'glass-quick-notes' ) . '</p>';
		}
		foreach ( $q->posts as $p ) {
			echo '<p style="border-bottom:1px solid rgba(255,255,255,.15);padding-bottom:10px">' . wp_kses_post( GQN_Core::render( $p->post_content ) ) . '<br><span class="gl-pill">' . esc_html( get_the_date( '', $p ) ) . '</span> ' . ( 'private' === $p->post_status ? '<span class="gl-pill">' . esc_html__( 'Private', 'glass-quick-notes' ) . '</span> ' : '' ) . '<a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html__( 'Edit', 'glass-quick-notes' ) . '</a></p>';
		}
		echo '</div><p class="gl-credit">Created by <a href="https://www.facebook.com/share/1CJkZsQtna/" target="_blank" rel="noopener noreferrer">Dulal Das</a></p></div></div>';
	}

	public static function add() {
		if ( ! current_user_can( 'publish_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'glass-quick-notes' ), 403 );
		}
		check_admin_referer( 'gqn_add' );
		$text   = isset( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in GQN_Core::add().
		$status = isset( $_POST['status'] ) && 'private' === $_POST['status'] ? 'private' : 'publish';
		$r      = GQN_Core::add( is_string( $text ) ? $text : '', $status );
		$msg    = 'ok';
		if ( is_wp_error( $r ) ) {
			$msg = 'gqn_long' === $r->get_error_code() ? 'long' : 'empty';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$from = isset( $_POST['from'] ) && 'dashboard' === $_POST['from'] ? admin_url( 'index.php' ) : admin_url( 'edit.php?post_type=' . GQN_Core::CPT . '&page=' . self::PAGE );
		wp_safe_redirect( add_query_arg( 'gqn_msg', $msg, $from ) );
		exit;
	}
}
