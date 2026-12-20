<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Item grids inside a single page or post.
 *
 * An archive page lists its posts or products by itself: they are the main query. A single page or post has no such
 * query, but its content can show a grid of items that come from a query of their own: a WooCommerce [products]
 * shortcode, an Elementor or Gutenberg posts grid. This class watches the content of the page while it is rendered
 * and keeps the posts or products that such a grid shows, in the order they are shown. An ItemList with no items of
 * its own then lists them, exactly like an archive page does (title, permalink, featured image). No grid, no ItemList.
 *
 * The schema is printed in the head, before the content is rendered, so the ItemList is first built with a marker
 * and SFE_Output (which buffers the page) fills it in, or removes it, once the page is complete.
 */
class SFE_Grid {

	/** The name of the one placeholder ListItem an ItemList carries until the page is complete. */
	const MARKER = '__sfe_grid__';

	/** A list of fewer posts than this is not a grid. */
	const MIN_ITEMS = 3;

	const MAX_ITEMS = 100;

	/** the_content runs the blocks (9), Elementor (9) and the shortcodes (11) before this priority: what comes later (related-post lists added by plugins) is not the page's grid. */
	const END_PRIORITY = 12;

	private static $active   = false;
	private static $page_id  = 0;
	private static $depth    = 0;
	private static $groups   = array();
	private static $queries  = array(); // the query objects are kept, so that a finished query's id is not given to the next one

	/* ------------------------------------------------------------------ is it wanted, is it on */

	/** Is the page buffered so that its grid can be filled in? Set by SFE_Output. */
	public static function active() {
		return self::$active;
	}

	/**
	 * Called by SFE_Output when it starts buffering a single page for this: from now on the posts that the content
	 * of the page shows in a loop are noted.
	 */
	public static function activate( $post ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return;
		}
		self::$active  = true;
		self::$page_id = (int) $post->ID;
		self::$depth   = 0;
		self::$groups  = array();
		self::$queries = array();
		add_filter( 'the_content', array( __CLASS__, 'content_start' ), 0 );
		add_filter( 'the_content', array( __CLASS__, 'content_end' ), self::END_PRIORITY );
		add_action( 'the_post', array( __CLASS__, 'note_post' ), 10, 2 );
	}

	/**
	 * Does this request need the finished page? Only a single post or page that has an ItemList without items of
	 * its own (its own, its post type's default, or a Global Schema) does. Anything else is left alone, not even buffered.
	 */
	public static function wanted() {
		if ( ! function_exists( 'is_singular' ) || ! is_singular() ) {
			return false;
		}
		if ( ! apply_filters( 'sfe_detect_page_grid', true ) ) {
			return false;
		}
		$post = get_queried_object();
		if ( ! ( $post instanceof WP_Post ) ) {
			return false;
		}
		$entries = SFE_Templates::get_saved( $post->ID, 'post' );
		if ( null === $entries ) {
			$entries = SFE_Templates::default_entries( 'post', $post, '' );
		}
		foreach ( (array) $entries as $e ) {
			if ( self::entry_wants_grid( $e ) ) {
				return true;
			}
		}
		foreach ( SFE_Global::all() as $e ) {
			if ( self::entry_wants_grid( $e ) ) {
				return true;
			}
		}
		return false;
	}

	/** An ItemList entry that has no typed items (or whose Advanced Editor tree uses %list_items%). Typed items always win. */
	private static function entry_wants_grid( $e ) {
		$type = is_array( $e ) ? ( $e['type'] ?? '' ) : '';
		if ( 'itemlist' !== $type && 'carousel' !== $type ) {
			return false;
		}
		// an All in One List page Carousel lists the schemas of the page, there is no grid to find
		if ( 'carousel' === $type && 'page' === ( $e['data']['list_type'] ?? '' ) ) {
			return false;
		}
		if ( ! empty( $e['advanced'] ) && is_array( $e['advanced'] ) ) {
			$json = (string) wp_json_encode( $e['advanced'] );
			return false !== strpos( $json, '%list_items%' ) || false !== strpos( $json, '%itemlistloop%' );
		}
		$key  = 'items';
		$rows = isset( $e['data'][ $key ] ) && is_array( $e['data'][ $key ] ) ? $e['data'][ $key ] : array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			foreach ( $row as $v ) {
				if ( is_scalar( $v ) && '' !== trim( (string) $v ) ) {
					return false;
				}
			}
		}
		return true;
	}

	/* ------------------------------------------------------------------ watching the content */

	public static function content_start( $content ) {
		++self::$depth;
		return $content;
	}

	public static function content_end( $content ) {
		self::$depth = max( 0, self::$depth - 1 );
		return $content;
	}

	/**
	 * A post is shown in a loop (WP_Query::the_post(), or setup_postdata() for a cached WooCommerce list). Only what is
	 * shown while the content of the page is being made counts, so the sidebar, the footer, the menus and the
	 * related products of the theme are never listed. The posts are grouped by the query they come from: one query is one grid.
	 */
	public static function note_post( $post, $query = null ) {
		if ( self::$depth < 1 || ! ( $post instanceof WP_Post ) || (int) $post->ID === self::$page_id || 'publish' !== $post->post_status ) {
			return;
		}
		$key = 0;
		if ( is_object( $query ) ) {
			$key                  = spl_object_id( $query );
			self::$queries[ $key ] = $query;
		}
		self::$groups[ $key ][ $post->ID ] = $post;
	}

	/** The posts of the grid of the page, in order. When the page has several grids, the one with the most posts (the first when they tie). */
	private static function grid_posts() {
		$best = array();
		foreach ( self::$groups as $posts ) {
			if ( count( $posts ) > count( $best ) ) {
				$best = $posts;
			}
		}
		return count( $best ) >= self::MIN_ITEMS ? array_values( $best ) : array();
	}

	/** The items of the grid as ListItems, built the same way as the items of an archive page. */
	public static function items() {
		$items = array();
		foreach ( array_slice( self::grid_posts(), 0, self::MAX_ITEMS ) as $i => $p ) {
			$img     = get_the_post_thumbnail_url( $p, 'full' );
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => wp_strip_all_tags( get_the_title( $p ) ),
				'url'      => get_permalink( $p ),
				'image'    => $img ? $img : '',
			);
		}
		return $items;
	}

	/* ------------------------------------------------------------------ the marker */

	/** What SFE_Templates::auto_items() gives for a single page: the marker while the page is buffered, nothing otherwise. */
	public static function pending_items( $post ) {
		if ( ! self::$active || ! ( $post instanceof WP_Post ) || (int) $post->ID !== self::$page_id ) {
			return array();
		}
		return array( array( '@type' => 'ListItem', 'position' => 1, 'name' => self::MARKER ) );
	}

	/**
	 * Fill every ItemList that carries the marker with the grid of the finished page; an ItemList for which there
	 * is no grid is removed.
	 */
	public static function resolve( array $graph ) {
		if ( false === strpos( (string) wp_json_encode( $graph ), self::MARKER ) ) {
			return $graph;
		}
		$items = apply_filters( 'sfe_grid_items', self::items(), self::$page_id );
		$items = is_array( $items ) ? array_values( $items ) : array();
		$out   = array();
		foreach ( $graph as $node ) {
			$node = self::fill( $node, $items );
			if ( is_array( $node ) && 'ItemList' === ( $node['@type'] ?? '' ) && empty( $node['itemListElement'] ) ) {
				continue;
			}
			// a carousel of a summary page: only the position and the URL of each item, and at least two items
			if ( is_array( $node ) && 'ItemList' === ( $node['@type'] ?? '' ) && ! isset( $node['itemListElement'][0]['item'] ) && false !== strpos( (string) ( $node['@id'] ?? '' ), '#carousel' ) ) {
				$els = array();
				foreach ( (array) $node['itemListElement'] as $it ) {
					if ( is_array( $it ) && ! empty( $it['url'] ) ) {
						$els[] = array( '@type' => 'ListItem', 'position' => count( $els ) + 1, 'url' => $it['url'] );
					}
				}
				if ( count( $els ) < 2 ) {
					continue;
				}
				$node['itemListElement'] = $els;
			}
			$out[] = $node;
		}
		return $out;
	}

	private static function fill( $v, array $items ) {
		if ( ! is_array( $v ) ) {
			return $v;
		}
		$el = $v['itemListElement'] ?? null;
		if ( is_array( $el ) && isset( $el[0] ) && is_array( $el[0] ) && self::MARKER === ( $el[0]['name'] ?? '' ) ) {
			if ( $items ) {
				$v['itemListElement'] = $items;
				if ( isset( $v['numberOfItems'] ) ) {
					$v['numberOfItems'] = count( $items );
				}
			} else {
				unset( $v['itemListElement'], $v['numberOfItems'] );
			}
		}
		foreach ( $v as $k => $child ) {
			if ( is_array( $child ) && 'itemListElement' !== $k ) {
				$v[ $k ] = self::fill( $child, $items );
			}
		}
		return $v;
	}
}
