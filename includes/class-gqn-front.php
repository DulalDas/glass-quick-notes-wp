<?php
/**
 * Public side: content rendering, shortcode, feed discovery and styles.
 *
 * @package GlassQuickNotes
 */

defined( 'ABSPATH' ) || exit;

class GQN_Front {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_shortcode( 'glass_notes', array( __CLASS__, 'shortcode' ) );
		add_filter( 'the_content', array( __CLASS__, 'content' ), 9 );
		add_filter( 'the_content_feed', array( __CLASS__, 'content' ), 9 );
		add_action( 'wp_head', array( __CLASS__, 'feed_link' ) );
	}

	public static function assets() {
		wp_register_style( 'glass-quick-notes', GQN_URL . 'assets/front.css', array(), GQN_VERSION );
		if ( is_post_type_archive( GQN_Core::CPT ) || is_singular( GQN_Core::CPT ) || is_tax( GQN_Core::TAX ) ) {
			wp_enqueue_style( 'glass-quick-notes' );
		}
	}

	public static function feed_link() {
		$u = get_post_type_archive_feed_link( GQN_Core::CPT );
		if ( $u ) {
			echo '<link rel="alternate" type="application/rss+xml" title="' . esc_attr( get_bloginfo( 'name' ) . ' - ' . __( 'Notes', 'glass-quick-notes' ) ) . '" href="' . esc_url( $u ) . "\" />\n";
		}
	}

	/** Notes are plain text: show them safely with links and hashtags. */
	public static function content( $content ) {
		$p = get_post();
		if ( $p && GQN_Core::CPT === $p->post_type && ( in_the_loop() || is_feed() ) ) {
			return '<div class="gqn-text">' . GQN_Core::render( $p->post_content ) . '</div>';
		}
		return $content;
	}

	public static function shortcode( $atts ) {
		$a = shortcode_atts( array( 'limit' => 10, 'tag' => '' ), $atts, 'glass_notes' );
		wp_enqueue_style( 'glass-quick-notes' );
		$args = array( 'post_type' => GQN_Core::CPT, 'post_status' => 'publish', 'posts_per_page' => max( 1, min( 50, (int) $a['limit'] ) ), 'no_found_rows' => true );
		if ( '' !== $a['tag'] ) {
			$args['tax_query'] = array( array( 'taxonomy' => GQN_Core::TAX, 'field' => 'name', 'terms' => mb_strtolower( $a['tag'] ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		$q = new WP_Query( $args );
		ob_start();
		echo '<div class="gqn-box">';
		if ( ! $q->have_posts() ) {
			echo '<p class="gqn-meta">' . esc_html__( 'No notes yet.', 'glass-quick-notes' ) . '</p>';
		}
		foreach ( $q->posts as $p ) {
			echo '<article class="gqn-card"><div class="gqn-text">' . wp_kses_post( GQN_Core::render( $p->post_content ) ) . '</div><a class="gqn-meta" href="' . esc_url( get_permalink( $p ) ) . '"><time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( '', $p ) . ' ' . get_the_time( '', $p ) ) . '</time></a></article>';
		}
		echo '<p class="gqn-meta gqn-credit">Created by <a href="https://www.facebook.com/share/1CJkZsQtna/" target="_blank" rel="noopener noreferrer">Dulal Das</a> &middot; <a href="' . esc_url( (string) get_post_type_archive_feed_link( GQN_Core::CPT ) ) . '">RSS</a></p></div>';
		return ob_get_clean();
	}
}
