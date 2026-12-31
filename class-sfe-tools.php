<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings > Import/Export: back up the plugin's data, move it to another site, or start again.
 *
 * What the plugin stores:
 *   option  sfe_settings            settings
 *   option  sfe_archive_schemas     schema of archives (author, date, search, blog page, shop...)
 *   option  sfe_global_schemas      Global Schemas
 *   option  sfe_custom_templates    Custom Schema Templates
 *   option  sfe_archive_global_off  Global Schemas switched off on an archive
 *   meta    _sfe_schemas            schema saved on a post / term / user
 *   meta    _sfe_global_off         Global Schemas switched off on one post / term / user
 */
class SFE_Tools {

	const FORMAT   = 1;
	const MAX_SIZE = 10485760; // 10 MB
	const DELETE_OPTION = 'sfe_delete_data'; // 1 = uninstall.php removes all plugin data (default: off)

	public static function init() {
		add_action( 'admin_post_sfe_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_sfe_import', array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_sfe_reset', array( __CLASS__, 'handle_reset' ) );
		add_action( 'admin_post_sfe_uninstall_pref', array( __CLASS__, 'handle_uninstall_pref' ) );
	}

	public static function sections() {
		return array(
			'settings' => array( 'Settings', 'Organization, WebSite, Defaults and Conflict settings.' ),
			'archives' => array( 'Archive schemas', 'Schema set on the Archives and Other Archives rows (categories, author, date, search, blog page, shop...).' ),
			'global'   => array( 'Global Schemas', 'Every Global Schema with its Display Conditions.' ),
			'ctemplates' => array( 'Custom Schema Templates', 'The custom JSON-LD templates saved with Save as Template.' ),
			'posts'    => array( 'Posts, pages and products', 'Schema saved on individual posts, pages, products and other content.' ),
			'terms'    => array( 'Categories, tags and other terms', 'Schema saved on individual category, tag and product category pages.' ),
			'users'    => array( 'Authors', 'Schema saved on author profiles (author archive pages).' ),
		);
	}

	/* ------------------------------------------------------------------ data access */

	/** IDs of posts / terms / users that carry schema data of this plugin. */
	private static function ids_with_data( $kind ) {
		$mq = array(
			'relation' => 'OR',
			array( 'key' => SFE_Templates::META, 'compare' => 'EXISTS' ),
			array( 'key' => SFE_Global::OFF_META, 'compare' => 'EXISTS' ),
		);
		if ( 'post' === $kind ) {
			$ids = get_posts( array(
				'post_type'        => array_keys( SFE_Settings::post_types() ),
				'post_status'      => 'any',
				'numberposts'      => -1,
				'fields'           => 'ids',
				'meta_query'       => $mq, // phpcs:ignore WordPress.DB.SlowDBQuery
				'no_found_rows'    => true,
				'suppress_filters' => true,
			) );
		} elseif ( 'term' === $kind ) {
			$ids = get_terms( array(
				'taxonomy'   => array_keys( SFE_Settings::taxonomies() ),
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_query' => $mq, // phpcs:ignore WordPress.DB.SlowDBQuery
			) );
		} else {
			$ids = get_users( array( 'fields' => 'ID', 'meta_query' => $mq ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	private static function object_entry( $kind, $id ) {
		$e = array( 'id' => $id );
		if ( 'post' === $kind ) {
			$p = get_post( $id );
			if ( ! $p ) {
				return null;
			}
			$e['post_type'] = $p->post_type;
			$e['slug']      = $p->post_name;
			$e['title']     = $p->post_title;
		} elseif ( 'term' === $kind ) {
			$t = get_term( $id );
			if ( ! $t || is_wp_error( $t ) ) {
				return null;
			}
			$e['taxonomy'] = $t->taxonomy;
			$e['slug']     = $t->slug;
			$e['title']    = $t->name;
		} else {
			$u = get_userdata( $id );
			if ( ! $u ) {
				return null;
			}
			$e['slug']  = $u->user_nicename;
			$e['title'] = $u->display_name;
		}
		$e['schemas'] = SFE_Templates::get_saved( $id, $kind ); // null = none saved here
		$e['off']     = SFE_Global::off_get( $kind, $id );
		return $e;
	}

	/* ------------------------------------------------------------------ export */

	public static function export_data( array $selected ) {
		$out = array(
			'plugin'   => 'schema-for-everyone',
			'format'   => self::FORMAT,
			'version'  => SFE_VERSION,
			'exported' => gmdate( 'c' ),
			'site'     => home_url( '/' ),
			'sections' => array(),
		);
		$s = array();
		if ( in_array( 'settings', $selected, true ) ) {
			$s['settings'] = SFE_Settings::get();
		}
		if ( in_array( 'archives', $selected, true ) ) {
			$schemas = get_option( SFE_Templates::ARCHIVE_OPTION, array() );
			$off     = get_option( SFE_Global::OFF_OPTION, array() );
			$s['archives'] = array(
				'schemas' => is_array( $schemas ) ? $schemas : array(),
				'off'     => is_array( $off ) ? $off : array(),
			);
		}
		if ( in_array( 'global', $selected, true ) ) {
			$s['global'] = SFE_Global::all();
		}
		if ( in_array( 'ctemplates', $selected, true ) ) {
			$s['ctemplates'] = SFE_CTemplates::all();
		}
		foreach ( array( 'posts' => 'post', 'terms' => 'term', 'users' => 'user' ) as $name => $kind ) {
			if ( ! in_array( $name, $selected, true ) ) {
				continue;
			}
			$list = array();
			foreach ( self::ids_with_data( $kind ) as $id ) {
				$e = self::object_entry( $kind, $id );
				if ( $e ) {
					$list[] = $e;
				}
			}
			$s[ $name ] = $list;
		}
		$out['sections'] = $s;
		return $out;
	}

	/* ------------------------------------------------------------------ import */

	private static function clean_entries( $list, $kind, $key = '' ) {
		$clean = array();
		foreach ( is_array( $list ) ? $list : array() as $e ) {
			$r = SFE_Templates::sanitize_entry( $e, $kind, $key );
			if ( ! is_wp_error( $r ) ) {
				$clean[] = $r;
			}
		}
		return $clean;
	}

	private static function find_object( $kind, $e ) {
		$slug = sanitize_title( (string) ( $e['slug'] ?? '' ) );
		if ( '' === $slug ) {
			return 0;
		}
		if ( 'post' === $kind ) {
			$pt = sanitize_key( (string) ( $e['post_type'] ?? '' ) );
			if ( ! array_key_exists( $pt, SFE_Settings::post_types() ) ) {
				return 0;
			}
			$id = (int) ( $e['id'] ?? 0 );
			if ( $id ) { // same site: the ID still points at the same page
				$p = get_post( $id );
				if ( $p && $p->post_type === $pt && $p->post_name === $slug ) {
					return $id;
				}
			}
			$found = get_posts( array( 'name' => $slug, 'post_type' => $pt, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true ) );
			return $found ? (int) $found[0] : 0;
		}
		if ( 'term' === $kind ) {
			$tax = sanitize_key( (string) ( $e['taxonomy'] ?? '' ) );
			if ( ! array_key_exists( $tax, SFE_Settings::taxonomies() ) ) {
				return 0;
			}
			$t = get_term_by( 'slug', $slug, $tax );
			return $t && ! is_wp_error( $t ) ? (int) $t->term_id : 0;
		}
		$u = get_user_by( 'slug', $slug );
		return $u ? (int) $u->ID : 0;
	}

	/**
	 * Write the chosen sections of an export file into this site.
	 * @return array { ok: string[], warn: string[], error: string[] }
	 */
	public static function import_data( array $data, array $selected ) {
		$r  = array( 'ok' => array(), 'warn' => array(), 'error' => array() );
		$in = isset( $data['sections'] ) && is_array( $data['sections'] ) ? $data['sections'] : array();
		$names = self::sections();

		foreach ( $selected as $name ) {
			if ( isset( $names[ $name ] ) && ! isset( $in[ $name ] ) ) {
				$r['warn'][] = $names[ $name ][0] . ': not in this file, left as it is.';
			}
		}

		if ( in_array( 'settings', $selected, true ) && isset( $in['settings'] ) && is_array( $in['settings'] ) ) {
			update_option( SFE_Settings::OPTION, SFE_Settings::sanitize( $in['settings'] ) );
			$r['ok'][] = 'Settings imported.';
		}

		$global_ok = false;
		if ( in_array( 'global', $selected, true ) && isset( $in['global'] ) && is_array( $in['global'] ) ) {
			$list = SFE_Global::sanitize_list( $in['global'] );
			if ( is_wp_error( $list ) ) {
				$r['error'][] = 'Global Schemas not imported: ' . $list->get_error_message();
			} else {
				SFE_Global::save( $list );
				$global_ok = true;
				$r['ok'][] = 'Global Schemas imported (' . count( $list ) . ').';
			}
		}

		if ( in_array( 'ctemplates', $selected, true ) && isset( $in['ctemplates'] ) && is_array( $in['ctemplates'] ) ) {
			$list = SFE_CTemplates::sanitize_list( $in['ctemplates'] );
			SFE_CTemplates::save( $list );
			$r['ok'][] = 'Custom Schema Templates imported (' . count( $list ) . ').';
			if ( count( $list ) < count( $in['ctemplates'] ) ) {
				$r['warn'][] = 'Custom Schema Templates: ' . ( count( $in['ctemplates'] ) - count( $list ) ) . ' template(s) in the file were not valid and were skipped.';
			}
		}

		if ( in_array( 'archives', $selected, true ) && isset( $in['archives'] ) && is_array( $in['archives'] ) ) {
			$valid  = SFE_Settings::archive_types();
			$new    = array();
			$count  = 0;
			$skip   = 0;
			$schemas = is_array( $in['archives']['schemas'] ?? null ) ? $in['archives']['schemas'] : array();
			foreach ( $schemas as $key => $list ) {
				if ( ! isset( $valid[ $key ] ) ) {
					++$skip;
					continue;
				}
				$new[ $key ] = self::clean_entries( $list, 'archive', $key );
				++$count;
			}
			update_option( SFE_Templates::ARCHIVE_OPTION, $new, false );
			update_option( SFE_Global::OFF_OPTION, array(), false );
			$off = is_array( $in['archives']['off'] ?? null ) ? $in['archives']['off'] : array();
			foreach ( $off as $key => $ids ) {
				if ( isset( $valid[ $key ] ) && is_array( $ids ) ) {
					SFE_Global::off_set( 'archive', $key, $ids );
				}
			}
			$r['ok'][] = 'Archive schemas imported (' . $count . ').';
			if ( $skip ) {
				$r['warn'][] = 'Archive schemas: ' . $skip . ' archive(s) from the file do not exist on this site and were skipped.';
			}
		}

		foreach ( array( 'posts' => 'post', 'terms' => 'term', 'users' => 'user' ) as $name => $kind ) {
			if ( ! in_array( $name, $selected, true ) || ! isset( $in[ $name ] ) || ! is_array( $in[ $name ] ) ) {
				continue;
			}
			$done = 0;
			$skip = 0;
			foreach ( $in[ $name ] as $e ) {
				$id = is_array( $e ) ? self::find_object( $kind, $e ) : 0;
				if ( ! $id ) {
					++$skip;
					continue;
				}
				if ( isset( $e['schemas'] ) && is_array( $e['schemas'] ) ) {
					SFE_Templates::save( $id, self::clean_entries( $e['schemas'], $kind ), $kind );
				}
				if ( isset( $e['off'] ) && is_array( $e['off'] ) ) {
					SFE_Global::off_set( $kind, $id, $e['off'] );
				}
				++$done;
			}
			$r['ok'][] = $names[ $name ][0] . ' imported (' . $done . ').';
			if ( $skip ) {
				$r['warn'][] = $names[ $name ][0] . ': ' . $skip . ' item(s) could not be matched to content on this site (matched by slug) and were skipped.';
			}
		}
		return $r;
	}

	/* ------------------------------------------------------------------ reset */

	/** Back to what a fresh install looks like: no saved data, default settings. */
	public static function reset_all() {
		delete_option( SFE_Templates::ARCHIVE_OPTION );
		delete_option( SFE_Global::OPTION );
		delete_option( SFE_Global::OFF_OPTION );
		delete_option( SFE_CTemplates::OPTION );
		delete_option( SFE_Settings::OPTION );
		delete_option( self::DELETE_OPTION );
		add_option( SFE_Settings::OPTION, SFE_Settings::defaults() );
		foreach ( array( 'post', 'term', 'user' ) as $kind ) {
			delete_metadata( $kind, 0, SFE_Templates::META, '', true );
			delete_metadata( $kind, 0, SFE_Global::OFF_META, '', true );
		}
		delete_metadata( 'user', 0, 'sfe_conflict_dismissed', '', true );
	}

	/* ------------------------------------------------------------------ request handlers */

	private static function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You are not allowed to do this.', 403 );
		}
		check_admin_referer( $action );
	}

	private static function selected_sections() {
		$raw = isset( $_POST['sections'] ) ? (array) wp_unslash( $_POST['sections'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard()
		return array_values( array_intersect( array_keys( self::sections() ), array_map( 'sanitize_key', $raw ) ) );
	}

	private static function back( $type, array $lines ) {
		set_transient( 'sfe_tools_notice_' . get_current_user_id(), array( 'type' => $type, 'lines' => $lines ), 300 );
		wp_safe_redirect( admin_url( 'options-general.php?page=' . SFE_Settings::SLUG . '&tab=importexport' ) );
		exit;
	}

	public static function handle_export() {
		self::guard( 'sfe_export' );
		$sel = self::selected_sections();
		if ( ! $sel ) {
			self::back( 'error', array( 'Choose at least one thing to export.' ) );
		}
		$json = wp_json_encode( self::export_data( $sel ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="schema-for-everyone-export-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON download
		exit;
	}

	public static function handle_import() {
		self::guard( 'sfe_import' );
		$sel  = self::selected_sections();
		$file = isset( $_FILES['sfe_import_file'] ) ? $_FILES['sfe_import_file'] : null; // phpcs:ignore
		if ( ! $sel ) {
			self::back( 'error', array( 'Choose at least one thing to import.' ) );
		}
		if ( ! $file || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::back( 'error', array( 'Choose an export file (.json) to import.' ) );
		}
		if ( $file['size'] > self::MAX_SIZE ) {
			self::back( 'error', array( 'The file is too large (limit 10 MB).' ) );
		}
		$data = json_decode( (string) file_get_contents( $file['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$err  = self::validate( $data );
		if ( $err ) {
			self::back( 'error', array( $err ) );
		}
		$res   = self::import_data( $data, $sel );
		$lines = array_merge( $res['ok'], $res['warn'], $res['error'] );
		self::back( $res['error'] ? 'warning' : 'success', $lines ? $lines : array( 'Nothing to import.' ) );
	}

	/** @return string error message, or '' when the file is an export of this plugin */
	public static function validate( $data ) {
		if ( ! is_array( $data ) || ( $data['plugin'] ?? '' ) !== 'schema-for-everyone' || ! isset( $data['sections'] ) || ! is_array( $data['sections'] ) ) {
			return 'This is not a Schema for Everyone export file.';
		}
		if ( (int) ( $data['format'] ?? 0 ) > self::FORMAT ) {
			return 'This file was made by a newer version of the plugin. Update the plugin and try again.';
		}
		return '';
	}

	public static function handle_uninstall_pref() {
		self::guard( 'sfe_uninstall_pref' );
		if ( ! empty( $_POST['sfe_delete_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard()
			update_option( self::DELETE_OPTION, 1, false );
			self::back( 'success', array( 'Saved. All plugin data will be deleted when this plugin is deleted from the Plugins screen.' ) );
		}
		delete_option( self::DELETE_OPTION );
		self::back( 'success', array( 'Saved. Your schema data will be kept if this plugin is deleted.' ) );
	}

	public static function handle_reset() {
		self::guard( 'sfe_reset' );
		$confirm = isset( $_POST['sfe_reset_confirm'] ) ? trim( (string) wp_unslash( $_POST['sfe_reset_confirm'] ) ) : ''; // phpcs:ignore
		if ( 'RESET' !== $confirm ) {
			self::back( 'error', array( 'Nothing was reset. Type RESET in the box to confirm.' ) );
		}
		self::reset_all();
		self::back( 'success', array( 'All settings and schema data were reset. The plugin is now as it was after a fresh install.' ) );
	}

	/* ------------------------------------------------------------------ the tab */

	private static function notice_html() {
		$key = 'sfe_tools_notice_' . get_current_user_id();
		$n   = get_transient( $key );
		if ( ! is_array( $n ) ) {
			return '';
		}
		delete_transient( $key );
		$cls  = 'success' === $n['type'] ? 'notice-success' : ( 'warning' === $n['type'] ? 'notice-warning' : 'notice-error' );
		$html = '<div class="notice ' . esc_attr( $cls ) . ' inline sfe-a-notice">';
		foreach ( (array) $n['lines'] as $line ) {
			$html .= '<p>' . esc_html( $line ) . '</p>';
		}
		return $html . '</div>';
	}

	private static function checks() {
		$html = '<div class="sfe-a-checks">';
		foreach ( self::sections() as $key => $s ) {
			$html .= '<label class="sfe-a-check"><input type="checkbox" name="sections[]" value="' . esc_attr( $key ) . '" checked> <span><strong>' . esc_html( $s[0] ) . '</strong><em>' . esc_html( $s[1] ) . '</em></span></label>';
		}
		return $html . '</div>';
	}

	/** Contents of the Import/Export tab pane (inside .sfe-a-tabpane). */
	public static function render_tab() {
		$post = esc_url( admin_url( 'admin-post.php' ) );
		?>
		<div class="sfe-a-card">
			<div class="sfe-a-card-head">
				<h2 class="sfe-a-card-title">Import/Export</h2>
				<p class="sfe-a-card-desc">Back up the plugin's data, move it to another site, or start again from a clean install.</p>
			</div>
			<div class="sfe-a-tools">
				<?php echo self::notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>

				<section class="sfe-a-tool">
					<h3>Export</h3>
					<p class="sfe-a-desc">Choose what to include. You get a .json file you can keep as a backup or import on another site.</p>
					<form method="post" action="<?php echo $post; // phpcs:ignore ?>">
						<input type="hidden" name="action" value="sfe_export">
						<?php wp_nonce_field( 'sfe_export' ); ?>
						<?php echo self::checks(); // phpcs:ignore ?>
						<p><button type="submit" class="button button-primary">Download Export File</button></p>
					</form>
				</section>

				<section class="sfe-a-tool">
					<h3>Import</h3>
					<p class="sfe-a-desc">Upload a file exported from this plugin. Settings, Archive schemas and Global Schemas are replaced by the ones in the file. Posts, terms and authors are matched by slug; only the items in the file are changed. Content that does not exist on this site is skipped. Export a backup first if you are not sure.</p>
					<form method="post" action="<?php echo $post; // phpcs:ignore ?>" enctype="multipart/form-data">
						<input type="hidden" name="action" value="sfe_import">
						<?php wp_nonce_field( 'sfe_import' ); ?>
						<p><input type="file" name="sfe_import_file" accept=".json,application/json"></p>
						<?php echo self::checks(); // phpcs:ignore ?>
						<p><button type="submit" class="button button-primary">Import</button></p>
					</form>
				</section>

				<section class="sfe-a-tool">
					<h3>When the plugin is deleted</h3>
					<p class="sfe-a-desc">By default your schema data stays in the database when this plugin is deleted, so nothing is lost if you install it again. Tick the box if you want a clean removal. This only takes effect when the plugin is deleted from the Plugins screen; deactivating the plugin never deletes data.</p>
					<form method="post" action="<?php echo $post; // phpcs:ignore ?>">
						<input type="hidden" name="action" value="sfe_uninstall_pref">
						<?php wp_nonce_field( 'sfe_uninstall_pref' ); ?>
						<p><label class="sfe-a-check"><input type="checkbox" name="sfe_delete_data" value="1" <?php checked( (bool) get_option( self::DELETE_OPTION ) ); ?>> <span><strong>Delete all plugin data when the plugin is deleted</strong><em>Settings, Archive schemas, Global Schemas and the schema saved on posts, terms and authors.</em></span></label></p>
						<p><button type="submit" class="button button-primary">Save</button></p>
					</form>
				</section>

				<section class="sfe-a-tool sfe-a-tool-danger">
					<h3>Reset All Settings</h3>
					<p class="sfe-a-desc">Deletes all settings, Archive schemas, Global Schemas and the schema saved on posts, pages, terms and authors, and returns the plugin to how it was right after a fresh install. This cannot be undone. Export a backup first.</p>
					<form method="post" action="<?php echo $post; // phpcs:ignore ?>" data-sfe-reset>
						<input type="hidden" name="action" value="sfe_reset">
						<?php wp_nonce_field( 'sfe_reset' ); ?>
						<p><label for="sfe-reset-confirm">Type <strong>RESET</strong> to confirm</label><br>
						<input type="text" id="sfe-reset-confirm" name="sfe_reset_confirm" autocomplete="off" class="regular-text"></p>
						<p><button type="submit" class="button sfe-a-btn-danger" disabled>Reset All Settings</button></p>
					</form>
				</section>
			</div>
		</div>
		<?php
	}
}
