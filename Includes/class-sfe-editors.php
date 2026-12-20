<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Editor integration. One shared JS app (assets/sfe-app.js) mounts into any
 * `.sfe-mount` element:
 *   - Gutenberg: document sidebar panel (assets/sfe-gutenberg.js)
 *   - Classic:   meta box
 *   - Elementor: Page Settings > "Schema for Everyone" (RAW_HTML control)
 */
class SFE_Editors {

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'term_hooks' ) ); // taxonomies are registered by now
		add_action( 'show_user_profile', array( __CLASS__, 'render_user_box' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'render_user_box' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_box' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'gutenberg_assets' ) );

		add_action( 'elementor/documents/register_controls', array( __CLASS__, 'elementor_controls' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'elementor_assets' ) );
	}

	private static function supported_post_type( $pt ) {
		return $pt && array_key_exists( $pt, SFE_Settings::post_types() );
	}

	public static function enqueue_app() {
		wp_enqueue_style( 'sfe-app', SFE_URL . 'assets/sfe-app.css', array(), SFE_VERSION );
		wp_enqueue_script( 'sfe-app', SFE_URL . 'assets/sfe-app.js', array(), SFE_VERSION, true );
		wp_localize_script( 'sfe-app', 'SFE_CFG', array(
			'root'  => esc_url_raw( rest_url( 'sfe/v1/' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
		) );
	}

	/* ---------- Classic ---------- */

	public static function add_box() {
		foreach ( array_keys( SFE_Settings::post_types() ) as $pt ) {
			add_meta_box( 'sfe_schema_box', 'Schema for Everyone', array( __CLASS__, 'render_box' ), $pt, 'normal', 'default',
				array( '__back_compat_meta_box' => true ) ); // Gutenberg uses the sidebar panel instead
		}
	}

	public static function render_box( $post ) {
		echo '<div class="sfe-mount" data-post-id="' . (int) $post->ID . '"></div>';
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && self::supported_post_type( $screen->post_type ) ) {
			self::enqueue_app();
		} elseif ( 'term.php' === $hook && array_key_exists( $screen->taxonomy, SFE_Settings::taxonomies() ) ) {
			self::enqueue_app();
		} elseif ( in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) ) {
			self::enqueue_app();
		}
	}

	/* ---------- Term edit screens (category, tag, product category...) ---------- */

	public static function term_hooks() {
		foreach ( array_keys( SFE_Settings::taxonomies() ) as $tax ) {
			add_action( $tax . '_edit_form', array( __CLASS__, 'render_term_box' ), 20, 2 );
		}
	}

	public static function render_term_box( $term, $taxonomy ) {
		echo '<div class="sfe-term-box"><h2>Schema for Everyone</h2><div class="sfe-mount" data-kind="term" data-post-id="' . (int) $term->term_id . '"></div></div>';
	}

	/* ---------- User profile screens (author archive schema, overrides the global author-archive setting) ---------- */

	public static function render_user_box( $user ) {
		if ( ! $user instanceof WP_User || ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}
		echo '<div class="sfe-term-box"><h2>Schema for Everyone: author archive</h2><div class="sfe-mount" data-kind="user" data-post-id="' . (int) $user->ID . '"></div></div>';
	}

	/* ---------- Gutenberg ---------- */

	public static function gutenberg_assets() {
		$screen = get_current_screen();
		if ( ! $screen || ! self::supported_post_type( $screen->post_type ) ) {
			return;
		}
		self::enqueue_app();
		wp_enqueue_script( 'sfe-gutenberg', SFE_URL . 'assets/sfe-gutenberg.js',
			array( 'sfe-app', 'wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-data' ), SFE_VERSION, true );
	}

	/* ---------- Elementor ---------- */

	public static function elementor_assets() {
		self::enqueue_app();
	}

	public static function elementor_controls( $document ) {
		$post = method_exists( $document, 'get_main_post' ) ? $document->get_main_post() : null;
		if ( ! $post || ! self::supported_post_type( $post->post_type ) ) {
			return;
		}
		$document->start_controls_section( 'sfe_section', array(
			'label' => 'Schema for Everyone',
			'tab'   => \Elementor\Controls_Manager::TAB_SETTINGS,
		) );
		$document->add_control( 'sfe_mount', array(
			'type'            => \Elementor\Controls_Manager::RAW_HTML,
			'raw'             => '<div class="sfe-mount sfe-in-elementor" data-post-id="' . (int) $post->ID . '"></div>',
			'content_classes' => 'sfe-elementor-wrap',
		) );
		$document->end_controls_section();
	}
}
