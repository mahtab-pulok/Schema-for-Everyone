<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST API used by the shared editor UI (Gutenberg, Classic, Elementor, term / user edit screens and Settings).
 *   GET  /sfe/v1/<kind>/<id>   -> saved schemas + template definitions
 *   POST /sfe/v1/<kind>/<id>   -> save schemas
 *   POST /sfe/v1/preview       -> JSON-LD preview for one entry (params: kind, id, schema)
 * kind = post | term | user (numeric id) | archive (id = archive key: author, date, search, pt_<post type>)
 *   GET/POST /sfe/v1/global      -> Global Schema list (entries + display conditions) and the data the conditions UI needs
 *   GET      /sfe/v1/lookup      -> search authors / terms for the conditions UI (type, tax, q)
 *   GET/POST /sfe/v1/ctemplates  and  POST/DELETE /sfe/v1/ctemplates/<id>  -> Custom Schema Templates (see SFE_CTemplates)
 */
class SFE_Rest {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/** @return WP_Post|WP_Term|WP_User|SFE_Archive|null the object, only if the current user may edit it and it is supported */
	private static function load( $kind, $id ) {
		if ( 'global' === $kind ) {
			// only used by the preview endpoint: a sample object is picked there, per schema type
			return current_user_can( 'manage_options' ) ? new SFE_Archive( 'global', home_url( '/' ), 'Sample page' ) : null;
		}
		if ( 'archive' === $kind ) {
			$key = (string) $id;
			if ( ! current_user_can( 'manage_options' ) || ! array_key_exists( $key, SFE_Settings::archive_types() ) ) {
				return null;
			}
			if ( 'author' === $key ) {
				// sample object for the preview (the current user); the saved entries are global
				return SFE_Archive::for_key( 'author', false ) ?: new SFE_Archive( 'author', home_url( '/author/example/' ), 'Example Author' );
			}
			return SFE_Archive::for_key( $key, false );
		}
		$id = (int) $id;
		if ( 'post' === $kind ) {
			$post = get_post( $id );
			return ( $post && current_user_can( 'edit_post', $id ) && array_key_exists( $post->post_type, SFE_Settings::post_types() ) ) ? $post : null;
		}
		if ( 'term' === $kind ) {
			$term = get_term( $id );
			return ( $term instanceof WP_Term && current_user_can( 'edit_term', $id ) && array_key_exists( $term->taxonomy, SFE_Settings::taxonomies() ) ) ? $term : null;
		}
		if ( 'user' === $kind ) {
			$user = get_userdata( $id );
			return ( $user && current_user_can( 'edit_user', $id ) ) ? $user : null;
		}
		return null;
	}

	public static function can_edit( WP_REST_Request $req ) {
		return (bool) self::load( $req['kind'], $req['id'] );
	}

	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	public static function can_use_templates() {
		return current_user_can( 'edit_posts' ) || current_user_can( 'manage_options' );
	}

	/* ----- Custom Schema Templates ----- */
	private static function ct_result( $r ) {
		if ( is_wp_error( $r ) ) {
			return new WP_Error( $r->get_error_code(), $r->get_error_message(), array( 'status' => 400 ) );
		}
		return rest_ensure_response( SFE_CTemplates::payload() );
	}

	public static function ct_list() {
		return rest_ensure_response( SFE_CTemplates::payload() );
	}

	public static function ct_create( WP_REST_Request $req ) {
		return self::ct_result( SFE_CTemplates::create( $req->get_param( 'name' ), $req->get_param( 'json' ) ) );
	}

	public static function ct_update( WP_REST_Request $req ) {
		return self::ct_result( SFE_CTemplates::update( (string) $req['id'], $req->get_param( 'name' ), $req->get_param( 'json' ) ) );
	}

	public static function ct_delete( WP_REST_Request $req ) {
		return self::ct_result( SFE_CTemplates::delete( (string) $req['id'] ) );
	}

	private static function global_payload() {
		$schemas = array();
		foreach ( SFE_Global::all() as $e ) {
			if ( empty( $e['data'] ) ) {
				$e['data'] = new stdClass(); // keep it a JSON object ({}), not an array ([])
			}
			$schemas[] = $e;
		}
		return array(
			'schemas'   => SFE_Templates::display_entries( $schemas ),
			'templates' => SFE_Templates::registry( 'global' ),
			'meta'      => SFE_Global::meta(),
			'permalink' => home_url( '/' ),
		);
	}

	public static function global_get() {
		return rest_ensure_response( self::global_payload() );
	}

	public static function global_save( WP_REST_Request $req ) {
		$clean = SFE_Global::sanitize_list( $req->get_param( 'schemas' ) );
		if ( is_wp_error( $clean ) ) {
			return new WP_Error( $clean->get_error_code(), $clean->get_error_message(), array( 'status' => 400 ) );
		}
		SFE_Global::save( $clean );
		return rest_ensure_response( self::global_payload() );
	}

	/** Search box of the Display Conditions tab: authors or terms of one taxonomy. */
	public static function lookup( WP_REST_Request $req ) {
		$type = (string) $req->get_param( 'type' );
		$q    = sanitize_text_field( (string) $req->get_param( 'q' ) );
		$out  = array();
		if ( 'author' === $type ) {
			$args = array( 'number' => 10, 'fields' => array( 'ID', 'display_name' ), 'orderby' => 'display_name' );
			if ( '' !== $q ) {
				$args['search']         = '*' . $q . '*';
				$args['search_columns'] = array( 'user_login', 'user_nicename', 'display_name' );
			}
			foreach ( get_users( $args ) as $u ) {
				$out[] = array( 'id' => (int) $u->ID, 'label' => $u->display_name );
			}
		} elseif ( 'page' === $type ) {
			$out = self::page_suggestions( sanitize_key( (string) $req->get_param( 'field' ) ), $q );
		} elseif ( 'term' === $type ) {
			$tax = sanitize_key( (string) $req->get_param( 'tax' ) );
			if ( taxonomy_exists( $tax ) ) {
				$terms = get_terms( array( 'taxonomy' => $tax, 'number' => 10, 'hide_empty' => false, 'search' => $q ) );
				if ( is_array( $terms ) ) {
					foreach ( $terms as $t ) {
						$out[] = array( 'id' => (int) $t->term_id, 'label' => $t->name );
					}
				}
			}
		}
		return rest_ensure_response( $out );
	}

	/** Suggestions for a Custom condition: page titles, URLs (path only) or slugs of posts, pages and archives. */
	private static function page_suggestions( $field, $q ) {
		$field = in_array( $field, array( 'url', 'title', 'slug' ), true ) ? $field : 'title';
		$rows  = array(); // [ title, url, slug, note ]
		$posts = get_posts( array(
			'post_type'        => array_keys( SFE_Settings::post_types() ),
			'post_status'      => 'publish',
			's'                => $q,
			'posts_per_page'   => 8,
			'orderby'          => '' === $q ? 'date' : 'relevance',
			'no_found_rows'    => true,
			'suppress_filters' => false,
		) );
		foreach ( $posts as $p ) {
			$rows[] = array( wp_strip_all_tags( get_the_title( $p ) ), get_permalink( $p ), $p->post_name, get_post_type_object( $p->post_type ) ? get_post_type_object( $p->post_type )->labels->singular_name : '' );
		}
		$terms = get_terms( array( 'taxonomy' => array_keys( SFE_Settings::taxonomies() ), 'number' => 4, 'hide_empty' => false, 'search' => $q ) );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				$link = get_term_link( $t );
				$tax  = get_taxonomy( $t->taxonomy );
				$rows[] = array( wp_strip_all_tags( $t->name ), is_wp_error( $link ) ? '' : $link, $t->slug, $tax ? $tax->labels->singular_name : '' );
			}
		}
		$out  = array();
		$seen = array();
		foreach ( $rows as $row ) {
			list( $title, $url, $slug, $note ) = $row;
			$path = (string) wp_parse_url( $url, PHP_URL_PATH );
			$path = '' === $path ? '/' : $path;
			if ( 'title' === $field ) {
				$value = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
				$label = $value;
				$note2 = $note;
			} elseif ( 'url' === $field ) {
				$value = $path;
				$label = $path;
				$note2 = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
			} else {
				$value = $slug;
				$label = $slug;
				$note2 = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
			}
			if ( '' === $value || isset( $seen[ $value ] ) ) {
				continue;
			}
			$seen[ $value ] = true;
			$out[]          = array( 'value' => $value, 'label' => $label, 'note' => $note2 );
		}
		return array_slice( $out, 0, 10 );
	}

	public static function routes() {
		register_rest_route( 'sfe/v1', '/(?P<kind>post|term|user|archive)/(?P<id>[A-Za-z0-9_-]+)', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'save' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
			),
		) );
		register_rest_route( 'sfe/v1', '/(?P<kind>post|term|user|archive)/(?P<id>[A-Za-z0-9_-]+)/globals', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'globals_off' ),
			'permission_callback' => array( __CLASS__, 'can_edit' ),
		) );
		register_rest_route( 'sfe/v1', '/global', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'global_get' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'global_save' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			),
		) );
		register_rest_route( 'sfe/v1', '/ctemplates', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'ct_list' ),
				'permission_callback' => array( __CLASS__, 'can_use_templates' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'ct_create' ),
				'permission_callback' => array( __CLASS__, 'can_use_templates' ),
			),
		) );
		register_rest_route( 'sfe/v1', '/ctemplates/(?P<id>[A-Za-z0-9_-]+)', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'ct_update' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'ct_delete' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			),
		) );
		register_rest_route( 'sfe/v1', '/lookup', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'lookup' ),
			'permission_callback' => array( __CLASS__, 'can_manage' ),
		) );
		register_rest_route( 'sfe/v1', '/preview', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'preview' ),
			'permission_callback' => function ( WP_REST_Request $req ) {
				return (bool) self::load( (string) $req->get_param( 'kind' ), $req->get_param( 'id' ) );
			},
		) );
	}

	private static function permalink( $obj ) {
		if ( $obj instanceof WP_Post ) {
			return get_permalink( $obj );
		}
		return SFE_Templates::ctx_url( $obj );
	}

	/** Storage id: post ID, term ID, user ID or archive key. */
	private static function object_id( $kind, $obj, $id ) {
		if ( 'archive' === $kind ) {
			return (string) $id;
		}
		if ( $obj instanceof WP_Term ) {
			return $obj->term_id;
		}
		return $obj->ID;
	}

	/**
	 * Which templates an object may use: the key of its archive for an archive, the archive key of the Posts page / Shop page for
	 * that page (so that it can use CollectionPage like its archive), '' for anything else.
	 */
	private static function registry_key( $kind, $obj, $id ) {
		if ( 'archive' === $kind ) {
			return (string) $id;
		}
		return ( 'post' === $kind && $obj instanceof WP_Post ) ? SFE_Settings::archive_key_for_page( $obj->ID ) : '';
	}

	private static function payload( $kind, $obj, $id ) {
		$oid     = self::object_id( $kind, $obj, $id );
		$key     = 'archive' === $kind ? (string) $id : '';
		$saved   = SFE_Templates::get_saved( $oid, $kind );
		$reg     = SFE_Templates::registry( $kind, self::registry_key( $kind, $obj, $id ) );
		$schemas = $saved;
		if ( null === $saved ) {
			// Nothing saved yet: show the default schema as a normal entry in "Schema in Use",
			// so it can be edited or deleted like any other schema.
			$schemas = array();
			foreach ( SFE_Templates::default_entries( $kind, $obj, $key ) as $entry ) {
				if ( isset( $reg[ $entry['type'] ] ) ) {
					if ( empty( $entry['data'] ) ) {
						$entry['data'] = new stdClass(); // keep it a JSON object ({}), not an array ([])
					}
					$schemas[] = $entry;
				}
			}
		}
		$own_off = SFE_Global::off_get( $kind, $oid );
		return array(
			'schemas'    => SFE_Templates::display_entries( $schemas ),
			'has_saved'  => null !== $saved,
			'templates'  => $reg,
			'permalink'  => self::permalink( $obj ),
			// global schemas that apply here ("Global Templates in Use"), and which of them are switched off on this page
			'globals'    => SFE_Global::in_use( $kind, $obj, $key, SFE_Global::off_for( $kind, $oid ) ),
			'globals_off' => $own_off,
			'can_global' => current_user_can( 'manage_options' ),
		);
	}

	public static function get( WP_REST_Request $req ) {
		return rest_ensure_response( self::payload( $req['kind'], self::load( $req['kind'], $req['id'] ), $req['id'] ) );
	}

	/** Switch global schemas off / on for this one object. Body: { off: [ids] } */
	public static function globals_off( WP_REST_Request $req ) {
		$kind = $req['kind'];
		$obj  = self::load( $kind, $req['id'] );
		$ids  = $req->get_param( 'off' );
		SFE_Global::off_set( $kind, self::object_id( $kind, $obj, $req['id'] ), is_array( $ids ) ? $ids : array() );
		return rest_ensure_response( self::payload( $kind, $obj, $req['id'] ) );
	}

	public static function save( WP_REST_Request $req ) {
		$kind    = $req['kind'];
		$obj     = self::load( $kind, $req['id'] );
		$key     = self::registry_key( $kind, $obj, $req['id'] );
		$schemas = $req->get_param( 'schemas' );
		if ( ! is_array( $schemas ) ) {
			return new WP_Error( 'sfe_bad', 'schemas missing', array( 'status' => 400 ) );
		}
		$clean = array();
		foreach ( $schemas as $entry ) {
			$e = SFE_Templates::sanitize_entry( $entry, $kind, $key );
			if ( is_wp_error( $e ) ) {
				return new WP_Error( $e->get_error_code(), $e->get_error_message(), array( 'status' => 400 ) );
			}
			$clean[] = $e;
		}
		SFE_Templates::save( self::object_id( $kind, $obj, $req['id'] ), $clean, $kind );
		return rest_ensure_response( self::payload( $kind, $obj, $req['id'] ) );
	}

	public static function preview( WP_REST_Request $req ) {
		$kind  = (string) $req->get_param( 'kind' );
		$obj   = self::load( $kind, $req->get_param( 'id' ) );
		$key   = self::registry_key( $kind, $obj, $req->get_param( 'id' ) );
		$entry = SFE_Templates::sanitize_entry( $req->get_param( 'schema' ), $kind, $key );
		if ( is_wp_error( $entry ) ) {
			return new WP_Error( $entry->get_error_code(), $entry->get_error_message(), array( 'status' => 400 ) );
		}
		// the Posts page and the Shop page are printed as their archive, so their preview is built against that archive too
		if ( 'post' === $kind && '' !== $key ) {
			$arch = SFE_Archive::for_key( $key, false );
			if ( $arch ) {
				$obj = $arch;
			}
		}
		// a Global Schema has no page of its own: a sample page of the site stands in for it
		if ( 'global' === $kind ) {
			$obj = SFE_Global::sample_object( $entry['type'] );
		}
		// Advanced Editor: the property tree it starts from
		if ( $req->get_param( 'skeleton' ) && 'custom' !== $entry['type'] ) {
			$node = SFE_Templates::skeleton( $entry, $obj, 'global' === $kind );
			return rest_ensure_response( array( 'node' => $node ? $node : new stdClass() ) );
		}
		$nodes = SFE_Templates::build_entry( $entry, $obj, 0 );
		// an All in One List page Carousel lists the other schemas of its page: the saved ones stand in for them here
		if ( $nodes && $obj instanceof WP_Post && false !== strpos( (string) wp_json_encode( $nodes ), SFE_Templates::PAGE_MARKER ) ) {
			$mine   = array_column( $nodes, '@id' );
			$others = array();
			$saved  = SFE_Templates::get_saved( $obj->ID, 'post' );
			if ( null === $saved ) {
				$saved = SFE_Templates::default_entries( 'post', $obj, '' );
			}
			foreach ( array_values( (array) $saved ) as $i => $e ) {
				if ( is_array( $e ) && ( $e['id'] ?? '' ) !== ( $entry['id'] ?? '' ) && 'carousel' !== ( $e['type'] ?? '' ) ) {
					foreach ( (array) SFE_Templates::build_entry( $e, $obj, $i + 1 ) as $other ) {
						$others[] = $other;
					}
				}
			}
			$nodes = array_values( array_filter( SFE_Templates::resolve_page_items( array_merge( $others, $nodes ) ), function ( $n ) use ( $mine ) {
				return in_array( $n['@id'] ?? '', $mine, true );
			} ) );
		}
		if ( ! $nodes ) {
			return rest_ensure_response( array( 'json' => '' ) );
		}
		$doc   = array( '@context' => 'https://schema.org' );
		if ( count( $nodes ) === 1 ) {
			$doc += $nodes[0];
		} else {
			$doc['@graph'] = $nodes;
		}
		return rest_ensure_response( array( 'json' => wp_json_encode( $doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) );
	}
}
