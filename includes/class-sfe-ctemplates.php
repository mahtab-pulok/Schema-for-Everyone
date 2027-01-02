<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom Schema Templates: custom JSON-LD saved once under a name, to be reused on any page from the Schema Generator.
 *
 *   option sfe_custom_templates = [ { id, name, json, created }, ... ]
 *
 * A template is only text. Using one copies its JSON into a normal Custom Schema entry on the page,
 * which is sanitized and validated exactly like any other Custom Schema.
 *
 *   GET    /sfe/v1/ctemplates        list                 (anyone who can edit posts)
 *   POST   /sfe/v1/ctemplates        create { name, json } (anyone who can edit posts)
 *   POST   /sfe/v1/ctemplates/<id>   update { name, json } (Settings access)
 *   DELETE /sfe/v1/ctemplates/<id>   delete               (Settings access)
 */
class SFE_CTemplates {

	const OPTION   = 'sfe_custom_templates';
	const MAX      = 100;   // templates
	const MAX_NAME = 80;    // characters
	const MAX_JSON = 60000; // characters

	/** @return array[] list of { id, name, json, created } */
	public static function all() {
		$list = get_option( self::OPTION, array() );
		if ( ! is_array( $list ) ) {
			return array();
		}
		$out = array();
		foreach ( $list as $t ) {
			if ( is_array( $t ) && ! empty( $t['id'] ) && isset( $t['name'], $t['json'] ) ) {
				$out[] = array(
					'id'      => (string) $t['id'],
					'name'    => (string) $t['name'],
					'json'    => (string) $t['json'],
					'created' => (int) ( $t['created'] ?? 0 ),
				);
			}
		}
		return $out;
	}

	public static function save( array $list ) {
		update_option( self::OPTION, array_values( $list ), false );
	}

	/** A name, or a WP_Error when it is empty / too long / used by another template. */
	public static function clean_name( $name, array $list, $self_id = '' ) {
		$name = trim( preg_replace( '/\s+/', ' ', sanitize_text_field( (string) $name ) ) );
		if ( '' === $name ) {
			return new WP_Error( 'sfe_tpl_name', 'Enter a name for the template.' );
		}
		if ( function_exists( 'mb_strlen' ) ? mb_strlen( $name ) > self::MAX_NAME : strlen( $name ) > self::MAX_NAME ) {
			return new WP_Error( 'sfe_tpl_name', 'The name can have at most ' . self::MAX_NAME . ' characters.' );
		}
		foreach ( $list as $t ) {
			if ( $t['id'] !== $self_id && 0 === strcasecmp( $t['name'], $name ) ) {
				return new WP_Error( 'sfe_tpl_name', 'A template named "' . $name . '" already exists. Use another name.' );
			}
		}
		return $name;
	}

	/** The JSON text (script tags removed), or a WP_Error when it is empty, too long or not valid JSON-LD. */
	public static function clean_json( $raw ) {
		$parsed = SFE_Templates::parse_custom( $raw );
		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}
		if ( strlen( $parsed[0] ) > self::MAX_JSON ) {
			return new WP_Error( 'sfe_tpl_json', 'The JSON is too long for a template (limit ' . self::MAX_JSON . ' characters).' );
		}
		if ( ! array_filter( SFE_Templates::custom_nodes( $parsed[1] ) ) ) {
			return new WP_Error( 'sfe_tpl_json', 'The JSON has no schema object in it.' );
		}
		return $parsed[0];
	}

	/** The schema type(s) in a template's JSON, for the table: "Review", "Article, FAQPage". */
	public static function types_of( $json ) {
		$parsed = SFE_Templates::parse_custom( $json );
		if ( is_wp_error( $parsed ) ) {
			return '';
		}
		$types = array();
		foreach ( SFE_Templates::custom_nodes( $parsed[1] ) as $node ) {
			if ( isset( $node['@type'] ) ) {
				foreach ( (array) $node['@type'] as $t ) {
					$t = sanitize_text_field( (string) $t );
					if ( '' !== $t && ! in_array( $t, $types, true ) ) {
						$types[] = $t;
					}
				}
			}
		}
		return implode( ', ', array_slice( $types, 0, 4 ) );
	}

	/** "Review", or "Review 2", "Review 3"... when that name is taken. Falls back to "Custom Schema". */
	public static function auto_name( $json, array $list ) {
		$types = explode( ', ', self::types_of( $json ) );
		$base  = '' !== $types[0] ? $types[0] : 'Custom Schema';
		$base  = function_exists( 'mb_substr' ) ? mb_substr( $base, 0, self::MAX_NAME - 6 ) : substr( $base, 0, self::MAX_NAME - 6 );
		$taken = array();
		foreach ( $list as $t ) {
			$taken[ strtolower( $t['name'] ) ] = true;
		}
		$name = $base;
		for ( $i = 2; isset( $taken[ strtolower( $name ) ] ); $i++ ) {
			$name = $base . ' ' . $i;
		}
		return $name;
	}

	/** What the REST API returns for the list. */
	public static function payload() {
		$out = array();
		foreach ( self::all() as $t ) {
			$t['type'] = self::types_of( $t['json'] );
			$out[]     = $t;
		}
		return array( 'templates' => $out );
	}

	public static function create( $name, $json ) {
		$list = self::all();
		if ( count( $list ) >= self::MAX ) {
			return new WP_Error( 'sfe_tpl_max', 'You can keep up to ' . self::MAX . ' custom schema templates. Delete one first.' );
		}
		$json = self::clean_json( $json );
		if ( is_wp_error( $json ) ) {
			return $json;
		}
		// no name given (the "Save as Template" button): name it after the schema type, like a saved schema
		$name = '' === trim( (string) $name ) ? self::auto_name( $json, $list ) : self::clean_name( $name, $list );
		if ( is_wp_error( $name ) ) {
			return $name;
		}
		$list[] = array( 'id' => 't' . wp_generate_password( 9, false ), 'name' => $name, 'json' => $json, 'created' => time() );
		self::save( $list );
		return true;
	}

	public static function update( $id, $name, $json ) {
		$list = self::all();
		$pos  = null;
		foreach ( $list as $i => $t ) {
			if ( $t['id'] === $id ) {
				$pos = $i;
			}
		}
		if ( null === $pos ) {
			return new WP_Error( 'sfe_tpl_gone', 'This template no longer exists.' );
		}
		$name = self::clean_name( $name, $list, $id );
		if ( is_wp_error( $name ) ) {
			return $name;
		}
		$json = self::clean_json( $json );
		if ( is_wp_error( $json ) ) {
			return $json;
		}
		$list[ $pos ]['name'] = $name;
		$list[ $pos ]['json'] = $json;
		self::save( $list );
		return true;
	}

	public static function delete( $id ) {
		$list = self::all();
		$left = array_values( array_filter( $list, function ( $t ) use ( $id ) {
			return $t['id'] !== $id;
		} ) );
		if ( count( $left ) === count( $list ) ) {
			return new WP_Error( 'sfe_tpl_gone', 'This template no longer exists.' );
		}
		self::save( $left );
		return true;
	}

	/** Import: keep only valid templates, with clean names, at most MAX. @return array[] */
	public static function sanitize_list( $in ) {
		$out = array();
		if ( ! is_array( $in ) ) {
			return $out;
		}
		foreach ( $in as $t ) {
			if ( ! is_array( $t ) || count( $out ) >= self::MAX ) {
				continue;
			}
			$name = self::clean_name( $t['name'] ?? '', $out );
			$json = self::clean_json( $t['json'] ?? '' );
			if ( is_wp_error( $name ) || is_wp_error( $json ) ) {
				continue;
			}
			$id    = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $t['id'] ?? '' ) );
			$out[] = array(
				'id'      => '' !== $id ? $id : 't' . wp_generate_password( 9, false ),
				'name'    => $name,
				'json'    => $json,
				'created' => max( 0, (int) ( $t['created'] ?? 0 ) ) ?: time(),
			);
		}
		return $out;
	}
}
