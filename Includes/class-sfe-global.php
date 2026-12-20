<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Global Schema: schemas that are not tied to one page but applied by "Display Conditions".
 *
 * Every global schema is a normal entry ({id,type,name,data}) plus a list of condition rows:
 *   include / exclude : target = entire | archive | singular  (+ sub, tax, value)
 *   insert            : where  = publisher | website | webpage | author | custom (+ schema_type)
 *
 * Rules:
 *   - Exclude beats Include.
 *   - Archive / Singular rows beat the Entire Site row.
 *   - A schema without insert rows is added to the page as its own node.
 *   - A schema with insert rows is not added; its properties are merged into the chosen existing node.
 *     Its include / exclude rows (if any) still decide on which pages it runs (none = every page).
 */
class SFE_Global {

	const OPTION   = 'sfe_global_schemas';
	const MAX_ROWS = 30;

	/* ------------------------------------------------------------------ storage */

	/** @return array list of entries, each with a 'conditions' list */
	public static function all() {
		$list = get_option( self::OPTION, array() );
		if ( ! is_array( $list ) ) {
			return array();
		}
		$out = array();
		foreach ( $list as $e ) {
			$e = SFE_Templates::migrate_entry( $e );
			if ( is_array( $e ) && ! empty( $e['type'] ) ) {
				$e['conditions'] = isset( $e['conditions'] ) && is_array( $e['conditions'] ) ? array_values( $e['conditions'] ) : array();
				$out[]           = $e;
			}
		}
		return $out;
	}

	public static function save( array $list ) {
		update_option( self::OPTION, array_values( $list ), false );
	}

	/* ------------------------------------------------------------------ editor data */

	/** Labels and relations the Display Conditions UI needs. */
	public static function meta() {
		$post_types = array();
		$objs       = get_post_types( array( 'public' => true ), 'objects' );
		unset( $objs['attachment'] );
		foreach ( $objs as $slug => $o ) {
			$post_types[ $slug ] = $o->labels->singular_name;
		}

		$taxonomies = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $slug => $o ) {
			$taxonomies[ $slug ] = $o->labels->name;
		}

		$pt_taxes = array();
		foreach ( $post_types as $slug => $label ) {
			$names = array();
			foreach ( (array) get_object_taxonomies( $slug, 'names' ) as $t ) {
				if ( isset( $taxonomies[ $t ] ) ) {
					$names[] = $t;
				}
			}
			$pt_taxes[ $slug ] = $names;
		}

		$archives = array(
			array( 'all', 'All Archives' ),
			array( 'author', 'Author' ),
			array( 'date', 'Date' ),
			array( 'search', 'Search' ),
			array( 'blog', 'Post Archive (' . SFE_Settings::blog_path() . ')' ),
		);
		foreach ( $taxonomies as $slug => $label ) {
			$archives[] = array( 'tax:' . $slug, $label );
		}
		foreach ( get_post_types( array( 'public' => true, 'has_archive' => true ), 'objects' ) as $slug => $o ) {
			if ( 'attachment' !== $slug ) {
				$archives[] = array( 'pt:' . $slug, SFE_Settings::pt_archive_label( $o ) );
			}
		}

		return array(
			'post_types' => $post_types,
			'taxonomies' => $taxonomies,
			'pt_taxes'   => $pt_taxes,
			'archives'   => $archives,
		);
	}

	/* ------------------------------------------------------------------ sanitizing */

	public static function sanitize_conditions( $rows ) {
		if ( ! is_array( $rows ) ) {
			return array();
		}
		$meta     = self::meta();
		$archives = array();
		foreach ( $meta['archives'] as $a ) {
			$archives[] = $a[0];
		}
		$clean = array();

		foreach ( array_slice( array_values( $rows ), 0, self::MAX_ROWS ) as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$action = isset( $r['action'] ) && in_array( $r['action'], array( 'include', 'exclude', 'insert', 'custom' ), true ) ? $r['action'] : 'include';

			if ( 'custom' === $action ) {
				$field = isset( $r['field'] ) && in_array( $r['field'], array( 'url', 'title', 'slug' ), true ) ? $r['field'] : 'url';
				$op    = isset( $r['op'] ) && is_string( $r['op'] ) && isset( self::operators()[ $r['op'] ] ) ? $r['op'] : 'contains';
				$value = trim( mb_substr( sanitize_textarea_field( (string) ( $r['value'] ?? '' ) ), 0, 500 ) );
				if ( '' === $value ) {
					continue; // a Custom rule without a value matches nothing: leave it out
				}
				if ( in_array( $op, array( 'regex', 'not_regex' ), true ) && ! self::regex_ok( $value ) ) {
					return new WP_Error( 'sfe_bad_regex', 'The regular expression "' . $value . '" in a Custom condition is not valid.' );
				}
				$clean[] = array( 'action' => 'custom', 'field' => $field, 'op' => $op, 'value' => $value );
				continue;
			}

			if ( 'insert' === $action ) {
				$where = isset( $r['where'] ) && in_array( $r['where'], array( 'publisher', 'website', 'webpage', 'author', 'custom' ), true ) ? $r['where'] : 'publisher';
				$row   = array( 'action' => 'insert', 'where' => $where );
				if ( 'custom' === $where ) {
					$row['schema_type'] = substr( preg_replace( '/[^A-Za-z0-9_]/', '', (string) ( $r['schema_type'] ?? '' ) ), 0, 60 );
				}
				$clean[] = $row;
				continue;
			}

			$target = isset( $r['target'] ) && in_array( $r['target'], array( 'entire', 'archive', 'singular' ), true ) ? $r['target'] : 'entire';
			$row    = array( 'action' => $action, 'target' => $target );

			if ( 'archive' === $target ) {
				$sub        = (string) ( $r['sub'] ?? 'all' );
				$sub        = in_array( $sub, $archives, true ) ? $sub : 'all';
				$row['sub'] = $sub;
				if ( 'author' === $sub || 0 === strpos( $sub, 'tax:' ) ) {
					$row['value']       = max( 0, (int) ( $r['value'] ?? 0 ) );
					$row['value_label'] = $row['value'] ? mb_substr( sanitize_text_field( (string) ( $r['value_label'] ?? '' ) ), 0, 120 ) : '';
				}
			} elseif ( 'singular' === $target ) {
				$sub        = (string) ( $r['sub'] ?? 'all' );
				$sub        = ( 'all' === $sub || isset( $meta['post_types'][ $sub ] ) ) ? $sub : 'all';
				$tax        = (string) ( $r['tax'] ?? 'all' );
				$allowed    = 'all' === $sub ? array() : $meta['pt_taxes'][ $sub ];
				$tax        = in_array( $tax, $allowed, true ) ? $tax : 'all';
				$row['sub'] = $sub;
				$row['tax'] = $tax;
				if ( 'all' !== $tax ) {
					$row['value']       = max( 0, (int) ( $r['value'] ?? 0 ) );
					$row['value_label'] = $row['value'] ? mb_substr( sanitize_text_field( (string) ( $r['value_label'] ?? '' ) ), 0, 120 ) : '';
				}
			}
			$clean[] = $row;
		}
		return $clean;
	}

	/** @return array|WP_Error list of clean entries */
	public static function sanitize_list( $schemas ) {
		if ( ! is_array( $schemas ) ) {
			return new WP_Error( 'sfe_bad', 'schemas missing' );
		}
		$out = array();
		foreach ( $schemas as $entry ) {
			$e = SFE_Templates::sanitize_entry( $entry, 'global' );
			if ( is_wp_error( $e ) ) {
				return $e;
			}
			$conds = self::sanitize_conditions( is_array( $entry ) ? ( $entry['conditions'] ?? array() ) : array() );
			if ( is_wp_error( $conds ) ) {
				return $conds;
			}
			$e['conditions'] = $conds;
			$out[]           = $e;
		}
		return $out;
	}

	/* ------------------------------------------------------------------ matching */

	/* ------------------------------------------------------------------ Custom condition (URL / title / slug) */

	public static function operators() {
		return array(
			'equals'       => 'Equals',
			'contains'     => 'Contains',
			'contains_any' => 'Contains Any',
			'starts_with'  => 'Starts With',
			'ends_with'    => 'Ends With',
			'regex'        => 'Regex',
			'matches'      => 'Matches',
			'matches_any'  => 'Matches Any',
			'not_equals'   => 'Do not Equals',
			'not_contains' => 'Do not Contains',
			'not_regex'    => 'Do not Match Regex',
			'not_matches'  => 'Do not Match',
		);
	}

	private static function regex_pattern( $p ) {
		return '~' . str_replace( '~', '\~', $p ) . '~iu';
	}

	public static function regex_ok( $p ) {
		return false !== @preg_match( self::regex_pattern( $p ), '' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/** Several values in one box are separated by commas or new lines. */
	private static function split_values( $v ) {
		$list = preg_split( '/[,\r\n]+/', (string) $v );
		$list = array_values( array_filter( array_map( 'trim', $list ), 'strlen' ) );
		return array_slice( $list, 0, 20 );
	}

	/** "Matches": * is any text, ? is any single character (not case sensitive). */
	private static function wildcard( $pattern, $text ) {
		$re = '~^' . str_replace( array( '\*', '\?' ), array( '.*', '.' ), preg_quote( $pattern, '~' ) ) . '$~iu';
		return 1 === @preg_match( $re, $text ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/** Does one text (or the URL in its full and path-only form) satisfy the positive form of an operator? */
	private static function positive_test( $op, $field, array $hay, $value ) {
		$values = in_array( $op, array( 'contains_any', 'matches_any' ), true ) ? self::split_values( $value ) : array( trim( (string) $value ) );
		if ( 'url' === $field ) { // "/about" and "/about/" are the same page
			$more = array();
			foreach ( $hay as $h ) {
				$more[] = rtrim( $h, '/' );
			}
			$hay = array_values( array_unique( array_merge( $hay, $more ) ) );
			if ( in_array( $op, array( 'equals', 'ends_with', 'matches', 'matches_any' ), true ) ) {
				$vm = array();
				foreach ( $values as $v ) {
					$vm[] = $v;
					if ( '/' !== $v && '' !== rtrim( $v, '/' ) ) {
						$vm[] = rtrim( $v, '/' );
					}
				}
				$values = array_values( array_unique( $vm ) );
			}
		}
		// mbstring is optional on some servers (WordPress itself only fills in mb_substr and mb_strlen)
		$lower = function_exists( 'mb_strtolower' ) ? 'mb_strtolower' : 'strtolower';
		$pos   = function_exists( 'mb_strpos' ) ? 'mb_strpos' : 'strpos';
		foreach ( $hay as $h ) {
			$hl = $lower( $h );
			foreach ( $values as $v ) {
				if ( '' === $v ) {
					continue;
				}
				$vl = $lower( $v );
				switch ( $op ) {
					case 'equals':
						$ok = $hl === $vl;
						break;
					case 'contains':
					case 'contains_any':
						$ok = false !== $pos( $hl, $vl );
						break;
					case 'starts_with':
						$ok = 0 === $pos( $hl, $vl );
						break;
					case 'ends_with':
						$ok = mb_substr( $hl, -mb_strlen( $vl ) ) === $vl;
						break;
					case 'regex':
						$ok = 1 === @preg_match( self::regex_pattern( $v ), $h ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
						break;
					case 'matches':
					case 'matches_any':
						$ok = self::wildcard( $v, $h );
						break;
					default:
						$ok = false;
				}
				if ( $ok ) {
					return true;
				}
			}
		}
		return false;
	}

	private static function custom_matches( $c, $ctx ) {
		if ( ! $ctx['entire'] ) {
			return false; // never on a 404 page, like Entire Site
		}
		$field = $c['field'] ?? 'url';
		$op    = $c['op'] ?? 'contains';
		$text  = (string) ( $ctx[ $field ] ?? '' );
		if ( 'url' === $field ) {
			$path = (string) wp_parse_url( $text, PHP_URL_PATH );
			$hay  = array_values( array_unique( array( $text, '' === $path ? '/' : $path ) ) );
		} else {
			$hay = array( $text );
		}
		$base = 0 === strpos( $op, 'not_' ) ? substr( $op, 4 ) : $op;
		if ( 'not_matches' === $op ) {
			$base = 'matches';
		}
		$hit = self::positive_test( $base, $field, $hay, (string) ( $c['value'] ?? '' ) );
		return 0 === strpos( $op, 'not_' ) ? ! $hit : $hit;
	}

	private static function request_url() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$path = preg_replace( '#/page/\d+/?$#', '/', $path );
		$host = isset( $_SERVER['HTTP_HOST'] ) ? (string) wp_unslash( $_SERVER['HTTP_HOST'] ) : (string) wp_parse_url( home_url(), PHP_URL_HOST ); // phpcs:ignore
		return set_url_scheme( 'http://' . $host . $path );
	}

	private static function slug_of_url( $url ) {
		$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		return '' === $path ? '' : basename( $path );
	}

	private static function plain( $s ) {
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	private static function term_url( $term ) {
		$u = get_term_link( $term );
		return is_wp_error( $u ) ? '' : (string) $u;
	}

	/**
	 * A "context" says what kind of page we are on. It is built from the live request (front end)
	 * or from the object being edited (post, term, user, archive), so the same rules decide both
	 * where a schema is printed and what the editor lists under "Global Templates in Use".
	 */
	private static function blank_context() {
		return array(
			'entire'    => true,
			'archive'   => false,
			'kind'      => '', // author | date | search | tax | pt
			'author_id' => 0,
			'tax'       => '',
			'term_id'   => 0,
			'pt'        => '',
			'singular'  => false,
			'post_type' => '',
			'has_term'  => null, // callable( $taxonomy, $term_id_or_0 )
			'url'       => '',
			'title'     => '',
			'slug'      => '',
		);
	}

	public static function live_context() {
		$c           = self::blank_context();
		$c['entire'] = ! is_404();

		if ( is_author() ) {
			$c['archive']   = true;
			$c['kind']      = 'author';
			$c['author_id'] = (int) get_queried_object_id();
			$u              = get_userdata( $c['author_id'] );
			if ( $u ) {
				$c['url']   = get_author_posts_url( $u->ID );
				$c['title'] = self::plain( $u->display_name );
				$c['slug']  = $u->user_nicename;
			}
		} elseif ( is_date() ) {
			$c['archive'] = true;
			$c['kind']    = 'date';
			$c['title']   = self::plain( get_the_archive_title() );
		} elseif ( is_search() ) {
			$c['archive'] = true;
			$c['kind']    = 'search';
			$c['title']   = 'Search results for "' . get_search_query( false ) . '"';
		} elseif ( is_post_type_archive() ) {
			$pt           = get_query_var( 'post_type' );
			$c['archive'] = true;
			$c['kind']    = 'pt';
			$c['pt']      = is_array( $pt ) ? (string) reset( $pt ) : (string) $pt;
			$c['url']     = (string) get_post_type_archive_link( $c['pt'] );
			$c['title']   = self::plain( post_type_archive_title( '', false ) );
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$o = get_queried_object();
			if ( $o instanceof WP_Term ) {
				$c['archive'] = true;
				$c['kind']    = 'tax';
				$c['tax']     = $o->taxonomy;
				$c['term_id'] = (int) $o->term_id;
				$c['url']     = self::term_url( $o );
				$c['title']   = self::plain( $o->name );
				$c['slug']    = $o->slug;
			}
		} elseif ( is_singular() ) {
			$p = get_queried_object();
			if ( $p instanceof WP_Post ) {
				$c['singular']  = true;
				$c['post_type'] = $p->post_type;
				$c['has_term']  = function ( $tax, $val ) use ( $p ) {
					return has_term( $val ? $val : '', $tax, $p );
				};
				$c['url']       = (string) get_permalink( $p );
				$c['title']     = self::plain( get_the_title( $p ) );
				$c['slug']      = $p->post_name;
			}
		} elseif ( is_home() && ! is_front_page() ) { // the Posts page (Settings > Reading)
			$pid          = (int) get_option( 'page_for_posts' );
			$c['archive'] = true;
			$c['kind']    = 'blog';
			if ( $pid ) {
				$c['url']   = (string) get_permalink( $pid );
				$c['title'] = self::plain( get_the_title( $pid ) );
				$c['slug']  = (string) get_post_field( 'post_name', $pid );
			}
		}
		if ( '' === $c['url'] ) {
			$c['url'] = self::request_url();
		}
		if ( '' === $c['slug'] ) {
			$c['slug'] = self::slug_of_url( $c['url'] );
		}
		if ( '' === $c['title'] && ( is_front_page() || is_home() ) ) {
			$c['title'] = self::plain( get_bloginfo( 'name' ) );
		}
		return $c;
	}

	/** Context of the object an editor is looking at. $key is the archive key for kind "archive". */
	public static function object_context( $kind, $obj, $key = '' ) {
		$c = self::blank_context();
		if ( 'post' === $kind && $obj instanceof WP_Post ) {
			$c['singular']  = true;
			$c['post_type'] = $obj->post_type;
			$c['has_term']  = function ( $tax, $val ) use ( $obj ) {
				return has_term( $val ? $val : '', $tax, $obj );
			};
			$c['url']   = (string) get_permalink( $obj );
			$c['title'] = self::plain( get_the_title( $obj ) );
			$c['slug']  = (string) $obj->post_name;
		} elseif ( 'term' === $kind && $obj instanceof WP_Term ) {
			$c['archive'] = true;
			$c['kind']    = 'tax';
			$c['tax']     = $obj->taxonomy;
			$c['term_id'] = (int) $obj->term_id;
			$c['url']     = self::term_url( $obj );
			$c['title']   = self::plain( $obj->name );
			$c['slug']    = $obj->slug;
		} elseif ( 'user' === $kind && $obj instanceof WP_User ) {
			$c['archive']   = true;
			$c['kind']      = 'author';
			$c['author_id'] = (int) $obj->ID;
			$c['url']       = get_author_posts_url( $obj->ID );
			$c['title']     = self::plain( $obj->display_name );
			$c['slug']      = $obj->user_nicename;
		} elseif ( 'archive' === $kind ) {
			$c['archive'] = true;
			if ( is_object( $obj ) && isset( $obj->url ) ) {
				$c['url']   = (string) $obj->url;
				$c['title'] = self::plain( $obj->title ?? '' );
			}
			if ( 'author' === $key ) {
				$c['kind'] = 'author'; // the general author archive setting: author rows "All" match, a named author does not
			} elseif ( 'date' === $key || 'search' === $key || 'blog' === $key ) {
				$c['kind'] = $key;
			} elseif ( 0 === strpos( $key, 'pt_' ) ) {
				$c['kind'] = 'pt';
				$c['pt']   = substr( $key, 3 );
			}
		}
		if ( 'archive' === $kind && '' === $c['slug'] ) {
			$c['slug'] = self::slug_of_url( $c['url'] );
		}
		return $c;
	}

	private static function row_matches( $c, $ctx ) {
		if ( 'custom' === ( $c['action'] ?? '' ) ) {
			return self::custom_matches( $c, $ctx );
		}
		$target = $c['target'] ?? 'entire';

		if ( 'entire' === $target ) {
			return $ctx['entire'];
		}

		if ( 'archive' === $target ) {
			$sub = $c['sub'] ?? 'all';
			$val = (int) ( $c['value'] ?? 0 );
			if ( 'all' === $sub ) {
				return $ctx['archive'];
			}
			if ( 'author' === $sub ) {
				return 'author' === $ctx['kind'] && ( 0 === $val || $ctx['author_id'] === $val );
			}
			if ( 'date' === $sub || 'search' === $sub || 'blog' === $sub ) {
				return $ctx['kind'] === $sub;
			}
			if ( 0 === strpos( $sub, 'tax:' ) ) {
				return 'tax' === $ctx['kind'] && $ctx['tax'] === substr( $sub, 4 ) && ( 0 === $val || $ctx['term_id'] === $val );
			}
			if ( 0 === strpos( $sub, 'pt:' ) ) {
				return 'pt' === $ctx['kind'] && $ctx['pt'] === substr( $sub, 3 );
			}
			return false;
		}

		if ( 'singular' === $target ) {
			if ( ! $ctx['singular'] ) {
				return false;
			}
			$sub = $c['sub'] ?? 'all';
			if ( 'all' !== $sub && $ctx['post_type'] !== $sub ) {
				return false;
			}
			$tax = $c['tax'] ?? 'all';
			if ( 'all' !== $tax && '' !== $tax ) {
				return is_callable( $ctx['has_term'] ) ? (bool) call_user_func( $ctx['has_term'], $tax, (int) ( $c['value'] ?? 0 ) ) : false;
			}
			return true;
		}
		return false;
	}

	/** Should this global schema run in this context? (null = the current front-end request) */
	public static function applies( $schema, $ctx = null ) {
		if ( null === $ctx ) {
			$ctx = self::live_context();
		}
		$rows = $schema['conditions'] ?? array();
		if ( ! $rows ) {
			return false;
		}
		$has_scope = false;
		$matched   = array(); // [ level, action ]
		foreach ( $rows as $c ) {
			$action = $c['action'] ?? 'include';
			if ( 'insert' === $action ) {
				continue;
			}
			$has_scope = true;
			if ( self::row_matches( $c, $ctx ) ) {
				$is_custom = 'custom' === $action; // a Custom rule is an Include rule at the specific level
				$matched[] = array( ! $is_custom && 'entire' === ( $c['target'] ?? 'entire' ) ? 0 : 1, $is_custom ? 'include' : $action );
			}
		}
		if ( ! $has_scope ) {
			return true; // only insert rows: every page
		}
		if ( ! $matched ) {
			return false;
		}
		$top = max( array_column( $matched, 0 ) );
		$inc = false;
		foreach ( $matched as $m ) {
			if ( $m[0] !== $top ) {
				continue;
			}
			if ( 'exclude' === $m[1] ) {
				return false; // exclude beats include
			}
			$inc = true;
		}
		return $inc;
	}

	/* ------------------------------------------------------------------ "switched off on this page" */

	const OFF_META   = '_sfe_global_off';
	const OFF_OPTION = 'sfe_archive_global_off';

	/** Ids of global schemas switched off for one object (post / term / user ID, or archive key). */
	public static function off_get( $kind, $id ) {
		if ( 'archive' === $kind ) {
			$all = get_option( self::OFF_OPTION, array() );
			$v   = is_array( $all ) ? ( $all[ (string) $id ] ?? array() ) : array();
		} else {
			$v = get_metadata( $kind, (int) $id, self::OFF_META, true );
		}
		return is_array( $v ) ? array_values( array_map( 'strval', $v ) ) : array();
	}

	public static function off_set( $kind, $id, array $ids ) {
		$valid = array();
		foreach ( self::all() as $s ) {
			$valid[] = (string) $s['id'];
		}
		$ids = array_values( array_unique( array_intersect( array_map( 'strval', $ids ), $valid ) ) );
		if ( 'archive' === $kind ) {
			$all = get_option( self::OFF_OPTION, array() );
			$all = is_array( $all ) ? $all : array();
			if ( $ids ) {
				$all[ (string) $id ] = $ids;
			} else {
				unset( $all[ (string) $id ] );
			}
			update_option( self::OFF_OPTION, $all, false );
		} elseif ( $ids ) {
			update_metadata( $kind, (int) $id, self::OFF_META, $ids );
		} else {
			delete_metadata( $kind, (int) $id, self::OFF_META );
		}
		return $ids;
	}

	/** What is switched off for this object, including the general author-archive list for authors. */
	public static function off_for( $kind, $id ) {
		$off = self::off_get( $kind, $id );
		if ( 'user' === $kind ) {
			$off = array_values( array_unique( array_merge( $off, self::off_get( 'archive', 'author' ) ) ) );
		}
		return $off;
	}

	/**
	 * Global schemas that apply to an object being edited, for the "Global Templates in Use" list.
	 * @return array [ { id, type, title, insert, disabled } ]
	 */
	public static function in_use( $kind, $obj, $key = '', $off = array() ) {
		$ctx = self::object_context( $kind, $obj, $key );
		$out = array();
		foreach ( self::all() as $schema ) {
			if ( ! self::applies( $schema, $ctx ) ) {
				continue;
			}
			$out[] = array(
				'id'       => (string) $schema['id'],
				'type'     => $schema['type'],
				'title'    => ! empty( $schema['name'] ) ? $schema['name'] : $schema['type'],
				'insert'   => (bool) self::insert_rows( $schema ),
				'disabled' => in_array( (string) $schema['id'], $off, true ),
			);
		}
		return $out;
	}

	private static function insert_rows( $schema ) {
		return array_values( array_filter( $schema['conditions'] ?? array(), function ( $c ) {
			return ( $c['action'] ?? '' ) === 'insert';
		} ) );
	}

	/* ------------------------------------------------------------------ output */

	/** Standalone nodes (schemas without insert rows) for the current page. */
	public static function standalone_nodes( $obj, $off = array() ) {
		$out    = array();
		$counts = array();
		$all    = self::all();
		if ( ! $all ) {
			return $out;
		}
		$ctx = self::live_context();
		foreach ( $all as $schema ) {
			if ( in_array( (string) $schema['id'], $off, true ) || self::insert_rows( $schema ) || ! self::applies( $schema, $ctx ) ) {
				continue;
			}
			$type            = $schema['type'];
			$counts[ $type ] = $counts[ $type ] ?? 0;
			SFE_Templates::$global = true;
			foreach ( SFE_Templates::build_entry( $schema, $obj, $counts[ $type ] ) as $node ) {
				$out[] = $node;
			}
			SFE_Templates::$global = false;
			$counts[ $type ]++;
		}
		return $out;
	}

	private static function is_list( $a ) {
		return array() === $a || array_keys( $a ) === range( 0, count( $a ) - 1 );
	}

	private static function merge( array $target, array $props ) {
		foreach ( $props as $k => $v ) {
			if ( in_array( $k, array( '@type', '@id', '@context' ), true ) ) {
				continue;
			}
			if ( isset( $target[ $k ] ) && is_array( $target[ $k ] ) && is_array( $v ) ) {
				if ( self::is_list( $target[ $k ] ) && self::is_list( $v ) ) {
					$target[ $k ] = array_values( array_unique( array_merge( $target[ $k ], $v ), SORT_REGULAR ) );
				} elseif ( ! self::is_list( $target[ $k ] ) && ! self::is_list( $v ) ) {
					$target[ $k ] = array_replace_recursive( $target[ $k ], $v );
				} else {
					$target[ $k ] = $v;
				}
			} else {
				$target[ $k ] = $v;
			}
		}
		return $target;
	}

	private static function has_type( $node, $type ) {
		$t = $node['@type'] ?? '';
		foreach ( (array) $t as $one ) {
			if ( is_string( $one ) && 0 === strcasecmp( $one, $type ) ) {
				return true;
			}
		}
		return false;
	}

	/** Merge the properties of "insert" schemas into existing nodes of the graph. */
	public static function apply_inserts( array $nodes, $obj, $kind, $off = array() ) {
		$all = self::all();
		if ( ! $all ) {
			return $nodes;
		}
		$ctx = self::live_context();
		foreach ( $all as $schema ) {
			$rows = self::insert_rows( $schema );
			if ( ! $rows || in_array( (string) $schema['id'], $off, true ) || ! self::applies( $schema, $ctx ) ) {
				continue;
			}
			$props = array();
			SFE_Templates::$global = true;
			foreach ( SFE_Templates::build_entry( $schema, $obj, 0 ) as $n ) {
				$props = self::merge( $props, $n );
			}
			SFE_Templates::$global = false;
			if ( ! $props ) {
				continue;
			}
			foreach ( $rows as $row ) {
				$where = $row['where'];
				foreach ( $nodes as $i => $node ) {
					$id = isset( $node['@id'] ) ? (string) $node['@id'] : '';
					if ( 'publisher' === $where && home_url( '/#organization' ) === $id ) {
						$nodes[ $i ] = self::merge( $node, $props );
					} elseif ( 'website' === $where && home_url( '/#website' ) === $id ) {
						$nodes[ $i ] = self::merge( $node, $props );
					} elseif ( 'webpage' === $where && '#webpage' === substr( $id, -8 ) ) {
						$nodes[ $i ] = self::merge( $node, $props );
					} elseif ( 'author' === $where && 'post' === $kind && isset( $node['author'] ) && is_array( $node['author'] ) && ! self::is_list( $node['author'] ) ) {
						$nodes[ $i ]['author'] = self::merge( $node['author'], $props );
					} elseif ( 'custom' === $where && ! empty( $row['schema_type'] ) && self::has_type( $node, $row['schema_type'] ) ) {
						$nodes[ $i ] = self::merge( $node, $props );
					}
				}
			}
		}
		return $nodes;
	}

	/* ------------------------------------------------------------------ preview sample (Code Validation tab) */

	/** An object to fill the variables with when previewing a global schema in the admin. */
	public static function sample_object( $type ) {
		if ( 'profile' === $type ) {
			$u = wp_get_current_user();
			if ( $u && $u->ID ) {
				return $u;
			}
		}
		if ( 'collection' === $type ) {
			$terms = get_terms( array( 'taxonomy' => 'category', 'number' => 1, 'hide_empty' => false ) );
			if ( is_array( $terms ) && $terms && $terms[0] instanceof WP_Term ) {
				return $terms[0];
			}
		}
		$post_type = 'product' === $type && post_type_exists( 'product' ) ? 'product' : 'post';
		$posts     = get_posts( array( 'post_type' => $post_type, 'post_status' => 'publish', 'numberposts' => 1 ) );
		if ( $posts ) {
			return $posts[0];
		}
		return new SFE_Archive( 'global', home_url( '/' ), 'Sample page' );
	}
}
