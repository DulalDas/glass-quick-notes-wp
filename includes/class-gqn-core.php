<?php
/**
 * Post type, hashtags and note creation.
 *
 * @package GlassQuickNotes
 */

defined( 'ABSPATH' ) || exit;

class GQN_Core {

	const CPT = 'glass_note';
	const TAX = 'glass_note_tag';
	const MAX = 5000;

	public static function register() {
		register_post_type( self::CPT, array(
			'labels'          => array(
				'name'          => __( 'Notes', 'glass-quick-notes' ),
				'singular_name' => __( 'Note', 'glass-quick-notes' ),
				'add_new_item'  => __( 'Add note', 'glass-quick-notes' ),
				'edit_item'     => __( 'Edit note', 'glass-quick-notes' ),
				'menu_name'     => __( 'Quick Notes', 'glass-quick-notes' ),
			),
			'public'          => true,
			'show_ui'         => true,
			'menu_icon'       => 'dashicons-edit-page',
			'supports'        => array( 'title', 'editor', 'author' ),
			'has_archive'     => 'notes',
			'rewrite'         => array( 'slug' => 'note', 'feeds' => true ),
			'show_in_rest'    => true,
			'capability_type' => 'post',
		) );
		register_taxonomy( self::TAX, self::CPT, array(
			'labels'       => array( 'name' => __( 'Note tags', 'glass-quick-notes' ), 'singular_name' => __( 'Note tag', 'glass-quick-notes' ) ),
			'public'       => true,
			'hierarchical' => false,
			'show_in_rest' => true,
			'rewrite'      => array( 'slug' => 'notes/tag' ),
		) );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'sync_tags' ), 10, 1 );
	}

	/** Turn #hashtags in the note text into tags. */
	public static function sync_tags( $post_id ) {
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		$text = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
		preg_match_all( '/(?<![\p{L}\p{N}_&])#([\p{L}\p{N}_]{2,40})/u', $text, $m );
		$tags = array_slice( array_unique( array_map( 'mb_strtolower', $m[1] ) ), 0, 10 );
		wp_set_object_terms( $post_id, $tags, self::TAX );
	}

	/** A short title from the first words. */
	public static function make_title( $text ) {
		$plain = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) );
		return mb_strlen( $plain ) > 60 ? rtrim( mb_substr( $plain, 0, 57 ) ) . '...' : $plain;
	}

	/**
	 * Create a note. Returns post ID or WP_Error.
	 *
	 * @param string $text   Note text.
	 * @param string $status publish or private.
	 */
	public static function add( $text, $status = 'publish' ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return new WP_Error( 'gqn_empty', 'Write something first.' );
		}
		if ( mb_strlen( $text ) > self::MAX ) {
			return new WP_Error( 'gqn_long', 'That note is too long.' );
		}
		$text = sanitize_textarea_field( $text );
		return wp_insert_post( array(
			'post_type'    => self::CPT,
			'post_status'  => 'private' === $status ? 'private' : 'publish',
			'post_title'   => self::make_title( $text ),
			'post_content' => $text,
			'post_author'  => get_current_user_id(),
		), true );
	}

	/** Render note text: line breaks and clickable links only, no raw HTML. */
	public static function render( $text ) {
		$t = esc_html( (string) $text );
		$t = make_clickable( $t );
		$t = preg_replace_callback( '/(?<![\p{L}\p{N}_&])#([\p{L}\p{N}_]{2,40})/u', function ( $m ) {
			$term = get_term_by( 'name', mb_strtolower( $m[1] ), self::TAX );
			$link = $term ? get_term_link( $term ) : '';
			return $link && ! is_wp_error( $link ) ? '<a class="gqn-tag" href="' . esc_url( $link ) . '">#' . esc_html( $m[1] ) . '</a>' : '#' . esc_html( $m[1] );
		}, $t );
		return wp_kses( nl2br( $t ), array( 'a' => array( 'href' => true, 'class' => true, 'rel' => true ), 'br' => array() ) );
	}
}
