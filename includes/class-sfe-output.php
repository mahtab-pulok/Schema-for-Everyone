<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend JSON-LD (@graph) in wp_head, generated on every request from the saved
 * schemas, so editing a page always updates its schema automatically.
 */
class SFE_Output {

	const PLACEHOLDER = '<!--sfe-schema-placeholder-->';

	/** true while the page is buffered (Schema Conflict Handle = on, or a single page that is searched for an item grid) */
	private static $buffering = false;
	/** true when the buffered page is also checked for duplicate schema (Schema Conflict Handle = on) */
	private static $dedupe = false;
	private static $graph     = array();
	/** the part of the page that was flushed before the page was finished */
	private static $held      = '';

	public static function init() {
		// The head is collected from the very start and our schema is printed at the very end, so that
		// %seo_title% and %seo_description% can read what the theme and the SEO plugin put in the head.
		add_action( 'wp_head', array( __CLASS__, 'start_head' ), 0 );
		add_action( 'wp_head', array( __CLASS__, 'print_schema' ), PHP_INT_MAX );
		add_action( 'template_redirect', array( 'SFE_Templates', 'maybe_unpublish' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_buffer' ), 0 );
		// Second way to find them, when the head could not be collected: the values the SEO plugins give to their own filters.
		add_filter( 'rank_math/frontend/title', array( 'SFE_Templates', 'note_seo_title' ), PHP_INT_MAX );
		add_filter( 'rank_math/frontend/description', array( 'SFE_Templates', 'note_seo_description' ), PHP_INT_MAX );
		add_filter( 'wpseo_title', array( 'SFE_Templates', 'note_seo_title' ), PHP_INT_MAX );
		add_filter( 'wpseo_metadesc', array( 'SFE_Templates', 'note_seo_description' ), PHP_INT_MAX );
		add_filter( 'seopress_titles_desc', array( 'SFE_Templates', 'note_seo_description' ), PHP_INT_MAX );
	}

	/* ------------------------------------------------------------------ Schema Conflict Handle */

	/**
	 * With "Schema Conflict Handle" on, the whole page is buffered. Our schema is only printed as a
	 * placeholder in wp_head; once the page is complete (so every plugin, the theme and the content
	 * have had their say) we look at the JSON-LD already in it and leave out our nodes whose
	 * schema type is already there.
	 */
	public static function maybe_buffer() {
		$dedupe = (bool) SFE_Settings::get( 'conflict_handle', 0 );
		// A single page whose ItemList has no items of its own also needs the finished page, to find its item grid.
		$grid = ! $dedupe && SFE_Grid::wanted();
		if ( ! $dedupe && ! $grid ) {
			return;
		}
		if ( is_admin() || is_feed() || is_robots() || is_trackback() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( function_exists( 'is_embed' ) && is_embed() ) ) {
			return;
		}
		self::$buffering = true;
		self::$dedupe    = $dedupe;
		if ( $dedupe ? SFE_Grid::wanted() : $grid ) {
			SFE_Grid::activate( get_queried_object() );
		}
		ob_start( array( __CLASS__, 'filter_buffer' ) );
	}

	/** Types that count as "the same schema" (Article = BlogPosting = NewsArticle, ...). */
	private static function families() {
		$map = array();
		foreach ( array( 'article', 'blogposting', 'newsarticle', 'techarticle', 'scholarlyarticle' ) as $t ) {
			$map[ $t ] = 'article';
		}
		foreach ( array( 'webpage', 'collectionpage', 'profilepage', 'searchresultspage', 'itempage', 'aboutpage', 'contactpage', 'checkoutpage' ) as $t ) {
			$map[ $t ] = 'webpage';
		}
		foreach ( array( 'organization', 'corporation', 'ngo', 'educationalorganization', 'onlinestore', 'onlinebusiness' ) as $t ) {
			$map[ $t ] = 'organization';
		}
		// LocalBusiness (and its business types) is its own schema: an Organization from another plugin must not remove it
		$map['localbusiness'] = 'localbusiness';
		foreach ( SFE_Templates::business_types() as $t ) {
			$map[ strtolower( $t ) ] = 'localbusiness';
		}
		foreach ( array( 'softwareapplication', 'mobileapplication', 'webapplication' ) as $t ) {
			$map[ $t ] = 'softwareapplication';
		}
		return $map;
	}

	private static function type_keys( $node ) {
		$fam   = self::families();
		$types = isset( $node['@type'] ) ? (array) $node['@type'] : array();
		$out   = array();
		foreach ( $types as $t ) {
			if ( is_string( $t ) && '' !== $t ) {
				$t     = strtolower( trim( $t ) );
				$out[] = $fam[ $t ] ?? $t;
			}
		}
		return $out;
	}

	private static function collect_types( $data, array &$found ) {
		if ( ! is_array( $data ) ) {
			return;
		}
		if ( isset( $data['@graph'] ) && is_array( $data['@graph'] ) ) {
			self::collect_types( $data['@graph'], $found );
			return;
		}
		if ( isset( $data['@type'] ) ) {
			$id = isset( $data['@id'] ) && is_string( $data['@id'] ) ? $data['@id'] : '';
			foreach ( self::type_keys( $data ) as $k ) {
				if ( ! isset( $found[ $k ] ) ) {
					$found[ $k ] = $id;
				}
			}
			return;
		}
		foreach ( $data as $item ) { // a plain list of nodes
			if ( is_array( $item ) ) {
				self::collect_types( $item, $found );
			}
		}
	}

	/** Schema types already printed by anything else in this page: [ type key => @id or '' ]. */
	public static function external_types( $html ) {
		$found = array();
		// only the JSON-LD scripts are matched, so a very large inline script elsewhere in the page cannot make the search fail
		if ( ! preg_match_all( '#<script\b([^>]*\btype\s*=\s*["\']?application/ld\+json[^>]*)>(.*?)</script>#is', $html, $m, PREG_SET_ORDER ) ) {
			return $found;
		}
		foreach ( $m as $tag ) {
			if ( false !== strpos( $tag[1], 'sfe-schema' ) ) {
				continue;
			}
			$raw = trim( preg_replace( '#^\s*(<!--|//\s*<!\[CDATA\[|/\*\s*<!\[CDATA\[\s*\*/)|(-->|//\s*\]\]>|/\*\s*\]\]>\s*\*/)\s*$#', '', trim( $tag[2] ) ) );
			$data = json_decode( $raw, true );
			if ( is_array( $data ) ) {
				self::collect_types( $data, $found );
			}
		}
		return $found;
	}

	private static function remap_refs( $v, array $map ) {
		if ( ! is_array( $v ) ) {
			return $v;
		}
		if ( 1 === count( $v ) && isset( $v['@id'] ) && is_string( $v['@id'] ) && isset( $map[ $v['@id'] ] ) ) {
			$to = $map[ $v['@id'] ];
			return is_array( $to ) ? $to : array( '@id' => $to );
		}
		foreach ( $v as $k => $item ) {
			$v[ $k ] = self::remap_refs( $item, $map );
		}
		return $v;
	}

	/** Drop our nodes whose type is already present; point our references at the other node instead. */
	public static function drop_duplicates( array $graph, array $external ) {
		$kept  = array();
		$remap = array();
		foreach ( $graph as $node ) {
			$hit = null;
			foreach ( self::type_keys( $node ) as $k ) {
				if ( isset( $external[ $k ] ) ) {
					$hit = $k;
					break;
				}
			}
			if ( null === $hit ) {
				$kept[] = $node;
			} elseif ( ! empty( $node['@id'] ) && '' !== $external[ $hit ] && $external[ $hit ] !== $node['@id'] ) {
				$remap[ $node['@id'] ] = $external[ $hit ];
			} elseif ( ! empty( $node['@id'] ) && '' === $external[ $hit ] ) {
				// the other node has no @id to point at: our references become a small inline entity instead of pointing at nothing
				$inline = array_intersect_key( $node, array_flip( array( '@type', 'name', 'url' ) ) );
				if ( ! empty( $inline['@type'] ) ) {
					$remap[ $node['@id'] ] = $inline;
				}
			}
		}
		if ( $remap ) {
			$kept = self::remap_refs( $kept, $remap );
		}
		return $kept;
	}

	public static function filter_buffer( $html, $phase = PHP_OUTPUT_HANDLER_FINAL ) {
		// A plugin or the theme can flush the buffer before the page is finished. The pieces are held back and handled
		// as one page once the last one arrives, so the schema (and an ItemList filled from the page) never sees half a page.
		if ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) {
			$html = ''; // the buffer is thrown away, not sent
		}
		if ( ! ( $phase & PHP_OUTPUT_HANDLER_FINAL ) ) {
			self::$held .= $html;
			return '';
		}
		$html       = self::$held . $html;
		self::$held = '';
		if ( false === strpos( $html, self::PLACEHOLDER ) ) {
			return $html;
		}
		$graph = SFE_Grid::active() ? SFE_Grid::resolve( self::$graph ) : self::$graph;
		$kept  = self::$dedupe ? self::drop_duplicates( $graph, self::external_types( $html ) ) : $graph;
		$script = $kept ? self::script( $kept ) . ( self::$dedupe ? self::guard_script() : '' ) : '';
		$pos    = strpos( $html, self::PLACEHOLDER );
		return substr_replace( $html, $script, $pos, strlen( self::PLACEHOLDER ) );
	}

	/**
	 * Best effort for schema that is added by JavaScript after the page loads (for example from
	 * Google Tag Manager): the server cannot see it, so the browser checks and drops our nodes of the
	 * same type. Search engines that render the page then see only one copy.
	 */
	private static function guard_script() {
		$fam = wp_json_encode( self::families() );
		return '<script class="sfe-guard">(function(){var F=' . $fam . ',el=document.querySelector("script.sfe-schema"),d;if(!el){return}try{d=JSON.parse(el.textContent)}catch(e){return}' .
			'function K(n){var t=n["@type"];t=Array.isArray(t)?t:[t];return t.filter(Boolean).map(function(x){x=String(x).toLowerCase();return F[x]||x})}' .
			'function C(x,s){if(Array.isArray(x)){x.forEach(function(i){C(i,s)});return}if(!x||typeof x!=="object"){return}if(x["@graph"]){C(x["@graph"],s);return}var id=typeof x["@id"]==="string"?x["@id"]:"";K(x).forEach(function(k){if(s[k]===undefined){s[k]=id}})}' .
			'function R(v,m){if(Array.isArray(v)){return v.map(function(i){return R(i,m)})}if(!v||typeof v!=="object"){return v}var ks=Object.keys(v);if(ks.length===1&&ks[0]==="@id"&&typeof v["@id"]==="string"&&m[v["@id"]]!==undefined){var to=m[v["@id"]];return typeof to==="object"?JSON.parse(JSON.stringify(to)):{"@id":to}}ks.forEach(function(k){v[k]=R(v[k],m)});return v}' .
			'function run(){if(!el.parentNode){return}var s=Object.create(null),m=Object.create(null),g=[];document.querySelectorAll(\'script[type="application/ld+json"]\').forEach(function(x){if(x===el){return}try{C(JSON.parse(x.textContent),s)}catch(e){}});' .
			'd["@graph"].forEach(function(n){var h=null;K(n).some(function(k){if(s[k]!==undefined){h=k;return true}return false});if(h===null){g.push(n);return}var id=n["@id"],e=s[h];if(id&&e&&e!==id){m[id]=e}else if(id&&!e){var o={};["@type","name","url"].forEach(function(p){if(n[p]!==undefined){o[p]=n[p]}});if(o["@type"]){m[id]=o}}});' .
			'if(g.length===d["@graph"].length){return}' .
			'if(!g.length){el.parentNode.removeChild(el);return}d["@graph"]=R(g,m);el.textContent=JSON.stringify(d)}' .
			'var t;function later(){clearTimeout(t);t=setTimeout(run,50)}' .
			'document.addEventListener("DOMContentLoaded",run);window.addEventListener("load",run);' .
			'if(window.MutationObserver){var o=new MutationObserver(later);o.observe(document.documentElement,{childList:true,subtree:true});setTimeout(function(){o.disconnect()},8000)}})();</script>';
	}

	/* ------------------------------------------------------------------ output */

	private static function script( array $graph ) {
		$json = wp_json_encode(
			array( '@context' => 'https://schema.org', '@graph' => array_values( $graph ) ),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
		);
		return $json ? "\n<script type=\"application/ld+json\" class=\"sfe-schema\">" . $json . "</script>\n" : '';
	}

	/** Output buffer level of the head collector, or 0 when it is not running. */
	private static $head_level = 0;

	/** Why the head was or was not collected (shown by ?sfe_debug=1). */
	private static $head_state = 'not started';

	/** Start collecting what wp_head prints (front end only). */
	public static function start_head() {
		if ( is_admin() || is_feed() || is_robots() || is_trackback() || self::$head_level ) {
			return;
		}
		if ( ob_start() ) {
			self::$head_level = ob_get_level();
			self::$head_state = 'started at buffer level ' . self::$head_level;
		}
	}

	/**
	 * Print the collected head again, untouched, and keep a copy for the SEO variables. If another plugin
	 * left a buffer open inside wp_head the nesting is not what we expect, and then nothing is changed.
	 */
	private static function end_head() {
		if ( ! self::$head_level ) {
			return;
		}
		if ( ob_get_level() === self::$head_level ) {
			$html = (string) ob_get_clean();
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- the head exactly as it was printed
			SFE_Templates::set_head_html( $html );
			self::$head_state = 'collected';
		} else {
			self::$head_state = 'NOT collected: another plugin left an output buffer open (level ' . ob_get_level() . ', expected ' . self::$head_level . ')';
		}
		self::$head_level = 0;
	}

	public static function print_schema() {
		self::end_head();
		if ( is_admin() || is_feed() || is_robots() || is_trackback() ) {
			return;
		}
		$graph = SFE_Templates::resolve_page_items( apply_filters( 'sfe_schema_graph', self::build_graph() ) );
		// ?sfe_debug=1 (administrators only): an HTML comment that says where %seo_title% and %seo_description% came from
		if ( isset( $_GET['sfe_debug'] ) && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$dbg = SFE_Templates::seo_debug();
			$dbg = array_map( function ( $v ) {
				return str_replace( '--', '- -', (string) $v );
			}, $dbg );
			echo "\n<!-- sfe-debug: head " . self::$head_state . '; ' . $dbg['head'] . '; <title> in head: "' . $dbg['head_title'] . '"; meta description in head: "' . $dbg['head_desc'] . '"; SEO plugin title filter: "' . $dbg['filter_title'] . '"; SEO plugin description filter: "' . $dbg['filter_desc'] . "\" -->\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- the dashes are neutralised above
		}
		if ( empty( $graph ) ) {
			return;
		}
		if ( self::$buffering ) {
			self::$graph = array_values( $graph );
			echo self::PLACEHOLDER; // phpcs:ignore WordPress.Security.EscapeOutput -- constant
			return;
		}
		echo self::script( $graph ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON-LD, tags escaped by JSON_HEX_*
	}

	/** Add node; a later node with the same @id replaces the earlier one. */
	private static function add( array &$nodes, array &$index, $node ) {
		if ( ! is_array( $node ) || ! $node ) {
			return;
		}
		if ( isset( $node['@id'] ) && isset( $index[ $node['@id'] ] ) ) {
			$nodes[ $index[ $node['@id'] ] ] = $node;
			return;
		}
		$nodes[] = $node;
		if ( isset( $node['@id'] ) ) {
			$index[ $node['@id'] ] = count( $nodes ) - 1;
		}
	}

	private static function build_graph() {
		$nodes = array();
		$index = array();

		self::add( $nodes, $index, SFE_Templates::organization( array() ) );
		self::add( $nodes, $index, SFE_Templates::website( array() ) );

		// Resolve what kind of page this is: [ object, storage id, kind, archive key ]
		$obj = null;
		$id  = 0;
		$kind = '';
		$key  = '';
		$name = '';
		$url  = '';

		if ( is_post_type_archive() ) {
			$pt   = get_query_var( 'post_type' );
			$pt   = is_array( $pt ) ? reset( $pt ) : $pt;
			$key  = 'pt_' . $pt;
			$kind = 'archive';
			if ( $pt && array_key_exists( $key, SFE_Settings::archive_types() ) ) {
				$obj = SFE_Archive::for_key( $key, true );
			}
		} elseif ( is_author() ) {
			$user = get_queried_object();
			if ( $user instanceof WP_User ) {
				$obj  = $user;
				$id   = $user->ID;
				$kind = 'user';
			}
		} elseif ( is_date() ) {
			$key  = 'date';
			$kind = 'archive';
			$obj  = SFE_Archive::for_key( 'date', true );
		} elseif ( is_search() ) {
			$key  = 'search';
			$kind = 'archive';
			$obj  = SFE_Archive::for_key( 'search', true );
		} elseif ( is_home() && ! is_front_page() ) { // the Posts page, e.g. /blog/
			$key  = 'blog';
			$kind = 'archive';
			$obj  = SFE_Archive::for_key( 'blog', true );
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$obj  = $post;
				$id   = $post->ID;
				$kind = 'post';
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$obj  = $term; // taxonomies without their own schema settings (e.g. Formats) can still get global schemas
				$id   = $term->term_id;
				$kind = 'term';
			}
		}

		// The Posts page and the Shop page: schemas saved on the page itself replace those of the archive (like a single author)
		$page_id = 'archive' === $kind ? SFE_Settings::archive_page_id( $key ) : 0;

		$off = array(); // global schemas switched off on this page
		if ( $obj ) {
			$off = SFE_Global::off_for( $kind, 'archive' === $kind ? $key : $id );
			if ( $page_id ) {
				$off = array_values( array_unique( array_merge( $off, SFE_Global::off_get( 'post', $page_id ) ) ) );
			}
		}

		$own = true; // does this object have its own saved / default schemas?
		if ( 'term' === $kind && $obj instanceof WP_Term ) {
			$own = array_key_exists( $obj->taxonomy, SFE_Settings::taxonomies() );
		}

		if ( $obj ) {
			if ( 'post' === $kind ) {
				$url  = get_permalink( $obj );
				$name = wp_strip_all_tags( get_the_title( $obj ) );
			} else {
				$url = SFE_Templates::ctx_url( $obj );
				if ( $obj instanceof WP_Term ) {
					$name = wp_strip_all_tags( $obj->name );
				} elseif ( $obj instanceof WP_User ) {
					$name = wp_strip_all_tags( $obj->display_name );
				} else {
					$name = wp_strip_all_tags( $obj->title );
				}
			}
			if ( '' === $url ) {
				return $nodes;
			}

			self::add( $nodes, $index, SFE_Templates::clean( array(
				'@type'         => 'WebPage',
				'@id'           => $url . '#webpage',
				'url'           => $url,
				'name'          => $name,
				'datePublished' => $obj instanceof WP_Post ? get_post_time( 'c', false, $obj ) : '', // posts and pages only: archives have no date
				'dateModified'  => $obj instanceof WP_Post ? get_post_modified_time( 'c', false, $obj ) : '',
				'isPartOf'      => array( '@id' => home_url( '/#website' ) ),
				'inLanguage'    => get_bloginfo( 'language' ),
			) ) );

			// Global schemas first, so a schema saved on the page itself (same @id) replaces them
			foreach ( SFE_Global::standalone_nodes( $obj, $off ) as $node ) {
				self::add( $nodes, $index, $node );
			}

			$entries = array();
			if ( $own ) {
				$entries = $page_id ? SFE_Templates::get_saved( $page_id, 'post' ) : null;
				if ( null === $entries ) {
					$entries = SFE_Templates::get_saved( 'archive' === $kind ? $key : $id, $kind );
				}
				if ( null === $entries ) {
					$entries = SFE_Templates::default_entries( $kind, $obj, $key );
				}
			}

			$counts = array();
			foreach ( $entries as $entry ) {
				$type            = $entry['type'] ?? '';
				$counts[ $type ] = $counts[ $type ] ?? 0;
				foreach ( SFE_Templates::build_entry( $entry, $obj, $counts[ $type ] ) as $node ) {
					self::add( $nodes, $index, $node );
				}
				$counts[ $type ]++;
			}
			// Settings > Breadcrumbs > Enable Breadcrumb Function: the trail of the page, unless the page already has a BreadcrumbList of its own
			if ( SFE_Settings::get( 'breadcrumb_enabled' ) ) {
				$has = false;
				foreach ( $nodes as $n ) {
					if ( 'BreadcrumbList' === ( is_array( $n['@type'] ?? null ) ? ( $n['@type'][0] ?? '' ) : ( $n['@type'] ?? '' ) ) ) {
						$has = true;
						break;
					}
				}
				if ( ! $has ) {
					self::add( $nodes, $index, SFE_Templates::auto_breadcrumb( $obj, $url ) );
				}
			}
			// Settings > Navigation: the links of the navigation menu, unless the page already has SiteNavigationElement schema of its own
			if ( SFE_Settings::get( 'sitenav_enabled' ) ) {
				$has = false;
				foreach ( $nodes as $n ) {
					if ( 'SiteNavigationElement' === ( is_array( $n['@type'] ?? null ) ? ( $n['@type'][0] ?? '' ) : ( $n['@type'] ?? '' ) ) ) {
						$has = true;
						break;
					}
				}
				if ( ! $has ) {
					foreach ( SFE_Templates::auto_sitenav() as $nav_node ) {
						self::add( $nodes, $index, $nav_node );
					}
				}
			}
			// Settings > Navigation > Table of Contents: the headings of the post, unless the page has SiteNavigationElement items typed by hand
			if ( SFE_Settings::get( 'toc_enabled' ) && $obj instanceof WP_Post ) {
				$typed = false;
				foreach ( $nodes as $n ) {
					if ( is_string( $n['@id'] ?? null ) && false !== strpos( $n['@id'], '#sitenav-' ) ) {
						$typed = true;
						break;
					}
				}
				$toc = $typed ? null : SFE_Templates::auto_toc( $obj );
				if ( $toc ) {
					self::add( $nodes, $index, $toc );
				}
			}
			// The WebPage points to the BreadcrumbList of the page (only when there is one with an @id)
			$web_key = $url . '#webpage';
			if ( isset( $index[ $web_key ] ) && is_array( $nodes[ $index[ $web_key ] ] ) && ! isset( $nodes[ $index[ $web_key ] ]['breadcrumb'] ) ) {
				foreach ( $nodes as $n ) {
					$t = is_array( $n['@type'] ?? null ) ? ( $n['@type'][0] ?? '' ) : ( $n['@type'] ?? '' );
					if ( 'BreadcrumbList' === $t && ! empty( $n['@id'] ) && is_string( $n['@id'] ) ) {
						$nodes[ $index[ $web_key ] ]['breadcrumb'] = array( '@id' => $n['@id'] );
						break;
					}
				}
			}
		} else {
			// pages without an object (e.g. the blog home): only global schemas can apply
			foreach ( SFE_Global::standalone_nodes( null, array() ) as $node ) {
				self::add( $nodes, $index, $node );
			}
		}

		return SFE_Global::apply_inserts( $nodes, $obj, $kind, $off );
	}
}
