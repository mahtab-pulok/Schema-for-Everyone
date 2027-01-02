<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page: Settings > Schema for Everyone
 * Tabs: Settings (left sub-navigation), Global Schema, Available Schema Types, Custom Schema Templates, Variables List, Import/Export, Info.
 */
class SFE_Settings {

	const OPTION = 'sfe_settings';
	const SLUG   = 'schema-for-everyone';

	public static function defaults() {
		return array(
			'org_name'             => get_bloginfo( 'name' ),
			'org_type'             => 'Organization',
			'org_url'              => home_url( '/' ),
			'org_logo'             => '',
			'org_sameas'           => '',
			'org_email'            => '',
			'org_phone'            => '',
			'entity_kind'          => 'Organization',
			'local_type'           => '',
			'local_name'           => '',
			'local_description'    => '',
			'local_image'          => '',
			'local_url'            => '',
			'local_multi'          => 0,
			'local_phone'          => '',
			'local_email'          => '',
			'local_price'          => '',
			'local_vat'            => '',
			'local_tax'            => '',
			'local_currencies'     => '',
			'local_payment'        => '',
			'local_street'         => '',
			'local_city'           => '',
			'local_region'         => '',
			'local_postal'         => '',
			'local_country'        => '',
			'local_lat'            => '',
			'local_lng'            => '',
			'local_map'            => '',
			'local_area'           => '',
			'local_hours'          => array(),
			'hours_format'         => '24',
			'local_sameas'         => '',
			'podcast_name'         => '%sitename%',
			'podcast_description'  => '%sitedesc%',
			'podcast_owner_name'   => '',
			'podcast_owner_email'  => '',
			'podcast_category'     => '',
			'podcast_image'        => '',
			'podcast_tracking'     => '',
			'podcast_explicit'     => 0,
			'podcast_copyright'    => '',
			'site_name'            => get_bloginfo( 'name' ),
			'site_alt_name'        => '',
			'search_action'        => 1,
			'conflict_handle'      => 1,
			'breadcrumb_enabled'   => 1,
			'sitenav_enabled'      => 1,
			'sitenav_menu'         => '',
			'toc_enabled'          => 0,
			'bc_show_home'         => 1,
			'bc_home_label'        => 'Home',
			'bc_home_url'          => '',
			'bc_archive_format'    => 'Archives for %s',
			'bc_search_format'     => 'Results for %s',
			'bc_hide_title'        => 0,
			'bc_show_cats'         => 1,
			'bc_show_blog'         => 1,
			'default_types'        => array(
				'post'    => 'article',
				'page'    => 'none',
				'product' => 'product',
				'download' => 'eddproduct',
				'topic' => 'qapage',
			),
			'default_article_type' => 'Article',
			'about_page'           => 0,
			'contact_page'         => 0,
			'default_term_types'   => array(
				'category'    => 'collection',
				'product_cat' => 'collection',
				'download_category' => 'collection',
			),
		);
	}

	/** The schema types that can be the default of a post type (the ones with a per-post editor). */
	const POST_DEFAULT_TYPES = array( 'article', 'product', 'faq', 'howto', 'review', 'software', 'video', 'event', 'recipe', 'service', 'music', 'book', 'movie', 'carousel', 'productgroup', 'eddproduct', 'qapage', 'podcast', 'jobposting', 'course', 'localbusiness', 'itemlist', 'breadcrumb', 'sitenav', 'factcheck', 'dataset', 'person', 'personorg' );

	/** The only schema type that can be the default of an archive (category, tag...). */
	const TERM_DEFAULT_TYPES = array( 'collection', 'localbusiness', 'itemlist', 'carousel', 'breadcrumb', 'sitenav', 'personorg' );

	/** The default schema of a post type that has no saved choice yet: Products get the Product schema, EDD Downloads the EDD Product schema, bbPress topics the QAPage schema. */
	public static function default_for( $post_type ) {
		return 'topic' === $post_type ? 'qapage' : ( 'download' === $post_type ? 'eddproduct' : ( 'product' === $post_type ? 'product' : 'none' ) );
	}

	/** The default schema of a taxonomy that has no saved choice yet: product and download categories get CollectionPage. */
	public static function default_term_for( $taxonomy ) {
		return in_array( $taxonomy, array( 'product_cat', 'download_category' ), true ) ? 'collection' : 'none';
	}

	/** Options of the "Default schema" pickers: none + the allowed types, named like in the schema editor. */
	private static function type_options( array $allowed, $kind ) {
		$reg = SFE_Templates::registry( $kind );
		$out = array( 'none' => 'None' );
		foreach ( $allowed as $t ) {
			if ( isset( $reg[ $t ] ) ) {
				$out[ $t ] = $reg[ $t ]['label'];
			}
		}
		return $out;
	}

	public static function get( $key = null, $fallback = '' ) {
		$opts = wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
		if ( null === $key ) {
			return $opts;
		}
		return isset( $opts[ $key ] ) ? $opts[ $key ] : $fallback;
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_notices', array( __CLASS__, 'conflict_notice' ) );
		add_action( 'wp_ajax_sfe_dismiss_conflict', array( __CLASS__, 'dismiss_conflict' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_options_page( 'Schema for Everyone', 'Schema for Everyone', 'manage_options', self::SLUG, array( __CLASS__, 'render' ) );
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'sfe-admin', SFE_URL . 'assets/sfe-admin.css', array(), SFE_VERSION );
		wp_enqueue_script( 'sfe-admin', SFE_URL . 'assets/sfe-admin.js', array(), SFE_VERSION, true );
		wp_localize_script( 'sfe-admin', 'SFE_ADMIN', array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'sfe_dismiss_conflict' ),
		) );
		// the same schema editor UI used on posts is mounted here for author / date / search / post type archives
		SFE_Editors::enqueue_app();
	}

	public static function register() {
		register_setting( 'sfe_group', self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	/** The categories of the Podcast tab. */
	public static function podcast_categories() {
		return array( 'Arts', 'Business', 'Comedy', 'Education', 'Games & Hobbies', 'Government & Organizations', 'Health', 'Kids & Family', 'Music', 'News & Politics', 'Religion & Spirituality', 'Science & Medicine', 'Society & Culture', 'Sports & Recreation', 'TV & Film', 'Technology' );
	}

	public static function sanitize( $in ) {
		$out                  = array();
		$out['org_name']      = sanitize_text_field( $in['org_name'] ?? '' );
		$out['org_type']      = in_array( $in['org_type'] ?? '', array( 'Organization', 'Corporation', 'NGO', 'EducationalOrganization' ), true ) ? $in['org_type'] : 'Organization';
		$out['org_url']       = esc_url_raw( $in['org_url'] ?? '' );
		$out['org_logo']      = esc_url_raw( $in['org_logo'] ?? '' );
		$out['org_email']     = sanitize_email( $in['org_email'] ?? '' );
		$out['org_phone']     = sanitize_text_field( $in['org_phone'] ?? '' );
		$out['entity_kind']       = 'Person' === ( $in['entity_kind'] ?? '' ) ? 'Person' : 'Organization';
		$out['local_type']    = in_array( $in['local_type'] ?? '', SFE_Templates::business_types(), true ) ? $in['local_type'] : '';
		foreach ( array( 'local_name', 'local_description', 'local_phone', 'local_price', 'local_vat', 'local_tax', 'local_currencies', 'local_payment', 'local_street', 'local_city', 'local_region', 'local_postal' ) as $k ) {
			$out[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
		}
		$out['local_email']   = sanitize_email( $in['local_email'] ?? '' );
		$out['local_image']   = esc_url_raw( $in['local_image'] ?? '' );
		$out['local_url']     = esc_url_raw( $in['local_url'] ?? '' );
		$out['local_multi']   = empty( $in['local_multi'] ) ? 0 : 1;
		$out['local_map']     = esc_url_raw( $in['local_map'] ?? '' );
		$out['local_country'] = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) ( $in['local_country'] ?? '' ) ), 0, 2 ) );
		foreach ( array( 'local_lat' => 90, 'local_lng' => 180 ) as $k => $max ) {
			$val       = trim( (string) ( $in[ $k ] ?? '' ) );
			$out[ $k ] = ( is_numeric( $val ) && abs( (float) $val ) <= $max ) ? $val : '';
		}
		$area                 = array_filter( array_map( 'sanitize_text_field', array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) ( $in['local_area'] ?? '' ) ) ) ), 'strlen' );
		$out['local_area']    = implode( "\n", $area );
		$out['hours_format']  = '12' === ( $in['hours_format'] ?? '' ) ? '12' : '24';
		$out['local_hours']   = array();
		$days                 = array_keys( SFE_Templates::day_options() );
		foreach ( is_array( $in['local_hours'] ?? null ) ? array_values( $in['local_hours'] ) : array() as $row ) {
			if ( ! is_array( $row ) || count( $out['local_hours'] ) >= 14 ) {
				continue;
			}
			$opens  = SFE_Templates::hhmm( is_scalar( $row['opens'] ?? '' ) ? (string) $row['opens'] : '' );
			$closes = SFE_Templates::hhmm( is_scalar( $row['closes'] ?? '' ) ? (string) $row['closes'] : '' );
			$day    = is_scalar( $row['days'] ?? '' ) ? (string) $row['days'] : '';
			$all    = is_scalar( $row['all_day'] ?? '' ) && 'yes' === (string) ( $row['all_day'] ?? '' );
			if ( $all ) {
				$opens  = '00:00'; // open 24 hours
				$closes = '23:59';
			}
			if ( '' === $opens || '' === $closes || false !== strpos( $opens . $closes, '%' ) ) {
				continue; // a row needs a valid opening and closing time
			}
			$saved                = array( 'days' => in_array( $day, $days, true ) ? $day : '', 'opens' => $opens, 'closes' => $closes );
			if ( $all ) {
				$saved['all_day'] = 'yes';
			}
			$out['local_hours'][] = $saved;
		}
		$lines2               = array_filter( array_map( 'esc_url_raw', array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) ( $in['local_sameas'] ?? '' ) ) ) ) );
		$out['local_sameas']  = implode( "\n", $lines2 );
		$lines                = preg_split( '/\r\n|\r|\n/', (string) ( $in['org_sameas'] ?? '' ) );
		$lines                = array_filter( array_map( 'esc_url_raw', array_map( 'trim', $lines ) ) );
		$out['org_sameas']    = implode( "\n", $lines );
		$out['podcast_name']        = SFE_Templates::clean_text( $in['podcast_name'] ?? '' );
		$out['podcast_description'] = SFE_Templates::clean_text( $in['podcast_description'] ?? '', true );
		$out['podcast_owner_name']  = sanitize_text_field( $in['podcast_owner_name'] ?? '' );
		$out['podcast_owner_email'] = sanitize_email( $in['podcast_owner_email'] ?? '' );
		$out['podcast_category']    = in_array( $in['podcast_category'] ?? '', self::podcast_categories(), true ) ? $in['podcast_category'] : '';
		$out['podcast_image']       = esc_url_raw( $in['podcast_image'] ?? '' );
		$out['podcast_tracking']    = esc_url_raw( trim( (string) ( $in['podcast_tracking'] ?? '' ) ) );
		$out['podcast_explicit']    = empty( $in['podcast_explicit'] ) ? 0 : 1;
		$out['podcast_copyright']   = sanitize_text_field( $in['podcast_copyright'] ?? '' );
		$out['site_name']     = sanitize_text_field( $in['site_name'] ?? '' );
		$out['site_alt_name'] = sanitize_text_field( $in['site_alt_name'] ?? '' );
		$out['search_action'] = empty( $in['search_action'] ) ? 0 : 1;
		$out['conflict_handle'] = empty( $in['conflict_handle'] ) ? 0 : 1;

		$out['breadcrumb_enabled'] = empty( $in['breadcrumb_enabled'] ) ? 0 : 1;
		$out['bc_show_home']       = empty( $in['bc_show_home'] ) ? 0 : 1;
		$out['bc_home_label']      = sanitize_text_field( $in['bc_home_label'] ?? '' );
		$out['bc_home_url']        = esc_url_raw( trim( (string) ( $in['bc_home_url'] ?? '' ) ) );
		$out['bc_archive_format']  = sanitize_text_field( $in['bc_archive_format'] ?? '' );
		$out['bc_search_format']   = sanitize_text_field( $in['bc_search_format'] ?? '' );
		$out['bc_hide_title']      = empty( $in['bc_hide_title'] ) ? 0 : 1;
		$out['bc_show_cats']       = empty( $in['bc_show_cats'] ) ? 0 : 1;
		$out['bc_show_blog']       = empty( $in['bc_show_blog'] ) ? 0 : 1;

		$out['sitenav_enabled']    = empty( $in['sitenav_enabled'] ) ? 0 : 1;
		$out['toc_enabled']        = empty( $in['toc_enabled'] ) ? 0 : 1;
		$menu                      = isset( $in['sitenav_menu'] ) ? trim( (string) $in['sitenav_menu'] ) : '';
		$out['sitenav_menu']       = ctype_digit( $menu ) && (int) $menu > 0 ? (string) (int) $menu : '';

		$out['default_article_type'] = in_array( $in['default_article_type'] ?? '', array( 'Article', 'BlogPosting', 'NewsArticle' ), true ) ? $in['default_article_type'] : 'Article';

		$out['about_page']   = absint( $in['about_page'] ?? 0 );
		$out['contact_page'] = absint( $in['contact_page'] ?? 0 );

		$out['default_types'] = array();
		foreach ( self::post_types() as $pt => $label ) {
			$v                           = $in['default_types'][ $pt ] ?? self::default_for( $pt );
			$out['default_types'][ $pt ] = in_array( $v, array_merge( array( 'none' ), self::POST_DEFAULT_TYPES ), true ) ? $v : 'none';
		}
		$out['default_term_types'] = array();
		foreach ( self::taxonomies() as $tax => $label ) {
			$v                               = $in['default_term_types'][ $tax ] ?? self::default_term_for( $tax );
			$out['default_term_types'][ $tax ] = in_array( $v, self::TERM_DEFAULT_TYPES, true ) ? $v : 'none';
		}
		return $out;
	}

	/** Public taxonomies whose archives (category, tag, product category...) can carry schema. */
	public static function taxonomies() {
		$taxes = get_taxonomies( array( 'public' => true, 'show_ui' => true ), 'objects' );
		unset( $taxes['post_format'] );
		// WooCommerce calls its taxonomies just "Category" and "Tag", the same as the post ones.
		// When a name is used twice, the non-core taxonomy gets its post type in front: "Product Category".
		$counts = array();
		foreach ( $taxes as $obj ) {
			$n            = $obj->labels->singular_name;
			$counts[ $n ] = ( $counts[ $n ] ?? 0 ) + 1;
		}
		$list = array();
		foreach ( $taxes as $slug => $obj ) {
			$label = $obj->labels->singular_name;
			if ( $counts[ $label ] > 1 && ! in_array( $slug, array( 'category', 'post_tag' ), true ) ) {
				foreach ( (array) $obj->object_type as $pt ) {
					$pto = get_post_type_object( $pt );
					if ( $pto && ! empty( $pto->labels->singular_name ) ) {
						if ( 0 !== stripos( $label, $pto->labels->singular_name ) ) {
							$label = $pto->labels->singular_name . ' ' . $label;
						}
						break;
					}
				}
			}
			$list[ $slug ] = $label;
		}
		// still not unique (two custom taxonomies with the same name): add the slug so they can be told apart
		$seen = array_count_values( $list );
		foreach ( $list as $slug => $label ) {
			if ( $seen[ $label ] > 1 ) {
				$list[ $slug ] = $label . ' (' . $slug . ')';
			}
		}
		return apply_filters( 'sfe_supported_taxonomies', $list );
	}

	/**
	 * Archives that have no edit screen of their own, so their schema is managed here in Settings.
	 * Keys: author, date, search, pt_<post type> (post type archives such as /shop/).
	 */
	public static function archive_types() {
		$list = array(
			'author' => 'Author archives',
			'date'   => 'Date archives',
			'search' => 'Search results page',
			'blog'   => 'Post Archive (' . self::blog_path() . ')',
		);
		$pts = get_post_types( array( 'public' => true, 'has_archive' => true ), 'objects' );
		unset( $pts['attachment'] );
		foreach ( $pts as $slug => $obj ) {
			$list[ 'pt_' . $slug ] = self::pt_archive_label( $obj );
		}
		return apply_filters( 'sfe_supported_archives', $list );
	}

	/** Path of a URL with a leading and a trailing slash, e.g. /shop/ */
	public static function url_path( $url ) {
		$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
		return '' === trim( $path, '/' ) ? '/' : '/' . trim( $path, '/' ) . '/';
	}

	/** Where the blog (Settings > Reading > Posts page) lives. /blog/ is shown when no Posts page is set. */
	public static function blog_path() {
		$pid = (int) get_option( 'page_for_posts' );
		if ( $pid && 'publish' === get_post_status( $pid ) ) {
			return self::url_path( get_permalink( $pid ) );
		}
		return '/blog/';
	}

	/**
	 * The page behind an archive that is a normal page in the editor: the Posts page (Settings > Reading) for 'blog',
	 * the WooCommerce Shop page for 'pt_product'. 0 for every other key.
	 */
	public static function archive_page_id( $key ) {
		if ( 'blog' === $key ) {
			$pid = (int) get_option( 'page_for_posts' );
			return ( $pid && 'publish' === get_post_status( $pid ) ) ? $pid : 0;
		}
		if ( 'pt_product' === $key && function_exists( 'wc_get_page_id' ) ) {
			$pid = (int) wc_get_page_id( 'shop' );
			return $pid > 0 ? $pid : 0;
		}
		return 0;
	}

	/** The archive key of a page that the site shows as an archive (the Posts page, the Shop page); '' for any other page. */
	public static function archive_key_for_page( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id ) {
			foreach ( array( 'blog', 'pt_product' ) as $key ) {
				if ( self::archive_page_id( $key ) === $post_id && array_key_exists( $key, self::archive_types() ) ) {
					return $key;
				}
			}
		}
		return '';
	}

	/** "Products archive (/shop/)" */
	public static function pt_archive_label( $obj ) {
		$url = get_post_type_archive_link( $obj->name );
		return $obj->labels->name . ' archive' . ( $url ? ' (' . self::url_path( $url ) . ')' : '' );
	}

	/** Public post types that can carry schema (internal types such as Elementor templates are left out). */
	public static function post_types() {
		$types = get_post_types( array( 'public' => true, 'show_in_nav_menus' => true ), 'objects' );
		unset( $types['attachment'] );
		$list = array();
		foreach ( $types as $slug => $obj ) {
			$list[ $slug ] = $obj->labels->singular_name;
		}
		// bbPress topics are public but kept out of nav menus, so they are added by hand (only while bbPress is active)
		if ( function_exists( 'bbp_get_topic_post_type' ) && post_type_exists( bbp_get_topic_post_type() ) && ! isset( $list[ bbp_get_topic_post_type() ] ) ) {
			$topic_obj                          = get_post_type_object( bbp_get_topic_post_type() );
			$list[ bbp_get_topic_post_type() ] = $topic_obj ? $topic_obj->labels->singular_name : 'Topic';
		}
		return apply_filters( 'sfe_supported_post_types', $list );
	}

	public static function conflict_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'settings_page_' . self::SLUG !== $screen->id ) {
			return;
		}
		$found = array();
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			$found[] = 'Rank Math';
		}
		if ( defined( 'WPSEO_VERSION' ) ) {
			$found[] = 'Yoast SEO';
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			$found[] = 'All in One SEO';
		}
		if ( $found ) {
			// dismissed per user; it comes back only if a different SEO plugin shows up
			$sig = md5( implode( ',', $found ) );
			if ( get_user_meta( get_current_user_id(), 'sfe_conflict_dismissed', true ) === $sig ) {
				return;
			}
			echo '<div class="notice notice-warning is-dismissible sfe-conflict"><p><strong>Schema for Everyone:</strong> ' . esc_html( implode( ', ', $found ) ) . ' is active. Running it together with this plugin can output duplicate schema (Organization, WebSite, Article). Please turn off schema output in that plugin, or switch on "Schema Conflict Handle" under Settings > Schema for Everyone > Conflict Settings.</p></div>';
		}
	}

	public static function dismiss_conflict() {
		check_ajax_referer( 'sfe_dismiss_conflict', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$found = array();
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			$found[] = 'Rank Math';
		}
		if ( defined( 'WPSEO_VERSION' ) ) {
			$found[] = 'Yoast SEO';
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			$found[] = 'All in One SEO';
		}
		update_user_meta( get_current_user_id(), 'sfe_conflict_dismissed', md5( implode( ',', $found ) ) );
		wp_send_json_success();
	}

	/* ------------------------------------------------------------------
	 * Rendering
	 * ---------------------------------------------------------------- */

	private static function svg( $name ) {
		$paths = array(
			'defaults'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
			'archives'     => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
			'collection'   => '<rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/>',
			'organization' => '<path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-6h6v6M8.5 10.5h1M14.5 10.5h1"/>',
			'localseo'     => '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
			'breadcrumbs'  => '<circle cx="4" cy="12" r="1.500"/><path d="M9 8l4 4-4 4"/><path d="M15 8l4 4-4 4"/>',
			'navigation'   => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
			'podcast'      => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"/>',
			'website'      => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9S14.5 18.3 12 21c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z"/>',
			'article'      => '<rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M8.5 8h7M8.5 12h7M8.5 16h4"/>',
			'product'      => '<path d="M3 4h2.5l2.2 10.2a1 1 0 0 0 1 .8h8.6a1 1 0 0 0 1-.8L20 8H6.2"/><circle cx="9.5" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/>',
			'otherarchives' => '<path d="M4 6h16M4 12h16M4 18h10"/><circle cx="19" cy="18" r="1.4"/>',
			'profile'      => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.6 3-6 7-6s7 2.4 7 6"/>',
			'conflict'     => '<path d="M12 3 3 8v5c0 4.4 3.2 7.6 9 9 5.8-1.4 9-4.6 9-9V8z"/><path d="M12 8v5M12 16.5v.01"/>',
			'custom'       => '<path d="M8.5 8 4 12l4.5 4M15.5 8 20 12l-4.5 4M13.5 5l-3 14"/>',
			'aboutpage'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.01"/>',
			'contactpage'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/>',
			'faq'          => '<path d="M4 5h16v11H9l-5 4z"/><path d="M10 9.5a2 2 0 1 1 3 1.7c-.7.4-1 .8-1 1.5M12 14.8v.01"/>',
			'qapage'       => '<path d="M4 5h16v11H9l-5 4z"/><path d="M10 9.5a2 2 0 1 1 3 1.7c-.7.4-1 .8-1 1.5M12 14.8v.01"/>',
			'howto'        => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="m3.5 6 1 1 2-2M3.5 12l1 1 2-2M3.5 18l1 1 2-2"/>',
			'review'       => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
			'software'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M6.5 6.5h.01M9.5 6.5h.01"/>',
			'video'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9.5 5 2.5-5 2.5z"/>',
			'event'        => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
			'recipe'       => '<path d="M7 3v7M5 3v4a2 2 0 0 0 4 0V3M7 10v11"/><path d="M17 3c-2 1.500-3 4-3 7h3v11"/>',
			'service'      => '<rect x="3" y="8" width="18" height="12" rx="2"/><path d="M9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
			'music'        => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
			'course'       => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.500V16c0 1.400 2.700 3 6 3s6-1.600 6-3v-4.500"/><path d="M22 9v6"/>',
			'jobposting'   => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
			'book'         => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
			'localbusiness' => '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.500 11-6.500 11z"/><circle cx="12" cy="10" r="2.300"/>',
			'itemlist'     => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.500" cy="6" r="1"/><circle cx="4.500" cy="12" r="1"/><circle cx="4.500" cy="18" r="1"/>',
			'breadcrumb'   => '<circle cx="4" cy="12" r="1.500"/><path d="M9 8l4 4-4 4"/><path d="M15 8l4 4-4 4"/>',
			'sitenav'      => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
			'movie'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 5v14M17 5v14M3 9.500h4M3 14.500h4M17 9.500h4M17 14.500h4"/>',
			'carousel'     => '<rect x="6" y="6" width="12" height="12" rx="1"/><path d="M2 9l2 3-2 3M22 9l-2 3 2 3"/>',
			'productgroup' => '<path d="M12 3l8 4.500v9L12 21l-8-4.500v-9z"/><path d="M12 12l8-4.500M12 12v9M12 12L4 7.500"/>',
			'eddproduct'   => '<path d="M3 4h2.5l2.2 10.2a1 1 0 0 0 1 .8h8.6a1 1 0 0 0 1-.8L20 8H6.2"/><circle cx="9.5" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/>',
			'podcast'      => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"/>',
			'factcheck'    => '<path d="M12 3l8 3v6c0 4.500-3.200 8-8 9-4.800-1-8-4.500-8-9V6z"/><path d="M8.500 12l2.500 2.500L15.500 9.500"/>',
			'dataset'      => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.700 3.600 3 8 3s8-1.300 8-3V5"/><path d="M4 11v6c0 1.700 3.600 3 8 3s8-1.300 8-3v-6"/>',
			'person'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.600-7 8-7s8 3 8 7"/>',
			'personorg'    => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.200 2.700-5.500 6-5.500s6 2.300 6 5.500"/><rect x="15" y="11" width="6" height="9" rx="1"/>',
		);
		return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ( $paths[ $name ] ?? '' ) . '</svg>';
	}

	private static function where_label( $contexts ) {
		$post    = in_array( 'post', $contexts, true );
		$archive = in_array( 'term', $contexts, true ) || in_array( 'archive', $contexts, true ) || in_array( 'user', $contexts, true );
		if ( $post && $archive ) {
			return 'Pages, posts & archives';
		}
		return $archive ? 'Archives' : 'Pages, posts & products';
	}

	private static function name( $field ) {
		return self::OPTION . '[' . $field . ']';
	}

	/** One settings row: label on the left, control + description on the right. */
	private static function row( $label, $control_html, $desc = '', $kind = '', $hidden = false ) {
		echo '<div class="sfe-a-row"' . ( $kind ? ' data-sfe-kind="' . esc_attr( $kind ) . '"' : '' ) . ( $hidden ? ' hidden' : '' ) . '><div class="sfe-a-label">' . esc_html( $label ) . '</div><div class="sfe-a-control">' . $control_html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts
		if ( $desc ) {
			echo '<p class="sfe-a-desc">' . esc_html( $desc ) . '</p>';
		}
		echo '</div></div>';
	}

	private static function input( $field, $value, $type = 'text', $placeholder = '' ) {
		return '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( self::name( $field ) ) . '" value="' . esc_attr( $value ) . '"' . ( '' !== $placeholder ? ' placeholder="' . esc_attr( $placeholder ) . '"' : '' ) . '>';
	}

	/** A select with a search box (see sfe-admin.js). Without JavaScript it stays a normal select. */
	private static function pick( $name, $value, $options, $depths = array() ) {
		$html = '<select class="sfe-pick" name="' . esc_attr( $name ) . '">';
		foreach ( $options as $v => $l ) {
			$html .= '<option value="' . esc_attr( $v ) . '"' . selected( $value, $v, false ) . ( ! empty( $depths[ $v ] ) ? ' data-depth="' . (int) $depths[ $v ] . '"' : '' ) . '>' . esc_html( $l ) . '</option>';
		}
		return $html . '</select>';
	}

	private static function select( $name, $value, $options ) {
		$html = '<select name="' . esc_attr( $name ) . '">';
		foreach ( $options as $v => $l ) {
			$html .= '<option value="' . esc_attr( $v ) . '"' . selected( $value, $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $html . '</select>';
	}

	/** The Opening Hours rows of the Local SEO tab (rows are added and removed in sfe-admin.js). */
	private static function hours_control( $rows ) {
		$twelve = '12' === self::get( 'hours_format' );
		$row = function ( $i, $r ) use ( $twelve ) {
			$base = self::name( 'local_hours' ) . '[' . $i . ']';
			$html = '<div class="sfe-hr-row"><select name="' . esc_attr( $base ) . '[days]">';
			foreach ( SFE_Templates::day_options() as $v => $l ) {
				$html .= '<option value="' . esc_attr( $v ) . '"' . selected( $r['days'] ?? '', $v, false ) . '>' . esc_html( $l ) . '</option>';
			}
			$html .= '</select>';
			$all   = 'yes' === ( $r['all_day'] ?? '' ); // Open 24 hours: the times can not be typed in
			$html .= '<label class="sfe-hr-24"><input type="checkbox" name="' . esc_attr( $base ) . '[all_day]" value="yes"' . checked( 'yes', $r['all_day'] ?? '', false ) . '> Open 24 hours</label>';
			$html .= '<input type="text" name="' . esc_attr( $base ) . '[opens]" value="' . ( $all ? '' : esc_attr( SFE_Templates::fmt_time( $r['opens'] ?? '' ) ) ) . '" placeholder="' . ( $all ? '00:00' : ( $twelve ? '9:00 AM' : '09:00' ) ) . '" data-sfe-ph-open aria-label="Opens"' . ( $all ? ' disabled' : '' ) . '>';
			$html .= '<input type="text" name="' . esc_attr( $base ) . '[closes]" value="' . ( $all ? '' : esc_attr( SFE_Templates::fmt_time( $r['closes'] ?? '' ) ) ) . '" placeholder="' . ( $all ? '23:59' : ( $twelve ? '5:30 PM' : '17:30' ) ) . '" data-sfe-ph-close aria-label="Closes"' . ( $all ? ' disabled' : '' ) . '>';
			return $html . '<button type="button" class="button sfe-hr-del" aria-label="Remove">&times;</button></div>';
		};
		$html = '<div class="sfe-hr" data-sfe-hours><div class="sfe-hr-rows">';
		foreach ( array_values( is_array( $rows ) ? $rows : array() ) as $i => $r ) {
			$html .= $row( $i, $r );
		}
		$html .= '</div><button type="button" class="button sfe-hr-add">Add Opening Hours</button>';
		$html .= '<template class="sfe-hr-tpl">' . $row( '__i__', array() ) . '</template></div>';
		return $html;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = self::get();

		$panels = array(
			'defaults'     => array( 'Defaults', 'The schema chosen here is added to the "Schema in Use" list of new and untouched content. On each page you can edit or delete it, and add more schema next to it.' ),
			'archives'     => array( 'Archives', 'Default schema for archive pages such as categories, tags and product categories. Each archive can override it on its own edit screen (Posts > Categories > Edit).' ),
			'otherarchives' => array( 'Other Archives', 'Schema for author archives, date archives, the search results page, your blog page (Settings > Reading > Posts page) and post type archives such as /shop/. Use the Schema Generator on each row; it works like the one on posts.' ),
			'conflict'     => array( 'Conflict Settings', 'Avoid duplicate schema when another plugin, your theme or a script already adds the same schema type to a page.' ),
			'organization' => array( 'Organization', 'Details of the organization or business behind this site. Used by the Organization schema on every page.' ),
			'localseo'     => array( 'Local SEO', 'Details of your local business. They are the defaults of the LocalBusiness schema, in the Standard and the Advanced editor.' ),
			'website'      => array( 'WebSite', 'Details of the website itself. Used by the WebSite schema on every page.' ),
			'breadcrumbs'  => array( 'Breadcrumbs', 'Breadcrumb schema (BreadcrumbList) for the whole site. These settings control the trail: Home > category > page.' ),
			'navigation'   => array( 'Navigation', 'SiteNavigationElement schema added automatically: the links of your navigation menu on every page, and the table of contents of each post.' ),
			'podcast'      => array( 'Podcast', 'Details of your podcast. The name, description and image are the defaults of the Podcast Episode schema (the podcast it belongs to).' ),
		);

		$types = SFE_Templates::registry();
		$descs = array(
			'article'      => 'Article, Blog Post and News Article markup for posts, pages and custom post types.',
			'product'      => 'Product markup with price, availability, brand and ratings. WooCommerce data is filled in automatically.',
			'collection'   => 'CollectionPage (or SearchResultsPage) markup for category, tag, product category, author, date, search and post type archives, with an optional ItemList of the posts shown.',
			'profile'      => 'ProfilePage markup with a Person for author archives. The Person has the same @id as the author of your Articles.',
			'website'      => 'WebSite markup with an optional sitelinks search box.',
			'aboutpage'    => 'AboutPage markup for your About page: name, description and image. It is a kind of WebPage, so it replaces the WebPage of that page.',
			'contactpage'  => 'ContactPage markup for your Contact page: name, description and image. It is a kind of WebPage, so it replaces the WebPage of that page.',
			'faq'          => 'FAQPage markup from a list of questions and answers. Questions and answers must also be visible on the page.',
			'howto'        => 'HowTo markup with a title, total time and numbered steps (each with instructions and an optional image).',
			'review'       => 'Review markup for a product, app, book or service you reviewed: rating, summary, and pros and cons lists.',
			'software'     => 'SoftwareApplication, WebApplication or MobileApplication markup with category, operating system, price and rating.',
			'video'        => 'VideoObject markup with title, thumbnail, upload date, duration and the video or embed URL.',
			'event'        => 'Event markup with start and end date, status, in-person or online location, ticket price and availability, performer and organizer.',
			'recipe'       => 'Recipe markup with prep, cook and total time, yield, type, cuisine, calories, ingredients, instructions, a rating and a video.',
			'service'      => 'Service markup with a name, description, service type and a price with its currency.',
			'music'        => 'Music markup for a band (MusicGroup) or an album (MusicAlbum) with its name, description and URL.',
			'course'       => 'Course markup with its provider, course instance (mode, workload, schedule), price and an optional review.',
			'jobposting'   => 'JobPosting markup for a job opening: title, description, salary, employment type, hiring organization, location and expiry date.',
			'book'         => 'Book markup with its author, an optional review and a list of editions (format, ISBN, publication date).',
			'localbusiness' => 'LocalBusiness markup (any business type) with address, map location, opening hours, phone and social profiles. Use it for a local SEO page.',
			'itemlist'     => 'ItemList markup. Leave the items empty and it lists the items of an archive page by itself, in order: the products of the shop and product category pages, and the posts of a category, tag, blog or other archive page. On a single post or page it lists the posts or products that a grid in the page content shows (a WooCommerce products block, an Elementor or Gutenberg posts grid), like an archive page does; a list of fewer than ' . SFE_Grid::MIN_ITEMS . ' items is not treated as a grid, and if the page has no grid no ItemList is output. Items you type by hand always win.',
			'breadcrumb'   => 'BreadcrumbList markup: the trail from Home to the page (Home > category > post, Home > parent page > page). Leave the items empty and it is built from the page by itself.',
			'sitenav'      => 'SiteNavigationElement markup for the links of the site navigation. Leave the items empty and the links of your navigation menu are collected automatically.',
			'movie'        => 'Movie markup for a film page: name, director, date created, and a review with rating, pros and cons.',
			'carousel'     => 'Carousel markup (ItemList) for courses, recipes, restaurants or movies. Summary page: lists the posts of an archive or of the grid of the page, each a position and a URL. All in One List page: lists the Course, Recipe, Restaurant or Movie schemas that the page itself has. Both are automatic and at least two items are needed.',
			'productgroup' => 'ProductGroup markup for a WooCommerce variable product (colour, size...): the product with all its variations, read from WooCommerce automatically.',
			'eddproduct'   => 'Product markup for an Easy Digital Downloads product (post type download): name, description, category, SKU, image, price and currency read from EDD automatically, one offer for each price option of a download with variable prices. EDD\'s own Product markup is turned off on that page so the product is not there twice.',
			'qapage'       => 'QAPage markup for a bbPress forum topic: the topic is the question, its replies are the answers (author, date and link of each). Added automatically on topics that have at least one reply. Not for FAQ pages or pages with several questions.',
			'podcast'      => 'PodcastEpisode markup for an episode page: name, author, audio file, duration, season and episode number, linked to the podcast of Settings > Podcast.',
			'factcheck'    => 'FactCheck (ClaimReview) markup for a page that checks a claim: the rating and verdict, the claim, who made it and where it appeared.',
			'dataset'      => 'Dataset markup for a page that describes a dataset: name, description, keywords, license, data catalog, coverage, sub-datasets and download links.',
			'person'       => 'Person markup for the page of an individual: name, description, email, address, gender and job title. It is separate from the site\'s Person or Organization schema.',
			'personorg'    => 'A Person or an Organization, chosen in the editor. Use it for an author, team member, company or brand page.',
		);

		$vars = array(
			'#Basic' => array( '', '' ),
			'%sitename%' => array( 'The site title from Settings > General.', 'The Tool Jury' ),
			'%sitedesc%' => array( 'The site tagline from Settings > General.', 'Honest reviews of AI tools' ),
			'%seo_title%' => array( 'The page title exactly as it is printed in the <title> tag of the page, whichever SEO plugin or theme sets it. If it cannot be found, the page title (%title%) is used.', 'Best AI Writing Tools | The Tool Jury' ),
			'%seo_description%' => array( 'The meta description exactly as it is printed in the head of the page, whichever SEO plugin or theme sets it. If there is none, the excerpt (%excerpt%) is used.', 'We tested 12 AI writing tools…' ),
			'%focuskw%' => array( 'The main focus keyword of the page: the first one if there are several. Taken from Rank Math, Yoast SEO or SEOPress (posts only), otherwise from the meta keywords tag of the page. Empty if none is found. You can also type keywords by hand in the keywords field of a schema.', 'best ai writing tools' ),
			'%sep%' => array( 'The title separator.', '-' ),
			'%search_query%' => array( 'The search term on a search results page. Empty elsewhere.', 'ai writing' ),
			'%count(varname)%' => array( 'A counter. It starts at 1 and goes up by one every time the same name is used while the page is built. Use a different name for each counter.', '1, 2, 3' ),
			'%filename%' => array( 'The file name of the current media attachment. Empty on other pages.', 'cover-image.jpg' ),
			'%currentdate%' => array( 'Today\'s date, in the date format of Settings > General.', 'November 29, 2026' ),
			'%currentday%' => array( 'The current day of the month.', '29' ),
			'%currentmonth%' => array( 'The current month name.', 'November' ),
			'%currentyear%' => array( 'The current year.', '2026' ),
			'%currenttime%' => array( 'The current time, in the time format of Settings > General.', '10:30 am' ),
			'%currenttime(F jS, Y)%' => array( 'The current date or time in a PHP date format of your choice.', 'November 29th, 2026' ),
			'%org_name%' => array( 'The Organization name from Settings (falls back to the site title).', 'The Tool Jury' ),
			'%org_logo%' => array( 'The Organization logo URL from Settings.', 'https://example.com/uploads/logo.png' ),
			'%org_url%' => array( 'The Organization URL from Settings (falls back to the home URL).', 'https://example.com/' ),
			'%org_email%' => array( 'The Organization email from Settings > Organization.', 'hello@example.com' ),
			'%org_phone%' => array( 'The Organization phone from Settings > Organization.', '+880 1700-000000' ),
			'%siteurl%' => array( 'The home URL of the site (not the URL of the current page).', 'https://example.com/' ),
			'%language%' => array( 'The language code of the page. On multilingual sites it follows the language of each page.', 'en-US' ),
			'#ItemList' => array( '', '' ),
			'%list_items%' => array( 'Advanced Editor, ItemList only: the items of the page as a list, in order. A shop, product category, category, tag, blog or other archive page lists its products or posts; on a single post or page it is the posts or products of a grid in the page content (menus, sidebars, footers and related-product blocks are not counted), a list of fewer than ' . SFE_Grid::MIN_ITEMS . ' items is not treated as a grid, and when there is none the ItemList is left out. Put it as the value of itemListElement; delete it to type the items by hand.', '(a list of items)' ),
			'%itemlistloop%' => array( 'Advanced Editor, Carousel only: the posts of the page as a list, in order, each one only a position and a URL (the same items as %list_items%). On a category, tag or other archive page it lists the posts shown; on a single post or page it lists the posts of a grid in the page content. A list of fewer than 2 items is left out.', '10' ),
			'%itemlistpage%' => array( 'Advanced Editor, Carousel only: the Course, Recipe, Restaurant or Movie schemas of the same type that this page has (the type with the most schemas), each as a list item. Used by the All in One List page type. Fewer than 2 schemas leave the Carousel out.', '3' ),
			'%list_count%' => array( 'The number of items %list_items% finds on the page.', '10' ),
			'#Breadcrumb' => array( '', '' ),
			'%breadcrumb_items%' => array( 'Advanced Editor, BreadcrumbList only: the trail of the page as a list, from Home to the page itself. A post goes through its main category, a page through its parent pages, a category or tag through its parent terms. Delete it to type the breadcrumbs by hand.', 'Home > Reviews > AI Writers > Jasper Review' ),
			'#Local SEO' => array( '', '' ),
			'%local_name%' => array( 'The business name from Settings > Local SEO (falls back to the Organization name).', 'Dhaka Dental Care' ),
			'%local_description%' => array( 'The business description from Settings > Local SEO (falls back to the site description).', 'A family dental clinic in Dhaka.' ),
			'%local_image%' => array( 'The business image URL from Settings > Local SEO (falls back to the Organization logo).', 'https://example.com/uploads/clinic.jpg' ),
			'%local_url%' => array( 'The business URL from Settings > Local SEO (falls back to the Organization URL).', 'https://example.com/' ),
			'%local_phone%' => array( 'The business phone from Settings > Local SEO (falls back to the Organization phone).', '+880 1700-000000' ),
			'%local_email%' => array( 'The business email from Settings > Local SEO (falls back to the Organization email).', 'clinic@example.com' ),
			'%local_price%' => array( 'The price range from Settings > Local SEO.', '$$' ),
			'%local_vat%' => array( 'The VAT ID from Settings > Local SEO.', 'GB123456789' ),
			'%local_tax%' => array( 'The tax ID from Settings > Local SEO.', '12-3456789' ),
			'%local_currencies%' => array( 'The accepted currencies from Settings > Local SEO.', 'USD, EUR' ),
			'%local_payment%' => array( 'The accepted payment methods from Settings > Local SEO.', 'Cash, Credit Card' ),
			'%local_street%' => array( 'The street address from Settings > Local SEO.', '12 Mirpur Road' ),
			'%local_city%' => array( 'The city from Settings > Local SEO.', 'Dhaka' ),
			'%local_region%' => array( 'The state or region from Settings > Local SEO.', 'Dhaka Division' ),
			'%local_postal%' => array( 'The postal code from Settings > Local SEO.', '1216' ),
			'%local_country%' => array( 'The 2-letter country code from Settings > Local SEO.', 'BD' ),
			'%local_lat%' => array( 'The latitude from Settings > Local SEO.', '23.8103' ),
			'%local_lng%' => array( 'The longitude from Settings > Local SEO.', '90.4125' ),
			'%local_map%' => array( 'The map link from Settings > Local SEO.', 'https://maps.google.com/?cid=123' ),
			'#Advanced' => array( '', '' ),
			'%id%' => array( 'The ID of the current post, term or user.', '128' ),
			'%customfield(name)%' => array( 'The value of a custom field of the current post (term or user on their archives). Replace name with the field key, for example %customfield(price)% or %customfield(rating_value)%. Works in every schema field, for example Price, Rating Value, Rating Count or Item URL. Keys that start with an underscore are private and are not output. Empty when the field has no value, and then the property is left out.', '%customfield(price)%' ),
			'%page%' => array( '"Page X of Y" when the post or archive has more than one page. Empty otherwise.', 'Page 2 of 4' ),
			'%pagenumber%' => array( 'The current page number (1 when there is no pagination).', '2' ),
			'%pagetotal%' => array( 'The total number of pages of the post or archive (1 when there is no pagination).', '4' ),
			'%pt_single%' => array( 'The singular label of the post type.', 'Post' ),
			'%pt_plural%' => array( 'The plural label of the post type.', 'Posts' ),
			'%randomword(word1|word2|word3)%' => array( 'One of the words, picked at random. The pick stays the same for the same page, so the output does not change on every load.', 'word2' ),
			'%randomword_np(word1|word2|word3)%' => array( 'One of the words, picked at random on every page load (not persistent).', 'word3' ),
			'#Post and page' => array( '', '' ),
			'%title%'    => array( 'The title of the current post or page. On archives: the term name, author name, or archive title.', 'Best AI Writing Tools' ),
			'%excerpt%'  => array( 'The excerpt, or the first words of the content if there is no excerpt. On archives: the term description or author bio.', 'We tested 12 AI writing tools…' ),
			'%image%'    => array( 'URL of the featured image. On archives: the category image, if one is set (for example a WooCommerce product category).', 'https://example.com/uploads/cover.jpg' ),
			'%url%'      => array( 'The permalink of the current page or archive.', 'https://example.com/best-ai-writing-tools/' ),
			'%author%'   => array( 'Display name of the post author (on author archives: the author).', 'Mahtab' ),
			'%date%'     => array( 'Publish date in ISO 8601 format. Empty on archives.', '2026-11-24T10:00:00+06:00' ),
			'%modified%' => array( 'Last modified date in ISO 8601 format. Empty on archives.', '2026-11-25T09:30:00+06:00' ),
			'%category%' => array( 'The first category (or product category) of the post. On archives: the term name.', 'Reviews' ),
			'%keywords%' => array( 'The post tags (or product tags), separated by commas. Empty on archives.', 'ai, writing, tools' ),
			'%parent_title%' => array( 'The title of the parent page (or parent term). Empty when there is none.', 'Services' ),
			'%excerpt_only%' => array( 'The excerpt written by hand, without the automatic one made from the content. Empty when there is none.', 'A short hand-written summary.' ),
			'%post_thumbnail%' => array( 'URL of the featured image of the post.', 'https://example.com/uploads/cover.jpg' ),
			'%date(F jS, Y)%' => array( 'The publish date in a PHP date format of your choice.', 'November 24th, 2026' ),
			'%modified(F jS, Y)%' => array( 'The last modified date in a PHP date format of your choice.', 'November 25th, 2026' ),
			'%categories%' => array( 'All categories of the post, separated by commas.', 'Reviews, Guides' ),
			'%categories(limit=3&separator= | &exclude=12,23)%' => array( 'The categories with options: limit (how many), separator (text between them) and exclude (category IDs to skip). All options are optional.', 'Reviews | Guides' ),
			'%tag%' => array( 'The first tag of the post.', 'ai' ),
			'%tags%' => array( 'All tags of the post, separated by commas.', 'ai, writing, tools' ),
			'%tags(limit=3&separator= | &exclude=12,23)%' => array( 'The tags with the same options as %categories(...)%.', 'ai | writing | tools' ),
			'#Term' => array( '', '' ),
			'%term%' => array( 'The name of the current category, tag or other term (on its archive page).', 'Reviews' ),
			'%term_description%' => array( 'The description of the current term, without HTML.', 'All our product reviews.' ),
			'%customterm(taxonomy-name)%' => array( 'The name of a custom taxonomy term: the current term on its archive, or the first term of that taxonomy on a post. Replace taxonomy-name with the taxonomy key.', 'Italian' ),
			'%customterm_desc(taxonomy-name)%' => array( 'The description of the same custom taxonomy term.', 'Recipes from Italy.' ),
			'#Author' => array( '', '' ),
			'%userid%' => array( 'The user ID of the post author (on author archives: the author).', '4' ),
			'%registered%' => array( 'The date the user account of the author was created (ISO 8601, with the time zone of the site). Empty when it is not known.', '2024-03-05T10:22:41+06:00' ),
			'%name%' => array( 'The display name of the post author (on author archives: the author).', 'Mahtab' ),
			'%user_description%' => array( 'The biographical info of the author, without HTML.', 'SEO specialist from Dhaka.' ),
			'%author_url%' => array( 'The URL of the author archive page of the post author.', 'https://example.com/author/mahtab/' ),
			'%author_id%' => array( 'The schema @id of the post author (a Person), the same one the Article uses, so that the author node can be linked.', 'https://example.com/#/schema/person/8f14e45f...' ),
			'#WooCommerce' => array( '', '' ),
			'%wc_price%'        => array( 'WooCommerce product price (the current price, sale price when there is one). Empty when the page is not a WooCommerce product.', '49.99' ),
			'%wc_currency%'     => array( 'The WooCommerce store currency code.', 'USD' ),
			'%wc_sku%'          => array( 'WooCommerce product SKU.', 'MUG-001' ),
			'%wc_shortdesc%'    => array( 'WooCommerce product short description, without HTML.', 'A 350 ml ceramic mug.' ),
			'%wc_brand%'        => array( 'The first WooCommerce brand of the product (Brands taxonomy).', 'Acme' ),
			'%wc_rating%'       => array( 'Average customer rating of a WooCommerce product. Empty until the product has reviews.', '4.6' ),
			'%wc_review_count%' => array( 'Number of customer reviews of a WooCommerce product.', '128' ),
			'%wc_availability%' => array( 'Stock status as a schema.org URL: InStock, OutOfStock or BackOrder. Used for the Offer availability in the Advanced Editor. Empty on pages that are not WooCommerce products.', 'https://schema.org/InStock' ),
			'%wc_variants%' => array( 'Advanced Editor, ProductGroup only: the variations of a WooCommerce variable product, each as a Product with its own SKU, price, stock, colour and size. Delete it to type the variations by hand.', '' ),
			'#Easy Digital Downloads' => array( '', '' ),
			'%edd_price%'    => array( 'Easy Digital Downloads price (the lowest one for a download with variable prices). Empty when the page is not a download.', '19.00' ),
			'%edd_currency%' => array( 'The Easy Digital Downloads store currency code.', 'USD' ),
			'%edd_sku%'      => array( 'The SKU of the download. Empty when SKUs are off in EDD or none is typed.', 'PLUGIN-001' ),
			'%edd_category%' => array( 'The Download Categories of the download, separated by a comma.', 'Plugins, Themes' ),
			'#bbPress' => array( '', '' ),
			'%bbp_question%'     => array( 'bbPress topic text as plain text. Empty when the page is not a topic.', 'How do I reset my password?' ),
			'%bbp_answer_count%' => array( 'Number of replies of the bbPress topic.', '3' ),
			'%bbp_answers%'      => array( 'Advanced Editor, QAPage only: the replies of a bbPress topic, each as an Answer (text, link, author, dates).', '' ),
			'#Podcast' => array( '', '' ),
			'%podcast_name%' => array( 'The podcast name from Settings > Podcast (falls back to the site name).', 'The Tool Jury Podcast' ),
			'%podcast_description%' => array( 'The podcast description from Settings > Podcast (falls back to the site description).', 'Honest reviews of AI tools.' ),
			'%podcast_image%' => array( 'The podcast image URL from Settings > Podcast.', 'https://example.com/uploads/podcast.jpg' ),
			'#BuddyPress' => array( '', '' ),
			'%group_name%' => array( 'The name of the current BuddyPress group. Empty when BuddyPress is not active or the page is not a group.', 'SEO Beginners' ),
			'%group_desc%' => array( 'The description of the current BuddyPress group.', 'A place to ask SEO questions.' ),
		);
		?>
		<div class="wrap sfe-admin">
			<div class="sfe-a-head">
				<span class="sfe-a-logo"><?php echo self::svg( 'custom' ); // phpcs:ignore ?></span>
				<h1>Schema for Everyone</h1>
				<span class="sfe-a-ver">v<?php echo esc_html( SFE_VERSION ); ?></span>
			</div>
			<hr class="wp-header-end">

			<nav class="sfe-a-tabs" aria-label="Schema for Everyone">
				<button type="button" class="sfe-a-tab" data-tab-target="settings">Settings</button>
				<button type="button" class="sfe-a-tab" data-tab-target="global">Global Schema</button>
				<button type="button" class="sfe-a-tab" data-tab-target="ctemplates">Custom Schema Templates</button>
				<button type="button" class="sfe-a-tab" data-tab-target="types">Available Schema Types</button>
				<button type="button" class="sfe-a-tab" data-tab-target="variables">Variables List</button>
				<button type="button" class="sfe-a-tab" data-tab-target="importexport">Import/Export</button>
				<button type="button" class="sfe-a-tab" data-tab-target="info">Info</button>
			</nav>

			<!-- Tab 1: Settings -->
			<div class="sfe-a-tabpane" data-tab="settings">
				<form method="post" action="options.php">
					<?php settings_fields( 'sfe_group' ); ?>
					<div class="sfe-a-card">
						<div class="sfe-a-card-head">
							<h2 class="sfe-a-card-title" data-panel-title><?php echo esc_html( $panels['defaults'][0] ); ?></h2>
							<p class="sfe-a-card-desc" data-panel-desc><?php echo esc_html( $panels['defaults'][1] ); ?></p>
						</div>

						<div class="sfe-a-layout">
							<ul class="sfe-a-nav">
								<?php foreach ( $panels as $key => $p ) : ?>
									<li><button type="button" class="sfe-a-navbtn" data-panel-target="<?php echo esc_attr( $key ); ?>" data-title="<?php echo esc_attr( $p[0] ); ?>" data-desc="<?php echo esc_attr( $p[1] ); ?>"><?php echo self::svg( $key ); // phpcs:ignore ?><span><?php echo esc_html( $p[0] ); ?></span></button></li>
								<?php endforeach; ?>
							</ul>

							<div class="sfe-a-content">
								<!-- Defaults -->
								<div class="sfe-a-panel" data-panel="defaults">
									<?php
									self::row( 'Default Article type', self::select( self::name( 'default_article_type' ), $o['default_article_type'], array( 'Article' => 'Article', 'BlogPosting' => 'Blog Post', 'NewsArticle' => 'News Article' ) ), 'Used when an Article schema does not specify its own type.' );
									foreach ( self::post_types() as $pt => $label ) {
										$cur = $o['default_types'][ $pt ] ?? self::default_for( $pt );
										self::row( 'Default schema: ' . $label, self::pick( self::name( 'default_types' ) . '[' . $pt . ']', $cur, self::type_options( self::POST_DEFAULT_TYPES, 'post' ) ) );
									}
									$page_options = array( '' => 'Select Page' );
									foreach ( (array) get_pages( array( 'post_status' => 'publish', 'sort_column' => 'post_title' ) ) as $pg ) {
										$page_options[ (string) $pg->ID ] = '' !== trim( (string) $pg->post_title ) ? $pg->post_title : '(no title) #' . $pg->ID;
									}
									self::row( 'About Page', self::pick( self::name( 'about_page' ), $o['about_page'] ? (string) $o['about_page'] : '', $page_options ), 'Select a page on your site where you want to show the AboutPage Schema data.' );
									self::row( 'Contact Page', self::pick( self::name( 'contact_page' ), $o['contact_page'] ? (string) $o['contact_page'] : '', $page_options ), 'Select a page on your site where you want to show the ContactPage Schema data.' );
									?>
								</div>

								<!-- Archives -->
								<div class="sfe-a-panel" data-panel="archives">
									<?php
									foreach ( self::taxonomies() as $tax => $label ) {
										$cur = $o['default_term_types'][ $tax ] ?? self::default_term_for( $tax );
										self::row(
											'Default Schema: ' . $label . ' Archive',
											self::pick( self::name( 'default_term_types' ) . '[' . $tax . ']', $cur, self::type_options( self::TERM_DEFAULT_TYPES, 'term' ) )
										);
									}
									?>
								</div>

								<!-- Other archives (schema editor mounted per archive) -->
								<div class="sfe-a-panel" data-panel="otherarchives">
									<?php foreach ( self::archive_types() as $akey => $alabel ) : ?>
										<div class="sfe-a-row">
											<div class="sfe-a-label"><?php echo esc_html( $alabel ); ?></div>
											<div class="sfe-a-control"><div class="sfe-mount sfe-in-settings" data-kind="archive" data-key="<?php echo esc_attr( $akey ); ?>"></div></div>
										</div>
									<?php endforeach; ?>
								</div>

								<!-- Conflict Settings -->
								<div class="sfe-a-panel" data-panel="conflict">
									<?php
									self::row(
										'Schema Conflict Handle',
										'<label class="sfe-switch"><input type="checkbox" name="' . esc_attr( self::name( 'conflict_handle' ) ) . '" value="1"' . checked( $o['conflict_handle'], 1, false ) . '><span class="sfe-switch-ui"></span></label>',
										'On: if a page already has a schema type from another plugin, your theme, the page content or a script (for example Google Tag Manager), this plugin does not add the same type to that page. The other schema wins. Off: this plugin always adds its schema.'
									);
									?>
								</div>

								<!-- Organization -->
								<div class="sfe-a-panel" data-panel="organization">
									<?php
									self::row( 'Person or Company', '<span data-sfe-kind-select>' . self::select( self::name( 'entity_kind' ), $o['entity_kind'], array( 'Organization' => 'Organization', 'Person' => 'Person' ) ) . '</span>', 'Who this website belongs to. The Person or Organization schema type uses this as its default.' );
									self::row( 'Type', self::select( self::name( 'org_type' ), $o['org_type'], array( 'Organization' => 'Organization', 'Corporation' => 'Corporation', 'NGO' => 'NGO', 'EducationalOrganization' => 'EducationalOrganization' ) ), '', 'Organization' );
									self::row( 'Person/Organization Name', self::input( 'org_name', $o['org_name'] ), 'The name you want shown in Google\'s Knowledge Panel.' );
									self::row( 'Logo URL', self::input( 'org_logo', $o['org_logo'], 'url' ), 'Direct image URL, at least 112x112px. For a Person, use a photo.' );
									self::row( 'URL', self::input( 'org_url', $o['org_url'], 'url' ) );
									self::row( 'Email', self::input( 'org_email', $o['org_email'], 'email' ) );
									self::row( 'Phone', self::input( 'org_phone', $o['org_phone'] ) );
									self::row( 'Social profiles (sameAs)', '<textarea name="' . esc_attr( self::name( 'org_sameas' ) ) . '" rows="5">' . esc_textarea( $o['org_sameas'] ) . '</textarea>', 'One URL per line.' );
									?>
								</div>

								<!-- Local SEO -->
								<div class="sfe-a-panel" data-panel="localseo">
									<?php
									$empty = 'Leave empty to use the value of the Organization tab.';
									self::row(
										'Use Multiple Locations',
										'<label class="sfe-switch"><input type="checkbox" data-sfe-local-multi name="' . esc_attr( self::name( 'local_multi' ) ) . '" value="1"' . checked( $o['local_multi'], 1, false ) . '><span class="sfe-switch-ui"></span></label>',
										'Turn this on if every location has its own page. The URL setting below is hidden, and each Local Business schema uses the URL of its own page by default (%url%).'
									);
									self::row( 'Business Type', self::pick( self::name( 'local_type' ), $o['local_type'], array_merge( array( '' => 'LocalBusiness (default)' ), array_combine( SFE_Templates::business_types(), SFE_Templates::business_types() ) ), SFE_Templates::business_depths() ), 'The schema type of the business, for example Restaurant or Dentist.' );
									self::row( 'Business Name', self::input( 'local_name', $o['local_name'] ), $empty . ' Variable: %local_name%' );
									self::row( 'Description', '<textarea name="' . esc_attr( self::name( 'local_description' ) ) . '" rows="3">' . esc_textarea( $o['local_description'] ) . '</textarea>', 'Leave empty to use the site description. Variable: %local_description%' );
									self::row( 'Image URL', self::input( 'local_image', $o['local_image'], 'url' ), $empty . ' Variable: %local_image%' );
									self::row( 'URL', self::input( 'local_url', $o['local_url'], 'url' ), $empty . ' Variable: %local_url%', '', ! empty( $o['local_multi'] ) );
									self::row( 'Phone', self::input( 'local_phone', $o['local_phone'] ), $empty . ' Variable: %local_phone%' );
									self::row( 'Email', self::input( 'local_email', $o['local_email'], 'email' ), $empty . ' Variable: %local_email%' );
									self::row( 'VAT ID', self::input( 'local_vat', $o['local_vat'] ), 'The VAT or GST registration number of the business. Variable: %local_vat%' );
									self::row( 'Tax ID', self::input( 'local_tax', $o['local_tax'] ), 'The tax identification number of the business, for example a TIN or EIN. Variable: %local_tax%' );
									self::row( 'Price Range', self::input( 'local_price', $o['local_price'] ), 'For example $$. Variable: %local_price%' );
									self::row( 'Currencies Accepted', self::input( 'local_currencies', $o['local_currencies'] ), 'ISO 4217 currency codes separated by commas, for example USD, EUR. Variable: %local_currencies%' );
									self::row( 'Payment Accepted', self::input( 'local_payment', $o['local_payment'] ), 'The payment methods the business accepts, for example Cash, Credit Card. Variable: %local_payment%' );
									self::row(
										'Address',
										'<div class="sfe-stack">'
										. self::input( 'local_street', $o['local_street'], 'text', 'Street Address' )
										. self::input( 'local_city', $o['local_city'], 'text', 'Locality' )
										. self::input( 'local_region', $o['local_region'], 'text', 'Region' )
										. self::input( 'local_postal', $o['local_postal'], 'text', 'Postal Code' )
										. self::input( 'local_country', $o['local_country'], 'text', '2-letter Country Code (ISO 3166-1)' )
										. '</div>',
										'Variables: %local_street%, %local_city%, %local_region%, %local_postal%, %local_country%.'
									);
									self::row(
										'Geo Coordinates',
										'<div class="sfe-stack">'
										. self::input( 'local_lat', $o['local_lat'], 'text', 'Latitude' )
										. self::input( 'local_lng', $o['local_lng'], 'text', 'Longitude' )
										. '</div>',
										'For example 23.8103 and 90.4125. Variables: %local_lat%, %local_lng%.'
									);
									self::row( 'Map URL', self::input( 'local_map', $o['local_map'], 'url' ), 'A Google Maps link to the business. Variable: %local_map%' );
									self::row( 'Area Served', '<textarea name="' . esc_attr( self::name( 'local_area' ) ) . '" rows="3">' . esc_textarea( $o['local_area'] ) . '</textarea>', 'One place per line.' );
									self::row( 'Opening Hours', self::hours_control( $o['local_hours'] ), 'Times like 09:00 or 5:30 PM. A row needs an opening and a closing time, or tick Open 24 hours.' );
									self::row( 'Opening Hours Format', '<span class="sfe-fmt"><span class="sfe-fmt-l">24:00</span><label class="sfe-switch"><input type="checkbox" data-sfe-hours-format name="' . esc_attr( self::name( 'hours_format' ) ) . '" value="12"' . checked( $o['hours_format'], '12', false ) . '><span class="sfe-switch-ui"></span></label><span class="sfe-fmt-l">12:00</span></span>', 'Off: 24-hour times (17:30). On: 12-hour times with AM / PM (5:30 PM). The LocalBusiness schema form follows this format too. The schema code (JSON-LD) always uses the 24-hour time, as Google expects.' );
									self::row( 'Social profiles (sameAs)', '<textarea name="' . esc_attr( self::name( 'local_sameas' ) ) . '" rows="4">' . esc_textarea( $o['local_sameas'] ) . '</textarea>', 'One URL per line. Leave empty to use the social profiles of the Organization tab.' );
									?>
								</div>

								<!-- WebSite -->
								<div class="sfe-a-panel" data-panel="website">
									<?php
									self::row( 'Site name', self::input( 'site_name', $o['site_name'] ) );
									self::row( 'Alternate name', self::input( 'site_alt_name', $o['site_alt_name'] ), 'Optional. A shorter or alternative name for the site.' );
									self::row(
										'Sitelinks search box',
										'<label class="sfe-switch"><input type="checkbox" name="' . esc_attr( self::name( 'search_action' ) ) . '" value="1"' . checked( $o['search_action'], 1, false ) . '><span class="sfe-switch-ui"></span></label>',
										'Add SearchAction to the WebSite schema (homepage only).'
									);
									?>
								</div>

								<!-- Breadcrumbs -->
								<div class="sfe-a-panel" data-panel="breadcrumbs">
									<?php
									$sw = function ( $field ) use ( $o ) {
										return '<label class="sfe-switch"><input type="checkbox" name="' . esc_attr( self::name( $field ) ) . '" value="1"' . checked( $o[ $field ], 1, false ) . '><span class="sfe-switch-ui"></span></label>';
									};
									self::row( 'Enable Breadcrumb Schema', $sw( 'breadcrumb_enabled' ), 'On: a BreadcrumbList schema with the trail of the page is added to every page of the site automatically. Off: no breadcrumb schema is added by itself. A BreadcrumbList you add yourself (Global Schema, or the Schema Generator of a page) is not affected by this switch.' );
									self::row( 'Show Homepage Link', $sw( 'bc_show_home' ), 'Display the homepage as the first item of the trail.' );
									self::row( 'Homepage Label', self::input( 'bc_home_label', $o['bc_home_label'] ), 'Label used for the homepage item (first item) of the trail.' );
									self::row( 'Homepage Link', self::input( 'bc_home_url', $o['bc_home_url'], 'url' ), 'Link used for the homepage item. Leave empty to use the homepage of the site.' );
									self::row( 'Archive Format', self::input( 'bc_archive_format', $o['bc_archive_format'] ), 'Format of the last item on author and date archives. %s is replaced by the name or the date.' );
									self::row( 'Search Results Format', self::input( 'bc_search_format', $o['bc_search_format'] ), 'Format of the last item on search results pages. %s is replaced by the search term.' );
									self::row( 'Hide Post Title', $sw( 'bc_hide_title' ), 'Leave the title of the current post, page or product out of the trail.' );
									self::row( 'Show Category(s)', $sw( 'bc_show_cats' ), 'If the category is a child category, show all its ancestor categories.' );
									self::row( 'Show Blog Page', $sw( 'bc_show_blog' ), 'Add the blog page to the trail of posts. Only works when a static Posts page is set in Settings > Reading.' );
									?>
								</div>

								<!-- Navigation -->
								<div class="sfe-a-panel" data-panel="navigation">
									<?php
									self::row( 'Enable SiteNavigationElement Schema', $sw( 'sitenav_enabled' ), 'On: the links of your navigation menu are added to every page of the site automatically as SiteNavigationElement schema. Off: no navigation schema is added by itself. A SiteNavigationElement you add yourself on a page is always used instead of the automatic one.' );
									$menus = array( '' => 'Automatic (primary menu)' );
									foreach ( function_exists( 'wp_get_nav_menus' ) ? (array) wp_get_nav_menus() : array() as $nav_menu ) {
										$menus[ (string) $nav_menu->term_id ] = $nav_menu->name;
									}
									self::row( 'Navigation Menu', self::select( self::name( 'sitenav_menu' ), (string) $o['sitenav_menu'], $menus ), 'The menu whose links are used. Automatic picks the primary menu of the theme.' );
									self::row( 'Add Table of Contents to SiteNavigationElement', $sw( 'toc_enabled' ), 'On: the h2 and h3 headings of every post and page are added automatically as a "Table of Contents" SiteNavigationElement. Only headings that have an id (an anchor) are used, because the link points to that id, and a post needs at least 2 of them. Off: no table of contents schema is added by itself.' );
									?>
								</div>

								<!-- Podcast -->
								<div class="sfe-a-panel" data-panel="podcast">
									<?php
									self::row( 'Podcast Name', self::input( 'podcast_name', $o['podcast_name'], 'text', '%sitename%' ), 'Name of the podcast. Variables such as %sitename% work. Variable: %podcast_name%' );
									self::row( 'Podcast Description', '<textarea name="' . esc_attr( self::name( 'podcast_description' ) ) . '" rows="4" placeholder="%sitedesc%">' . esc_textarea( $o['podcast_description'] ) . '</textarea>', 'A plaintext description of the podcast. Variable: %podcast_description%' );
									self::row( 'Owner Name', self::input( 'podcast_owner_name', $o['podcast_owner_name'] ), 'The podcast owner contact name.' );
									self::row( 'Owner Email', self::input( 'podcast_owner_email', $o['podcast_owner_email'], 'email' ), 'The email address of the podcast owner. Please make sure the email address is active and monitored.' );
									self::row( 'Podcast Category', self::select( self::name( 'podcast_category' ), (string) $o['podcast_category'], array_merge( array( '' => 'None' ), array_combine( self::podcast_categories(), self::podcast_categories() ) ) ), 'Select the category that best reflects the content of your show.' );
									self::row( 'Podcast Image', self::input( 'podcast_image', $o['podcast_image'], 'url' ), 'Direct image URL. Min Size: 1400x1400px, Max Size: 3000x3000px. The filesize should not exceed 0.5MB. Variable: %podcast_image%' );
									self::row( 'Tracking Prefix', self::input( 'podcast_tracking', $o['podcast_tracking'], 'url' ), 'Add the tracking prefix provided by your tracking service like Chartable, Podsights, Podtrac, etc.' );
									self::row( 'Is Explicit', $sw( 'podcast_explicit' ), 'Indicates whether the podcast is explicit language or adult content.' );
									self::row( 'Copyright Text', self::input( 'podcast_copyright', $o['podcast_copyright'] ), 'Add copyright details if your show is copyrighted.' );
									?>
								</div>
							</div>
						</div>

						<div class="sfe-a-foot"><?php submit_button( 'Save Changes', 'primary', 'submit', false ); ?></div>
					</div>
				</form>
			</div>

			<!-- Tab 2: Available Schema Types -->
			<div class="sfe-a-tabpane" data-tab="global">
				<div class="sfe-a-card">
					<div class="sfe-a-card-head">
						<h2 class="sfe-a-card-title">Global Schema</h2>
						<p class="sfe-a-card-desc">Create a schema once and use it on many pages. Use Display Conditions to choose where it appears: the entire site, specific archives, or specific post types, categories and tags. A global schema can also add extra properties to the Organization, WebSite, WebPage or Author schema.</p>
					</div>
					<div class="sfe-a-globalbody">
						<div class="sfe-mount sfe-in-settings sfe-in-global" data-kind="global" data-key="all"></div>
					</div>
				</div>
			</div>

			<div class="sfe-a-tabpane" data-tab="types">
				<div class="sfe-a-card">
					<div class="sfe-a-card-head">
						<h2 class="sfe-a-card-title">Available Schema Types</h2>
						<p class="sfe-a-card-desc">Every schema type this plugin supports. Add them to any page, post, product or archive (category, tag...) from the Schema Generator on its edit screen.</p>
					</div>
					<div class="sfe-a-types">
						<?php foreach ( $types as $key => $t ) : ?>
							<div class="sfe-a-type">
								<span class="sfe-a-type-ico"><?php echo self::svg( $key ); // phpcs:ignore ?></span>
								<div><strong><?php echo esc_html( $t['label'] ); ?></strong><em class="sfe-a-badge"><?php echo esc_html( self::where_label( $t['contexts'] ) ); ?></em><span><?php echo esc_html( $descs[ $key ] ?? '' ); ?></span></div>
							</div>
							<?php if ( 'article' === $key ) : ?>
								<div class="sfe-a-type">
									<span class="sfe-a-type-ico"><?php echo self::svg( 'podcast' ); // phpcs:ignore ?></span>
									<div><strong>Speakable Schema</strong><em class="sfe-a-badge">Integrated with Article</em><span>Speakable is integrated into the Article schema, it is not a separate schema type. Turn on "Enable Speakable" in the Article form to add the speakable property (the parts of the page that Google may read aloud) to the Article, Blog Post or News Article.</span></div>
								</div>
							<?php endif; ?>
							<?php if ( 'website' === $key ) : ?>
								<div class="sfe-a-type">
									<span class="sfe-a-type-ico"><?php echo self::svg( 'article' ); // phpcs:ignore ?></span>
									<div><strong>WebPage</strong><em class="sfe-a-badge">Added automatically</em><span>WebPage is added automatically to every post, page, product and archive, so there is nothing to add. It holds the page URL, title and language, and the other schemas of the page point to it. On archive and author pages it is output as a CollectionPage or ProfilePage.</span></div>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
						<div class="sfe-a-type">
							<span class="sfe-a-type-ico"><?php echo self::svg( 'custom' ); // phpcs:ignore ?></span>
							<div><strong>Custom Schema</strong><em class="sfe-a-badge"><?php echo esc_html( self::where_label( array( 'post', 'term' ) ) ); ?></em><span>Paste your own JSON-LD for any schema.org type, such as Review, FAQPage or HowTo.</span></div>
						</div>
					</div>
				</div>
			</div>

			<!-- Custom Schema Templates: saved Custom JSON-LD, listed in the Schema Generator -->
			<div class="sfe-a-tabpane" data-tab="ctemplates">
				<div class="sfe-a-card">
					<div class="sfe-a-card-head">
						<h2 class="sfe-a-card-title">Custom Schema Templates</h2>
						<p class="sfe-a-card-desc">Your saved Custom JSON-LD. Save one with "Save as Template" in the Custom Schema tab of the Schema Generator. Saved templates appear in the Schema Generator under Custom Schema Templates, so you can reuse them on any page.</p>
					</div>
					<div class="sfe-a-globalbody">
						<div class="sfe-mount sfe-in-settings sfe-in-global" data-kind="ctemplates" data-key="all"></div>
					</div>
				</div>
			</div>

			<!-- Tab 3: Variables List -->
			<div class="sfe-a-tabpane" data-tab="variables">
				<div class="sfe-a-card">
					<div class="sfe-a-card-head">
						<h2 class="sfe-a-card-title">Variables List</h2>
						<p class="sfe-a-card-desc">Use these variables in Custom Schema (JSON-LD) and in any schema template field. They are replaced with real page data when the page loads. Click a variable to copy it.</p>
					</div>
					<div class="sfe-a-vars">
						<table>
							<thead><tr><th>Variable</th><th>Description</th><th>Example output</th></tr></thead>
							<tbody>
								<?php foreach ( $vars as $var => $info ) : ?>
									<?php if ( '#' === $var[0] ) : ?>
										<tr class="sfe-a-vargroup"><th colspan="3"><?php echo esc_html( substr( $var, 1 ) ); ?></th></tr>
										<?php continue; ?>
									<?php endif; ?>
									<tr>
										<td><button type="button" class="sfe-a-copy" data-copy="<?php echo esc_attr( $var ); ?>" title="Click to copy"><code><?php echo esc_html( $var ); ?></code></button></td>
										<td><?php echo esc_html( $info[0] ); ?></td>
										<td><span class="sfe-a-example"><?php echo esc_html( $info[1] ); ?></span></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<h3 class="sfe-a-sub">Example</h3>
						<pre class="sfe-a-code">{
  "@type": "Review",
  "name": "%title%",
  "reviewBody": "%excerpt%",
  "datePublished": "%date%",
  "author": { "@type": "Person", "name": "%author%" }
}</pre>
					</div>
				</div>
			</div>

			<!-- Tab 5: Import/Export -->
			<div class="sfe-a-tabpane" data-tab="importexport">
				<?php SFE_Tools::render_tab(); ?>
			</div>

			<!-- Tab 6: Info -->
			<div class="sfe-a-tabpane" data-tab="info">
				<?php self::render_info(); ?>
			</div>
		</div>
		<?php
	}

	/** Info tab: what the plugin does and what to keep in mind. */
	private static function render_info() {
		$features = array(
			array( 'Multiple schemas on one page', 'Add as many schemas as you need to any post, page, product, category, tag, author or archive from one Schema Generator popup. The "Schema in Use" list shows what is on the page, and each schema can be edited or deleted.' ),
			array( 'Works in your editor', 'Gutenberg sidebar panel, Classic editor meta box and Elementor (Page Settings > Schema for Everyone). The same screen is used on category, tag and author edit pages.' ),
			array( 'Auto-filled fields', 'Variables such as %title%, %excerpt%, %image% and %author% are replaced with real page data when the page loads. Empty Description fields use the meta description of the page (%seo_description%, or the excerpt if there is none); the Organization description uses the site tagline. The Article headline, the Product name and the title of HowTo, VideoObject, Review and CollectionPage use the SEO title (%seo_title%, or the page title if there is none); SoftwareApplication and Profile names keep the page title. WooCommerce price, SKU, currency and rating are filled in for products. For anything else, %customfield(name)% reads a custom field of the page (for example %customfield(price)% or %customfield(rating_value)%) in any schema field. There are also variables for the SEO title, description and focus keyword, dates, categories, tags, author, terms, page numbers and Organization details. See the Variables List tab.' ),
			array( 'Schema types', 'Article (Article, Blog Post, News Article), Product, FAQPage, HowTo, Review, SoftwareApplication, VideoObject, Event, Recipe, Service, Music, Book, Job Posting, Course, BreadcrumbList, SiteNavigationElement, CollectionPage, ProfilePage, AboutPage, ContactPage, Organization, WebSite and Custom Schema, where you paste your own JSON-LD.' ),
			array( 'Global Schema and Display Conditions', 'Create a schema once and show it on many pages. Use Include, Exclude, Insert and Custom (Page URL, Page Title or Slug with 12 operators including Regex) to choose where it appears. Insert adds extra properties to the Organization, WebSite, WebPage or Author schema.' ),
			array( 'Archives covered', 'Categories, tags, product categories, author archives, date archives, the search results page, your blog page (Post Archive) and post type archives such as /shop/.' ),
			array( 'One connected graph', 'All schema is printed as a single JSON-LD @graph in the page head. Organization, WebSite, WebPage and Author are shared between schemas and never repeated, so Article, Product and the rest link to each other.' ),
			array( 'Schema Conflict Handle', 'On by default. If another plugin, your theme or a script already outputs the same schema type, only one copy is kept so the page has no duplicate schema. Switch it off in Settings > Conflict Settings.' ),
			array( 'Code Validation', 'Every schema form has a Code Validation tab that shows the generated JSON-LD you can copy, with one-click links to Google Rich Results Test and Schema.org Validator.' ),
			array( 'Custom Schema Templates', 'Click "Save as Template" in the Custom Schema tab to keep your Custom JSON-LD for later. The template is named after its schema type (Review, Review 2...), and you can rename it in the Custom Schema Templates tab. Saved templates are listed below Available Schema Types in the Schema Generator, and in the Custom Schema Templates tab here, where you can search, edit or delete them.' ),
			array( 'Advanced Editor', 'In any schema form (on a post, page, archive or in a Global Schema), click Advanced Editor (bottom left) to see every property as a tree. Add, duplicate or delete properties and property groups, for example an extra property that the form does not have. Click Standard Editor to go back.' ),
			array( 'Import/Export and Reset', 'Back up your data to a .json file, move it to another site, or return the plugin to a fresh-install state.' ),
		);
		$notes = array(
			'Cache: schema is part of the page HTML. If you use a cache plugin or a CDN, purge the cache after you change any schema or setting, or visitors and Google will keep seeing the old version.',
			'Other SEO plugins: if another SEO plugin also outputs schema, turn its schema output off. Schema Conflict Handle removes same-type duplicates, but a single source for each type is always cleaner.',
			'Display Conditions: a more specific rule (a post type, a category, a Custom rule) wins over "Entire site". At the same level, Exclude wins over Include. A Global Schema with no matching Include rule does not appear anywhere.',
			'Custom Schema must be valid JSON-LD. A schema with invalid JSON, or a Custom rule with an invalid Regex, cannot be saved.',
			'Custom Schema Templates are copies: using a template adds its JSON to the page as a normal Custom Schema. Editing or deleting a template later does not change schemas that were already saved on pages. A template is highlighted in the Schema Generator while its JSON is already on that page as a Custom Schema. Template names must be unique, and you can keep up to 100 templates.',
			'FAQPage, HowTo, Review, SoftwareApplication and VideoObject describe content that must be visible on the page. Google shows FAQ rich results only for a limited set of sites and no longer shows HowTo rich results, but the markup is still valid and can help search engines and AI answers understand the page.',
			'Review, VideoObject, Event, Recipe, Service, Music, Book and Job Posting need the right data to be output: a Review needs an item name and a rating between 1 and its best rating, a FAQPage needs at least one complete question and answer, and a HowTo needs at least one step with instructions, an Event needs a name, a start date and a location (a venue or an online link), and a Recipe needs a name and at least one ingredient or step, a Service needs a name, a Music schema needs a name, a Book needs a name and an author, a Job Posting needs a headline, and a Course needs a headline. Without it the schema is left out instead of printing broken markup.',
			'Advanced Editor: it applies to one schema (on a page or archive it is that page only; in a Global Schema it is every page the schema applies to) and replaces what the standard form produces for that schema, so later changes in the standard form do not affect it. Variables such as %title% and %url% still update; any other value you type is fixed text. It is not available for Custom Schema. In a Global Schema the Advanced Editor starts from a sample page of your site, and values that come from that sample page (title, excerpt, author and so on) are turned back into variables, so they follow each page. Use Standard Editor to discard your advanced changes.',
			'Always test important pages with the Google Rich Results Test. Valid schema does not guarantee a rich result, and the markup must match what visitors can actually see on the page.',
			'Import replaces Settings, Archive schemas, Global Schemas and Custom Schema Templates with the ones in the file. Posts, terms and authors are matched by slug, and only the items in the file are changed. Export a backup first.',
			'Reset All Settings cannot be undone. Export a backup first.',
			'Deleting this plugin from the Plugins screen keeps your saved data by default, so nothing is lost if you install it again. For a clean removal, tick "Delete all plugin data when the plugin is deleted" in the Import/Export tab before you delete the plugin.',
		);
		?>
		<div class="sfe-a-card">
			<div class="sfe-a-card-head">
				<h2 class="sfe-a-card-title">Info</h2>
				<p class="sfe-a-card-desc">What Schema for Everyone does, and what to keep in mind while using it.</p>
			</div>
			<div class="sfe-a-info">
				<h3 class="sfe-a-sub">Core features</h3>
				<div class="sfe-a-feats">
					<?php foreach ( $features as $f ) : ?>
						<div class="sfe-a-feat">
							<strong><?php echo esc_html( $f[0] ); ?></strong>
							<span><?php echo esc_html( $f[1] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
				<h3 class="sfe-a-sub">Important notes</h3>
				<ul class="sfe-a-notes">
					<?php foreach ( $notes as $n ) : ?>
						<li><?php echo esc_html( $n ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p class="sfe-a-by">Schema for Everyone v<?php echo esc_html( SFE_VERSION ); ?> by Mahtab Pulok</p>
			</div>
		</div>
		<?php
	}
}
