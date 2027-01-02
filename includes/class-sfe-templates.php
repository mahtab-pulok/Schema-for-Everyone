<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schema template registry, sanitizing and JSON-LD builders.
 * Per-object data lives in one meta key (_sfe_schemas), on a post or on a term: a JSON array of entries
 *   { id, type, name, data{...} }   (type = article|product|collection|organization|website|custom)
 * "kind" is 'post' (posts, pages, products...) or 'term' (category, tag, product category... archives).
 */
class SFE_Templates {

	const META = '_sfe_schemas';

	/* ------------------------------------------------------------------
	 * Registry (also sent to the JS UI, so fields are defined only here)
	 * $kind = 'post' | 'term' limits the list to templates usable there.
	 * ---------------------------------------------------------------- */
	public static function registry( $kind = '', $key = '' ) {
		$all = self::all_templates();
		if ( '' === $kind || 'global' === $kind ) {
			return $all; // global schemas can use every template; the conditions decide where they run
		}
		return array_filter( $all, function ( $t ) use ( $kind, $key ) {
			// A page the site shows as an archive (the Posts page, the Shop page) is a 'post' that is given the key of that archive:
			// it can use the post templates and the archive templates (CollectionPage) that fit that archive.
			if ( 'post' === $kind && '' !== $key ) {
				if ( in_array( 'post', $t['contexts'], true ) ) {
					return true;
				}
				return in_array( 'archive', $t['contexts'], true ) && ( empty( $t['only_keys'] ) || in_array( $key, $t['only_keys'], true ) );
			}
			if ( ! in_array( $kind, $t['contexts'], true ) ) {
				return false;
			}
			// some templates only make sense for particular archive keys (e.g. ProfilePage for author archives)
			return 'archive' !== $kind || empty( $t['only_keys'] ) || in_array( $key, $t['only_keys'], true );
		} );
	}

	private static function all_templates() {
		$article_default = SFE_Settings::get( 'default_article_type', 'Article' );
		return array(
			'article'      => array(
				'label'    => 'Article',
				'contexts' => array( 'post' ),
				'fields' => array(
					array( 'key' => 'article_type', 'label' => 'Article Type', 'type' => 'radio', 'default' => $article_default,
						'options' => array( 'Article' => 'Article', 'BlogPosting' => 'Blog Post', 'NewsArticle' => 'News Article' ) ),
					array( 'key' => 'headline', 'label' => 'Headline', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
					array( 'key' => 'keywords', 'label' => 'Keywords', 'type' => 'text', 'placeholder' => '%focuskw%', 'required' => true ),
					array( 'key' => 'author_name', 'label' => 'Author Name', 'type' => 'text', 'placeholder' => '%author%' ),
					array( 'key' => 'speakable', 'label' => 'Enable Speakable', 'type' => 'select', 'options' => array( '' => 'Disable (default)', 'yes' => 'Enable' ),
						'help' => 'Add speakable attributes to Article Schema.' ),
					array( 'key' => 'css_selectors', 'label' => 'Speakable', 'type' => 'repeater', 'item_label' => 'cssSelector', 'add_label' => 'Add Property', 'show_if' => array( 'speakable' => 'yes' ), 'nested' => true, 'min_rows' => 2,
						'help' => 'The CSS selectors of the parts of the page that Google may read aloud. Leave them empty to use headline and summary.',
						'fields' => array(
							array( 'key' => 'selector', 'type' => 'text', 'placeholder' => 'headline', 'placeholders' => array( 'headline', 'summary' ) ),
						) ),
				),
			),
			'product'      => array(
				'label'    => 'Product',
				'contexts' => array( 'post' ),
				'fields' => array(
					array( 'key' => 'name', 'label' => 'Product Name', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
					array( 'key' => 'brand', 'label' => 'Brand', 'type' => 'text', 'placeholder' => 'WooCommerce brand (auto)' ),
					array( 'key' => 'sku', 'label' => 'SKU', 'type' => 'text', 'placeholder' => 'WooCommerce SKU (auto)' ),
					array( 'key' => 'gtin', 'label' => 'GTIN / EAN / UPC', 'type' => 'text' ),
					array( 'key' => 'h_offer', 'label' => 'Offers', 'type' => 'heading' ),
					array( 'key' => 'price', 'label' => 'Price', 'type' => 'number', 'placeholder' => '49.99 (WooCommerce price auto)' ),
					array( 'key' => 'currency', 'label' => 'Currency', 'type' => 'text', 'placeholder' => 'USD (WooCommerce currency auto)' ),
					array( 'key' => 'availability', 'label' => 'Availability', 'type' => 'select',
						'options' => array( '' => 'Auto (WooCommerce stock / In stock)', 'InStock' => 'In stock', 'OutOfStock' => 'Out of stock', 'PreOrder' => 'Pre-order', 'BackOrder' => 'Back order', 'SoldOut' => 'Sold out', 'LimitedAvailability' => 'Limited availability' ) ),
					array( 'key' => 'price_valid_until', 'label' => 'Price Valid Until', 'type' => 'date' ),
					array( 'key' => 'offer_url', 'label' => 'Offer URL (buy / affiliate link)', 'type' => 'url', 'placeholder' => '%url%' ),
					array( 'key' => 'h_review', 'label' => 'Review', 'type' => 'heading' ),
					array( 'key' => 'rating_value', 'label' => 'Rating Value (1-5)', 'type' => 'number', 'placeholder' => 'WooCommerce rating (auto)' ),
					array( 'key' => 'review_count', 'label' => 'Review Count', 'type' => 'number', 'placeholder' => 'WooCommerce review count (auto)' ),
				),
			),
			'productgroup' => array(
				'label'    => 'Product Group',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Product Name', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
					array( 'key' => 'brand', 'label' => 'Brand', 'type' => 'text', 'placeholder' => 'WooCommerce brand (auto)' ),
					array( 'key' => 'group_id', 'label' => 'Product Group ID', 'type' => 'text', 'placeholder' => 'WooCommerce SKU of the product (auto), or its ID', 'help' => 'The parent SKU that all the variants share. The variants themselves (colour, size, price, stock) come from WooCommerce automatically.' ),
					array( 'key' => 'h_review', 'label' => 'Review', 'type' => 'heading' ),
					array( 'key' => 'rating_value', 'label' => 'Rating Value (1-5)', 'type' => 'number', 'placeholder' => 'WooCommerce rating (auto)' ),
					array( 'key' => 'review_count', 'label' => 'Review Count', 'type' => 'number', 'placeholder' => 'WooCommerce review count (auto)' ),
				),
			),
			'eddproduct'   => array(
				'label'    => 'EDD Product',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Product Name', 'type' => 'text', 'placeholder' => '%title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'category', 'label' => 'Category', 'type' => 'text', 'placeholder' => 'EDD Download Categories (auto)' ),
					array( 'key' => 'sku', 'label' => 'SKU', 'type' => 'text', 'placeholder' => 'EDD SKU (auto, when SKUs are on in EDD)' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
					array( 'key' => 'h_offer', 'label' => 'Offers', 'type' => 'heading' ),
					array( 'key' => 'price', 'label' => 'Price', 'type' => 'number', 'placeholder' => 'EDD price (auto)', 'help' => 'Leave it empty to use the EDD price. A download with variable prices gets one offer for each price option.' ),
					array( 'key' => 'currency', 'label' => 'Currency', 'type' => 'text', 'placeholder' => 'USD (EDD currency auto)' ),
				),
			),
			'qapage'       => array(
				'label'    => 'QAPage',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Question', 'type' => 'text', 'placeholder' => '%title%', 'required' => true, 'help' => 'For a bbPress topic: the topic title. The answers are the replies of the topic and are added automatically.' ),
					array( 'key' => 'text', 'label' => 'Question Details', 'type' => 'textarea', 'placeholder' => 'The content of the topic (auto)' ),
				),
			),
			'podcast'      => array(
				'label'    => 'Podcast Episode',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Episode Name', 'type' => 'text', 'placeholder' => '%title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Episode Description', 'type' => 'textarea', 'placeholder' => '%seo_description%', 'help' => 'A plaintext description of the episode without HTML tags.' ),
					array( 'key' => 'author', 'label' => 'Author Name', 'type' => 'text', 'placeholder' => '%author%', 'required' => true ),
					array( 'key' => 'duration', 'label' => 'Episode Duration', 'type' => 'text', 'help' => 'ISO 8601 duration format. Example: PT37M.' ),
					array( 'key' => 'url', 'label' => 'Episode URL', 'type' => 'url', 'placeholder' => '%url%', 'help' => 'By default, current post URL is used.' ),
					array( 'key' => 'image', 'label' => 'Episode Image URL', 'type' => 'url', 'placeholder' => '%podcast_image%', 'help' => 'If empty, podcast channel image will be used from the Settings page.' ),
					array( 'key' => 'family_friendly', 'label' => 'Is episode family friendly?', 'type' => 'radio', 'default' => 'yes', 'options' => array( 'yes' => 'Yes', 'no' => 'No' ) ),
					array( 'key' => 'audio_url', 'label' => 'Audio File URL', 'type' => 'url', 'required' => true, 'help' => 'Fully-qualified URL of the episode audio file, including the format extension (for example, .wav, .mp3)' ),
					array( 'key' => 'season_number', 'label' => 'Season Number', 'type' => 'number', 'help' => 'Position of the season within an ordered group of seasons (1, 2, 3, etc).' ),
					array( 'key' => 'season_name', 'label' => 'Season Name', 'type' => 'text' ),
					array( 'key' => 'season_url', 'label' => 'Season URL', 'type' => 'url' ),
					array( 'key' => 'episode_number', 'label' => 'Episode Number', 'type' => 'number', 'help' => 'Position of the episode within an ordered group of episodes (1, 2, 3, etc).' ),
				),
			),
			'profile'      => array(
				'label'     => 'ProfilePage',
				'contexts'  => array( 'user', 'archive' ),
				'only_keys' => array( 'author' ),
				'fields'    => array(
					array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => '%title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%excerpt%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
					array( 'key' => 'job_title', 'label' => 'Job Title', 'type' => 'text' ),
					array( 'key' => 'same_as', 'label' => 'Social profiles (sameAs), one URL per line', 'type' => 'textarea', 'placeholder' => 'Author website (auto)' ),
				),
			),
			'collection'   => array(
				'label'    => 'CollectionPage',
				'contexts' => array( 'term', 'user', 'archive' ),
				'fields'   => array(
					array( 'key' => 'page_type', 'label' => 'Page Type', 'type' => 'select',
						'options' => array( '' => 'CollectionPage (default)', 'SearchResultsPage' => 'SearchResultsPage' ) ),
					array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
					array( 'key' => 'include_items', 'label' => 'List the posts shown on this archive (ItemList)', 'type' => 'select',
						'options' => array( '' => 'Yes (default)', 'no' => 'No' ) ),
				),
			),
			'website'      => array(
				'label'    => 'WebSite',
				'contexts' => array( 'post', 'term', 'user', 'archive' ),
				'fields' => array(
					array( 'key' => 'name', 'label' => 'Site Name', 'type' => 'text', 'placeholder' => '%sitename%', 'required' => true ),
					array( 'key' => 'alt_name', 'label' => 'Alternate Name', 'type' => 'text', 'placeholder' => 'Settings > Alternate site name' ),
					array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'placeholder' => 'Home URL (auto)' ),
					array( 'key' => 'search_action', 'label' => 'Sitelinks Search Box', 'type' => 'select',
						'options' => array( '' => 'Default (Settings)', 'yes' => 'Yes', 'no' => 'No' ) ),
				),
			),
			'aboutpage'    => array(
				'label'    => 'AboutPage',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => '%title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
				),
			),
			'contactpage'  => array(
				'label'    => 'ContactPage',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => '%title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
				),
			),
			'faq'          => array(
				'label'    => 'FAQPage',
				'contexts' => array( 'post', 'term', 'user', 'archive' ),
				'fields'   => array(
					array( 'key' => 'questions', 'label' => 'Questions', 'type' => 'repeater', 'item_label' => 'Question', 'add_label' => 'Add Question',
						'fields' => array(
							array( 'key' => 'question', 'label' => 'Question', 'type' => 'text', 'required' => true ),
							array( 'key' => 'answer', 'label' => 'Answer', 'type' => 'textarea', 'required' => true ),
						) ),
				),
			),
			'howto'        => array(
				'label'    => 'HowTo',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Title', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
					array( 'key' => 'total_time', 'label' => 'Total Time (minutes)', 'type' => 'number', 'placeholder' => '30' ),
					array( 'key' => 'steps', 'label' => 'Steps', 'type' => 'repeater', 'item_label' => 'Step', 'add_label' => 'Add Step',
						'fields' => array(
							array( 'key' => 'name', 'label' => 'Step Name', 'type' => 'text' ),
							array( 'key' => 'text', 'label' => 'Instructions', 'type' => 'textarea', 'required' => true ),
							array( 'key' => 'image', 'label' => 'Step Image URL', 'type' => 'url' ),
						) ),
				),
			),
			'review'       => array(
				'label'    => 'Review',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'item_name', 'label' => 'Item Reviewed (name)', 'type' => 'text', 'placeholder' => '%title%', 'required' => true ),
					array( 'key' => 'item_type', 'label' => 'Item Type', 'type' => 'select',
						'options' => array_merge( array( '' => 'Product (default)' ), array_combine( self::review_item_types(), self::review_item_types() ) ) ),
					array( 'key' => 'item_url', 'label' => 'Item URL', 'type' => 'url', 'placeholder' => 'Product URL (auto on WooCommerce products)' ),
					array( 'key' => 'item_image', 'label' => 'Item Image URL', 'type' => 'url', 'placeholder' => 'Product image (auto on WooCommerce products)' ),
					array( 'key' => 'rating_value', 'label' => 'Your Rating', 'type' => 'number', 'placeholder' => '4.5', 'required' => true ),
					array( 'key' => 'best_rating', 'label' => 'Best Rating (the top of your scale)', 'type' => 'number', 'placeholder' => '5' ),
					array( 'key' => 'name', 'label' => 'Review Headline', 'type' => 'text', 'placeholder' => '%seo_title%' ),
					array( 'key' => 'body', 'label' => 'Review Summary', 'type' => 'textarea', 'placeholder' => '%excerpt%' ),
					array( 'key' => 'pros', 'label' => 'Pros, one per line', 'type' => 'textarea' ),
					array( 'key' => 'cons', 'label' => 'Cons, one per line', 'type' => 'textarea' ),
					array( 'key' => 'author_name', 'label' => 'Reviewer Name', 'type' => 'text', 'placeholder' => '%author%' ),
				),
			),
			'software'     => array(
				'label'    => 'SoftwareApplication',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'app_type', 'label' => 'Type', 'type' => 'select',
						'options' => array( '' => 'SoftwareApplication (default)', 'WebApplication' => 'WebApplication', 'MobileApplication' => 'MobileApplication' ) ),
					array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => '%title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
					array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'placeholder' => '%url%' ),
					array( 'key' => 'category', 'label' => 'Category', 'type' => 'select',
						'options' => array_merge( array( '' => 'None' ), array_combine( self::software_categories(), self::software_categories() ) ) ),
					array( 'key' => 'operating_system', 'label' => 'Operating System', 'type' => 'text', 'placeholder' => 'Windows, macOS, Android, Web' ),
					array( 'key' => 'h_offers', 'label' => 'Offers', 'type' => 'heading' ),
					array( 'key' => 'price', 'label' => 'Price (0 = free)', 'type' => 'number', 'placeholder' => '0' ),
					array( 'key' => 'currency', 'label' => 'Currency', 'type' => 'text', 'placeholder' => 'USD' ),
					array( 'key' => 'h_review', 'label' => 'Review', 'type' => 'heading' ),
					array( 'key' => 'rating_value', 'label' => 'Rating Value (1-5)', 'type' => 'number' ),
					array( 'key' => 'rating_count', 'label' => 'Rating Count', 'type' => 'number' ),
				),
			),
			'video'        => array(
				'label'    => 'VideoObject',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Video Title', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'thumbnail', 'label' => 'Thumbnail URL', 'type' => 'url', 'placeholder' => '%image%', 'required' => true ),
					array( 'key' => 'upload_date', 'label' => 'Upload Date (YYYY-MM-DD)', 'type' => 'text', 'placeholder' => 'Post date (auto)', 'required' => true ),
					array( 'key' => 'content_url', 'label' => 'Video File URL (.mp4...)', 'type' => 'url' ),
					array( 'key' => 'embed_url', 'label' => 'Embed URL (YouTube / Vimeo embed link)', 'type' => 'url' ),
					array( 'key' => 'duration', 'label' => 'Duration (mm:ss, hh:mm:ss or minutes)', 'type' => 'text', 'placeholder' => '12:30' ),
				),
			),
			'event'        => array(
				'label'    => 'Event',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Headline', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'event_type', 'label' => 'Event Type', 'type' => 'select', 'default' => 'Event', 'options' => self::EVENT_TYPES ),
					array( 'key' => 'event_status', 'label' => 'Event Status', 'type' => 'select', 'default' => 'EventScheduled',
						'options' => array( 'none' => 'None', 'EventScheduled' => 'Scheduled', 'EventCancelled' => 'Cancelled', 'EventPostponed' => 'Postponed', 'EventRescheduled' => 'Rescheduled', 'EventMovedOnline' => 'Moved Online' ) ),
					array( 'key' => 'attendance_mode', 'label' => 'Event Attendance Mode', 'type' => 'select', 'default' => 'Offline',
						'options' => array( 'Offline' => 'Offline', 'Online' => 'Online', 'Mixed' => 'Online + Offline' ) ),
					array( 'key' => 'venue_name', 'label' => 'Venue Name', 'type' => 'text' ),
					array( 'key' => 'venue_url', 'label' => 'Venue URL', 'type' => 'url' ),
					array( 'key' => 'h_address', 'label' => 'Address', 'type' => 'heading' ),
					array( 'key' => 'street_address', 'label' => 'Street Address', 'type' => 'text' ),
					array( 'key' => 'city', 'label' => 'Locality', 'type' => 'text' ),
					array( 'key' => 'region', 'label' => 'Region', 'type' => 'text' ),
					array( 'key' => 'postal_code', 'label' => 'Postal Code', 'type' => 'text' ),
					array( 'key' => 'country', 'label' => 'Country', 'type' => 'text', 'placeholder' => 'BD' ),
					array( 'key' => 'h_performer', 'label' => 'Performer Information', 'type' => 'heading', 'span' => 3 ),
					array( 'key' => 'performer_type', 'label' => 'Performer', 'type' => 'radio', 'default' => 'Person',
						'options' => array( 'Organization' => 'Organization', 'Person' => 'Person' ) ),
					array( 'key' => 'performer', 'label' => 'Name', 'type' => 'text' ),
					array( 'key' => 'performer_url', 'label' => 'Website or Social Link', 'type' => 'url' ),
					array( 'key' => 'start_date', 'label' => 'Start Date', 'type' => 'datetime', 'required' => true ),
					array( 'key' => 'end_date', 'label' => 'End Date', 'type' => 'datetime' ),
					array( 'key' => 'h_offers', 'label' => 'Offers', 'type' => 'heading' ),
					array( 'key' => 'ticket_url', 'label' => 'URL', 'type' => 'url', 'placeholder' => '%url%' ),
					array( 'key' => 'price', 'label' => 'Price (0 = free)', 'type' => 'number' ),
					array( 'key' => 'currency', 'label' => 'Currency', 'type' => 'text', 'placeholder' => 'USD' ),
					array( 'key' => 'availability', 'label' => 'Availability', 'type' => 'select', 'default' => 'InStock',
						'options' => array( 'InStock' => 'In Stock', 'SoldOut' => 'Sold Out', 'PreOrder' => 'Preorder' ) ),
					array( 'key' => 'valid_from', 'label' => 'Price Valid From', 'type' => 'datetime' ),
					array( 'key' => 'inventory_level', 'label' => 'Inventory Level', 'type' => 'number' ),
					array( 'key' => 'h_review', 'label' => 'Review', 'type' => 'heading' ),
					array( 'key' => 'rating_value', 'label' => 'Rating', 'type' => 'number' ),
					array( 'key' => 'rating_min', 'label' => 'Rating Minimum', 'type' => 'number', 'placeholder' => '1' ),
					array( 'key' => 'rating_max', 'label' => 'Rating Maximum', 'type' => 'number', 'placeholder' => '5' ),
				),
			),
			'recipe'       => array(
				'label'    => 'Recipe',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Headline', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%' ),
					array( 'key' => 'author_name', 'label' => 'Author Name', 'type' => 'text', 'placeholder' => '%author%' ),
					array( 'key' => 'prep_time', 'label' => 'Preparation Time', 'type' => 'text', 'placeholder' => 'PT15M', 'help' => 'ISO 8601 duration format. Example: PT1H30M' ),
					array( 'key' => 'cook_time', 'label' => 'Cooking Time', 'type' => 'text', 'placeholder' => 'PT30M', 'help' => 'ISO 8601 duration format. Example: PT1H30M' ),
					array( 'key' => 'total_time', 'label' => 'Total Time', 'type' => 'text', 'placeholder' => 'PT45M', 'help' => 'ISO 8601 duration format. Example: PT1H30M. Left empty, it is the preparation time plus the cooking time.' ),
					array( 'key' => 'category', 'label' => 'Type', 'type' => 'text', 'help' => 'Type of dish, for example appetizer, or dessert.' ),
					array( 'key' => 'cuisine', 'label' => 'Cuisine', 'type' => 'text', 'help' => 'The cuisine of the recipe (for example, French or Ethiopian).' ),
					array( 'key' => 'keywords', 'label' => 'Keywords', 'type' => 'text', 'help' => 'Other terms for your recipe such as the season, the holiday, or other descriptors. Separate multiple entries with commas.' ),
					array( 'key' => 'yield', 'label' => 'Recipe Yield', 'type' => 'text', 'help' => 'Quantity produced by the recipe, for example 4 servings' ),
					array( 'key' => 'calories', 'label' => 'Calories', 'type' => 'text', 'help' => 'The number of calories in the recipe. Optional.' ),
					array( 'key' => 'ingredients', 'label' => 'Recipe Ingredients, one per line', 'type' => 'textarea', 'required' => true ),
					array( 'key' => 'h_review', 'label' => 'Review', 'type' => 'heading' ),
					array( 'key' => 'rating_value', 'label' => 'Rating', 'type' => 'number', 'help' => 'Rating score' ),
					array( 'key' => 'rating_min', 'label' => 'Rating Minimum', 'type' => 'number', 'placeholder' => '1', 'help' => 'Rating minimum score' ),
					array( 'key' => 'rating_max', 'label' => 'Rating Maximum', 'type' => 'number', 'placeholder' => '5', 'help' => 'Rating maximum score' ),
					array( 'key' => 'h_video', 'label' => 'Video', 'type' => 'heading', 'span' => 7 ),
					array( 'key' => 'video_name', 'label' => 'Name', 'type' => 'text', 'help' => 'A recipe video Name' ),
					array( 'key' => 'video_description', 'label' => 'Description', 'type' => 'textarea', 'help' => 'A recipe video Description' ),
					array( 'key' => 'video_url', 'label' => 'Video URL', 'type' => 'url', 'help' => 'A video URL. Optional.' ),
					array( 'key' => 'video_thumbnail', 'label' => 'Recipe Video Thumbnail', 'type' => 'url', 'help' => 'A recipe video thumbnail URL' ),
					array( 'key' => 'video_content_url', 'label' => 'Content URL', 'type' => 'url', 'help' => 'A URL pointing to the actual video media file' ),
					array( 'key' => 'video_duration', 'label' => 'Duration', 'type' => 'text', 'help' => 'ISO 8601 duration format. Example: PT1H30M' ),
					array( 'key' => 'video_upload_date', 'label' => 'Video Upload Date', 'type' => 'date' ),
					array( 'key' => 'instruction_type', 'label' => 'Instruction Type', 'type' => 'radio', 'default' => 'Single',
						'options' => array( 'Single' => 'Single Field', 'HowToStep' => 'How To Step' ) ),
					array( 'key' => 'instructions', 'label' => 'Recipe Instructions', 'type' => 'textarea', 'show_if' => array( 'instruction_type' => 'Single' ) ),
					array( 'key' => 'steps', 'label' => 'Recipe Instructions', 'type' => 'repeater', 'item_label' => 'Step', 'add_label' => 'Add Step', 'show_if' => array( 'instruction_type' => 'HowToStep' ),
						'fields' => array(
							array( 'key' => 'name', 'label' => 'Step Name', 'type' => 'text' ),
							array( 'key' => 'text', 'label' => 'Instructions', 'type' => 'textarea', 'required' => true ),
							array( 'key' => 'image', 'label' => 'Step Image URL', 'type' => 'url' ),
						) ),
				),
			),
			'service'      => array(
				'label'    => 'Service',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Headline', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'service_type', 'label' => 'Service Type', 'type' => 'text', 'help' => "The type of service being offered, e.g. veterans' benefits, emergency relief, etc." ),
					array( 'key' => 'h_offers', 'label' => 'Offers', 'type' => 'heading' ),
					array( 'key' => 'price', 'label' => 'Price', 'type' => 'number' ),
					array( 'key' => 'currency', 'label' => 'Currency', 'type' => 'text', 'placeholder' => 'USD' ),
				),
			),
			'music'         => array(
				'label'    => 'Music',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Headline', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'placeholder' => '%url%' ),
					array( 'key' => 'music_type', 'label' => 'Music Type', 'type' => 'radio', 'default' => 'MusicGroup',
						'options' => array( 'MusicGroup' => 'MusicGroup', 'MusicAlbum' => 'MusicAlbum' ) ),
				),
			),
			'book'          => array(
				'label'    => 'Book',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Headline', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'placeholder' => '%url%', 'required' => true ),
					array( 'key' => 'author_name', 'label' => 'Author Name', 'type' => 'text', 'placeholder' => '%author%', 'required' => true ),
					array( 'key' => 'h_review', 'label' => 'Review', 'type' => 'heading', 'span' => 3 ),
					array( 'key' => 'rating_value', 'label' => 'Rating', 'type' => 'number', 'help' => 'Rating score' ),
					array( 'key' => 'rating_min', 'label' => 'Rating Minimum', 'type' => 'number', 'placeholder' => '1', 'help' => 'Rating minimum score' ),
					array( 'key' => 'rating_max', 'label' => 'Rating Maximum', 'type' => 'number', 'placeholder' => '5', 'help' => 'Rating maximum score' ),
					array( 'key' => 'editions', 'label' => 'Editions', 'type' => 'repeater', 'item_label' => 'Book Editions', 'add_label' => 'Add Edition',
						'fields' => array(
							array( 'key' => 'title', 'label' => 'Title', 'type' => 'text', 'help' => 'The title of the tome. Use for the title of the tome if it differs from the book. *Optional when tome has the same title as the book' ),
							array( 'key' => 'edition', 'label' => 'Edition', 'type' => 'text', 'help' => 'The edition of the book' ),
							array( 'key' => 'isbn', 'label' => 'ISBN', 'type' => 'text', 'help' => 'The ISBN of the print book' ),
							array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'help' => 'URL specific to this edition if one exists' ),
							array( 'key' => 'author_name', 'label' => 'Author Name', 'type' => 'text', 'placeholder' => '%author%', 'required' => true ),
							array( 'key' => 'date_published', 'label' => 'Date Published', 'type' => 'date', 'help' => 'Date of first publication of this tome' ),
							array( 'key' => 'book_format', 'label' => 'Book Format', 'type' => 'radio', 'default' => 'Hardcover',
								'options' => array( 'EBook' => 'Ebook', 'Hardcover' => 'Hardcover', 'Paperback' => 'Paperback', 'AudiobookFormat' => 'Audio Book' ) ),
						) ),
				),
			),
			'jobposting'    => array(
				'label'    => 'Job Posting',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Headline', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'currency', 'label' => 'Salary Currency', 'type' => 'text', 'help' => 'ISO 4217 Currency code. Example: EUR' ),
					array( 'key' => 'h_salary', 'label' => 'Salary', 'type' => 'heading', 'span' => 2 ),
					array( 'key' => 'salary', 'label' => 'Salary', 'type' => 'text', 'help' => 'Insert amount, e.g. 50.00, or a salary range, e.g. 40.00-50.00' ),
					array( 'key' => 'payroll', 'label' => 'Payroll', 'type' => 'select', 'help' => 'Salary amount is for',
						'options' => array( '' => 'None', 'YEAR' => 'Yearly', 'MONTH' => 'Monthly', 'WEEK' => 'Weekly', 'DAY' => 'Daily', 'HOUR' => 'Hourly' ) ),
					array( 'key' => 'date_posted', 'label' => 'Date Posted', 'type' => 'date', 'help' => 'The original date on which employer posted the job. You can leave it empty to use the post publication date as job posted date' ),
					array( 'key' => 'expiry_date', 'label' => 'Expiry Posted', 'type' => 'date', 'help' => 'The date when the job posting will expire. If a job posting never expires, or you do not know when the job will expire, do not include this property' ),
					array( 'key' => 'unpublish', 'label' => 'Unpublish when expired', 'type' => 'select', 'default' => 'yes', 'help' => 'If checked, post status will be changed to Draft and its URL will return a 404 error, as required by the Rich Result guidelines',
						'options' => array( 'yes' => 'Yes', 'no' => 'No' ) ),
					array( 'key' => 'employment_type', 'label' => 'Employment Type', 'type' => 'checkboxes',
						'options' => array( 'none' => 'None', 'FULL_TIME' => 'Full Time', 'PART_TIME' => 'Part Time', 'CONTRACTOR' => 'Contractor', 'TEMPORARY' => 'Temporary', 'INTERN' => 'Intern', 'VOLUNTEER' => 'Volunteer', 'PER_DIEM' => 'Per Diem', 'OTHER' => 'Other' ) ),
					array( 'key' => 'org_name', 'label' => 'Hiring Organization', 'type' => 'text', 'placeholder' => '%org_name%', 'help' => 'The name of the company. Leave empty to use your own company information.' ),
					array( 'key' => 'org_url', 'label' => 'Organization URL', 'type' => 'url', 'placeholder' => '%org_url%', 'help' => 'The URL of the organization offering the job position. Leave empty to use your own company information.' ),
					array( 'key' => 'org_logo', 'label' => 'Organization Logo', 'type' => 'url', 'placeholder' => '%org_logo%', 'help' => 'Logo URL of the organization offering the job position. Leave empty to use your own company information.' ),
					array( 'key' => 'posting_id', 'label' => 'Posting ID', 'type' => 'text', 'help' => "The hiring organization's unique identifier for the job." ),
					array( 'key' => 'h_address', 'label' => 'Address', 'type' => 'heading' ),
					array( 'key' => 'street_address', 'label' => 'Street Address', 'type' => 'text' ),
					array( 'key' => 'city', 'label' => 'City', 'type' => 'text' ),
					array( 'key' => 'region', 'label' => 'Region/State', 'type' => 'text' ),
					array( 'key' => 'postal_code', 'label' => 'Postal Code', 'type' => 'text' ),
					array( 'key' => 'country', 'label' => 'Country', 'type' => 'text' ),
				),
			),
			'course'        => array(
				'label'    => 'Course',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Headline', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'provider_type', 'label' => 'Course Provider', 'type' => 'radio', 'default' => 'Organization', 'required' => true,
						'options' => array( 'Organization' => 'Organization', 'Person' => 'Person' ) ),
					array( 'key' => 'provider_name', 'label' => 'Course Provider Name', 'type' => 'text' ),
					array( 'key' => 'provider_url', 'label' => 'Course Provider URL', 'type' => 'url' ),
					array( 'key' => 'h_instance', 'label' => 'Course Instance', 'type' => 'heading' ),
					array( 'key' => 'course_mode', 'label' => 'Course Mode', 'type' => 'select', 'default' => 'Online', 'help' => 'The medium through which the course will be delivered.',
						'options' => array( 'Online' => 'Online', 'Onsite' => 'On-site', 'Blended' => 'Blended' ) ),
					array( 'key' => 'workload', 'label' => 'Course Workload', 'type' => 'text', 'help' => 'Total time to watch all videos and complete all assignments and exams for the course. Use the 8601 format. Example: PT22H' ),
					array( 'key' => 'h_schedule', 'label' => 'Course Schedule', 'type' => 'heading', 'level' => 2 ),
					array( 'key' => 'duration', 'label' => 'Duration', 'type' => 'text', 'help' => 'Suggested pacing in repeatFrequency units (8601 duration format). For example, PT5H monthly means 5 hours per month. Use courseWorkload for total length.' ),
					array( 'key' => 'repeat_count', 'label' => 'Repeat Count', 'type' => 'number', 'help' => 'The numerical value for how long the course lasts for, in repeatFrequency units. For example, if the repeatFrequency is monthly and the repeatCount is 4, the course lasts for 4 months.' ),
					array( 'key' => 'repeat_frequency', 'label' => 'Repeat Frequency', 'type' => 'select', 'help' => 'The duration and repeatCount properties are relative to this field.',
						'options' => array( '' => 'Select Repeat Frequency', 'Daily' => 'Daily', 'Weekly' => 'Weekly', 'Monthly' => 'Monthly', 'Yearly' => 'Yearly' ) ),
					array( 'key' => 'start_date', 'label' => 'Start Date', 'type' => 'date', 'help' => 'The start date for the course, in 8601 date format (YYYY-MM-DD), if applicable.' ),
					array( 'key' => 'end_date', 'label' => 'End Date', 'type' => 'date', 'help' => 'The end date for the course, in 8601 date format (YYYY-MM-DD), if applicable.' ),
					array( 'key' => 'h_offers', 'label' => 'Offers', 'type' => 'heading' ),
					array( 'key' => 'category', 'label' => 'Category', 'type' => 'text', 'help' => 'The pricing category of the course. Example: Free, Partially Free, Subscription, Paid' ),
					array( 'key' => 'price', 'label' => 'Price', 'type' => 'number', 'help' => 'The numerical price of the course, if applicable.' ),
					array( 'key' => 'currency', 'label' => 'Currency', 'type' => 'text', 'help' => 'The currency of the price of the course, in ISO 4217 currency format (3 letter code), if applicable.' ),
					array( 'key' => 'h_review', 'label' => 'Review', 'type' => 'heading' ),
					array( 'key' => 'rating_value', 'label' => 'Rating', 'type' => 'number', 'help' => 'Rating score' ),
					array( 'key' => 'rating_min', 'label' => 'Rating Minimum', 'type' => 'number', 'placeholder' => '1', 'help' => 'Rating minimum score' ),
					array( 'key' => 'rating_max', 'label' => 'Rating Maximum', 'type' => 'number', 'placeholder' => '5', 'help' => 'Rating maximum score' ),
				),
			),
			'localbusiness' => array(
				'label'    => 'LocalBusiness',
				'contexts' => array( 'post', 'term', 'user', 'archive' ),
				'fields'   => array(
					array( 'key' => 'business_type', 'label' => 'Business Type', 'type' => 'select',
						'options' => array_merge( array( '' => 'Default (Settings)' ), array_combine( self::business_types(), self::business_types() ) ), 'depths' => self::business_depths() ),
					array( 'key' => 'name', 'label' => 'Business Name', 'type' => 'text', 'placeholder' => '%local_name%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%local_description%' ),
					array( 'key' => 'image', 'label' => 'Image URL (photo or logo)', 'type' => 'url', 'placeholder' => '%local_image%' ),
					array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'placeholder' => self::local_url_default() ),
					array( 'key' => 'telephone', 'label' => 'Phone', 'type' => 'text', 'placeholder' => '%local_phone%' ),
					array( 'key' => 'email', 'label' => 'Email', 'type' => 'text', 'placeholder' => '%local_email%' ),
					array( 'key' => 'vat_id', 'label' => 'VAT ID', 'type' => 'text', 'placeholder' => '%local_vat%', 'help' => 'The VAT or GST registration number of the business.' ),
					array( 'key' => 'tax_id', 'label' => 'Tax ID', 'type' => 'text', 'placeholder' => '%local_tax%', 'help' => 'The tax identification number of the business, for example a TIN or EIN.' ),
					array( 'key' => 'price_range', 'label' => 'Price Range', 'type' => 'text', 'placeholder' => '%local_price%' ),
					array( 'key' => 'currencies_accepted', 'label' => 'Currencies Accepted', 'type' => 'text', 'placeholder' => '%local_currencies%', 'help' => 'ISO 4217 currency codes separated by commas, for example USD, EUR.' ),
					array( 'key' => 'payment_accepted', 'label' => 'Payment Accepted', 'type' => 'text', 'placeholder' => '%local_payment%', 'help' => 'The payment methods the business accepts, for example Cash, Credit Card.' ),
					array( 'key' => 'h_address', 'label' => 'Address', 'type' => 'heading', 'span' => 5 ),
					array( 'key' => 'street', 'label' => 'Street Address', 'type' => 'text', 'placeholder' => '%local_street%', 'required' => true ),
					array( 'key' => 'city', 'label' => 'City', 'type' => 'text', 'placeholder' => '%local_city%', 'required' => true ),
					array( 'key' => 'region', 'label' => 'State / Region', 'type' => 'text', 'placeholder' => '%local_region%' ),
					array( 'key' => 'postal_code', 'label' => 'Postal Code', 'type' => 'text', 'placeholder' => '%local_postal%' ),
					array( 'key' => 'country', 'label' => 'Country (2-letter code, e.g. BD, US)', 'type' => 'text', 'placeholder' => '%local_country%' ),
					array( 'key' => 'h_geo', 'label' => 'Geo Coordinates', 'type' => 'heading', 'span' => 2 ),
					array( 'key' => 'latitude', 'label' => 'Latitude', 'type' => 'text', 'placeholder' => '%local_lat%' ),
					array( 'key' => 'longitude', 'label' => 'Longitude', 'type' => 'text', 'placeholder' => '%local_lng%' ),
					array( 'key' => 'map_url', 'label' => 'Map URL (Google Maps link)', 'type' => 'url', 'placeholder' => '%local_map%' ),
					array( 'key' => 'area_served', 'label' => 'Area Served, one place per line', 'type' => 'textarea', 'placeholder' => 'Settings > Local SEO > Area Served' ),
					array( 'key' => 'hours', 'label' => 'Opening Hours', 'type' => 'repeater', 'item_label' => 'Opening hours', 'add_label' => 'Add Opening Hours',
						'fields' => array(
							array( 'key' => 'days', 'label' => 'Days', 'type' => 'select', 'options' => self::day_options() ),
							array( 'key' => 'all_day', 'label' => 'Open 24 hours', 'type' => 'select', 'options' => array( '' => 'No', 'yes' => 'Yes (00:00 - 23:59)' ) ),
							array( 'key' => 'opens', 'label' => 'Opens (e.g. ' . ( self::twelve_hour() ? '9:00 AM' : '09:00' ) . ')', 'type' => 'text', 'time' => true, 'placeholder' => self::twelve_hour() ? '9:00 AM' : '09:00', 'disable_if' => array( 'all_day' => 'yes' ), 'disabled_placeholder' => '00:00' ),
							array( 'key' => 'closes', 'label' => 'Closes (e.g. ' . ( self::twelve_hour() ? '5:30 PM' : '17:30' ) . ')', 'type' => 'text', 'time' => true, 'placeholder' => self::twelve_hour() ? '5:30 PM' : '17:30', 'disable_if' => array( 'all_day' => 'yes' ), 'disabled_placeholder' => '23:59' ),
						) ),
					array( 'key' => 'same_as', 'label' => 'Social profiles (sameAs), one URL per line', 'type' => 'textarea', 'placeholder' => 'Settings > Local SEO (or Organization) social profiles' ),
					array( 'key' => 'h_parent', 'label' => 'Parent Organization', 'type' => 'heading', 'span' => 2 ),
					array( 'key' => 'parent_name', 'label' => 'Parent Organization Name', 'type' => 'text', 'help' => 'Only for a branch or franchise that belongs to a larger company. Leave empty for a single business.' ),
					array( 'key' => 'parent_url', 'label' => 'Parent Organization URL', 'type' => 'url' ),
				),
			),
			'itemlist'     => array(
				'label'    => 'ItemList',
				'contexts' => array( 'post', 'term', 'user', 'archive' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'List Name', 'type' => 'text', 'placeholder' => '%seo_title%' ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'order', 'label' => 'List Order', 'type' => 'select',
						'options' => array( '' => 'Not specified', 'ascending' => 'Ascending (1, 2, 3...)', 'descending' => 'Descending (10, 9, 8...)', 'unordered' => 'Unordered' ) ),
					array( 'key' => 'items', 'label' => 'Items (leave empty to list the items of the page automatically, in order)', 'type' => 'repeater', 'item_label' => 'Item', 'add_label' => 'Add Item',
						'fields' => array(
							array( 'key' => 'name', 'label' => 'Item Name', 'type' => 'text', 'required' => true ),
							array( 'key' => 'url', 'label' => 'Item URL', 'type' => 'url', 'placeholder' => 'https://example.com/page' ),
							array( 'key' => 'image', 'label' => 'Item Image URL', 'type' => 'url' ),
						) ),
				),
			),
			'breadcrumb'   => array(
				'label'    => 'BreadcrumbList',
				'contexts' => array( 'post', 'term', 'user', 'archive' ),
				'fields'   => array(
					array( 'key' => 'items', 'label' => 'Items (leave empty to build the trail of the page automatically)', 'type' => 'repeater', 'item_label' => 'Breadcrumb', 'add_label' => 'Add Breadcrumb',
						'fields' => array(
							array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true ),
							array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'placeholder' => 'https://example.com/category/' ),
						) ),
				),
			),
			'sitenav'      => array(
				'label'    => 'SiteNavigationElement',
				'contexts' => array( 'post', 'term', 'user', 'archive' ),
				'fields'   => array(
					array( 'key' => 'items', 'label' => 'Items (leave empty to collect the navigation menu of the site automatically)', 'type' => 'repeater', 'item_label' => 'Navigation Item', 'add_label' => 'Add Navigation Item',
						'fields' => array(
							array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true ),
							array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'placeholder' => 'https://example.com/about/', 'required' => true ),
						) ),
				),
			),
			'factcheck'    => array(
				'label'    => 'FactCheck',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%', 'required' => true ),
					array( 'key' => 'h_review', 'label' => 'Review', 'type' => 'heading', 'span' => 3 ),
					array( 'key' => 'rating_value', 'label' => 'Rating', 'type' => 'number', 'help' => 'Rating score' ),
					array( 'key' => 'rating_min', 'label' => 'Rating Minimum', 'type' => 'number', 'placeholder' => '1', 'help' => 'Rating minimum score' ),
					array( 'key' => 'rating_max', 'label' => 'Rating Maximum', 'type' => 'number', 'placeholder' => '5', 'help' => 'Rating maximum score' ),
					array( 'key' => 'alternate_name', 'label' => 'Alternate Name', 'type' => 'text', 'help' => 'The truthfulness rating assigned to ClaimReview.reviewRating, as a human-readable short word or phrase. This value is displayed in the fact check in search results. Examples: True, Mostly true' ),
					array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'placeholder' => '%url%', 'required' => true ),
					array( 'key' => 'h_claim', 'label' => 'Claim', 'type' => 'heading' ),
					array( 'key' => 'claim_author', 'label' => 'Author Name', 'type' => 'text', 'placeholder' => '%author%', 'required' => true ),
					array( 'key' => 'claim_date', 'label' => 'Published Date', 'type' => 'date', 'placeholder' => '%date%', 'help' => 'Leave empty to use the date of this page.' ),
					array( 'key' => 'h_appearance', 'label' => 'Appearance', 'type' => 'heading', 'level' => 2 ),
					array( 'key' => 'app_headline', 'label' => 'Headline', 'type' => 'text' ),
					array( 'key' => 'app_url', 'label' => 'URL', 'type' => 'url' ),
					array( 'key' => 'app_author', 'label' => 'Author Name', 'type' => 'text', 'placeholder' => '%author%', 'required' => true ),
					array( 'key' => 'app_date', 'label' => 'Published Date', 'type' => 'date', 'placeholder' => '%date%', 'help' => 'Leave empty to use the date of this page.' ),
				),
			),
			'movie'        => array(
				'label'    => 'Movie',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Movie Name', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'director', 'label' => 'Movie Director', 'type' => 'text' ),
					array( 'key' => 'date_created', 'label' => 'Date Created', 'type' => 'date', 'help' => 'The date the movie was released.' ),
					array( 'key' => 'image', 'label' => 'Image URL', 'type' => 'url', 'placeholder' => '%image%', 'help' => 'The movie poster. Leave empty to use the featured image of the page. Google needs an image and asks for a poster close to 6:9.' ),
					array( 'key' => 'h_review', 'label' => 'Review', 'type' => 'heading' ),
					array( 'key' => 'rating_value', 'label' => 'Rating', 'type' => 'number', 'help' => 'Rating score' ),
					array( 'key' => 'rating_min', 'label' => 'Rating Minimum', 'type' => 'number', 'placeholder' => '1', 'help' => 'Rating minimum score' ),
					array( 'key' => 'rating_max', 'label' => 'Rating Maximum', 'type' => 'number', 'placeholder' => '5', 'help' => 'Rating maximum score' ),
					array( 'key' => 'h_agg', 'label' => 'Aggregate Rating', 'type' => 'heading', 'level' => 2 ),
					array( 'key' => 'agg_value', 'label' => 'Average Rating', 'type' => 'number', 'help' => 'The average rating given to the movie by its viewers, on the scale set by Rating Minimum and Rating Maximum' ),
					array( 'key' => 'agg_count', 'label' => 'Rating Count', 'type' => 'number', 'help' => 'The number of ratings the average is based on' ),
					array( 'key' => 'h_pros', 'label' => 'Pros', 'type' => 'heading', 'span' => 1 ),
					array( 'key' => 'pros', 'label' => '', 'type' => 'textarea', 'help' => 'Positive notes, add one item per line' ),
					array( 'key' => 'h_cons', 'label' => 'Cons', 'type' => 'heading', 'span' => 1 ),
					array( 'key' => 'cons', 'label' => '', 'type' => 'textarea', 'help' => 'Negative notes, add one item per line' ),
				),
			),
			'carousel'     => array(
				'label'    => 'Carousel',
				'contexts' => array( 'post', 'term', 'archive' ),
				'fields'   => array(
					array( 'key' => 'list_type', 'label' => 'Carousel Type', 'type' => 'radio', 'default' => 'summary',
						'options' => array( 'summary' => 'Summary page (each item has its own page)', 'page' => 'All in One List page (all items are on this page)' ),
						'help' => 'Both work automatically. All in One List page: the Course, Recipe, Restaurant or Movie schemas of the same type that this page has are listed (post and page only, at least two).' ),
					array( 'key' => 'item_list_element', 'label' => 'itemListElement', 'type' => 'text', 'placeholder' => '%itemlistloop%', 'show_if' => array( 'list_type' => 'summary' ),
						'help' => 'Leave it empty (or keep %itemlistloop%) to list the posts of the page or archive automatically, each as a position and a URL. To add your own list items, use the Advanced Editor. At least two items are needed.' ),
				),
			),
			'dataset'      => array(
				'label'    => 'Dataset',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true, 'help' => 'A descriptive name of a dataset.' ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%', 'required' => true, 'help' => 'A short summary describing a dataset.' ),
					array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'help' => 'Location of a page describing the dataset.' ),
					array( 'key' => 'same_as', 'label' => 'Same As', 'type' => 'url', 'help' => 'URL of a reference Web page that unambiguously indicates the dataset\'s identity, usually in a different repository.' ),
					array( 'key' => 'identifier', 'label' => 'Identifier', 'type' => 'repeater', 'item_label' => 'Identifier', 'add_label' => 'Add Property',
						'fields' => array(
							array( 'key' => 'value', 'label' => '', 'type' => 'text' ),
						) ),
					array( 'key' => 'keywords', 'label' => 'Keywords', 'type' => 'repeater', 'item_label' => 'Keyword', 'add_label' => 'Add Property',
						'fields' => array(
							array( 'key' => 'value', 'label' => '', 'type' => 'text' ),
						) ),
					array( 'key' => 'license', 'label' => 'License', 'type' => 'text', 'help' => 'A license under which the dataset is distributed.' ),
					array( 'key' => 'h_catalog', 'label' => 'Data Catalog', 'type' => 'heading', 'span' => 1 ),
					array( 'key' => 'catalog_name', 'label' => 'Name', 'type' => 'text', 'help' => 'The catalog name.' ),
					array( 'key' => 'temporal_coverage', 'label' => 'Temporal Coverage', 'type' => 'text', 'help' => 'The data in the dataset covers a specific time interval. Only include this property if the dataset has a temporal dimension.' ),
					array( 'key' => 'spatial_coverage', 'label' => 'Spatial Coverage', 'type' => 'text', 'help' => 'Only include this property if the dataset has a spatial dimension.' ),
					array( 'key' => 'datasets', 'label' => 'DataSets', 'type' => 'repeater', 'item_label' => 'Dataset', 'add_label' => 'Add Property Group',
						'fields' => array(
							array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'help' => 'A descriptive name of a dataset.' ),
							array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'help' => 'A short summary describing a dataset.' ),
							array( 'key' => 'license', 'label' => 'License', 'type' => 'text', 'help' => 'A license under which the dataset is distributed.' ),
							array( 'key' => 'h_creator', 'label' => 'Creator', 'type' => 'heading', 'span' => 3 ),
							array( 'key' => 'creator_type', 'label' => '', 'type' => 'radio', 'default' => 'Person', 'options' => array( 'Organization' => 'Organization', 'Person' => 'Person' ) ),
							array( 'key' => 'creator_name', 'label' => 'Name', 'type' => 'text' ),
							array( 'key' => 'creator_url', 'label' => 'Website or Social Link', 'type' => 'url' ),
						) ),
					array( 'key' => 'distribution', 'label' => 'Distribution', 'type' => 'repeater', 'item_label' => 'Distribution', 'add_label' => 'Add Property Group',
						'fields' => array(
							array( 'key' => 'encoding_format', 'label' => 'Encoding Format', 'type' => 'text', 'help' => 'The file format of the distribution.' ),
							array( 'key' => 'content_url', 'label' => 'Content URL', 'type' => 'url', 'help' => 'The link for the download.' ),
						) ),
				),
			),
			'person'       => array(
				'label'    => 'Person',
				'contexts' => array( 'post' ),
				'fields'   => array(
					array( 'key' => 'name', 'label' => 'Headline', 'type' => 'text', 'placeholder' => '%seo_title%', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%seo_description%' ),
					array( 'key' => 'email', 'label' => 'Email', 'type' => 'text' ),
					array( 'key' => 'h_address', 'label' => 'Address', 'type' => 'heading', 'span' => 5 ),
					array( 'key' => 'street', 'label' => 'Street Address', 'type' => 'text' ),
					array( 'key' => 'city', 'label' => 'City / Locality', 'type' => 'text' ),
					array( 'key' => 'region', 'label' => 'State / Region', 'type' => 'text' ),
					array( 'key' => 'postal_code', 'label' => 'Postal Code', 'type' => 'text' ),
					array( 'key' => 'country', 'label' => 'Country', 'type' => 'text' ),
					array( 'key' => 'gender', 'label' => 'Gender', 'type' => 'text' ),
					array( 'key' => 'job_title', 'label' => 'Job Title', 'type' => 'text', 'help' => 'The job title of the person (for example, Financial Manager).' ),
					array( 'key' => 'same_as', 'label' => 'Same As', 'type' => 'textarea', 'help' => 'URLs of web pages that identify this person, such as social profiles. Add one URL per line.' ),
				),
			),
			'personorg'    => array(
				'label'    => 'Person or Organization',
				'contexts' => array( 'post', 'term', 'user', 'archive' ),
				'fields'   => array(
					array( 'key' => 'entity_type', 'label' => 'Type', 'type' => 'select',
						'options' => array( '' => 'Same as Settings (Person or Company)', 'Person' => 'Person', 'Organization' => 'Organization' ) ),
					array( 'key' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => '%org_name% (Person on a Company site: %author%)', 'required' => true ),
					array( 'key' => 'description', 'label' => 'Description', 'type' => 'textarea', 'placeholder' => '%sitedesc% (Person on a Company site: %user_description%)' ),
					array( 'key' => 'image', 'label' => 'Image URL (photo, or logo for an Organization)', 'type' => 'url', 'placeholder' => '%org_logo%' ),
					array( 'key' => 'url', 'label' => 'URL', 'type' => 'url', 'placeholder' => '%org_url% (Person on a Company site: %author_url%)' ),
					array( 'key' => 'email', 'label' => 'Email', 'type' => 'text', 'placeholder' => '%org_email%' ),
					array( 'key' => 'phone', 'label' => 'Phone', 'type' => 'text', 'placeholder' => '%org_phone%' ),
					array( 'key' => 'job_title', 'label' => 'Job Title (Person only)', 'type' => 'text' ),
					array( 'key' => 'works_for', 'label' => 'Works For (Person only, organization name)', 'type' => 'text' ),
					array( 'key' => 'same_as', 'label' => 'Social profiles (sameAs), one URL per line', 'type' => 'textarea', 'placeholder' => 'Settings > Organization social profiles' ),
				),
			),
		);
	}

	/** The business types of a LocalBusiness as a tree (every one is a LocalBusiness in schema.org). Each type appears once. */
	private static function business_tree() {
		return array(
			'AnimalShelter' => array(),
			'ArchiveOrganization' => array(),
			'AutomotiveBusiness' => array( 'AutoBodyShop' => array(), 'AutoDealer' => array(), 'AutoPartsStore' => array(), 'AutoRental' => array(), 'AutoRepair' => array(), 'AutoWash' => array(), 'GasStation' => array(), 'MotorcycleDealer' => array(), 'MotorcycleRepair' => array() ),
			'ChildCare' => array(),
			'DryCleaningOrLaundry' => array(),
			'EmergencyService' => array( 'FireStation' => array(), 'Hospital' => array(), 'PoliceStation' => array() ),
			'EmploymentAgency' => array(),
			'EntertainmentBusiness' => array( 'AdultEntertainment' => array(), 'AmusementPark' => array(), 'ArtGallery' => array(), 'Casino' => array(), 'ComedyClub' => array(), 'MovieTheater' => array(), 'NightClub' => array() ),
			'FinancialService' => array( 'AccountingService' => array(), 'AutomatedTeller' => array(), 'BankOrCreditUnion' => array(), 'InsuranceAgency' => array() ),
			'FoodEstablishment' => array( 'Bakery' => array(), 'BarOrPub' => array(), 'Brewery' => array(), 'CafeOrCoffeeShop' => array(), 'Distillery' => array(), 'FastFoodRestaurant' => array(), 'IceCreamShop' => array(), 'Restaurant' => array(), 'Winery' => array() ),
			'GovernmentOffice' => array( 'PostOffice' => array() ),
			'HealthAndBeautyBusiness' => array( 'BeautySalon' => array(), 'DaySpa' => array(), 'HairSalon' => array(), 'HealthClub' => array(), 'NailSalon' => array(), 'TattooParlor' => array() ),
			'HomeAndConstructionBusiness' => array( 'Electrician' => array(), 'GeneralContractor' => array(), 'HVACBusiness' => array(), 'HousePainter' => array(), 'Locksmith' => array(), 'MovingCompany' => array(), 'Plumber' => array(), 'RoofingContractor' => array() ),
			'InternetCafe' => array(),
			'LegalService' => array( 'Notary' => array() ),
			'Library' => array(),
			'LodgingBusiness' => array( 'BedAndBreakfast' => array(), 'Campground' => array(), 'Hostel' => array(), 'Hotel' => array(), 'Motel' => array(), 'Resort' => array( 'SkiResort' => array() ) ),
			'MedicalBusiness' => array( 'CommunityHealth' => array(), 'Dentist' => array(), 'Dermatology' => array(), 'DietNutrition' => array(), 'Emergency' => array(), 'Geriatric' => array(), 'Gynecologic' => array(), 'MedicalClinic' => array(), 'Optician' => array(), 'Pharmacy' => array(), 'Physician' => array() ),
			'ProfessionalService' => array(),
			'RadioStation' => array(),
			'RealEstateAgent' => array(),
			'RecyclingCenter' => array(),
			'SelfStorage' => array(),
			'ShoppingCenter' => array(),
			'SportsActivityLocation' => array( 'BowlingAlley' => array(), 'ExerciseGym' => array(), 'GolfCourse' => array(), 'PublicSwimmingPool' => array(), 'SportsClub' => array(), 'StadiumOrArena' => array(), 'TennisComplex' => array() ),
			'Store' => array( 'BikeStore' => array(), 'BookStore' => array(), 'ClothingStore' => array(), 'ComputerStore' => array(), 'ConvenienceStore' => array(), 'DepartmentStore' => array(), 'ElectronicsStore' => array(), 'Florist' => array(), 'FurnitureStore' => array(), 'GardenStore' => array(), 'GroceryStore' => array(), 'HardwareStore' => array(), 'HobbyShop' => array(), 'HomeGoodsStore' => array(), 'JewelryStore' => array(), 'LiquorStore' => array(), 'MensClothingStore' => array(), 'MobilePhoneStore' => array(), 'MovieRentalStore' => array(), 'MusicStore' => array(), 'OfficeEquipmentStore' => array(), 'OutletStore' => array(), 'PawnShop' => array(), 'PetStore' => array(), 'ShoeStore' => array(), 'SportingGoodsStore' => array(), 'TireShop' => array(), 'ToyStore' => array(), 'WholesaleStore' => array() ),
			'TelevisionStation' => array(),
			'TouristInformationCenter' => array(),
			'TravelAgency' => array(),
		);
	}

	/** The business types in tree order: array( type => depth ). Depth 1 = a direct subtype of LocalBusiness. */
	public static function business_depths() {
		$out  = array();
		$walk = function ( $nodes, $depth ) use ( &$walk, &$out ) {
			foreach ( $nodes as $type => $kids ) {
				$out[ $type ] = $depth;
				$walk( $kids, $depth + 1 );
			}
		};
		$walk( self::business_tree(), 1 );
		return $out;
	}

	/** Business types a LocalBusiness can be (all of them are LocalBusiness in schema.org), in tree order. */
	public static function business_types() {
		return array_keys( self::business_depths() );
	}

	/** The "Days" choices of an opening-hours row. */
	public static function day_options() {
		return array( '' => 'Every day', 'weekdays' => 'Monday to Friday', 'weekend' => 'Saturday and Sunday', 'monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday' );
	}

	/** Item types a Review can be about (the ones Google supports for review snippets). */
	public static function review_item_types() {
		return array( 'Product', 'SoftwareApplication', 'Book', 'Course', 'Event', 'LocalBusiness', 'Movie', 'Organization', 'Recipe' );
	}

	public static function software_categories() {
		return array( 'BusinessApplication', 'DesignApplication', 'DeveloperApplication', 'EducationalApplication', 'EntertainmentApplication', 'FinanceApplication', 'GameApplication', 'HealthApplication', 'LifestyleApplication', 'MultimediaApplication', 'SecurityApplication', 'UtilitiesApplication', 'CommunicationApplication', 'BrowserApplication' );
	}

	/* ------------------------------------------------------------------
	 * Storage
	 * ---------------------------------------------------------------- */

	const ARCHIVE_OPTION = 'sfe_archive_schemas';

	/**
	 * @param int|string $object_id post ID, term ID, user ID, or (kind 'archive') an archive key such as 'author', 'date', 'search', 'pt_product'
	 * @param string     $kind      post | term | user | archive
	 * @return array|null null = nothing saved yet
	 */
	public static function get_saved( $object_id, $kind = 'post' ) {
		if ( 'archive' === $kind ) {
			$all = get_option( self::ARCHIVE_OPTION, array() );
			return ( is_array( $all ) && isset( $all[ $object_id ] ) && is_array( $all[ $object_id ] ) ) ? array_map( array( __CLASS__, 'migrate_entry' ), array_values( $all[ $object_id ] ) ) : null;
		}
		if ( ! metadata_exists( $kind, $object_id, self::META ) ) {
			return null;
		}
		$raw  = get_metadata( $kind, $object_id, self::META, true );
		$list = is_string( $raw ) ? json_decode( $raw, true ) : null;
		return is_array( $list ) ? array_map( array( __CLASS__, 'migrate_entry' ), array_values( $list ) ) : array();
	}

	public static function save( $object_id, array $entries, $kind = 'post' ) {
		if ( 'archive' === $kind ) {
			$all = get_option( self::ARCHIVE_OPTION, array() );
			$all = is_array( $all ) ? $all : array();
			$all[ $object_id ] = array_values( $entries );
			update_option( self::ARCHIVE_OPTION, $all, false );
			return;
		}
		update_metadata( $kind, $object_id, self::META, wp_slash( wp_json_encode( array_values( $entries ), JSON_UNESCAPED_UNICODE ) ) );
	}

	/** Setting-based default type when the post/term has nothing saved. Accepts a WP_Post or WP_Term. */
	public static function default_type( $obj ) {
		if ( $obj instanceof WP_Term ) {
			$defaults = SFE_Settings::get( 'default_term_types', array() );
			$t        = $defaults[ $obj->taxonomy ] ?? SFE_Settings::default_term_for( $obj->taxonomy );
			return in_array( $t, SFE_Settings::TERM_DEFAULT_TYPES, true ) ? $t : '';
		}
		$defaults = SFE_Settings::get( 'default_types', array() );
		$t        = $defaults[ $obj->post_type ] ?? SFE_Settings::default_for( $obj->post_type );
		return in_array( $t, SFE_Settings::POST_DEFAULT_TYPES, true ) ? $t : '';
	}

	/**
	 * Entries used when nothing has been saved yet for an object. They appear in "Schema in Use"
	 * as normal entries (editable / deletable) and are what the front end outputs until the user saves.
	 *   post / term : the default type chosen in Settings
	 *   archive     : author = ProfilePage, search = SearchResultsPage, date and post type archives = CollectionPage
	 *   user        : the global author-archive entries (saved ones, or the built-in default)
	 */
	public static function default_entries( $kind, $obj = null, $key = '' ) {
		$all  = self::all_templates();
		$make = function ( $type, $data = array() ) use ( $all ) {
			return array( 'id' => 'default-' . $type, 'type' => $type, 'name' => $all[ $type ]['label'], 'data' => $data );
		};

		if ( 'user' === $kind ) {
			$global = self::get_saved( 'author', 'archive' );
			return null !== $global ? $global : self::default_entries( 'archive', null, 'author' );
		}
		if ( 'archive' === $kind ) {
			if ( 'author' === $key ) {
				return array( $make( 'profile' ) );
			}
			if ( 'search' === $key ) {
				return array( $make( 'collection', array( 'page_type' => 'SearchResultsPage' ) ) );
			}
			return array( $make( 'collection' ) );
		}
		// Settings > Defaults > About Page / Contact Page: the page chosen there gets the AboutPage / ContactPage schema
		$extra = array();
		if ( $obj instanceof WP_Post ) {
			foreach ( array( 'about_page' => 'aboutpage', 'contact_page' => 'contactpage' ) as $opt => $page_type ) {
				$chosen = (int) SFE_Settings::get( $opt );
				if ( $chosen > 0 && (int) $obj->ID === $chosen ) {
					$extra[] = $make( $page_type );
					break; // one page can not be both: they share the @id of the WebPage
				}
			}
		}
		// The Posts page and the Shop page are shown as archives: until they get schemas of their own, they carry the
		// schemas of that archive (Settings > Other Archives), the same way a single author carries the author-archive schemas.
		if ( $obj instanceof WP_Post ) {
			$akey = SFE_Settings::archive_key_for_page( $obj->ID );
			if ( '' !== $akey ) {
				$global = self::get_saved( $akey, 'archive' );
				return null !== $global ? $global : self::default_entries( 'archive', null, $akey );
			}
		}
		$type = $obj ? self::default_type( $obj ) : '';
		return array_merge( $extra, $type && isset( $all[ $type ] ) ? array( $make( $type ) ) : array() );
	}

	/* ------------------------------------------------------------------
	 * Sanitizing
	 * ---------------------------------------------------------------- */

	/**
	 * The separate "Organization" template is gone: Person or Organization replaces it (the site-wide Organization comes from
	 * Settings > Organization). An entry saved by an earlier version becomes a Person or Organization entry of type Organization.
	 */
	public static function migrate_entry( $e ) {
		if ( ! is_array( $e ) || 'organization' !== ( $e['type'] ?? '' ) ) {
			return $e;
		}
		$d  = is_array( $e['data'] ?? null ) ? $e['data'] : array();
		$nd = array( 'entity_type' => 'Organization' );
		foreach ( array( 'name', 'url', 'description', 'email', 'phone', 'same_as' ) as $k ) {
			if ( isset( $d[ $k ] ) ) {
				$nd[ $k ] = $d[ $k ];
			}
		}
		if ( isset( $d['logo'] ) ) {
			$nd['image'] = $d['logo'];
		}
		$e['type'] = 'personorg';
		$e['data'] = $nd;
		if ( 'Organization' === ( $e['name'] ?? '' ) ) {
			$e['name'] = 'Person or Organization';
		}
		return $e;
	}

	public static function sanitize_entry( $e, $kind = 'post', $key = '' ) {
		$e = self::migrate_entry( $e );
		if ( ! is_array( $e ) ) {
			return new WP_Error( 'sfe_bad', 'Invalid schema entry.' );
		}
		$type = sanitize_key( $e['type'] ?? '' );
		$id   = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $e['id'] ?? '' ) );
		if ( '' === $id ) {
			$id = wp_generate_password( 8, false );
		}

		if ( 'custom' === $type ) {
			$parsed = self::parse_custom( $e['data']['json'] ?? '' );
			if ( is_wp_error( $parsed ) ) {
				return $parsed;
			}
			$first = self::custom_nodes( $parsed[1] );
			$name  = 'Custom Schema';
			if ( $first && isset( $first[0]['@type'] ) ) {
				$t    = is_array( $first[0]['@type'] ) ? reset( $first[0]['@type'] ) : $first[0]['@type'];
				$name = sanitize_text_field( (string) $t ) ?: $name;
			}
			return array( 'id' => $id, 'type' => 'custom', 'name' => $name, 'data' => array( 'json' => $parsed[0] ) );
		}

		$reg = self::registry( $kind, $key );
		if ( ! isset( $reg[ $type ] ) ) {
			return new WP_Error( 'sfe_type', 'This schema type is not available here.' );
		}
		$in   = is_array( $e['data'] ?? null ) ? $e['data'] : array();
		$data = array();
		foreach ( $reg[ $type ]['fields'] as $f ) {
			if ( 'heading' === $f['type'] ) {
				continue; // a title inside the form, holds no data
			}
			if ( 'repeater' === $f['type'] ) {
				$data[ $f['key'] ] = self::sanitize_rows( $in[ $f['key'] ] ?? array(), $f );
				continue;
			}
			$val               = isset( $in[ $f['key'] ] ) && is_scalar( $in[ $f['key'] ] ) ? (string) $in[ $f['key'] ] : '';
			$data[ $f['key'] ] = self::sanitize_value( $val, $f );
		}
		$entry = array( 'id' => $id, 'type' => $type, 'name' => $reg[ $type ]['label'], 'data' => $data );
		if ( is_array( $e['advanced'] ?? null ) ) {
			$tree = self::sanitize_tree( $e['advanced'] );
			if ( $tree ) {
				$entry['advanced'] = $tree;
			}
		}
		return $entry;
	}

	/** Event types of the Event schema (schema.org type => label shown in the form). */
	const EVENT_TYPES = array(
		'Event'           => 'Event',
		'BusinessEvent'   => 'Business Event',
		'ChildrensEvent'  => 'Childrens Event',
		'ComedyEvent'     => 'Comedy Event',
		'DanceEvent'      => 'Dance Event',
		'DeliveryEvent'   => 'Delivery Event',
		'EducationEvent'  => 'Education Event',
		'ExhibitionEvent' => 'Exhibition Event',
		'Festival'        => 'Festival',
		'FoodEvent'       => 'Food Event',
		'LiteraryEvent'   => 'Literary Event',
		'MusicEvent'      => 'Music Event',
		'PublicationEvent' => 'Publication Event',
		'SaleEvent'       => 'Sale Event',
		'ScreeningEvent'  => 'Screening Event',
		'SocialEvent'     => 'Social Event',
		'SportsEvent'     => 'Sports Event',
		'TheaterEvent'    => 'Theater Event',
		'VisualArtsEvent' => 'Visual Arts Event',
	);

	const MAX_ROWS = 50; // rows in one repeater field (FAQ questions, HowTo steps)

	/** The variables a field can hold (see tokens()). */
	const VARIABLES = array( '%title%', '%excerpt%', '%image%', '%sitename%', '%url%', '%date%', '%modified%', '%author%', '%category%', '%keywords%',
		'%wc_price%', '%wc_currency%', '%wc_sku%', '%wc_shortdesc%', '%wc_brand%', '%wc_rating%', '%wc_review_count%', '%wc_availability%', '%wc_variants%', '%edd_price%', '%edd_currency%', '%edd_sku%', '%edd_category%', '%bbp_question%', '%bbp_answer_count%', '%bbp_answers%', '%podcast_name%', '%podcast_description%', '%podcast_image%',
		// resolved on demand by extra() below
		'%sep%', '%search_query%', '%filename%', '%sitedesc%', '%currentdate%', '%currentday%', '%currentmonth%', '%currentyear%', '%currenttime%',
		'%org_name%', '%org_logo%', '%org_url%', '%id%', '%page%', '%pagenumber%', '%pagetotal%', '%pt_single%', '%pt_plural%',
		'%parent_title%', '%excerpt_only%', '%post_thumbnail%', '%categories%', '%tag%', '%tags%',
		'%term%', '%term_description%', '%userid%', '%name%', '%user_description%', '%group_name%', '%group_desc%', '%seo_title%', '%seo_description%', '%focuskw%', '%language%', '%siteurl%', '%author_url%', '%author_id%', '%registered%',
		'%list_items%', '%itemlistloop%', '%itemlistpage%', '%list_count%', '%breadcrumb_items%', '%org_email%', '%org_phone%', '%local_name%', '%local_description%', '%local_image%', '%local_url%', '%local_phone%', '%local_email%', '%local_price%', '%local_street%', '%local_city%', '%local_region%', '%local_postal%', '%local_country%', '%local_lat%', '%local_lng%', '%local_map%', '%local_vat%', '%local_tax%', '%local_currencies%', '%local_payment%' );

	/** %customfield(name)%: the value of a custom field (post meta, term meta or user meta) of the current page. */
	const CUSTOMFIELD_RE = '/%customfield\(([A-Za-z0-9_.:\-]{1,100})\)%/i';

	/** Variables that take an argument in brackets, for example %date(F jS, Y)% or %categories(limit=3&separator= | )%. */
	const PARAM_RE = '/%(?:customfield|date|modified|currenttime|categories|tags|customterm_desc|customterm|randomword_np|randomword|count)\([^%]{0,300}?\)%/i';

	/** The names extra() understands (with or without brackets). */
	const EXTRA_RE = '/%(sep|search_query|filename|sitedesc|currentdate|currentday|currentmonth|currentyear|currenttime|org_name|org_logo|org_url|list_items|itemlistloop|itemlistpage|wc_variants|bbp_answers|podcast_name|podcast_description|podcast_image|list_count|breadcrumb_items|org_email|org_phone|local_name|local_description|local_image|local_url|local_phone|local_email|local_price|local_street|local_city|local_region|local_postal|local_country|local_lat|local_lng|local_map|local_vat|local_tax|local_currencies|local_payment|id|page|pagenumber|pagetotal|pt_single|pt_plural|parent_title|excerpt_only|post_thumbnail|categories|tag|tags|term|term_description|userid|name|user_description|group_name|group_desc|seo_title|seo_description|focuskw|language|siteurl|author_url|author_id|registered|date|modified|customterm_desc|customterm|randomword_np|randomword|count)(?:\(([^%]{0,300}?)\))?%/i';

	/**
	 * sanitize_text_field() deletes a "%" followed by two hex digits (it takes it for a URL-encoded byte), which
	 * turns %date% into "te%" and %category% into "tegory%". The variables are set aside while it runs.
	 */
	public static function clean_text( $val, $multiline = false ) {
		$map = array();
		foreach ( self::VARIABLES as $i => $var ) {
			$map[ $var ] = '[[sfevar' . $i . ']]';
		}
		$val = strtr( (string) $val, $map );
		$cf  = array();
		$val = preg_replace_callback(
			self::PARAM_RE,
			function ( $m ) use ( &$cf ) {
				$key        = '[[sfecf' . count( $cf ) . ']]';
				$cf[ $key ] = $m[0];
				return $key;
			},
			$val
		);
		$val = $multiline ? sanitize_textarea_field( $val ) : sanitize_text_field( $val );
		return strtr( strtr( $val, array_flip( $map ) ), $cf );
	}

	/** One field value, cleaned according to the field type. */
	private static function sanitize_value( $val, array $f ) {
		switch ( $f['type'] ) {
			case 'textarea':
				return self::clean_text( $val, true );
			case 'url':
				$val = trim( $val );
				return preg_match( '/^%[a-z_]+%$/', $val ) || ( preg_match( self::PARAM_RE, $val, $m ) && $m[0] === $val ) ? $val : esc_url_raw( $val );
			case 'select':
			case 'radio':
				return array_key_exists( $val, $f['options'] ) ? $val : '';
			case 'checkboxes':
				// several choices, kept as a comma separated list in the order of the options
				$have = array_map( 'trim', explode( ',', $val ) );
				$keep = array();
				foreach ( array_keys( $f['options'] ) as $k ) {
					if ( in_array( (string) $k, $have, true ) ) {
						$keep[] = $k;
					}
				}
				return implode( ',', $keep );
			case 'datetime':
			case 'date':
				$val = self::clean_text( $val );
				// a variable (%date%, %modified% ...) is kept and filled in on the page; anything else must be a date or date-time
				return preg_match( '/%[a-z_]+(?:\([^)]*\))?%/i', $val ) ? $val : self::event_date( $val );
		}
		return self::clean_text( $val );
	}

	/** Rows of a repeater field: a list of { sub key => value }. Rows with every value empty are dropped. */
	private static function sanitize_rows( $rows, array $f ) {
		$out = array();
		if ( ! is_array( $rows ) ) {
			return $out;
		}
		foreach ( array_values( $rows ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$clean = array();
			$any   = false;
			foreach ( $f['fields'] as $sub ) {
				if ( 'heading' === $sub['type'] ) {
					continue; // a title inside a row, holds no data
				}
				$val                  = isset( $row[ $sub['key'] ] ) && is_scalar( $row[ $sub['key'] ] ) ? (string) $row[ $sub['key'] ] : '';
				$clean[ $sub['key'] ] = self::sanitize_value( $val, $sub );
				if ( ! empty( $sub['time'] ) ) {
					// a time is kept in the chosen Opening Hours Format (a variable or something that is not a time stays as typed)
					$t = self::hhmm( $clean[ $sub['key'] ] );
					if ( '' !== $t && ! self::tok( $t ) ) {
						$clean[ $sub['key'] ] = self::fmt_time( $t );
					}
				}
				// a chosen option that has a default (Book format) does not make an otherwise empty row count
				$any                  = $any || ( '' !== $clean[ $sub['key'] ] && 'radio' !== $sub['type'] );
			}
			if ( $any ) {
				$out[] = $clean;
			}
			if ( count( $out ) >= self::MAX_ROWS ) {
				break;
			}
		}
		return $out;
	}

	const ADV_MAX_NODES = 400;
	const ADV_MAX_DEPTH = 6;

	/**
	 * Advanced Editor tree: a list of { k: property name, v: value } or { k: name, g: [ children ] }.
	 * Names are limited to schema.org-style property names plus @type and @id; numbers and booleans keep their type.
	 */
	public static function sanitize_tree( $items, $depth = 0, &$count = 0 ) {
		$out = array();
		if ( ! is_array( $items ) || $depth >= self::ADV_MAX_DEPTH ) {
			return $out;
		}
		foreach ( array_values( $items ) as $it ) {
			if ( ! is_array( $it ) || $count >= self::ADV_MAX_NODES ) {
				continue;
			}
			$k = isset( $it['k'] ) && is_scalar( $it['k'] ) ? trim( (string) $it['k'] ) : '';
			if ( ! preg_match( '/^@?[A-Za-z][A-Za-z0-9_.:-]{0,79}$/', $k ) || ( 0 === strpos( $k, '@' ) && ! in_array( $k, array( '@type', '@id' ), true ) ) ) {
				continue;
			}
			++$count;
			if ( isset( $it['g'] ) && is_array( $it['g'] ) ) {
				$out[] = array( 'k' => $k, 'g' => self::sanitize_tree( $it['g'], $depth + 1, $count ) );
				continue;
			}
			$v = $it['v'] ?? '';
			if ( is_int( $v ) || is_float( $v ) || is_bool( $v ) ) {
				$out[] = array( 'k' => $k, 'v' => $v );
				continue;
			}
			$v     = is_scalar( $v ) ? self::clean_text( (string) $v, true ) : '';
			$out[] = array( 'k' => $k, 'v' => function_exists( 'mb_substr' ) ? mb_substr( $v, 0, 5000 ) : substr( $v, 0, 5000 ) );
		}
		return $out;
	}

	/** Tree -> JSON-LD array. The same name used twice at one level becomes a list. */
	private static function tree_to_array( array $tree, $post ) {
		$by = array();
		foreach ( $tree as $it ) {
			if ( isset( $it['g'] ) ) {
				$val = self::tree_to_array( $it['g'], $post );
				// a group that has nothing but its @type (e.g. an ImageObject whose %image% is empty) says nothing
				if ( ! array_diff_key( $val, array( '@type' => 1 ) ) || self::group_incomplete( (string) $it['k'], $it['g'], $val ) ) {
					continue;
				}
			} else {
				$val = $it['v'];
				if ( is_string( $val ) && '%list_items%' === trim( $val ) ) {
					$val = self::auto_items( $post ); // the items of the page, in order
					if ( ! $val ) {
						continue;
					}
				} elseif ( is_string( $val ) && '%itemlistpage%' === trim( $val ) ) {
					$val = $post instanceof WP_Post ? self::page_marker_items() : array(); // the Course / Recipe / Restaurant / Movie schemas of this page
					if ( ! $val ) {
						continue;
					}
				} elseif ( is_string( $val ) && '%itemlistloop%' === trim( $val ) ) {
					$val = self::loop_items( $post ); // the items of the page, each only a position and a URL
					if ( ! $val || ( count( $val ) < 2 && SFE_Grid::MARKER !== ( $val[0]['name'] ?? '' ) ) ) {
						continue; // Google needs at least two items
					}
				} elseif ( is_string( $val ) && '%wc_variants%' === trim( $val ) ) {
					$val = self::wc_variants( $post ); // the variations of a WooCommerce variable product, each as a Product
					if ( ! $val ) {
						continue;
					}
				} elseif ( is_string( $val ) && '%bbp_answers%' === trim( $val ) ) {
					$val = self::bbp_answers( $post ); // the replies of a bbPress topic, each as an Answer
					if ( ! $val ) {
						continue;
					}
				} elseif ( is_string( $val ) && '%breadcrumb_items%' === trim( $val ) ) {
					$val = self::crumb_items( $post ); // the trail of the page: Home > ... > this page
					if ( count( $val ) < 2 ) {
						continue; // a trail with only Home says nothing
					}
				} elseif ( is_string( $val ) ) {
					$val = trim( (string) self::resolve( $val, $post ) );
				}
				if ( '' === $val || null === $val ) {
					continue;
				}
			}
			$by[ $it['k'] ][] = $val;
		}
		$out = array();
		foreach ( $by as $k => $vals ) {
			$out[ $k ] = 1 === count( $vals ) ? $vals[0] : $vals;
		}
		return $out;
	}

	/**
	 * A price or a rating that is part of the tree but came out empty (for example %wc_price% on a page that is not a
	 * WooCommerce product) must not leave an Offer without a price or an AggregateRating without a rating behind.
	 */
	private static function group_incomplete( $key, array $tree, array $val ) {
		$has = function ( $name ) use ( $tree ) {
			foreach ( $tree as $it ) {
				if ( isset( $it['k'] ) && $name === $it['k'] && ! isset( $it['g'] ) ) {
					return true;
				}
			}
			return false;
		};
		// the property each of these groups cannot do without, when the tree has it
		$need = array(
			'offers'          => array( 'price' ),
			'aggregateRating' => array( 'ratingValue' ),
			'reviewRating'    => array( 'ratingValue' ),
			'itemReviewed'    => array( 'name' ),
			'geo'             => array( 'latitude', 'longitude' ),
			'openingHoursSpecification' => array( 'dayOfWeek', 'opens' ),
			'worksFor'        => array( 'name' ),
		);
		foreach ( $need[ $key ] ?? array() as $child ) {
			if ( $has( $child ) && ! isset( $val[ $child ] ) ) {
				return true;
			}
		}
		if ( 'aggregateRating' === $key && ( $has( 'reviewCount' ) || $has( 'ratingCount' ) ) && ! isset( $val['reviewCount'] ) && ! isset( $val['ratingCount'] ) ) {
			return true;
		}
		// a list item needs a name or a URL
		if ( 'itemListElement' === $key && ( $has( 'name' ) || $has( 'url' ) || $has( 'item' ) ) && ! isset( $val['name'] ) && ! isset( $val['url'] ) && ! isset( $val['item'] ) ) {
			return true;
		}
		// a how-to step needs a name or a text
		if ( 'step' === $key && ( $has( 'name' ) || $has( 'text' ) ) && ! isset( $val['name'] ) && ! isset( $val['text'] ) ) {
			return true;
		}
		return false;
	}

	/** The node of an entry that was saved with the Advanced Editor. */
	private static function advanced_node( array $entry, $post, $n ) {
		$node = self::tree_to_array( $entry['advanced'], $post );
		if ( ! array_diff_key( $node, array( '@type' => 1, '@id' => 1 ) ) ) {
			return null;
		}
		// an ItemList whose items came out empty (%list_items% on a single post whose page has no item grid), or a BreadcrumbList without a trail, is not output
		if ( in_array( $node['@type'] ?? '', array( 'ItemList', 'BreadcrumbList' ), true ) && empty( $node['itemListElement'] ) ) {
			return null;
		}
		if ( empty( $node['@type'] ) ) {
			$reg           = self::registry( 'post' );
			$node['@type'] = $reg[ $entry['type'] ]['label'] ?? 'Thing';
		}
		if ( empty( $node['@id'] ) ) {
			$node['@id'] = self::suffix_id( $post, (string) $entry['type'], $n );
		}
		return $node;
	}

	/**
	 * What the Advanced Editor starts from: the node the form would build, with %variables% kept as variables
	 * (so they keep following the page) and the page's own URL / dates turned back into %url%, %date%, %modified%.
	 */
	public static function skeleton( array $entry, $post, $generic = false ) {
		unset( $entry['advanced'] );
		self::$raw = true;
		try {
			$nodes = self::build_entry( $entry, $post, 0 );
		} finally {
			self::$raw = false;
		}
		$node = $nodes ? $nodes[0] : array();
		unset( $node['@context'] );
		// every property of the standard editor shows up, the empty ones too
		if ( $node ) {
			$node = self::fill( $node, self::placeholders( (string) ( $entry['type'] ?? '' ) ) );
		}
		$tok = self::tokens( $post );
		// A Global Schema runs on many pages and the sample page is only a stand-in, so there every value that
		// the sample page supplied (its title, excerpt, author...) goes back to its variable too.
		$map = array();
		if ( $generic ) {
			foreach ( array( '%title%', '%excerpt%', '%image%', '%sitename%', '%author%', '%category%', '%keywords%' ) as $var ) {
				$val = (string) ( $tok[ $var ] ?? '' );
				if ( '' !== $val && ! isset( $map[ $val ] ) ) {
					$map[ $val ] = $var;
				}
			}
		}
		$url = (string) ( $tok['%url%'] ?? '' );
		// When the stand-in page is the home page (Organization, WebSite), its URL is the site URL, not the URL of the page the schema runs on.
		$var = ( $generic && '' !== $url && home_url( '/' ) === $url ) ? '%siteurl%' : '%url%';
		return self::to_variables( $node, $url, (string) ( $tok['%date%'] ?? '' ), (string) ( $tok['%modified%'] ?? '' ), $map, $var );
	}

	/**
	 * The properties of each type that the standard editor can fill in, as empty slots, in the order of the output.
	 * Used only for the Advanced Editor's starting tree: a slot that stays empty is left out of the output.
	 */
	private static function placeholders( $type ) {
		$img = array( '@type' => 'ImageObject', 'url' => '' );
		$map = array(
			'product'      => array(
				'sku'             => '',
				'gtin'            => '',
				'brand'           => array( '@type' => 'Brand', 'name' => '' ),
				'offers'          => array( '@type' => 'Offer', 'url' => '', 'price' => '', 'priceCurrency' => '', 'priceValidUntil' => '', 'availability' => 'https://schema.org/InStock' ),
				'aggregateRating' => array( '@type' => 'AggregateRating', 'ratingValue' => '', 'reviewCount' => '', 'bestRating' => '5', 'worstRating' => '1' ),
			),
			'eddproduct'   => array(
				'sku'             => '',
				'category'        => '',
				'offers'          => array( '@type' => 'Offer', 'url' => '', 'price' => '', 'priceCurrency' => '', 'availability' => 'https://schema.org/InStock' ),
			),
			'productgroup' => array(
				'brand'           => array( '@type' => 'Brand', 'name' => '' ),
				'productGroupID'  => '',
				'variesBy'        => '',
				'hasVariant'      => '',
				'aggregateRating' => array( '@type' => 'AggregateRating', 'ratingValue' => '', 'reviewCount' => '', 'bestRating' => '5', 'worstRating' => '1' ),
			),
			'podcast'      => array(
				'author'         => array( '@type' => 'Person', 'name' => '' ),
				'duration'       => '',
				'isFamilyFriendly' => true,
				'associatedMedia' => array( '@type' => 'AudioObject', 'contentUrl' => '' ),
				'episodeNumber'  => '',
				'partOfSeason'   => array( '@type' => 'PodcastSeason', 'seasonNumber' => '', 'name' => '', 'url' => '' ),
				'partOfSeries'   => array( '@type' => 'PodcastSeries', 'name' => '', 'description' => '', 'image' => $img ),
			),
			'profile'      => array(
				'mainEntity' => array( '@type' => 'Person', 'jobTitle' => '', 'image' => $img, 'sameAs' => '' ),
			),
			'organization' => array(
				'logo'      => $img,
				'email'     => '',
				'telephone' => '',
				'sameAs'    => '',
			),
			'website'      => array(
				'alternateName' => '',
			),
			'faq'          => array(
				'mainEntity' => array( '@type' => 'Question', 'name' => '', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => '' ) ),
			),
			'howto'        => array(
				'image'     => $img,
				'totalTime' => '',
				'step'      => array( '@type' => 'HowToStep', 'name' => '', 'text' => '', 'image' => $img ),
			),
			'review'       => array(
				'itemReviewed'  => array( '@type' => 'Product', 'name' => '', 'url' => '', 'image' => '' ),
				'reviewRating'  => array( '@type' => 'Rating', 'ratingValue' => '', 'bestRating' => '5', 'worstRating' => '1' ),
				'positiveNotes' => array( '@type' => 'ItemList', 'itemListElement' => array( '@type' => 'ListItem', 'position' => '', 'name' => '' ) ),
				'negativeNotes' => array( '@type' => 'ItemList', 'itemListElement' => array( '@type' => 'ListItem', 'position' => '', 'name' => '' ) ),
			),
			'software'     => array(
				'applicationCategory' => '',
				'operatingSystem'     => '',
				'offers'              => array( '@type' => 'Offer', 'price' => '', 'priceCurrency' => '' ),
				'aggregateRating'     => array( '@type' => 'AggregateRating', 'ratingValue' => '', 'ratingCount' => '', 'bestRating' => '5', 'worstRating' => '1' ),
			),
			'video'        => array(
				'contentUrl' => '',
				'embedUrl'   => '',
				'duration'   => '',
			),
			'event'        => array(
				'startDate'           => '',
				'endDate'             => '',
				'eventStatus'         => 'https://schema.org/EventScheduled',
				'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
				'location'            => array( '@type' => 'Place', 'name' => '', 'url' => '', 'address' => array( '@type' => 'PostalAddress', 'streetAddress' => '', 'addressLocality' => '', 'addressRegion' => '', 'postalCode' => '', 'addressCountry' => '' ) ),
				'offers'              => array( '@type' => 'Offer', 'url' => '', 'price' => '', 'priceCurrency' => '', 'availability' => 'https://schema.org/InStock', 'validFrom' => '', 'inventoryLevel' => array( '@type' => 'QuantitativeValue', 'value' => '' ) ),
				'performer'           => array( '@type' => 'Person', 'name' => '', 'url' => '' ),
				'review'              => array( '@type' => 'Review', 'author' => array( '@type' => 'Person', 'name' => '' ), 'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => '', 'bestRating' => '5', 'worstRating' => '1' ) ),
			),
			'recipe'       => array(
				'prepTime'           => '',
				'cookTime'           => '',
				'totalTime'          => '',
				'recipeYield'        => '',
				'recipeCategory'     => '',
				'recipeCuisine'      => '',
				'keywords'           => '',
				'nutrition'          => array( '@type' => 'NutritionInformation', 'calories' => '' ),
				'recipeIngredient'   => array( '' ),
				'recipeInstructions' => array( '@type' => 'HowToStep', 'name' => '', 'text' => '', 'image' => $img ),
				'review'             => array( '@type' => 'Review', 'author' => array( '@type' => 'Person', 'name' => '' ), 'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => '', 'bestRating' => '5', 'worstRating' => '1' ) ),
				'video'              => array( '@type' => 'VideoObject', 'name' => '', 'description' => '', 'embedUrl' => '', 'contentUrl' => '', 'thumbnailUrl' => array( '' ), 'duration' => '', 'uploadDate' => '' ),
			),
			'service'      => array(
				'serviceType' => '',
				'offers'      => array( '@type' => 'Offer', 'price' => '', 'priceCurrency' => '' ),
			),
			'book'         => array(
				'author'      => array( '@type' => 'Person', 'name' => '' ),
				'review'      => array( '@type' => 'Review', 'author' => array( '@type' => 'Person', 'name' => '' ), 'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => '', 'bestRating' => '5', 'worstRating' => '1' ) ),
				'workExample' => array( '@type' => 'Book', 'name' => '', 'bookEdition' => '', 'isbn' => '', 'url' => '', 'author' => array( '@type' => 'Person', 'name' => '' ), 'datePublished' => '', 'bookFormat' => 'https://schema.org/Hardcover' ),
			),
			'jobposting'   => array(
				'validThrough'       => '',
				'employmentType'     => '',
				'baseSalary'         => array( '@type' => 'MonetaryAmount', 'currency' => '', 'value' => array( '@type' => 'QuantitativeValue', 'value' => '', 'unitText' => '' ) ),
				'identifier'         => array( '@type' => 'PropertyValue', 'name' => '', 'value' => '' ),
				'jobLocation'        => array( '@type' => 'Place', 'address' => array( '@type' => 'PostalAddress', 'streetAddress' => '', 'addressLocality' => '', 'addressRegion' => '', 'postalCode' => '', 'addressCountry' => '' ) ),
			),
			'course'       => array(
				'provider'          => array( '@type' => 'Organization', 'name' => '', 'sameAs' => '' ),
				'hasCourseInstance' => array( '@type' => 'CourseInstance', 'courseMode' => 'Online', 'courseWorkload' => '', 'courseSchedule' => array( '@type' => 'Schedule', 'duration' => '', 'repeatCount' => '', 'repeatFrequency' => '', 'startDate' => '', 'endDate' => '' ) ),
				'offers'            => array( '@type' => 'Offer', 'category' => '', 'price' => '', 'priceCurrency' => '' ),
				'review'            => array( '@type' => 'Review', 'author' => array( '@type' => 'Person', 'name' => '' ), 'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => '', 'bestRating' => '5', 'worstRating' => '1' ) ),
			),
			'localbusiness' => array(
				'image'                     => $img,
				'telephone'                 => '',
				'email'                     => '',
				'vatID'                     => '',
				'taxID'                     => '',
				'priceRange'                => '',
				'currenciesAccepted'        => '',
				'paymentAccepted'           => '',
				'address'                   => array( '@type' => 'PostalAddress', 'streetAddress' => '', 'addressLocality' => '', 'addressRegion' => '', 'postalCode' => '', 'addressCountry' => '' ),
				'geo'                       => array( '@type' => 'GeoCoordinates', 'latitude' => '', 'longitude' => '' ),
				'hasMap'                    => '',
				'areaServed'                => '',
				'openingHoursSpecification' => array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => '', 'opens' => '', 'closes' => '' ),
				'sameAs'                    => '',
				'parentOrganization'        => array( '@type' => 'Organization', 'name' => '', 'url' => '' ),
			),
			'itemlist'     => array(
				'itemListOrder'   => '',
				'itemListElement' => array( '@type' => 'ListItem', 'position' => '', 'name' => '', 'url' => '', 'image' => '' ), // fills the typed items; the automatic %list_items% is a plain value and stays as it is
			),
			'breadcrumb'   => array(
				'itemListElement' => array( '@type' => 'ListItem', 'position' => '', 'name' => '', 'item' => '' ), // fills the typed breadcrumbs; the automatic %breadcrumb_items% is a plain value and stays as it is
			),
			'sitenav'      => array(
				'name' => '',
				'url'  => '',
			),
			'factcheck'    => array(
				'claimReviewed' => '',
				'reviewRating'  => array( '@type' => 'Rating', 'ratingValue' => '', 'bestRating' => '5', 'worstRating' => '1', 'alternateName' => '' ),
				'itemReviewed'  => array( '@type' => 'Claim', 'author' => array( '@type' => 'Person', 'name' => '' ), 'datePublished' => '', 'appearance' => array( '@type' => 'CreativeWork', 'headline' => '', 'url' => '', 'author' => array( '@type' => 'Person', 'name' => '' ), 'datePublished' => '' ) ),
			),
			'movie'        => array(
				'image'        => $img,
				'director'     => array( '@type' => 'Person', 'name' => '' ),
				'dateCreated'  => '',
				'aggregateRating' => array( '@type' => 'AggregateRating', 'ratingValue' => '', 'ratingCount' => '', 'bestRating' => '5', 'worstRating' => '1' ),
				'review'       => array( '@type' => 'Review', 'author' => array( '@type' => 'Person', 'name' => '' ), 'datePublished' => '', 'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => '', 'bestRating' => '5', 'worstRating' => '1' ), 'positiveNotes' => array( '@type' => 'ItemList', 'itemListElement' => array( '@type' => 'ListItem', 'position' => '', 'name' => '' ) ), 'negativeNotes' => array( '@type' => 'ItemList', 'itemListElement' => array( '@type' => 'ListItem', 'position' => '', 'name' => '' ) ) ),
			),
			'dataset'      => array(
				'sameAs'                => '',
				'identifier'            => array( '' ),
				'keywords'              => array( '' ),
				'license'               => '',
				'includedInDataCatalog' => array( '@type' => 'DataCatalog', 'name' => '' ),
				'temporalCoverage'      => '',
				'spatialCoverage'       => '',
				'hasPart'               => array( '@type' => 'Dataset', 'name' => '', 'description' => '', 'license' => '', 'creator' => array( '@type' => 'Person', 'name' => '', 'sameAs' => '' ) ),
				'distribution'          => array( '@type' => 'DataDownload', 'encodingFormat' => '', 'contentUrl' => '' ),
			),
			'person'       => array(
				'email'    => '',
				'address'  => array( '@type' => 'PostalAddress', 'streetAddress' => '', 'addressLocality' => '', 'addressRegion' => '', 'postalCode' => '', 'addressCountry' => '' ),
				'gender'   => '',
				'jobTitle' => '',
				'sameAs'   => '',
			),
			'personorg'    => array(
				'image'     => $img,
				'email'     => '',
				'telephone' => '',
				'jobTitle'  => '',
				'worksFor'  => array( '@type' => 'Organization', 'name' => '' ),
				'sameAs'    => '',
			),
		);
		return $map[ $type ] ?? array();
	}

	/** $node + the slots of $tpl it does not have yet (the slots are placed in the order of the template, after what is there). */
	private static function fill( array $node, array $tpl ) {
		foreach ( $tpl as $k => $slot ) {
			if ( ! array_key_exists( $k, $node ) ) {
				$node[ $k ] = $slot;
				continue;
			}
			$cur = $node[ $k ];
			if ( is_array( $slot ) && is_array( $cur ) ) {
				$is_list = $cur && array_keys( $cur ) === range( 0, count( $cur ) - 1 );
				if ( $is_list ) {
					foreach ( $cur as $i => $row ) {
						if ( is_array( $row ) ) {
							$cur[ $i ] = self::fill( $row, $slot );
						}
					}
				} else {
					$cur = self::fill( $cur, $slot );
				}
				$node[ $k ] = $cur;
			}
		}
		return $node;
	}

	private static function to_variables( $v, $url, $date, $mod, $map = array(), $var = '%url%' ) {
		if ( is_array( $v ) ) {
			foreach ( $v as $k => $x ) {
				$v[ $k ] = self::to_variables( $x, $url, $date, $mod, $map, $var );
			}
			return $v;
		}
		if ( ! is_string( $v ) || '' === $v ) {
			return $v;
		}
		if ( isset( $map[ $v ] ) ) {
			return $map[ $v ];
		}
		if ( '' !== $date && $v === $date ) {
			return '%date%';
		}
		if ( '' !== $mod && $v === $mod ) {
			return '%modified%';
		}
		if ( '' !== $url && 0 === strpos( $v, $url ) ) {
			return $var . substr( $v, strlen( $url ) );
		}
		return $v;
	}

	public static function parse_custom( $raw ) {
		$raw = trim( preg_replace( '#</?script[^>]*>#i', '', (string) $raw ) );
		if ( '' === $raw ) {
			return new WP_Error( 'sfe_json', 'JSON is empty.' );
		}
		$d = json_decode( $raw, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $d ) ) {
			return new WP_Error( 'sfe_json', 'Invalid JSON: ' . json_last_error_msg() );
		}
		return array( $raw, $d );
	}

	/** Accepts a single node, a list of nodes, or {"@graph":[...]}. */
	public static function custom_nodes( array $d ) {
		if ( isset( $d['@graph'] ) && is_array( $d['@graph'] ) ) {
			$nodes = $d['@graph'];
		} elseif ( array_keys( $d ) === range( 0, count( $d ) - 1 ) ) {
			$nodes = $d;
		} else {
			$nodes = array( $d );
		}
		return array_values( array_filter( $nodes, 'is_array' ) );
	}

	/* ------------------------------------------------------------------
	 * Variables
	 * ---------------------------------------------------------------- */

	private static function terms( $post, $taxes ) {
		foreach ( $taxes as $t ) {
			if ( taxonomy_exists( $t ) ) {
				$terms = get_the_terms( $post, $t );
				if ( is_array( $terms ) && $terms ) {
					return wp_list_pluck( $terms, 'name' );
				}
			}
		}
		return array();
	}

	public static function excerpt( $post ) {
		if ( self::is_protected( $post ) ) {
			return ''; // the text of a password-protected post must not reach the page source
		}
		$text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
		$text = wp_strip_all_tags( strip_shortcodes( $text ) );
		return trim( wp_trim_words( $text, 40, '…' ) );
	}

	/** Variables for a taxonomy term (archive). */
	private static function term_tokens( $term ) {
		$link  = get_term_link( $term );
		$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true ); // WooCommerce category image
		return array(
			'%title%'    => wp_strip_all_tags( $term->name ),
			'%excerpt%'  => trim( wp_trim_words( wp_strip_all_tags( strip_shortcodes( term_description( $term->term_id, $term->taxonomy ) ) ), 40, '…' ) ),
			'%image%'    => $thumb ? (string) wp_get_attachment_url( $thumb ) : '',
			'%sitename%' => get_bloginfo( 'name' ),
			'%url%'      => is_wp_error( $link ) ? '' : $link,
			'%date%'     => '',
			'%modified%' => '',
			'%author%'   => '',
			'%category%' => wp_strip_all_tags( $term->name ),
			'%keywords%' => '',
		);
	}

	private static function tokens( $post ) {
		static $cache = array();
		if ( ! $post ) {
			return array( '%sitename%' => get_bloginfo( 'name' ), '%url%' => home_url( '/' ) );
		}
		if ( $post instanceof WP_Term ) {
			$key = 'term-' . $post->term_id;
			if ( ! isset( $cache[ $key ] ) ) {
				$cache[ $key ] = self::term_tokens( $post );
			}
			return $cache[ $key ];
		}
		if ( $post instanceof WP_User ) {
			$key = 'user-' . $post->ID;
			if ( ! isset( $cache[ $key ] ) ) {
				$cache[ $key ] = array(
					'%title%'    => wp_strip_all_tags( $post->display_name ),
					'%excerpt%'  => trim( wp_trim_words( wp_strip_all_tags( (string) get_the_author_meta( 'description', $post->ID ) ), 40, '…' ) ),
					'%image%'    => (string) get_avatar_url( $post->ID, array( 'size' => 512 ) ),
					'%sitename%' => get_bloginfo( 'name' ),
					'%url%'      => get_author_posts_url( $post->ID ),
					'%date%'     => '',
					'%modified%' => '',
					'%author%'   => wp_strip_all_tags( $post->display_name ),
					'%category%' => '',
					'%keywords%' => '',
				);
			}
			return $cache[ $key ];
		}
		if ( $post instanceof SFE_Archive ) {
			$key = 'archive-' . $post->key;
			if ( ! isset( $cache[ $key ] ) ) {
				$cache[ $key ] = array(
					'%title%'    => wp_strip_all_tags( $post->title ),
					'%excerpt%'  => trim( wp_trim_words( wp_strip_all_tags( $post->description ), 40, '…' ) ),
					'%image%'    => '',
					'%sitename%' => get_bloginfo( 'name' ),
					'%url%'      => $post->url,
					'%date%'     => '',
					'%modified%' => '',
					'%author%'   => '',
					'%category%' => '',
					'%keywords%' => '',
				);
			}
			return $cache[ $key ];
		}
		if ( isset( $cache[ $post->ID ] ) ) {
			return $cache[ $post->ID ];
		}
		$cats = self::terms( $post, array( 'category', 'product_cat' ) );
		return $cache[ $post->ID ] = array(
			'%title%'    => wp_strip_all_tags( get_the_title( $post ) ),
			'%excerpt%'  => self::excerpt( $post ),
			'%image%'    => (string) get_the_post_thumbnail_url( $post, 'full' ),
			'%sitename%' => get_bloginfo( 'name' ),
			'%url%'      => get_permalink( $post ),
			'%date%'     => get_post_time( 'c', false, $post ),
			'%modified%' => get_post_modified_time( 'c', false, $post ),
			'%author%'   => get_the_author_meta( 'display_name', $post->post_author ),
			'%category%' => $cats ? $cats[0] : '',
			'%keywords%' => implode( ', ', self::terms( $post, array( 'post_tag', 'product_tag' ) ) ),
		);
	}

	public static $raw = false; // true while skeleton() runs: %variables% are left as they are

	public static function resolve( $value, $post ) {
		if ( self::$raw ) {
			return $value;
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $k => $v ) {
				$value[ $k ] = self::resolve( $v, $post );
			}
			return $value;
		}
		if ( ! is_string( $value ) || false === strpos( $value, '%' ) ) {
			return $value;
		}
		$value = strtr( $value, self::tokens( $post ) );
		if ( false !== strpos( $value, '%wc_' ) ) {
			$value = strtr( $value, self::wc_tokens( $post ) );
		}
		if ( false !== strpos( $value, '%edd_' ) ) {
			$value = strtr( $value, self::edd_tokens( $post ) );
		}
		if ( false !== strpos( $value, '%bbp_' ) ) {
			$value = strtr( $value, self::bbp_tokens( $post ) );
		}
		if ( false !== stripos( $value, '%customfield(' ) ) {
			$value = preg_replace_callback(
				self::CUSTOMFIELD_RE,
				function ( $m ) use ( $post ) {
					return self::custom_field( $post, $m[1] );
				},
				$value
			);
		}
		if ( false !== strpos( $value, '%' ) ) {
			$value = preg_replace_callback(
				self::EXTRA_RE,
				function ( $m ) use ( $post ) {
					return self::extra( strtolower( $m[1] ), isset( $m[2] ) ? $m[2] : '', $post );
				},
				$value
			);
		}
		return $value;
	}

	/** The <head> of the page being built (what wp_head printed before our schema), or null when there is none. */
	private static $head_html = null;

	public static function set_head_html( $html ) {
		self::$head_html = is_string( $html ) ? $html : null;
	}

	/** What the SEO plugins hand to their title / description filters (second way to find the SEO title and description). */
	private static $seo_seen = array( 'title' => '', 'description' => '' );

	/** Filter callback: keeps a copy of the value and returns it unchanged. */
	public static function note_seo( $value, $what = 'description' ) {
		if ( is_string( $value ) && '' !== trim( $value ) && ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			self::$seo_seen[ $what ] = self::plain( $value );
		}
		return $value;
	}

	public static function note_seo_title( $value ) {
		return self::note_seo( $value, 'title' );
	}

	public static function note_seo_description( $value ) {
		return self::note_seo( $value, 'description' );
	}

	/** Where %seo_title% / %seo_description% found their value on this page (for ?sfe_debug=1). */
	public static function seo_debug() {
		return array(
			'head'        => is_string( self::$head_html ) ? strlen( self::$head_html ) . ' bytes' : 'not collected',
			'head_title'  => self::head_title(),
			'head_desc'   => self::head_description(),
			'filter_title' => self::$seo_seen['title'],
			'filter_desc'  => self::$seo_seen['description'],
		);
	}

	/** The text of the <title> in the head. '' when there is none. */
	private static function head_title() {
		if ( is_string( self::$head_html ) && preg_match( '/<title[^>]*>(.*?)<\/title>/is', self::$head_html, $m ) ) {
			return self::plain( html_entity_decode( $m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}
		return '';
	}

	/** The content of <meta name="..."> in the head ("description", "keywords"). '' when there is none. */
	private static function head_meta( $name ) {
		if ( ! is_string( self::$head_html ) || ! preg_match_all( '/<meta\s[^>]*>/i', self::$head_html, $tags ) ) {
			return '';
		}
		foreach ( $tags[0] as $tag ) {
			if ( ! preg_match_all( '/([a-zA-Z:_-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/', $tag, $attrs, PREG_SET_ORDER ) ) {
				continue;
			}
			$a = array();
			foreach ( $attrs as $at ) {
				$a[ strtolower( $at[1] ) ] = isset( $at[3] ) && '' !== $at[3] ? $at[3] : $at[2];
			}
			if ( isset( $a['name'], $a['content'] ) && $name === strtolower( trim( $a['name'] ) ) ) {
				return self::plain( html_entity_decode( $a['content'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			}
		}
		return '';
	}

	private static function head_description() {
		return self::head_meta( 'description' );
	}

	/** Focus keyword meta keys of the SEO plugins that are read: Rank Math, Yoast SEO, SEOPress (posts only). */
	const FOCUS_KEYS = array( 'rank_math_focus_keyword', '_yoast_wpseo_focuskw', '_seopress_analysis_target_kw' );

	/**
	 * %focuskw%: the main (first) focus keyword. Looked up in this order: the focus keyword saved by
	 * Rank Math / Yoast SEO / SEOPress (posts only), then the page's <meta name="keywords">.
	 */
	private static function focus_keyword( $obj ) {
		$val = '';
		if ( $obj instanceof WP_Post ) {
			foreach ( self::FOCUS_KEYS as $key ) {
				$v = get_metadata( 'post', (int) $obj->ID, $key, true );
				if ( is_string( $v ) && '' !== trim( $v ) ) {
					$val = $v;
					break;
				}
			}
		}
		if ( '' === trim( $val ) ) {
			$val = self::head_meta( 'keywords' );
		}
		$first = explode( ',', (string) $val );
		return self::plain( $first[0] );
	}

	/** Counters of %count(name)%: they start at 1 and go up by one every time the variable is used while the page is built. */
	private static $counters = array();

	public static function reset_counters() {
		self::$counters = array();
	}

	/** Cleans a taxonomy / counter name taken from a variable argument. */
	private static function slug_arg( $arg ) {
		$arg = trim( (string) $arg );
		return preg_match( '/^[A-Za-z0-9_\-]{1,32}$/', $arg ) ? $arg : '';
	}

	private static function plain( $text ) {
		return trim( wp_strip_all_tags( (string) $text ) );
	}

	/** An identifier of the current object, for %randomword()%. */
	private static function object_key( $obj ) {
		if ( $obj instanceof WP_Post ) {
			return 'post-' . $obj->ID;
		}
		if ( $obj instanceof WP_Term ) {
			return 'term-' . $obj->term_id;
		}
		if ( $obj instanceof WP_User ) {
			return 'user-' . $obj->ID;
		}
		if ( $obj instanceof SFE_Archive ) {
			return 'archive-' . $obj->key;
		}
		return 'site';
	}

	/** [ current page number, number of pages ] of the post (<!--nextpage-->) or of the archive. */
	private static function page_info( $obj ) {
		$num   = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		$total = 1;
		if ( $obj instanceof WP_Post && is_singular() ) {
			$total = substr_count( (string) $obj->post_content, '<!--nextpage-->' ) + 1;
		} else {
			$q     = isset( $GLOBALS['wp_query'] ) ? $GLOBALS['wp_query'] : null;
			$total = $q && isset( $q->max_num_pages ) ? max( 1, (int) $q->max_num_pages ) : 1;
		}
		return array( $num, $total );
	}

	/** The terms (objects) of the post in the first taxonomy that has any. */
	private static function term_objects( $post, $taxes ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return array();
		}
		foreach ( $taxes as $t ) {
			if ( taxonomy_exists( $t ) ) {
				$terms = get_the_terms( $post, $t );
				if ( is_array( $terms ) && $terms ) {
					return array_values( $terms );
				}
			}
		}
		return array();
	}

	/** %categories% / %tags% with the optional limit=, separator= and exclude= arguments. */
	private static function term_list( $post, $taxes, $arg ) {
		$terms = self::term_objects( $post, $taxes );
		$opt   = array();
		if ( '' !== trim( $arg ) ) {
			parse_str( $arg, $opt );
		}
		$sep = isset( $opt['separator'] ) && is_string( $opt['separator'] ) ? wp_strip_all_tags( $opt['separator'] ) : ', ';
		$sep = function_exists( 'mb_substr' ) ? mb_substr( $sep, 0, 50 ) : substr( $sep, 0, 50 );
		$exc = isset( $opt['exclude'] ) && is_string( $opt['exclude'] ) ? array_filter( array_map( 'intval', explode( ',', $opt['exclude'] ) ) ) : array();
		$max = isset( $opt['limit'] ) ? (int) $opt['limit'] : 0;
		$out = array();
		foreach ( $terms as $t ) {
			if ( in_array( (int) $t->term_id, $exc, true ) ) {
				continue;
			}
			$name = self::plain( $t->name );
			if ( '' === $name ) {
				continue;
			}
			$out[] = $name;
			if ( $max > 0 && count( $out ) >= $max ) {
				break;
			}
		}
		return implode( $sep, $out );
	}

	/** The term %customterm(taxonomy)% stands for: the current term if it is in that taxonomy, else the post's first term in it. */
	private static function custom_term( $obj, $tax ) {
		if ( '' === $tax || ! taxonomy_exists( $tax ) ) {
			return null;
		}
		if ( $obj instanceof WP_Term ) {
			return $obj->taxonomy === $tax ? $obj : null;
		}
		$terms = self::term_objects( $obj, array( $tax ) );
		return $terms ? $terms[0] : null;
	}

	/** The author (user id) of the current page: the post author, or the user of an author archive. */
	private static function author_id( $obj ) {
		if ( $obj instanceof WP_Post ) {
			return (int) $obj->post_author;
		}
		if ( $obj instanceof WP_User ) {
			return (int) $obj->ID;
		}
		return 0;
	}

	/**
	 * The variables that are worked out only when a field uses them (see EXTRA_RE). A value that does not
	 * exist on this kind of page gives '' so the property is simply left out.
	 */
	/** A Settings > Local SEO value. Name, description, image, URL, phone and email fall back to the Organization tab. */
	/** What an empty URL box of a Local Business means: the address from Settings > Local SEO, or (Use Multiple Locations on) the address of the page itself. */
	private static function local_url_default() {
		return SFE_Settings::get( 'local_multi' ) ? '%url%' : '%local_url%';
	}

	private static function local_val( $key ) {
		$o = SFE_Settings::get();
		$v = trim( (string) ( $o[ 'local_' . $key ] ?? '' ) );
		if ( '' !== $v ) {
			return $v;
		}
		switch ( $key ) {
			case 'name':
				return self::plain( $o['org_name'] ?: ( $o['site_name'] ?: get_bloginfo( 'name' ) ) );
			case 'description':
				return self::extra( 'sitedesc', '', null );
			case 'image':
				return (string) $o['org_logo'];
			case 'url':
				return '' !== (string) $o['org_url'] ? (string) $o['org_url'] : home_url( '/' );
			case 'phone':
				return (string) $o['org_phone'];
			case 'email':
				return (string) $o['org_email'];
		}
		return '';
	}

	private static function extra( $name, $arg, $post ) {
		switch ( $name ) {
			case 'seo_title':
				$t = self::head_title();
				if ( '' === $t ) {
					$t = self::$seo_seen['title']; // what the SEO plugin gave to its title filter
				}
				// the title of the page as WordPress (and the SEO plugin) make it; only on the front end
				if ( '' === $t && function_exists( 'wp_get_document_title' ) && ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
					$t = self::plain( wp_get_document_title() );
				}
				if ( '' === $t ) {
					$tok = self::tokens( $post ); // not found: the page title
					$t   = (string) ( $tok['%title%'] ?? '' );
				}
				return $t;
			case 'focuskw':
				return self::focus_keyword( $post );
			case 'seo_description':
				$d = self::head_description();
				if ( '' === $d ) {
					$d = self::$seo_seen['description'];
				}
				if ( '' === $d ) {
					$tok = self::tokens( $post ); // not found: the excerpt
					$d   = (string) ( $tok['%excerpt%'] ?? '' );
				}
				return $d;
			case 'sep':
				return (string) apply_filters( 'sfe_separator', '-' );
			case 'search_query':
				return is_search() ? self::plain( get_search_query( false ) ) : '';
			case 'count':
				$k = self::slug_arg( $arg );
				if ( '' === $k ) {
					return '';
				}
				$k = strtolower( $k );
				self::$counters[ $k ] = ( isset( self::$counters[ $k ] ) ? self::$counters[ $k ] : 0 ) + 1;
				return (string) self::$counters[ $k ];
			case 'filename':
				if ( $post instanceof WP_Post && 'attachment' === $post->post_type ) {
					$file = get_attached_file( $post->ID );
					return $file ? basename( (string) $file ) : '';
				}
				return '';
			case 'sitedesc':
				return self::plain( get_bloginfo( 'description' ) );
			case 'currentdate':
				return date_i18n( get_option( 'date_format' ) ?: 'F j, Y' );
			case 'currentday':
				return date_i18n( 'j' );
			case 'currentmonth':
				return date_i18n( 'F' );
			case 'currentyear':
				return date_i18n( 'Y' );
			case 'currenttime':
				return date_i18n( '' !== trim( $arg ) ? $arg : ( get_option( 'time_format' ) ?: 'g:i a' ) );
			case 'language':
				return (string) get_bloginfo( 'language' );
			case 'siteurl':
				return home_url( '/' );
			case 'author_url':
				$aid = self::author_id( $post );
				return $aid ? (string) get_author_posts_url( $aid ) : '';
			case 'author_id':
				$aid = self::author_id( $post );
				return $aid ? home_url( '/#/schema/person/' . md5( (string) $aid ) ) : '';
			case 'org_name':
				$o = SFE_Settings::get();
				return self::plain( $o['org_name'] ?: ( $o['site_name'] ?: get_bloginfo( 'name' ) ) );
			case 'podcast_name':
				return trim( (string) self::resolve( (string) SFE_Settings::get( 'podcast_name' ), $post ) );
			case 'podcast_description':
				return trim( (string) self::resolve( (string) SFE_Settings::get( 'podcast_description' ), $post ) );
			case 'podcast_image':
				return (string) SFE_Settings::get( 'podcast_image' );
			case 'org_logo':
				return (string) SFE_Settings::get( 'org_logo' );
			case 'org_url':
				$u = (string) SFE_Settings::get( 'org_url' );
				return '' !== $u ? $u : home_url( '/' );
			case 'list_items':
			case 'itemlistloop':
			case 'itemlistpage':
			case 'wc_variants':
			case 'bbp_answers':
			case 'breadcrumb_items':
				return '';
			case 'list_count':
				return (string) count( self::auto_items( $post ) );
			case 'org_email':
				return (string) SFE_Settings::get( 'org_email' );
			case 'org_phone':
				return (string) SFE_Settings::get( 'org_phone' );
			case 'local_name':
			case 'local_description':
			case 'local_image':
			case 'local_url':
			case 'local_phone':
			case 'local_email':
			case 'local_price':
			case 'local_street':
			case 'local_city':
			case 'local_region':
			case 'local_postal':
			case 'local_country':
			case 'local_lat':
			case 'local_lng':
			case 'local_map':
			case 'local_vat':
			case 'local_tax':
			case 'local_currencies':
			case 'local_payment':
				return self::local_val( substr( $name, 6 ) );
			case 'id':
				if ( $post instanceof WP_Post || $post instanceof WP_User ) {
					return (string) $post->ID;
				}
				return $post instanceof WP_Term ? (string) $post->term_id : '';
			case 'page':
				$pi = self::page_info( $post );
				return $pi[1] > 1 ? sprintf( 'Page %d of %d', $pi[0], $pi[1] ) : '';
			case 'pagenumber':
				$pi = self::page_info( $post );
				return (string) $pi[0];
			case 'pagetotal':
				$pi = self::page_info( $post );
				return (string) $pi[1];
			case 'pt_single':
			case 'pt_plural':
				$type = '';
				if ( $post instanceof WP_Post ) {
					$type = $post->post_type;
				} elseif ( $post instanceof WP_Term ) {
					$tax  = get_taxonomy( $post->taxonomy );
					$type = $tax && ! empty( $tax->object_type ) ? reset( $tax->object_type ) : '';
				}
				$obj = $type ? get_post_type_object( $type ) : null;
				if ( ! $obj || empty( $obj->labels ) ) {
					return '';
				}
				return self::plain( 'pt_single' === $name ? $obj->labels->singular_name : $obj->labels->name );
			case 'randomword':
			case 'randomword_np':
				$words = array_values( array_filter( array_map( 'trim', explode( '|', $arg ) ), 'strlen' ) );
				if ( ! $words ) {
					return '';
				}
				$i = 'randomword' === $name ? abs( crc32( self::object_key( $post ) . '|' . $arg ) ) % count( $words ) : mt_rand( 0, count( $words ) - 1 );
				return self::plain( $words[ $i ] );
			case 'parent_title':
				if ( $post instanceof WP_Post && $post->post_parent ) {
					return self::plain( get_the_title( (int) $post->post_parent ) );
				}
				if ( $post instanceof WP_Term && $post->parent ) {
					$p = get_term( (int) $post->parent, $post->taxonomy );
					return $p && ! is_wp_error( $p ) ? self::plain( $p->name ) : '';
				}
				return '';
			case 'excerpt_only':
				return $post instanceof WP_Post && ! self::is_protected( $post ) && has_excerpt( $post ) ? self::plain( $post->post_excerpt ) : '';
			case 'post_thumbnail':
				return $post instanceof WP_Post ? (string) get_the_post_thumbnail_url( $post, 'full' ) : '';
			case 'date':
			case 'modified':
				if ( ! ( $post instanceof WP_Post ) ) {
					return '';
				}
				$fmt = '' !== trim( $arg ) ? $arg : ( get_option( 'date_format' ) ?: 'F j, Y' );
				return 'date' === $name ? (string) get_post_time( $fmt, false, $post, true ) : (string) get_post_modified_time( $fmt, false, $post, true );
			case 'categories':
				return self::term_list( $post, array( 'category', 'product_cat' ), $arg );
			case 'tags':
				return self::term_list( $post, array( 'post_tag', 'product_tag' ), $arg );
			case 'tag':
				$t = self::term_objects( $post, array( 'post_tag', 'product_tag' ) );
				return $t ? self::plain( $t[0]->name ) : '';
			case 'term':
				return $post instanceof WP_Term ? self::plain( $post->name ) : '';
			case 'term_description':
				return $post instanceof WP_Term ? self::plain( term_description( $post->term_id, $post->taxonomy ) ) : '';
			case 'customterm':
			case 'customterm_desc':
				$t = self::custom_term( $post, self::slug_arg( $arg ) );
				if ( ! $t ) {
					return '';
				}
				return 'customterm' === $name ? self::plain( $t->name ) : self::plain( term_description( $t->term_id, $t->taxonomy ) );
			case 'userid':
				$id = self::author_id( $post );
				return $id ? (string) $id : '';
			case 'registered':
				$id = self::author_id( $post );
				$u  = $id ? get_userdata( $id ) : null;
				if ( ! $u || empty( $u->user_registered ) || 0 === strpos( (string) $u->user_registered, '0000' ) ) {
					return '';
				}
				if ( function_exists( 'get_date_from_gmt' ) ) {
					return (string) get_date_from_gmt( (string) $u->user_registered, 'c' );
				}
				return gmdate( 'c', (int) strtotime( $u->user_registered . ' UTC' ) );
			case 'name':
				$id = self::author_id( $post );
				return $id ? self::plain( get_the_author_meta( 'display_name', $id ) ) : '';
			case 'user_description':
				$id = self::author_id( $post );
				return $id ? self::plain( get_the_author_meta( 'description', $id ) ) : '';
			case 'group_name':
			case 'group_desc':
				if ( function_exists( 'groups_get_current_group' ) ) {
					$g = groups_get_current_group();
					if ( $g && is_object( $g ) ) {
						return self::plain( 'group_name' === $name ? ( $g->name ?? '' ) : ( $g->description ?? '' ) );
					}
				}
				return '';
		}
		return '';
	}

	/**
	 * WooCommerce variables: %wc_price%, %wc_currency%, %wc_sku%, %wc_shortdesc%, %wc_brand%, %wc_rating%,
	 * %wc_review_count%. Empty (so the property is left out) when the page is not a WooCommerce product.
	 */
	private static function wc_tokens( $post ) {
		static $cache = array();
		$empty = array(
			'%wc_price%' => '', '%wc_currency%' => '', '%wc_sku%' => '', '%wc_shortdesc%' => '',
			'%wc_brand%' => '', '%wc_rating%' => '', '%wc_review_count%' => '', '%wc_availability%' => '',
		);
		if ( ! ( $post instanceof WP_Post ) || 'product' !== $post->post_type || ! function_exists( 'wc_get_product' ) ) {
			return $empty;
		}
		if ( isset( $cache[ $post->ID ] ) ) {
			return $cache[ $post->ID ];
		}
		$woo = wc_get_product( $post->ID );
		if ( ! $woo ) {
			return $cache[ $post->ID ] = $empty;
		}
		$brand  = self::terms( $post, array( 'product_brand', 'pwb-brand', 'yith_product_brand' ) );
		$rating = (float) $woo->get_average_rating();
		$stock  = array( 'instock' => 'InStock', 'outofstock' => 'OutOfStock', 'onbackorder' => 'BackOrder' );
		return $cache[ $post->ID ] = array(
			'%wc_price%'        => (string) $woo->get_price(),
			'%wc_currency%'     => function_exists( 'get_woocommerce_currency' ) ? strtoupper( (string) get_woocommerce_currency() ) : '',
			'%wc_sku%'          => (string) $woo->get_sku(),
			'%wc_shortdesc%'    => trim( wp_strip_all_tags( (string) $woo->get_short_description() ) ),
			'%wc_brand%'        => $brand ? (string) $brand[0] : '',
			'%wc_rating%'       => $rating > 0 ? (string) $rating : '',
			'%wc_review_count%' => (int) $woo->get_review_count() > 0 ? (string) (int) $woo->get_review_count() : '',
			'%wc_availability%' => 'https://schema.org/' . ( $stock[ $woo->get_stock_status() ] ?? 'InStock' ),
		);
	}

	/** The Easy Digital Downloads download of a page, or null when the page is not one (or EDD is not active). */
	private static function edd_download( $post ) {
		if ( ! ( $post instanceof WP_Post ) || 'download' !== $post->post_type || ! function_exists( 'edd_get_download' ) ) {
			return null;
		}
		$dl = edd_get_download( $post->ID );
		return is_object( $dl ) ? $dl : null;
	}

	/** The lowest price of a download with variable prices, or its one price. */
	private static function edd_price_of( $dl ) {
		if ( method_exists( $dl, 'has_variable_prices' ) && $dl->has_variable_prices() ) {
			$low = null;
			foreach ( (array) $dl->get_prices() as $p ) {
				if ( isset( $p['amount'] ) && is_numeric( $p['amount'] ) && ( null === $low || (float) $p['amount'] < (float) $low ) ) {
					$low = $p['amount'];
				}
			}
			return null === $low ? '' : (string) $low;
		}
		return (string) $dl->get_price();
	}

	/** The SKU of a download: only when EDD has SKUs on and one is typed ("-" is how EDD stores none). */
	private static function edd_sku_of( $dl ) {
		if ( ! function_exists( 'edd_use_skus' ) || ! edd_use_skus() ) {
			return '';
		}
		$sku = trim( (string) $dl->get_sku() );
		return '-' === $sku ? '' : $sku;
	}

	/** The Download Categories of a download, joined with a comma (as EDD itself writes them). */
	private static function edd_category_of( $post ) {
		$terms = get_the_terms( $post, 'download_category' );
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}
		return implode( ', ', wp_list_pluck( $terms, 'name' ) );
	}

	/**
	 * Easy Digital Downloads variables: %edd_price%, %edd_currency%, %edd_sku%, %edd_category%. Empty (so the property is
	 * left out) when the page is not a download.
	 */
	private static function edd_tokens( $post ) {
		$empty = array( '%edd_price%' => '', '%edd_currency%' => '', '%edd_sku%' => '', '%edd_category%' => '' );
		$dl    = self::edd_download( $post );
		if ( ! $dl ) {
			return $empty;
		}
		return array(
			'%edd_price%'    => self::edd_price_of( $dl ),
			'%edd_currency%' => function_exists( 'edd_get_currency' ) ? strtoupper( (string) edd_get_currency() ) : '',
			'%edd_sku%'      => self::edd_sku_of( $dl ),
			'%edd_category%' => self::edd_category_of( $post ),
		);
	}

	/**
	 * The approved customer reviews of a WooCommerce product, as schema.org Review nodes (the newest first).
	 * Reviews without a star rating or without an author name are skipped rather than guessed.
	 */
	private static function wc_reviews( $post ) {
		$max = (int) apply_filters( 'sfe_product_reviews_max', 20 );
		if ( $max < 1 ) {
			return array();
		}
		$comments = get_comments( array(
			'post_id' => $post->ID,
			'status'  => 'approve',
			'type'    => 'review',
			'number'  => $max,
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
		) );
		$out = array();
		foreach ( is_array( $comments ) ? $comments : array() as $c ) {
			$rating = (int) get_comment_meta( $c->comment_ID, 'rating', true );
			$author = trim( wp_strip_all_tags( (string) $c->comment_author ) );
			if ( $rating < 1 || $rating > 5 || '' === $author ) {
				continue;
			}
			$out[] = array(
				'@type'        => 'Review',
				'url'          => get_comment_link( $c ),
				'author'       => array( '@type' => 'Person', 'name' => $author ),
				'datePublished' => get_comment_date( 'c', $c ),
				'reviewBody'   => trim( wp_strip_all_tags( (string) $c->comment_content ) ),
				'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => (string) $rating, 'bestRating' => '5', 'worstRating' => '1' ),
			);
		}
		return $out;
	}

	/**
	 * The value of one custom field of the current post / term / user, as plain text ('' when there is none).
	 * Keys that start with "_" are private to WordPress or to a plugin and are not output, unless the
	 * sfe_customfield_allowed filter says so. A list of plain values is joined with ", ".
	 */
	private static function custom_field( $obj, $key ) {
		if ( '_' === substr( $key, 0, 1 ) && ! apply_filters( 'sfe_customfield_allowed', false, $key, $obj ) ) {
			return '';
		}
		if ( $obj instanceof WP_Post ) {
			$val = get_post_meta( $obj->ID, $key, true );
		} elseif ( $obj instanceof WP_Term ) {
			$val = get_term_meta( $obj->term_id, $key, true );
		} elseif ( $obj instanceof WP_User ) {
			$val = get_user_meta( $obj->ID, $key, true );
		} else {
			return '';
		}
		if ( is_array( $val ) ) {
			$flat = array_filter( $val, 'is_scalar' );
			$val  = count( $flat ) === count( $val ) ? implode( ', ', array_map( 'strval', $val ) ) : '';
		}
		if ( true === $val ) {
			$val = '1';
		}
		if ( ! is_scalar( $val ) ) {
			return '';
		}
		$val = trim( wp_strip_all_tags( (string) $val ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $val, 0, 1000 ) : substr( $val, 0, 1000 );
	}

	/** True while the Advanced Editor skeleton is built and the value still holds a %variable% (it is checked once resolved on the page). */
	private static function tok( $v ) {
		return self::$raw && false !== strpos( (string) $v, '%' );
	}

	private static function v( $d, $key, $fallback, $post ) {
		$val = isset( $d[ $key ] ) ? trim( (string) $d[ $key ] ) : '';
		if ( '' === $val ) {
			$val = $fallback;
		}
		return trim( (string) self::resolve( $val, $post ) );
	}

	/** Drop empty values (recursively). Lists stay lists, so JSON arrays are not turned into objects. */
	public static function clean( array $a ) {
		$is_list = $a && array_keys( $a ) === range( 0, count( $a ) - 1 );
		foreach ( $a as $k => $v ) {
			if ( is_array( $v ) ) {
				$a[ $k ] = self::clean( $v );
				if ( empty( $a[ $k ] ) ) {
					unset( $a[ $k ] );
				}
			} elseif ( '' === $v || null === $v ) {
				unset( $a[ $k ] );
			}
		}
		return $is_list ? array_values( $a ) : $a;
	}

	private static function image_node( $url, $post ) {
		if ( ! $url ) {
			return null;
		}
		$img = array( '@type' => 'ImageObject', 'url' => $url );
		if ( $post instanceof WP_Post && $url === get_the_post_thumbnail_url( $post, 'full' ) ) {
			$meta = wp_get_attachment_metadata( get_post_thumbnail_id( $post ) );
			if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
				$img['width']  = (int) $meta['width'];
				$img['height'] = (int) $meta['height'];
			}
		}
		return $img;
	}

	/* ------------------------------------------------------------------
	 * Builders. build_entry() returns a list of JSON-LD nodes.
	 * $n = how many entries of this type were already built (for @id suffix)
	 * ---------------------------------------------------------------- */

	public static function build_entry( array $entry, $post, $n = 0 ) {
		$type = $entry['type'] ?? '';
		$d    = is_array( $entry['data'] ?? null ) ? $entry['data'] : array();

		if ( 'custom' === $type ) {
			$parsed = self::parse_custom( $d['json'] ?? '' );
			if ( is_wp_error( $parsed ) ) {
				return array();
			}
			$out = array();
			foreach ( self::custom_nodes( $parsed[1] ) as $node ) {
				unset( $node['@context'] );
				// A variable that resolves to nothing (e.g. %image% with no image) is dropped, not output as "".
				$out[] = self::clean( self::resolve( $node, $post ) );
			}
			return $out;
		}

		if ( ! empty( $entry['advanced'] ) && is_array( $entry['advanced'] ) ) {
			$adv = self::advanced_node( $entry, $post, $n );
			return $adv ? array( self::clean( $adv ) ) : array();
		}

		if ( 'sitenav' === $type ) {
			return self::sitenav( $d, $post, $n ); // one node for every link
		}

		$node = null;
		switch ( $type ) {
			case 'article':
				$node = self::article( $d, $post, $n );
				break;
			case 'product':
				$node = self::product( $d, $post, $n );
				break;
			case 'collection':
				$node = self::collection( $d, $post );
				break;
			case 'profile':
				$node = self::profile( $d, $post );
				break;
			case 'organization':
				$node = self::organization( $d, $post );
				break;
			case 'website':
				$node = self::website( $d, $post );
				break;
			case 'aboutpage':
				$node = self::page_kind( 'AboutPage', $d, $post );
				break;
			case 'contactpage':
				$node = self::page_kind( 'ContactPage', $d, $post );
				break;
			case 'faq':
				$node = self::faq( $d, $post, $n );
				break;
			case 'howto':
				$node = self::howto( $d, $post, $n );
				break;
			case 'review':
				$node = self::review( $d, $post, $n );
				break;
			case 'software':
				$node = self::software( $d, $post, $n );
				break;
			case 'video':
				$node = self::video( $d, $post, $n );
				break;
			case 'event':
				$node = self::event( $d, $post, $n );
				break;
			case 'recipe':
				$node = self::recipe( $d, $post, $n );
				break;
			case 'service':
				$node = self::service( $d, $post, $n );
				break;
			case 'music':
				$node = self::music( $d, $post, $n );
				break;
			case 'book':
				$node = self::book( $d, $post, $n );
				break;
			case 'podcast':
				$node = self::podcast( $d, $post, $n );
				break;
			case 'productgroup':
				$node = self::productgroup( $d, $post, $n );
				break;
			case 'eddproduct':
				$node = self::eddproduct( $d, $post, $n );
				break;
			case 'qapage':
				$node = self::qapage( $d, $post, $n );
				break;
			case 'carousel':
				$node = self::carousel( $d, $post, $n );
				break;
			case 'movie':
				$node = self::movie( $d, $post, $n );
				break;
			case 'jobposting':
				$node = self::jobposting( $d, $post, $n );
				break;
			case 'course':
				$node = self::course( $d, $post, $n );
				break;
			case 'localbusiness':
				$node = self::localbusiness( $d, $post, $n );
				break;
			case 'itemlist':
				$node = self::itemlist( $d, $post, $n );
				break;
			case 'breadcrumb':
				$node = self::breadcrumb( $d, $post, $n );
				break;
			case 'factcheck':
				$node = self::factcheck( $d, $post, $n );
				break;
			case 'dataset':
				$node = self::dataset( $d, $post, $n );
				break;
			case 'person':
				$node = self::person( $d, $post, $n );
				break;
			case 'personorg':
				$node = self::personorg( $d, $post, $n );
				break;
		}
		return $node ? array( $node ) : array();
	}

	private static function suffix_id( $post, $type, $n ) {
		return self::page_base( $post ) . '#' . $type . ( $n > 0 ? '-' . ( $n + 1 ) : '' );
	}

	/** The address of the page a schema belongs to: a post, a category / tag / author page or another archive. */
	private static function page_base( $obj ) {
		if ( $obj instanceof WP_Post ) {
			return get_permalink( $obj );
		}
		if ( $obj instanceof WP_Term || $obj instanceof WP_User || $obj instanceof SFE_Archive ) {
			$url = self::ctx_url( $obj );
			return '' !== (string) $url ? $url : home_url( '/' );
		}
		return $obj ? get_permalink( $obj ) : home_url( '/' );
	}

	public static function organization( $d, $post = null ) {
		$o    = SFE_Settings::get();
		// In the Advanced Editor the Organization details stay variables, so they follow Settings > Organization.
		$name = self::v( $d, 'name', self::$raw && '' !== (string) $o['org_name'] ? '%org_name%' : (string) $o['org_name'], $post );
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$logo = self::v( $d, 'logo', self::$raw && '' !== (string) $o['org_logo'] ? '%org_logo%' : (string) $o['org_logo'], $post );
		$same = self::v( $d, 'same_as', (string) $o['org_sameas'], $post );
		$node = array(
			'@type'       => self::v( $d, 'org_type', 'LocalBusiness' === $o['org_type'] ? 'Organization' : (string) $o['org_type'], $post ) ?: 'Organization', // LocalBusiness is no longer offered here: a location page gets its own Local Business schema
			'@id'         => home_url( '/#organization' ),
			'name'        => $name,
			'url'         => self::v( $d, 'url', self::$raw ? '%org_url%' : (string) ( $o['org_url'] ?: home_url( '/' ) ), $post ),
			'description' => self::v( $d, 'description', '%sitedesc%', $post ),
			'email'       => self::v( $d, 'email', self::$raw && '' !== (string) $o['org_email'] ? '%org_email%' : (string) $o['org_email'], $post ),
			'telephone'   => self::v( $d, 'phone', self::$raw && '' !== (string) $o['org_phone'] ? '%org_phone%' : (string) $o['org_phone'], $post ),
		);
		if ( $logo ) {
			$node['logo']  = array( '@type' => 'ImageObject', '@id' => home_url( '/#logo' ), 'url' => $logo );
			$node['image'] = array( '@id' => home_url( '/#logo' ) );
		}
		if ( $same ) {
			$node['sameAs'] = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $same ) ) ) );
		}
		return self::clean( $node );
	}

	public static function website( $d, $post = null ) {
		$o    = SFE_Settings::get();
		$node = array(
			'@type'         => 'WebSite',
			'@id'           => home_url( '/#website' ),
			'url'           => self::v( $d, 'url', self::$raw ? '%siteurl%' : home_url( '/' ), $post ),
			'name'          => self::v( $d, 'name', (string) ( $o['site_name'] ?: ( self::$raw ? '%sitename%' : get_bloginfo( 'name' ) ) ), $post ),
			'alternateName' => self::v( $d, 'alt_name', (string) $o['site_alt_name'], $post ),
			'inLanguage'    => self::$raw ? '%language%' : get_bloginfo( 'language' ),
		);
		if ( SFE_Settings::get( 'org_name' ) ) {
			$node['publisher'] = array( '@id' => home_url( '/#organization' ) );
		}
		$sa  = $d['search_action'] ?? '';
		$use = 'yes' === $sa || ( '' === $sa && ! empty( $o['search_action'] ) && is_front_page() );
		if ( $use ) {
			$node['potentialAction'] = array(
				'@type'       => 'SearchAction',
				'target'      => array( '@type' => 'EntryPoint', 'urlTemplate' => home_url( '/?s={search_term_string}' ) ),
				'query-input' => 'required name=search_term_string',
			);
		}
		return self::clean( $node );
	}

	/** Canonical URL (page 1) of an archive context: term, author or special archive. */
	public static function ctx_url( $ctx ) {
		if ( $ctx instanceof WP_Term ) {
			$url = get_term_link( $ctx );
			return is_wp_error( $url ) ? '' : $url;
		}
		if ( $ctx instanceof WP_User ) {
			return get_author_posts_url( $ctx->ID );
		}
		if ( $ctx instanceof SFE_Archive ) {
			return $ctx->url;
		}
		return '';
	}

	/** ProfilePage + Person for an author archive. */
	private static function profile( $d, $user ) {
		if ( ! ( $user instanceof WP_User ) ) {
			return null;
		}
		$url    = self::ctx_url( $user );
		$person = array(
			'@type'       => 'Person',
			'@id'         => self::$raw ? '%author_id%' : home_url( '/#/schema/person/' . md5( (string) $user->ID ) ), // same @id as the Article author
			'name'        => self::v( $d, 'name', '%title%', $user ),
			'description' => self::v( $d, 'description', '%excerpt%', $user ),
			'image'       => self::image_node( self::v( $d, 'image', '%image%', $user ), $user ),
			'jobTitle'    => self::v( $d, 'job_title', '', $user ),
			'url'         => $url,
		);
		$same = self::v( $d, 'same_as', (string) $user->user_url, $user );
		if ( $same ) {
			$person['sameAs'] = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $same ) ) ) );
		}
		return self::clean( array(
			'@type'      => 'ProfilePage',
			'@id'        => $url . '#webpage', // replaces the base WebPage node
			'url'        => $url,
			'name'       => $person['name'],
			'isPartOf'   => array( '@id' => home_url( '/#website' ) ),
			'inLanguage' => self::$raw ? '%language%' : get_bloginfo( 'language' ),
			'dateCreated' => self::v( $d, 'date_created', '%registered%', $user ), // when the profile (the user account) was created
			'mainEntity' => $person,
		) );
	}

	/** CollectionPage / SearchResultsPage for archives (taxonomy term, author, date, search, post type archive). */
	private static function collection( $d, $term ) {
		if ( ! ( $term instanceof WP_Term || $term instanceof WP_User || $term instanceof SFE_Archive ) ) {
			return null;
		}
		$url = self::ctx_url( $term );
		if ( '' === $url ) {
			return null;
		}
		$page_type = ( $d['page_type'] ?? '' ) === 'SearchResultsPage' ? 'SearchResultsPage' : 'CollectionPage';
		$node      = array(
			'@type'       => $page_type,
			'@id'         => $url . '#webpage', // same @id as the base WebPage node, so it replaces it
			'url'         => $url,
			'name'        => self::v( $d, 'name', '%seo_title%', $term ),
			'description' => self::v( $d, 'description', '%seo_description%', $term ),
			'image'       => self::image_node( self::v( $d, 'image', '%image%', $term ), $term ),
			'isPartOf'    => array( '@id' => home_url( '/#website' ) ),
			'inLanguage'  => self::$raw ? '%language%' : get_bloginfo( 'language' ),
		);

		if ( 'no' !== ( $d['include_items'] ?? '' ) ) {
			$q = isset( $GLOBALS['wp_query'] ) ? $GLOBALS['wp_query'] : null;
			if ( $q && ! empty( $q->posts ) && is_array( $q->posts ) ) {
				$per    = max( 1, (int) $q->get( 'posts_per_page' ) );
				$paged  = max( 1, (int) $q->get( 'paged' ) );
				$offset = ( $paged - 1 ) * $per;
				$items  = array();
				foreach ( $q->posts as $i => $p ) {
					if ( ! ( $p instanceof WP_Post ) ) {
						continue;
					}
					$items[] = array(
						'@type'    => 'ListItem',
						'position' => $offset + $i + 1,
						'url'      => get_permalink( $p ),
						'name'     => wp_strip_all_tags( get_the_title( $p ) ),
					);
				}
				if ( $items ) {
					$node['mainEntity'] = array( '@type' => 'ItemList', 'numberOfItems' => count( $items ), 'itemListElement' => $items );
				}
			}
		}
		return self::clean( $node );
	}

	/** AboutPage / ContactPage: a kind of WebPage, so it has the @id of the base WebPage node and replaces it. */
	private static function page_kind( $type, $d, $post ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$url = get_permalink( $post );
		if ( ! $url ) {
			return null;
		}
		return self::clean( array(
			'@type'       => $type,
			'@id'         => $url . '#webpage', // same @id as the base WebPage node, so it replaces it
			'url'         => $url,
			'name'        => self::v( $d, 'name', '%title%', $post ),
			'description' => self::v( $d, 'description', '%seo_description%', $post ),
			'image'       => self::image_node( self::v( $d, 'image', '%image%', $post ), $post ),
			'datePublished' => get_post_time( 'c', false, $post ),
			'dateModified'  => get_post_modified_time( 'c', false, $post ),
			'isPartOf'    => array( '@id' => home_url( '/#website' ) ),
			'inLanguage'  => self::$raw ? '%language%' : get_bloginfo( 'language' ),
		) );
	}

	private static function article( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$url  = get_permalink( $post );
		$type = self::v( $d, 'article_type', '', $post );
		if ( ! in_array( $type, array( 'Article', 'BlogPosting', 'NewsArticle' ), true ) ) {
			$type = SFE_Settings::get( 'default_article_type', 'Article' );
		}
		$author_id   = (int) $post->post_author;
		$author_name = self::v( $d, 'author_name', '%author%', $post );
		$author      = array( '@type' => 'Person', '@id' => self::$raw ? '%author_id%' : home_url( '/#/schema/person/' . md5( (string) $author_id ) ), 'name' => $author_name );
		if ( ! isset( $d['author_name'] ) || '' === trim( (string) $d['author_name'] ) ) {
			$author['url'] = self::$raw ? '%author_url%' : get_author_posts_url( $author_id );
		}
		// the focus keyword; when the page has none, the post tags (as before)
		$keywords = self::v( $d, 'keywords', '%focuskw%', $post );
		if ( ! self::$raw && '' === $keywords && '' === trim( (string) ( $d['keywords'] ?? '' ) ) ) {
			$keywords = self::v( $d, 'keywords', '%keywords%', $post );
		}
		$node = array(
			'@type'            => $type,
			'@id'              => self::suffix_id( $post, 'article', $n ),
			'headline'         => mb_substr( self::v( $d, 'headline', '%seo_title%', $post ), 0, 110 ),
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'image'            => self::image_node( self::v( $d, 'image', '%image%', $post ), $post ),
			'keywords'         => $keywords,
			'datePublished'    => get_post_time( 'c', false, $post ),
			'dateModified'     => get_post_modified_time( 'c', false, $post ),
			'author'           => $author,
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'inLanguage'       => self::$raw ? '%language%' : get_bloginfo( 'language' ),
		);
		if ( SFE_Settings::get( 'org_name' ) ) {
			$node['publisher'] = array( '@id' => home_url( '/#organization' ) );
		}
		// Speakable: the parts of the page Google may read aloud (off unless it is enabled)
		if ( 'yes' === ( $d['speakable'] ?? '' ) ) {
			$selectors = array();
			foreach ( self::rows( $d, 'css_selectors', $post ) as $r ) {
				if ( '' !== ( $r['selector'] ?? '' ) ) {
					$selectors[] = $r['selector'];
				}
			}
			$node['speakable'] = array(
				'@type'       => 'SpeakableSpecification',
				'cssSelector' => $selectors ? $selectors : array( 'headline', 'summary' ),
			);
		}
		return self::clean( $node );
	}

	private static function product( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$url = get_permalink( $post );
		$woo = ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) ? wc_get_product( $post->ID ) : null;

		$image = self::v( $d, 'image', '%image%', $post );
		// The Advanced Editor starts from variables (%wc_price% ...) so a saved schema keeps following the product;
		// the form itself reads the live WooCommerce values.
		$live  = $woo && ! self::$raw;
		$price = self::v( $d, 'price', $live ? (string) $woo->get_price() : ( $woo ? '%wc_price%' : '' ), $post );
		$cur   = self::v( $d, 'currency', function_exists( 'get_woocommerce_currency' ) && $live ? get_woocommerce_currency() : ( $woo ? '%wc_currency%' : '' ), $post );
		$cur   = self::tok( $cur ) ? $cur : strtoupper( $cur ); // a variable keeps its case (%wc_currency% is upper-case already)
		$sku   = self::v( $d, 'sku', $live ? (string) $woo->get_sku() : ( $woo ? '%wc_sku%' : '' ), $post );

		$avail     = $d['availability'] ?? '';
		$avail_url = '';
		if ( '' === $avail ) {
			$map   = array( 'instock' => 'InStock', 'outofstock' => 'OutOfStock', 'onbackorder' => 'BackOrder' );
			$avail = $woo ? ( $map[ $woo->get_stock_status() ] ?? 'InStock' ) : 'InStock';
			if ( $woo && self::$raw ) {
				$avail_url = '%wc_availability%';
			}
		}
		$avail_url = '' !== $avail_url ? $avail_url : 'https://schema.org/' . $avail;

		$node = array(
			'@type'            => 'Product',
			'@id'              => self::suffix_id( $post, 'product', $n ),
			'name'             => self::v( $d, 'name', '%seo_title%', $post ),
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'image'            => $image ? array( $image ) : null,
			'sku'              => $sku,
			'gtin'             => self::v( $d, 'gtin', '', $post ),
			'url'              => $url,
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);
		$brand = self::v( $d, 'brand', $woo ? '%wc_brand%' : '', $post );
		if ( $brand ) {
			$node['brand'] = array( '@type' => 'Brand', 'name' => $brand );
		}
		// (in the Advanced Editor whatever was typed is kept, even half of a pair; an incomplete group is left out of the output)
		if ( self::$raw ? ( '' !== $price || '' !== $cur ) : ( '' !== $price && ( is_numeric( $price ) || self::tok( $price ) ) && $cur ) ) {
			$node['offers'] = array(
				'@type'           => 'Offer',
				'url'             => self::v( $d, 'offer_url', '%url%', $post ),
				'price'           => $price,
				'priceCurrency'   => $cur,
				'priceValidUntil' => self::v( $d, 'price_valid_until', '', $post ),
				'availability'    => $avail_url,
			);
		}
		$rating = self::v( $d, 'rating_value', $live ? ( (float) $woo->get_average_rating() > 0 ? (string) $woo->get_average_rating() : '' ) : ( $woo ? '%wc_rating%' : '' ), $post );
		$count  = self::v( $d, 'review_count', $live ? (string) $woo->get_review_count() : ( $woo ? '%wc_review_count%' : '' ), $post );
		if ( self::$raw ? ( '' !== $rating || '' !== $count ) : ( ( is_numeric( $rating ) || self::tok( $rating ) ) && ( self::tok( $count ) || ( is_numeric( $count ) && (int) $count > 0 ) ) ) ) {
			$node['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $rating,
				'reviewCount' => self::tok( $count ) || ! is_numeric( $count ) ? $count : (int) $count,
				'bestRating'  => '5',
				'worstRating' => '1',
			);
		}
		// every approved customer review of a WooCommerce product, as its own Review (not in the Advanced Editor's starting tree)
		if ( $woo && ! self::$raw ) {
			$node['review'] = self::wc_reviews( $post );
		}
		return self::clean( $node );
	}

	/**
	 * A Podcast Episode page: name, author, audio file, duration, season and episode number. The podcast it belongs
	 * to (PodcastSeries) comes from Settings > Podcast. Nothing is output without an episode name, an author and an audio file.
	 */
	private static function podcast( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name   = self::v( $d, 'name', '%title%', $post );
		$author = self::v( $d, 'author', '%author%', $post );
		$audio  = self::v( $d, 'audio_url', '', $post );
		if ( ! self::$raw && ( '' === $name || '' === $author || '' === $audio ) ) {
			return null;
		}
		$url  = self::v( $d, 'url', '%url%', $post );
		$dur  = self::v( $d, 'duration', '', $post );
		$dur  = self::tok( $dur ) ? $dur : self::iso_duration( $dur );
		$num  = function ( $val ) {
			return ( ! self::tok( $val ) && ctype_digit( $val ) ) ? (int) $val : $val;
		};
		$node = array(
			'@type'            => 'PodcastEpisode',
			'@id'              => self::suffix_id( $post, 'podcast', $n ),
			'name'             => $name,
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'url'              => $url,
			'image'            => self::image_node( self::v( $d, 'image', '%podcast_image%', $post ), $post ),
			'author'           => array( '@type' => 'Person', 'name' => $author ),
			'duration'         => $dur,
			'isFamilyFriendly' => 'no' !== ( $d['family_friendly'] ?? 'yes' ),
			'associatedMedia'  => array( '@type' => 'AudioObject', 'contentUrl' => $audio ),
			'episodeNumber'    => $num( self::v( $d, 'episode_number', '', $post ) ),
		);
		$season = array(
			'@type'        => 'PodcastSeason',
			'seasonNumber' => $num( self::v( $d, 'season_number', '', $post ) ),
			'name'         => self::v( $d, 'season_name', '', $post ),
			'url'          => self::v( $d, 'season_url', '', $post ),
		);
		if ( self::$raw || array_filter( array_diff_key( $season, array( '@type' => 1 ) ), 'strlen' ) ) {
			$node['partOfSeason'] = $season;
		}
		// the podcast itself, from Settings > Podcast (in the Advanced Editor as variables, so it keeps following the Settings)
		$o      = SFE_Settings::get();
		$series = self::$raw
			? array( '@type' => 'PodcastSeries', 'name' => '%podcast_name%', 'description' => '%podcast_description%', 'image' => array( '@type' => 'ImageObject', 'url' => '%podcast_image%' ) )
			: array(
				'@type'       => 'PodcastSeries',
				'name'        => trim( (string) self::resolve( (string) $o['podcast_name'], $post ) ),
				'description' => trim( (string) self::resolve( (string) $o['podcast_description'], $post ) ),
				'image'       => self::image_node( (string) $o['podcast_image'], $post ),
			);
		if ( self::$raw || '' !== $series['name'] ) {
			$node['partOfSeries'] = $series;
		}
		$node['mainEntityOfPage'] = array( '@id' => get_permalink( $post ) . '#webpage' );
		return self::clean( $node );
	}

	/** The schema.org property a WooCommerce attribute stands for, for ProductGroup variesBy ('' when it has none that Google knows). */
	private static function variant_property( $attr_name ) {
		$names = array( strtolower( preg_replace( '/^pa_/', '', (string) $attr_name ) ) );
		if ( function_exists( 'wc_attribute_label' ) ) {
			$names[] = strtolower( (string) wc_attribute_label( (string) $attr_name ) );
		}
		$map = array( 'color' => 'color', 'colour' => 'color', 'size' => 'size', 'material' => 'material', 'pattern' => 'pattern' );
		foreach ( $names as $name ) {
			$name = trim( preg_replace( '/[^a-z]+/', ' ', $name ) );
			if ( isset( $map[ $name ] ) ) {
				return $map[ $name ];
			}
		}
		return '';
	}

	/** The ID that all the variants of a WooCommerce product share: its SKU, or the ID of the product when it has none. */
	private static function group_id( $post, $woo ) {
		$sku = $woo ? trim( (string) $woo->get_sku() ) : '';
		return '' !== $sku ? $sku : (string) $post->ID;
	}

	/** The variation attributes of a variable product that schema.org knows, as the schema.org URLs for variesBy. */
	private static function wc_varies_by( $woo ) {
		$out = array();
		foreach ( array_keys( (array) $woo->get_variation_attributes() ) as $attr ) {
			$prop = self::variant_property( (string) $attr );
			if ( '' !== $prop && ! in_array( 'https://schema.org/' . $prop, $out, true ) ) {
				$out[] = 'https://schema.org/' . $prop;
			}
		}
		return $out;
	}

	/**
	 * The variations of a WooCommerce variable product, each as a Product with its own SKU, price, stock and
	 * colour / size / material / pattern. A variation without a price, or that is not published, is skipped.
	 */
	private static function wc_variants( $post ) {
		if ( ! ( $post instanceof WP_Post ) || 'product' !== $post->post_type || ! function_exists( 'wc_get_product' ) ) {
			return array();
		}
		$woo = wc_get_product( $post->ID );
		if ( ! $woo || ! $woo->is_type( 'variable' ) ) {
			return array();
		}
		$max      = (int) apply_filters( 'sfe_product_variants_max', 100 );
		$cur      = function_exists( 'get_woocommerce_currency' ) ? strtoupper( (string) get_woocommerce_currency() ) : '';
		$group_id = self::group_id( $post, $woo );
		$stock    = array( 'instock' => 'InStock', 'outofstock' => 'OutOfStock', 'onbackorder' => 'BackOrder' );
		$out      = array();
		foreach ( (array) $woo->get_children() as $vid ) {
			if ( count( $out ) >= $max ) {
				break;
			}
			$v = wc_get_product( $vid );
			if ( ! $v || 'publish' !== $v->get_status() || '' === (string) $v->get_price() || '' === $cur ) {
				continue;
			}
			$sku = trim( (string) $v->get_sku( 'edit' ) );
			$p   = array(
				'@type' => 'Product',
				'name'  => wp_strip_all_tags( (string) $v->get_name() ),
				'sku'   => '' !== $sku ? $sku : $group_id . '-' . $vid,
				'url'   => $v->get_permalink(),
			);
			if ( method_exists( $v, 'get_global_unique_id' ) && '' !== trim( (string) $v->get_global_unique_id() ) ) {
				$p['gtin'] = trim( (string) $v->get_global_unique_id() );
			}
			$img = $v->get_image_id() ? wp_get_attachment_url( $v->get_image_id() ) : '';
			if ( $img ) {
				$p['image'] = array( $img );
			}
			foreach ( (array) $v->get_attributes() as $attr => $val ) {
				$prop = self::variant_property( (string) $attr );
				$val  = (string) $val;
				if ( '' === $prop || '' === $val || isset( $p[ $prop ] ) ) {
					continue;
				}
				if ( 0 === strpos( (string) $attr, 'pa_' ) && function_exists( 'get_term_by' ) ) {
					$term = get_term_by( 'slug', $val, (string) $attr );
					$val  = ( $term && ! empty( $term->name ) ) ? $term->name : $val;
				}
				$p[ $prop ] = $val;
			}
			$p['offers'] = array(
				'@type'         => 'Offer',
				'url'           => $v->get_permalink(),
				'price'         => (string) $v->get_price(),
				'priceCurrency' => $cur,
				'availability'  => 'https://schema.org/' . ( $stock[ $v->get_stock_status() ] ?? 'InStock' ),
			);
			$out[] = $p;
		}
		return $out;
	}

	/** True for a post that has a password: its text is not read into the markup. */
	private static function is_protected( $post ) {
		return $post instanceof WP_Post && ! empty( $post->post_password );
	}

	/** True for a bbPress topic (and only while bbPress is active). */
	private static function bbp_is_topic_post( $post ) {
		return $post instanceof WP_Post && function_exists( 'bbp_get_topic_post_type' ) && function_exists( 'bbp_get_reply_post_type' ) && bbp_get_topic_post_type() === $post->post_type;
	}

	/** The author of a bbPress topic or reply as a Person (a visitor without an account gets only the name he typed). */
	private static function bbp_author( $obj ) {
		$topic = self::bbp_is_topic_post( $obj );
		$name  = '';
		$url   = '';
		if ( $topic && function_exists( 'bbp_get_topic_author_display_name' ) ) {
			$name = bbp_get_topic_author_display_name( $obj->ID );
			$url  = function_exists( 'bbp_get_topic_author_url' ) ? bbp_get_topic_author_url( $obj->ID ) : '';
		} elseif ( ! $topic && function_exists( 'bbp_get_reply_author_display_name' ) && function_exists( 'bbp_get_reply_post_type' ) && bbp_get_reply_post_type() === $obj->post_type ) {
			$name = bbp_get_reply_author_display_name( $obj->ID );
			$url  = function_exists( 'bbp_get_reply_author_url' ) ? bbp_get_reply_author_url( $obj->ID ) : '';
		} else {
			$name = get_the_author_meta( 'display_name', (int) $obj->post_author );
			$url  = (int) $obj->post_author ? (string) get_author_posts_url( (int) $obj->post_author ) : '';
		}
		$name = self::plain( $name );
		if ( '' === $name ) {
			return null;
		}
		$url = esc_url_raw( (string) $url );
		return self::clean( array( '@type' => 'Person', 'name' => $name, 'url' => $url ) );
	}

	/**
	 * The replies of a bbPress topic, oldest first, each as an Answer (text, link, author, dates). Replies that are not
	 * public (pending, spam, trash) are not listed. bbPress has no accepted answer, so all of them are suggested answers.
	 */
	private static function bbp_answers( $post ) {
		if ( ! self::bbp_is_topic_post( $post ) || self::is_protected( $post ) ) {
			return array();
		}
		$statuses = array( function_exists( 'bbp_get_public_status_id' ) ? bbp_get_public_status_id() : 'publish', function_exists( 'bbp_get_closed_status_id' ) ? bbp_get_closed_status_id() : 'closed' );
		$replies  = get_posts( array(
			'post_type'      => bbp_get_reply_post_type(),
			'post_parent'    => $post->ID,
			'post_status'    => $statuses,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'posts_per_page' => max( 1, (int) apply_filters( 'sfe_qapage_answers_max', 100 ) ),
			'no_found_rows'  => true,
		) );
		$out = array();
		foreach ( is_array( $replies ) ? $replies : array() as $r ) {
			$text = self::plain( $r->post_content );
			if ( '' === $text ) {
				continue;
			}
			$out[] = self::clean( array(
				'@type'         => 'Answer',
				'text'          => $text,
				'url'           => function_exists( 'bbp_get_reply_url' ) ? bbp_get_reply_url( $r->ID ) : get_permalink( $r ),
				'author'        => self::bbp_author( $r ),
				'datePublished' => get_post_time( 'c', false, $r ),
				'dateModified'  => get_post_modified_time( 'c', false, $r ),
			) );
		}
		return $out;
	}

	/** The number of answers of a bbPress topic (at least the ones listed). */
	private static function bbp_answer_total( $post, array $answers ) {
		$n = count( $answers );
		return $n && function_exists( 'bbp_get_topic_reply_count' ) ? max( $n, (int) bbp_get_topic_reply_count( $post->ID, true ) ) : $n;
	}

	/** bbPress variables: %bbp_question% (the topic text) and %bbp_answer_count%. Empty when the page is not a topic. */
	private static function bbp_tokens( $post ) {
		if ( ! self::bbp_is_topic_post( $post ) || self::is_protected( $post ) ) {
			return array( '%bbp_question%' => '', '%bbp_answer_count%' => '' );
		}
		$count = self::bbp_answer_total( $post, self::bbp_answers( $post ) );
		return array( '%bbp_question%' => self::plain( $post->post_content ), '%bbp_answer_count%' => $count ? (string) $count : '' );
	}

	/**
	 * A bbPress topic as a Q&A page: the topic is the Question, its replies are the answers. Only for a public topic that
	 * has at least one answer (Google does not show a question without answers).
	 */
	private static function qapage( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$live    = self::bbp_is_topic_post( $post );
		$answers = $live ? self::bbp_answers( $post ) : array();
		if ( ! self::$raw ) {
			$public = in_array( $post->post_status ?? '', array( 'publish', 'closed' ), true ) && empty( $post->post_password );
			if ( ! $live || ! $public || ! $answers ) {
				return null;
			}
		}
		$url  = get_permalink( $post );
		$text = self::v( $d, 'text', '', $post );
		if ( '' === $text ) {
			$text = self::$raw ? '%bbp_question%' : self::plain( $post->post_content );
		}
		$question = array(
			'@type'           => 'Question',
			'name'            => self::v( $d, 'name', '%title%', $post ),
			'text'            => $text,
			'answerCount'     => self::$raw ? '%bbp_answer_count%' : self::bbp_answer_total( $post, $answers ),
			'author'          => self::bbp_author( $post ),
			'datePublished'   => get_post_time( 'c', false, $post ),
			'dateModified'    => get_post_modified_time( 'c', false, $post ),
			'suggestedAnswer' => self::$raw ? '%bbp_answers%' : $answers,
		);
		return self::clean( array(
			'@type'            => 'QAPage',
			'@id'              => self::suffix_id( $post, 'qapage', $n ),
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'mainEntity'       => $question,
		) );
	}

	/** The owner of an EDD offer: the Organization of Settings when there is one, otherwise the site. */
	private static function edd_seller() {
		if ( SFE_Settings::get( 'org_name' ) ) {
			return array( '@id' => home_url( '/#organization' ) );
		}
		return array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) );
	}

	/**
	 * An Easy Digital Downloads product (post type download): name, description, category, SKU, image and the offer
	 * (price and currency of EDD). A download with variable prices gets one Offer for each price option. EDD prints its own
	 * Product markup in the footer; once this one is output that is turned off so the product is not there twice.
	 */
	private static function eddproduct( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$dl = self::edd_download( $post );
		if ( ! self::$raw && ! $dl ) {
			return null; // only for a Download of Easy Digital Downloads
		}
		$live = $dl && ! self::$raw;
		$url  = get_permalink( $post );
		$typed_price = isset( $d['price'] ) && '' !== trim( (string) $d['price'] );

		$price = self::v( $d, 'price', $live ? self::edd_price_of( $dl ) : '%edd_price%', $post );
		$cur   = self::v( $d, 'currency', $live ? ( function_exists( 'edd_get_currency' ) ? (string) edd_get_currency() : '' ) : '%edd_currency%', $post );
		$cur   = self::tok( $cur ) ? $cur : strtoupper( $cur );
		$sku   = self::v( $d, 'sku', $live ? self::edd_sku_of( $dl ) : '%edd_sku%', $post );
		$cat   = self::v( $d, 'category', $live ? self::edd_category_of( $post ) : '%edd_category%', $post );
		$image = self::v( $d, 'image', '%image%', $post );

		$node = array(
			'@type'            => 'Product',
			'@id'              => self::suffix_id( $post, 'eddproduct', $n ),
			'name'             => self::v( $d, 'name', '%title%', $post ),
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'image'            => $image ? array( $image ) : null,
			'sku'              => $sku,
			'category'         => $cat,
			'url'              => $url,
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);
		$offer = function ( $amount, $name = '' ) use ( $url, $cur ) {
			return array(
				'@type'         => 'Offer',
				'name'          => $name,
				'url'           => $url,
				'price'         => $amount,
				'priceCurrency' => $cur,
				'availability'  => 'https://schema.org/InStock',
				'seller'        => self::edd_seller(),
			);
		};
		if ( $live && ! $typed_price && method_exists( $dl, 'has_variable_prices' ) && $dl->has_variable_prices() ) {
			$offers = array();
			foreach ( (array) $dl->get_prices() as $p ) {
				if ( $cur && isset( $p['amount'] ) && is_numeric( $p['amount'] ) ) {
					$offers[] = $offer( (string) $p['amount'], isset( $p['name'] ) ? (string) $p['name'] : '' );
				}
			}
			if ( $offers ) {
				$node['offers'] = $offers;
			}
		} elseif ( self::$raw ? ( '' !== $price || '' !== $cur ) : ( '' !== $price && ( is_numeric( $price ) || self::tok( $price ) ) && $cur ) ) {
			$node['offers'] = $offer( $price );
		}
		if ( $live ) {
			// EDD's own Product markup (wp_footer) would repeat this one
			add_filter( 'edd_generate_download_structured_data', '__return_empty_array' );
		}
		return self::clean( $node );
	}

	/**
	 * A ProductGroup page: a WooCommerce variable product with all its variations (colour, size...) read from WooCommerce.
	 * Nothing is output for a page that is not a variable product.
	 */
	private static function productgroup( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$woo = ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) ? wc_get_product( $post->ID ) : null;
		if ( ! $woo || ! $woo->is_type( 'variable' ) ) {
			return null;
		}
		$url   = get_permalink( $post );
		$image = self::v( $d, 'image', '%image%', $post );
		$node  = array(
			'@type'            => 'ProductGroup',
			'@id'              => self::suffix_id( $post, 'productgroup', $n ),
			'name'             => self::v( $d, 'name', '%seo_title%', $post ),
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'image'            => $image ? array( $image ) : null,
			'url'              => $url,
			'productGroupID'   => self::v( $d, 'group_id', self::group_id( $post, $woo ), $post ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);
		$brand = self::v( $d, 'brand', '%wc_brand%', $post );
		if ( $brand ) {
			$node['brand'] = array( '@type' => 'Brand', 'name' => $brand );
		}
		$varies = self::wc_varies_by( $woo );
		if ( $varies ) {
			$node['variesBy'] = $varies;
		}
		// the Advanced Editor starts from %wc_variants% so the variations keep following WooCommerce
		$node['hasVariant'] = self::$raw ? '%wc_variants%' : self::wc_variants( $post );
		if ( ! self::$raw && empty( $node['hasVariant'] ) ) {
			return null; // a group without a single variation says nothing
		}
		$live   = ! self::$raw;
		$rating = self::v( $d, 'rating_value', $live ? ( (float) $woo->get_average_rating() > 0 ? (string) $woo->get_average_rating() : '' ) : '%wc_rating%', $post );
		$count  = self::v( $d, 'review_count', $live ? (string) $woo->get_review_count() : '%wc_review_count%', $post );
		if ( self::$raw ? ( '' !== $rating || '' !== $count ) : ( ( is_numeric( $rating ) || self::tok( $rating ) ) && ( self::tok( $count ) || ( is_numeric( $count ) && (int) $count > 0 ) ) ) ) {
			$node['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $rating,
				'reviewCount' => self::tok( $count ) || ! is_numeric( $count ) ? $count : (int) $count,
				'bestRating'  => '5',
				'worstRating' => '1',
			);
		}
		if ( ! self::$raw ) {
			$node['review'] = self::wc_reviews( $post );
		}
		return self::clean( $node );
	}

	/* ------------------------------------------------------------------
	 * FAQPage, HowTo, Review, SoftwareApplication, VideoObject
	 * Each builder returns null (nothing is output) when the data it needs is missing.
	 * ---------------------------------------------------------------- */

	/** Rows of a repeater field with variables resolved. Each row is { sub key => string }. */
	private static function rows( $d, $key, $post ) {
		$out = array();
		foreach ( is_array( $d[ $key ] ?? null ) ? $d[ $key ] : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$r = array();
			foreach ( $row as $k => $v ) {
				$r[ $k ] = is_scalar( $v ) ? trim( (string) self::resolve( (string) $v, $post ) ) : '';
			}
			$out[] = $r;
		}
		return $out;
	}

	/** A textarea with one item per line -> list of non-empty strings. */
	private static function lines( $d, $key, $post ) {
		$text = isset( $d[ $key ] ) ? (string) self::resolve( (string) $d[ $key ], $post ) : '';
		return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $text ) ), 'strlen' ) );
	}

	/** 12:30 -> PT12M30S, 1:02:03 -> PT1H2M3S, 90 -> PT90M, PT1H30M stays as it is. Anything else -> ''. */
	public static function iso_duration( $v ) {
		$v = trim( (string) $v );
		if ( preg_match( '/^P(?=\d|T\d)(?:\d+[YMWD])*(?:T(?:\d+H)?(?:\d+M)?(?:\d+S)?)?$/i', $v ) ) {
			return strtoupper( $v );
		}
		if ( preg_match( '/^(\d+):(\d{1,2})(?::(\d{1,2}))?$/', $v, $m ) ) {
			$three = isset( $m[3] ) && '' !== $m[3];
			$h     = $three ? (int) $m[1] : 0;
			$min   = $three ? (int) $m[2] : (int) $m[1];
			$sec   = $three ? (int) $m[3] : (int) $m[2];
			if ( $h + $min + $sec <= 0 ) {
				return '';
			}
			return 'PT' . ( $h ? $h . 'H' : '' ) . ( $min ? $min . 'M' : '' ) . ( $sec ? $sec . 'S' : '' );
		}
		if ( preg_match( '/^\d+$/', $v ) && (int) $v > 0 ) {
			return 'PT' . (int) $v . 'M';
		}
		return '';
	}

	private static function faq( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post || $post instanceof WP_Term || $post instanceof WP_User || $post instanceof SFE_Archive ) ) {
			return null;
		}
		$items = array();
		foreach ( self::rows( $d, 'questions', $post ) as $r ) {
			if ( self::$raw ? ( '' === ( $r['question'] ?? '' ) && '' === ( $r['answer'] ?? '' ) ) : ( '' === ( $r['question'] ?? '' ) || '' === ( $r['answer'] ?? '' ) ) ) {
				continue;
			}
			$items[] = array(
				'@type'          => 'Question',
				'name'           => $r['question'],
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $r['answer'] ),
			);
		}
		if ( ! $items && ! self::$raw ) {
			return null;
		}
		$url = self::page_base( $post );
		return self::clean( array(
			'@type'            => 'FAQPage',
			'@id'              => self::suffix_id( $post, 'faq', $n ),
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'mainEntity'       => $items,
		) );
	}

	private static function howto( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$steps = array();
		foreach ( self::rows( $d, 'steps', $post ) as $r ) {
			if ( '' === ( $r['text'] ?? '' ) && ! ( self::$raw && '' !== ( $r['name'] ?? '' ) ) ) {
				continue;
			}
			$step = array(
				'@type' => 'HowToStep',
				'name'  => '' !== ( $r['name'] ?? '' ) ? $r['name'] : ( $r['text'] ?? '' ),
				'text'  => $r['text'] ?? '',
				'image' => self::image_node( $r['image'] ?? '', $post ),
			);
			$steps[] = $step;
		}
		if ( ! $steps && ! self::$raw ) {
			return null;
		}
		$url   = get_permalink( $post );
		$mins  = self::v( $d, 'total_time', '', $post );
		return self::clean( array(
			'@type'            => 'HowTo',
			'@id'              => self::suffix_id( $post, 'howto', $n ),
			'name'             => self::v( $d, 'name', '%seo_title%', $post ),
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'image'            => self::image_node( self::v( $d, 'image', '%image%', $post ), $post ),
			'totalTime'        => is_numeric( $mins ) ? self::iso_duration( (string) (int) $mins ) : '',
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'step'             => $steps,
		) );
	}

	/** True while a Global Schema is built: its entity keeps the same @id on every page. */
	public static $global = false;

	/** The @id of a business / person / list: the page's own address for a page schema, the home page for a Global Schema. */
	private static function entity_id( $post, $slug, $n ) {
		$base = ( ! self::$global && $post ) ? self::page_base( $post ) : home_url( '/' );
		return $base . '#' . $slug . ( $n > 0 ? '-' . ( $n + 1 ) : '' );
	}

	/** 9, 9:30, 9am, 17.30 -> 09:00, 09:30, 09:00, 17:30. Anything else -> ''. A %variable% is kept. */
	public static function hhmm( $v ) {
		$v = trim( (string) $v );
		if ( self::tok( $v ) ) {
			return $v;
		}
		if ( ! preg_match( '/^(\d{1,2})(?:[:.](\d{2}))?\s*([ap]m)?$/i', $v, $m ) ) {
			return '';
		}
		$h   = (int) $m[1];
		$min = isset( $m[2] ) && '' !== $m[2] ? (int) $m[2] : 0;
		if ( ! empty( $m[3] ) ) {
			if ( $h < 1 || $h > 12 ) {
				return '';
			}
			$h = ( 12 === $h ? 0 : $h ) + ( 'pm' === strtolower( $m[3] ) ? 12 : 0 );
		}
		if ( $h > 24 || $min > 59 || ( 24 === $h && $min > 0 ) ) {
			return '';
		}
		return sprintf( '%02d:%02d', $h, $min );
	}

	/** Settings > Local SEO > Opening Hours Format: true for 12:00 (AM / PM), false for 24:00. */
	public static function twelve_hour() {
		return '12' === SFE_Settings::get( 'hours_format' );
	}

	/** A time as shown in the editor, in the chosen Opening Hours Format: 17:30 -> 17:30 or 5:30 PM. Anything else is returned as it is. */
	public static function fmt_time( $v ) {
		$v = (string) $v;
		if ( ! preg_match( '/^(\d{2}):(\d{2})$/', $v, $m ) || (int) $m[1] > 23 ) {
			return $v; // empty, a %variable%, 24:00 or text stay as they are
		}
		if ( ! self::twelve_hour() ) {
			return $v;
		}
		$h = (int) $m[1];
		return ( 0 === $h % 12 ? 12 : $h % 12 ) . ':' . $m[2] . ' ' . ( $h < 12 ? 'AM' : 'PM' );
	}

	/** Saved entries for the editor: the opening hours of a LocalBusiness are shown in the chosen Opening Hours Format. */
	public static function display_entries( array $entries ) {
		foreach ( $entries as $i => $e ) {
			if ( ! is_array( $e ) || 'localbusiness' !== ( $e['type'] ?? '' ) || ! is_array( $e['data']['hours'] ?? null ) ) {
				continue;
			}
			foreach ( $e['data']['hours'] as $j => $r ) {
				if ( ! is_array( $r ) ) {
					continue;
				}
				foreach ( array( 'opens', 'closes' ) as $k ) {
					$t = self::hhmm( $r[ $k ] ?? '' );
					if ( '' !== $t && ! self::tok( $t ) ) {
						$entries[ $i ]['data']['hours'][ $j ][ $k ] = self::fmt_time( $t );
					}
				}
			}
		}
		return $entries;
	}

	private static function day_names( $key ) {
		$all = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
		if ( 'weekdays' === $key ) {
			return array_slice( $all, 0, 5 );
		}
		if ( 'weekend' === $key ) {
			return array_slice( $all, 5 );
		}
		foreach ( $all as $day ) {
			if ( strtolower( $day ) === $key ) {
				return array( $day );
			}
		}
		return $all;
	}

	/** Settings > Local SEO opening hours: the rows used when the schema has none of its own. */
	private static function local_hours_rows() {
		$rows = SFE_Settings::get( 'local_hours' );
		return is_array( $rows ) ? $rows : array();
	}

	private static function localbusiness( $d, $post, $n ) {
		$o    = SFE_Settings::get();
		// every default is a Settings > Local SEO variable, so the Advanced Editor follows the Settings too
		$name = self::v( $d, 'name', '%local_name%', $post );
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$type  = (string) ( $d['business_type'] ?? '' );
		$type  = in_array( $type, self::business_types(), true ) ? $type : ( in_array( (string) $o['local_type'], self::business_types(), true ) ? (string) $o['local_type'] : 'LocalBusiness' );
		$image = self::v( $d, 'image', self::$raw && '' === self::local_val( 'image' ) ? '' : '%local_image%', $post );
		$same  = self::v( $d, 'same_as', '' !== trim( (string) $o['local_sameas'] ) ? (string) $o['local_sameas'] : (string) $o['org_sameas'], $post );
		$lat   = self::v( $d, 'latitude', '%local_lat%', $post );
		$lng   = self::v( $d, 'longitude', '%local_lng%', $post );
		$geo   = null;
		if ( self::$raw ? ( '' !== $lat || '' !== $lng ) : ( is_numeric( $lat ) && is_numeric( $lng ) && abs( (float) $lat ) <= 90 && abs( (float) $lng ) <= 180 ) ) {
			$geo = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => ( ! self::$raw && is_numeric( $lat ) ) ? (float) $lat : $lat,
				'longitude' => ( ! self::$raw && is_numeric( $lng ) ) ? (float) $lng : $lng,
			);
		}
		$src = self::rows( $d, 'hours', $post );
		if ( ! $src ) {
			$src = self::local_hours_rows();
		}
		$hours = array();
		foreach ( $src as $r ) {
			$opens  = self::hhmm( $r['opens'] ?? '' );
			$closes = self::hhmm( $r['closes'] ?? '' );
			if ( 'yes' === ( $r['all_day'] ?? '' ) ) {
				$opens  = '00:00'; // Google: open 24 hours is 00:00 to 23:59
				$closes = '23:59';
			}
			if ( ! self::$raw && ( '' === $opens || '' === $closes ) ) {
				continue; // a row without valid times is left out rather than output wrong
			}
			$days    = self::day_names( (string) ( $r['days'] ?? '' ) );
			$hours[] = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => 1 === count( $days ) ? $days[0] : $days,
				'opens'     => $opens,
				'closes'    => $closes,
			);
		}
		$address = array(
			'streetAddress'   => self::v( $d, 'street', '%local_street%', $post ),
			'addressLocality' => self::v( $d, 'city', '%local_city%', $post ),
			'addressRegion'   => self::v( $d, 'region', '%local_region%', $post ),
			'postalCode'      => self::v( $d, 'postal_code', '%local_postal%', $post ),
			'addressCountry'  => self::v( $d, 'country', '%local_country%', $post ),
		);
		// no address parts at all: no empty PostalAddress
		$address = ( self::$raw || array_filter( $address, 'strlen' ) ) ? array_merge( array( '@type' => 'PostalAddress' ), $address ) : array();
				$area = self::lines( $d, 'area_served', $post );
		if ( ! $area ) {
			$area = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $o['local_area'] ) ), 'strlen' ) );
		}
		$node = array(
			'@type'                     => $type,
			'@id'                       => self::entity_id( $post, 'localbusiness', $n ),
			'name'                      => $name,
			'url'                       => self::v( $d, 'url', self::local_url_default(), $post ),
			'description'               => self::v( $d, 'description', '%local_description%', $post ),
			'image'                     => self::image_node( $image, $post ),
			'telephone'                 => self::v( $d, 'telephone', '%local_phone%', $post ),
			'email'                     => self::v( $d, 'email', '%local_email%', $post ),
			'vatID'                     => self::v( $d, 'vat_id', '%local_vat%', $post ),
			'taxID'                     => self::v( $d, 'tax_id', '%local_tax%', $post ),
			'priceRange'                => self::v( $d, 'price_range', '%local_price%', $post ),
			'currenciesAccepted'        => self::v( $d, 'currencies_accepted', '%local_currencies%', $post ),
			'paymentAccepted'           => self::v( $d, 'payment_accepted', '%local_payment%', $post ),
			'address'                   => $address,
			'geo'                       => $geo,
			'hasMap'                    => self::v( $d, 'map_url', '%local_map%', $post ),
			'areaServed'                => 1 === count( $area ) ? $area[0] : $area,
			'openingHoursSpecification' => $hours,
			'sameAs'                    => $same ? array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $same ) ) ) ) : array(),
		);
		// a branch or franchise: the company it belongs to (nothing at all when both boxes are empty)
		$parent_name = self::v( $d, 'parent_name', '', $post );
		$parent_url  = self::v( $d, 'parent_url', '', $post );
		if ( '' !== $parent_name || '' !== $parent_url ) {
			$node['parentOrganization'] = array(
				'@type' => 'Organization',
				'name'  => $parent_name,
				'url'   => $parent_url,
			);
		}
		// this business is what its page is about, like the other types (not for a global schema, which is shown on many pages)
		if ( ! self::$global && $post ) {
			$node['mainEntityOfPage'] = array( '@id' => self::page_base( $post ) . '#webpage' );
		}
		return self::clean( $node );
	}

	/**
	 * The items of the page, in order, as ListItems. Used when the ItemList has no items of its own.
	 *   shop / product category / category / tag / author / blog page / other archive : the posts or products the page shows
	 *                                           (the main query, with the page offset)
	 *   post or page (single)                 : the posts or products of the grid its content shows (SFE_Grid), or nothing when it has none.
	 *                                           Until the page is complete this is one placeholder item that SFE_Output replaces.
	 */
	public static function auto_items( $obj ) {
		$items = array();
		if ( $obj instanceof WP_Post ) {
			return SFE_Grid::pending_items( $obj ); // a single post, page or product: the posts of its grid are collected while the content is rendered
		}
		$q = isset( $GLOBALS['wp_query'] ) ? $GLOBALS['wp_query'] : null;
		if ( ! $q || empty( $q->posts ) || ! is_array( $q->posts ) ) {
			return array();
		}
		$offset = ( max( 1, (int) $q->get( 'paged' ) ) - 1 ) * max( 1, (int) $q->get( 'posts_per_page' ) );
		foreach ( $q->posts as $i => $p ) {
			if ( ! ( $p instanceof WP_Post ) ) {
				continue;
			}
			$img     = get_the_post_thumbnail_url( $p, 'full' );
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $offset + $i + 1,
				'name'     => wp_strip_all_tags( get_the_title( $p ) ),
				'url'      => get_permalink( $p ),
				'image'    => $img ? $img : '',
			);
		}
		return $items;
	}

	private static function itemlist( $d, $post, $n ) {
		$els = array();
		foreach ( self::rows( $d, 'items', $post ) as $r ) {
			if ( '' === ( $r['name'] ?? '' ) && '' === ( $r['url'] ?? '' ) && '' === ( $r['image'] ?? '' ) ) {
				continue;
			}
			$els[] = array(
				'@type'    => 'ListItem',
				'position' => count( $els ) + 1,
				'name'     => $r['name'] ?? '',
				'url'      => $r['url'] ?? '',
				'image'    => $r['image'] ?? '',
			);
		}
		$count = count( $els );
		if ( ! $els ) {
			if ( self::$raw ) {
				// Advanced Editor: %list_items% lists the items of the page automatically, delete it to type the items by hand
				$els   = '%list_items%';
				$count = '%list_count%';
			} else {
				$els   = self::auto_items( $post );
				$count = count( $els );
				if ( ! $els ) {
					return null;
				}
			}
		}
		$orders = array(
			'ascending'  => 'https://schema.org/ItemListOrderAscending',
			'descending' => 'https://schema.org/ItemListOrderDescending',
			'unordered'  => 'https://schema.org/ItemListUnordered',
		);
		return self::clean( array(
			'@type'           => 'ItemList',
			'@id'             => self::entity_id( $post, 'itemlist', $n ),
			'name'            => self::v( $d, 'name', '%seo_title%', $post ),
			'description'     => self::v( $d, 'description', '%seo_description%', $post ),
			'itemListOrder'   => $orders[ (string) ( $d['order'] ?? '' ) ] ?? '',
			'numberOfItems'   => $count,
			'itemListElement' => $els,
		) );
	}

	/**
	 * The trail of the page, from Home to the page itself: [ [ name, url ], ... ]. The Breadcrumbs tab of the Settings controls it.
	 *   page (and any hierarchical post type) : Home > parent pages > page
	 *   post                                  : Home > blog page > main category (with its parents) > post
	 *   product, other post types             : Home > main category (with its parents) > post
	 *   category, tag, product category...    : Home > parent terms > term
	 *   author, date, search, shop, blog      : Home > the page
	 */
	public static function auto_crumbs( $obj ) {
		$o      = SFE_Settings::get();
		$crumbs = array();
		if ( ! empty( $o['bc_show_home'] ) ) {
			$label    = trim( (string) $o['bc_home_label'] );
			$link     = trim( (string) $o['bc_home_url'] );
			$crumbs[] = array( 'name' => '' !== $label ? $label : 'Home', 'url' => '' !== $link ? $link : home_url( '/' ) );
		}
		$add = function ( $name, $url ) use ( &$crumbs ) {
			$name = trim( wp_strip_all_tags( (string) $name ) );
			if ( '' !== $name ) {
				$crumbs[] = array( 'name' => $name, 'url' => is_string( $url ) ? $url : '' );
			}
		};
		// the parent terms (when "Show Category(s)" is on) and then the term itself
		$term_trail = function ( $term, $url ) use ( $add, $o ) {
			if ( ! empty( $o['bc_show_cats'] ) ) {
				foreach ( array_reverse( (array) get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $tid ) {
					$t = get_term( $tid, $term->taxonomy );
					if ( $t instanceof WP_Term ) {
						$add( $t->name, get_term_link( $t ) );
					}
				}
			}
			$add( $term->name, $url );
		};
		$format = function ( $fmt, $value ) {
			$fmt = trim( (string) $fmt );
			return '' === $fmt ? $value : str_replace( '%s', $value, $fmt );
		};
		if ( $obj instanceof WP_Post ) {
			if ( (int) get_option( 'page_on_front' ) === (int) $obj->ID ) {
				return $crumbs; // the front page is Home itself
			}
			if ( 'post' === $obj->post_type && ! empty( $o['bc_show_blog'] ) ) {
				$blog = (int) get_option( 'page_for_posts' );
				if ( $blog && 'publish' === get_post_status( $blog ) ) {
					$add( get_the_title( $blog ), get_permalink( $blog ) );
				}
			}
			if ( is_post_type_hierarchical( $obj->post_type ) ) {
				foreach ( array_reverse( (array) get_post_ancestors( $obj ) ) as $aid ) {
					$add( get_the_title( $aid ), get_permalink( $aid ) );
				}
			} else {
				$term = self::crumb_term( $obj );
				if ( $term ) {
					$term_trail( $term, get_term_link( $term ) );
				}
			}
			if ( empty( $o['bc_hide_title'] ) ) {
				$add( get_the_title( $obj ), get_permalink( $obj ) );
			}
		} elseif ( $obj instanceof WP_Term ) {
			$term_trail( $obj, self::ctx_url( $obj ) );
		} elseif ( $obj instanceof WP_User ) {
			$add( $format( $o['bc_archive_format'], $obj->display_name ), self::ctx_url( $obj ) );
		} elseif ( $obj instanceof SFE_Archive ) {
			if ( 'date' === $obj->key ) {
				$add( $format( $o['bc_archive_format'], self::date_label( $obj->title ) ), self::ctx_url( $obj ) );
			} elseif ( 'search' === $obj->key ) {
				$q = trim( (string) get_search_query() );
				$add( '' !== $q ? $format( $o['bc_search_format'], $q ) : $obj->title, self::ctx_url( $obj ) );
			} else {
				// The Shop page (and the Posts page) is a normal page: its own title ("Shop"), not the post type label ("Products")
				$label = $obj->title;
				$pid   = SFE_Settings::archive_page_id( $obj->key );
				if ( $pid ) {
					$page_title = trim( wp_strip_all_tags( get_the_title( $pid ) ) );
					if ( '' !== $page_title ) {
						$label = $page_title;
					}
				}
				$add( $label, self::ctx_url( $obj ) );
			}
		}
		return $crumbs;
	}

	/** The date of a day, month or year archive ("November 2026"); $fallback is used outside such a page. */
	private static function date_label( $fallback ) {
		$y = (int) get_query_var( 'year' );
		$m = (int) get_query_var( 'monthnum' );
		$d = (int) get_query_var( 'day' );
		if ( $y && $m && $d ) {
			$fmt = (string) get_option( 'date_format' );
			return date_i18n( '' !== $fmt ? $fmt : 'F j, Y', mktime( 0, 0, 0, $m, $d, $y ) );
		}
		if ( $y && $m ) {
			return date_i18n( 'F Y', mktime( 0, 0, 0, $m, 1, $y ) );
		}
		return $y ? (string) $y : $fallback;
	}

	/** The BreadcrumbList of the whole-site Breadcrumbs setting, or null when the trail has fewer than two items. */
	public static function auto_breadcrumb( $obj, $url ) {
		$items = self::crumb_items( $obj );
		if ( count( $items ) < 2 || '' === $url ) {
			return null;
		}
		return self::clean( array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $url . '#breadcrumb',
			'itemListElement' => $items,
		) );
	}

	/** The category (or product category...) of a post that its trail goes through: the primary one set in Rank Math or Yoast, else the first. */
	private static function crumb_term( $post ) {
		$tax = 'post' === $post->post_type ? 'category' : ( 'product' === $post->post_type ? 'product_cat' : '' );
		if ( '' === $tax ) {
			foreach ( (array) get_object_taxonomies( $post->post_type, 'objects' ) as $name => $t ) {
				if ( 'post_format' !== $name && ! empty( $t->public ) && ! empty( $t->hierarchical ) ) {
					$tax = $name;
					break;
				}
			}
		}
		if ( '' === $tax ) {
			return null;
		}
		$terms = get_the_terms( $post, $tax );
		if ( ! is_array( $terms ) || ! $terms ) {
			return null;
		}
		foreach ( array( 'rank_math_primary_' . $tax, '_yoast_wpseo_primary_' . $tax ) as $meta ) {
			$pid = (int) get_post_meta( $post->ID, $meta, true );
			if ( $pid ) {
				foreach ( $terms as $t ) {
					if ( (int) $t->term_id === $pid ) {
						return $t;
					}
				}
			}
		}
		return reset( $terms );
	}

	/** The trail of the page as ListItems (name + URL). */
	public static function crumb_items( $obj ) {
		$out = array();
		foreach ( self::auto_crumbs( $obj ) as $c ) {
			$out[] = array(
				'@type'    => 'ListItem',
				'position' => count( $out ) + 1,
				'name'     => $c['name'],
				'item'     => $c['url'],
			);
		}
		return $out;
	}

	private static function breadcrumb( $d, $post, $n ) {
		$els = array();
		foreach ( self::rows( $d, 'items', $post ) as $r ) {
			if ( '' === ( $r['name'] ?? '' ) ) {
				continue;
			}
			$els[] = array(
				'@type'    => 'ListItem',
				'position' => count( $els ) + 1,
				'name'     => $r['name'],
				'item'     => $r['url'] ?? '',
			);
		}
		if ( ! $els ) {
			if ( self::$raw ) {
				$els = '%breadcrumb_items%'; // Advanced Editor: the trail of the page, delete it to type the breadcrumbs by hand
			} else {
				$els = self::crumb_items( $post );
				if ( count( $els ) < 2 ) {
					return null; // a trail with only Home says nothing
				}
			}
		}
		return self::clean( array(
			'@type'           => 'BreadcrumbList',
			'@id'             => self::entity_id( $post, 'breadcrumb', $n ),
			'itemListElement' => $els,
		) );
	}

	/**
	 * SiteNavigationElement: the links typed in the schema, or (nothing typed) the links of the navigation menu of the site.
	 * One node for every link.
	 */
	private static function sitenav( $d, $post, $n ) {
		$site  = array( '@id' => home_url( '/#website' ) );
		$nodes = array();
		foreach ( self::rows( $d, 'items', $post ) as $r ) {
			if ( '' === ( $r['name'] ?? '' ) || '' === ( $r['url'] ?? '' ) ) {
				continue;
			}
			$nodes[] = self::clean( array(
				'@type'    => 'SiteNavigationElement',
				'@id'      => self::entity_id( $post, 'sitenav-' . ( count( $nodes ) + 1 ), $n ),
				'name'     => $r['name'],
				'url'      => $r['url'],
				'isPartOf' => $site,
			) );
		}
		if ( $nodes ) {
			return $nodes;
		}
		if ( self::$raw ) {
			// Advanced Editor: one empty element to fill in
			return array( array( '@type' => 'SiteNavigationElement', '@id' => self::entity_id( $post, 'sitenav-1', $n ), 'isPartOf' => $site ) );
		}
		return self::auto_sitenav();
	}

	/** The menu used for the automatic SiteNavigationElement: the one chosen in Settings, else the primary menu of the theme. */
	private static function nav_menu() {
		if ( ! function_exists( 'wp_get_nav_menu_object' ) || ! function_exists( 'get_nav_menu_locations' ) ) {
			return null;
		}
		$want = (string) SFE_Settings::get( 'sitenav_menu', '' );
		if ( '' !== $want ) {
			$menu = wp_get_nav_menu_object( (int) $want );
			if ( $menu ) {
				return $menu;
			}
		}
		$locs = get_nav_menu_locations();
		$locs = is_array( $locs ) ? $locs : array();
		foreach ( array( 'primary', 'main', 'header', 'main-menu', 'primary-menu', 'menu-1' ) as $loc ) {
			if ( ! empty( $locs[ $loc ] ) ) {
				$menu = wp_get_nav_menu_object( $locs[ $loc ] );
				if ( $menu ) {
					return $menu;
				}
			}
		}
		foreach ( $locs as $id ) {
			if ( $id ) {
				$menu = wp_get_nav_menu_object( $id );
				if ( $menu ) {
					return $menu;
				}
			}
		}
		return null;
	}

	/** The links of the navigation menu: [ id, name, url ]. Links without a real address ("#") and empty titles are left out. */
	public static function nav_items() {
		$menu = self::nav_menu();
		if ( ! $menu ) {
			return array();
		}
		$items = wp_get_nav_menu_items( $menu->term_id );
		$out   = array();
		foreach ( is_array( $items ) ? $items : array() as $it ) {
			$name = trim( wp_strip_all_tags( (string) $it->title ) );
			$url  = trim( (string) $it->url );
			if ( '' !== $url && '/' === $url[0] && 0 !== strpos( $url, '//' ) ) {
				$url = home_url( $url );
			}
			if ( '' === $name || ! preg_match( '#^https?://#i', $url ) ) {
				continue;
			}
			$out[] = array( 'id' => (int) $it->ID, 'name' => $name, 'url' => $url );
			if ( count( $out ) >= 100 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Table of contents of a post: its h2 and h3 headings that have an id (the id is what the link points to).
	 * One SiteNavigationElement "Table of Contents" with a SiteNavigationElement for every heading. null when there are fewer than 2.
	 */
	public static function auto_toc( $post ) {
		if ( ! ( $post instanceof WP_Post ) || self::is_protected( $post ) || '' === trim( (string) $post->post_content ) ) {
			return null;
		}
		$url   = get_permalink( $post );
		$parts = array();
		if ( preg_match_all( '#<h([23])\b([^>]*)>(.*?)</h\1>#is', (string) $post->post_content, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $h ) {
				if ( ! preg_match( '#(?<![\w-])id\s*=\s*(["\'])(.*?)\1#i', $h[2], $idm ) || '' === trim( $idm[2] ) ) {
					continue; // no id: nothing for a link to point to
				}
				$name = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $h[3] ), ENT_QUOTES, 'UTF-8' ) ) );
				if ( '' === $name || 'table of contents' === strtolower( $name ) ) {
					continue;
				}
				$parts[] = array( '@type' => 'SiteNavigationElement', 'name' => $name, 'url' => $url . '#' . trim( $idm[2] ) );
				if ( count( $parts ) >= 50 ) {
					break;
				}
			}
		}
		if ( count( $parts ) < 2 || '' === (string) $url ) {
			return null;
		}
		return self::clean( array(
			'@type'    => 'SiteNavigationElement',
			'@id'      => $url . '#toc',
			'name'     => 'Table of Contents',
			'isPartOf' => array( '@id' => $url . '#webpage' ),
			'hasPart'  => $parts,
		) );
	}

	/** SiteNavigationElement nodes of the navigation menu of the site (the same on every page). */
	public static function auto_sitenav() {
		$out = array();
		foreach ( self::nav_items() as $it ) {
			$out[] = self::clean( array(
				'@type'    => 'SiteNavigationElement',
				'@id'      => home_url( '/#/schema/nav/' . $it['id'] ),
				'name'     => $it['name'],
				'url'      => $it['url'],
				'isPartOf' => array( '@id' => home_url( '/#website' ) ),
			) );
		}
		return $out;
	}

	/** A date typed in a date field (or a %variable%); anything else is dropped. */
	private static function date_or( $val, $fallback ) {
		if ( '' === $val ) {
			return $fallback;
		}
		return ( self::tok( $val ) || preg_match( '/^\d{4}-\d{2}-\d{2}/', $val ) ) ? $val : $fallback;
	}

	/** A date of a FactCheck: empty or %date% = the date of the page, %modified% = its last change, otherwise a date (or a variable that gives one). */
	private static function fc_date( $d, $key, $post ) {
		$page  = get_post_time( 'c', false, $post );
		$typed = isset( $d[ $key ] ) ? trim( (string) $d[ $key ] ) : '';
		if ( '' === $typed || '%date%' === $typed ) {
			return $page;
		}
		if ( '%modified%' === $typed ) {
			return get_post_modified_time( 'c', false, $post );
		}
		return self::date_or( self::v( $d, $key, '', $post ), $page );
	}

	/** A FactCheck page: ClaimReview of a claim, with where the claim appeared. */
	private static function factcheck( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$url = self::v( $d, 'url', '%url%', $post );
		if ( '' === $url && ! self::$raw ) {
			return null; // the URL of the fact check is required
		}
		$node = array(
			'@type'       => 'ClaimReview',
			'@id'         => self::suffix_id( $post, 'factcheck', $n ),
			'url'         => $url,
			'description' => self::v( $d, 'description', '%seo_description%', $post ),
		);

		// the headline of the claim is the claim that is reviewed
		$headline = self::v( $d, 'app_headline', '', $post );
		if ( '' !== $headline ) {
			$node['claimReviewed'] = $headline;
		}

		// Review: rating (min 1, max 5 unless set) and the human-readable verdict
		$rating = self::v( $d, 'rating_value', '', $post );
		$min    = self::v( $d, 'rating_min', '', $post );
		$max    = self::v( $d, 'rating_max', '', $post );
		$min    = '' === $min ? '1' : $min;
		$max    = '' === $max ? '5' : $max;
		$alt    = self::v( $d, 'alternate_name', '', $post );
		$valid  = ( is_numeric( $rating ) && is_numeric( $min ) && is_numeric( $max ) && (float) $min < (float) $max && (float) $rating >= (float) $min && (float) $rating <= (float) $max ) || ( '' !== $rating && self::tok( $rating ) );
		$rr     = array();
		if ( '' !== $rating && ( $valid || self::$raw ) ) {
			$rr = array( 'ratingValue' => $rating, 'bestRating' => $max, 'worstRating' => $min );
		}
		if ( '' !== $alt ) {
			$rr['alternateName'] = $alt;
		}
		if ( $rr ) {
			$node['reviewRating'] = array_merge( array( '@type' => 'Rating' ), $rr );
		}

		// Claim: who made it and when; Appearance: where it was published (only when its headline or URL is given)
		$claim = array(
			'@type'         => 'Claim',
			'author'        => array( '@type' => 'Person', 'name' => self::v( $d, 'claim_author', '%author%', $post ) ),
			'datePublished' => self::fc_date( $d, 'claim_date', $post ),
		);
		$app_url = self::v( $d, 'app_url', '', $post );
		if ( '' !== $headline || '' !== $app_url ) {
			$claim['appearance'] = array(
				'@type'         => 'CreativeWork',
				'headline'      => $headline,
				'url'           => $app_url,
				'author'        => array( '@type' => 'Person', 'name' => self::v( $d, 'app_author', '%author%', $post ) ),
				'datePublished' => self::fc_date( $d, 'app_date', $post ),
			);
		}
		$node['itemReviewed']      = $claim;
		$node['mainEntityOfPage']  = array( '@id' => get_permalink( $post ) . '#webpage' );
		return self::clean( $node );
	}

	/** The average rating of a Movie: a rating inside the minimum and maximum of the Review (1 and 5 when empty) and the number of ratings it is based on. */
	private static function movie_aggregate( $d, $post ) {
		$value = self::v( $d, 'agg_value', '', $post );
		$count = self::v( $d, 'agg_count', '', $post );
		$min   = self::v( $d, 'rating_min', '', $post );
		$max   = self::v( $d, 'rating_max', '', $post );
		$min   = '' === $min ? '1' : $min;
		$max   = '' === $max ? '5' : $max;
		if ( '' === $value || '' === $count ) {
			return null;
		}
		if ( ! self::$raw ) {
			$value_ok = self::tok( $value ) || ( is_numeric( $value ) && is_numeric( $min ) && is_numeric( $max ) && (float) $min < (float) $max && (float) $value >= (float) $min && (float) $value <= (float) $max );
			$count_ok = self::tok( $count ) || ( ctype_digit( $count ) && (int) $count > 0 );
			if ( ! $value_ok || ! $count_ok ) {
				return null;
			}
		}
		return array( '@type' => 'AggregateRating', 'ratingValue' => $value, 'ratingCount' => $count, 'bestRating' => $max, 'worstRating' => $min );
	}

	/** A Movie page: name, director, date created and a review with rating and pros and cons. */
	private static function movie( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%seo_title%', $post );
		if ( ! self::$raw && '' === $name ) {
			return null;
		}
		$url  = get_permalink( $post );
		$node = array(
			'@type'            => 'Movie',
			'@id'              => self::suffix_id( $post, 'movie', $n ),
			'name'             => $name,
			'url'              => $url,
			'image'            => self::image_node( self::v( $d, 'image', '%image%', $post ), $post ),
			'dateCreated'      => self::event_date( self::v( $d, 'date_created', '', $post ) ),
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);
		$director = self::v( $d, 'director', '', $post );
		if ( '' !== $director ) {
			$node['director'] = array( '@type' => 'Person', 'name' => $director );
		}
		$agg = self::movie_aggregate( $d, $post );
		if ( $agg ) {
			$node['aggregateRating'] = $agg;
		}
		$review = self::review_node( $d, $post );
		if ( $review ) {
			$review['datePublished'] = get_post_time( 'c', false, $post );
			$review['positiveNotes'] = self::notes( self::lines( $d, 'pros', $post ) );
			$review['negativeNotes'] = self::notes( self::lines( $d, 'cons', $post ) );
			$node['review']          = self::clean( $review );
		}
		return self::clean( $node );
	}

	/**
	 * A Carousel (Google): an ItemList of at least two posts, each only a position and the URL of its own page.
	 * Like Rank Math, the one property is itemListElement, filled with %itemlistloop%: the posts of the archive, or of the grid the page shows.
	 */
	private static function carousel( $d, $post, $n ) {
		if ( ! $post ) {
			return null;
		}
		$id   = self::entity_id( $post, 'carousel', $n );
		$page = 'page' === ( $d['list_type'] ?? '' );
		if ( self::$raw ) {
			// Advanced Editor: the variable lists the items automatically, delete it to type the items by hand
			return array( '@type' => 'ItemList', '@id' => $id, 'itemListElement' => $page ? '%itemlistpage%' : '%itemlistloop%' );
		}
		if ( $page ) {
			// All in One List page: the items are the schemas of this page; the finished graph decides (resolve_page_items)
			if ( ! ( $post instanceof WP_Post ) ) {
				return null;
			}
			return array( '@type' => 'ItemList', '@id' => $id, 'itemListElement' => self::page_marker_items() );
		}
		$items = self::loop_items( $post );
		$auto  = $items && SFE_Grid::MARKER === ( $items[0]['name'] ?? '' );
		// Google needs at least two items; with fewer nothing is output rather than markup that cannot show
		if ( ! $auto && count( $items ) < 2 ) {
			return null;
		}
		return array( '@type' => 'ItemList', '@id' => $id, 'itemListElement' => $items );
	}

	/** The one placeholder item of an All in One List page carousel until the finished graph is known. */
	const PAGE_MARKER = '__sfe_page_items__';

	private static function page_marker_items() {
		return array( array( '@type' => 'ListItem', 'position' => 1, 'name' => self::PAGE_MARKER ) );
	}

	/**
	 * All in One List page carousels: every placeholder is replaced by the Course, Recipe, Restaurant or Movie nodes
	 * the page has. The type with the most nodes is listed (the first one when they tie); with fewer than two the
	 * carousel is left out. Each item is the node itself, with its @id as the URL when it has no URL of its own.
	 */
	public static function resolve_page_items( array $graph ) {
		if ( false === strpos( (string) wp_json_encode( $graph ), self::PAGE_MARKER ) ) {
			return $graph;
		}
		$groups = array();
		foreach ( $graph as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			$el = $node['itemListElement'] ?? null;
			if ( is_array( $el ) && isset( $el[0]['name'] ) && self::PAGE_MARKER === $el[0]['name'] ) {
				continue;
			}
			foreach ( (array) ( $node['@type'] ?? array() ) as $t ) {
				if ( in_array( $t, array( 'Course', 'Recipe', 'Restaurant', 'Movie' ), true ) ) {
					$groups[ $t ][] = $node;
					break;
				}
			}
		}
		$best = array();
		foreach ( $groups as $list ) {
			if ( count( $list ) > count( $best ) ) {
				$best = $list;
			}
		}
		$items = array();
		foreach ( $best as $node ) {
			if ( empty( $node['url'] ) && ! empty( $node['@id'] ) ) {
				$node['url'] = $node['@id'];
			}
			$items[] = array( '@type' => 'ListItem', 'position' => count( $items ) + 1, 'item' => $node );
		}
		$out = array();
		foreach ( $graph as $node ) {
			$el = is_array( $node ) ? ( $node['itemListElement'] ?? null ) : null;
			if ( is_array( $el ) && isset( $el[0]['name'] ) && self::PAGE_MARKER === $el[0]['name'] ) {
				if ( count( $items ) < 2 ) {
					continue;
				}
				$node['itemListElement'] = $items;
			}
			$out[] = $node;
		}
		return $out;
	}

	/**
	 * %itemlistloop%: the items of the page as ListItems with only a position and a URL. On a single page whose grid is
	 * not known yet this is the one marker item that SFE_Grid::resolve() replaces.
	 */
	private static function loop_items( $post ) {
		$items = array();
		foreach ( self::auto_items( $post ) as $it ) {
			if ( SFE_Grid::MARKER === ( $it['name'] ?? '' ) ) {
				return array( $it );
			}
			if ( '' !== ( $it['url'] ?? '' ) ) {
				$items[] = array( '@type' => 'ListItem', 'position' => $it['position'], 'url' => $it['url'] );
			}
		}
		return $items;
	}

	/** A Dataset page. */
	private static function dataset( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%seo_title%', $post );
		$desc = self::v( $d, 'description', '%seo_description%', $post );
		if ( ! self::$raw && ( '' === $name || '' === $desc ) ) {
			return null; // Google needs both a name and a description
		}
		$node = array(
			'@type'            => 'Dataset',
			'@id'              => self::suffix_id( $post, 'dataset', $n ),
			'name'             => $name,
			'description'      => $desc,
			'url'              => self::v( $d, 'url', '', $post ),
			'sameAs'           => self::v( $d, 'same_as', '', $post ),
			'license'          => self::v( $d, 'license', '', $post ),
			'temporalCoverage' => self::v( $d, 'temporal_coverage', '', $post ),
			'spatialCoverage'  => self::v( $d, 'spatial_coverage', '', $post ),
		);
		foreach ( array( 'identifier' => 'identifier', 'keywords' => 'keywords' ) as $key => $prop ) {
			$list = array();
			foreach ( self::rows( $d, $key, $post ) as $r ) {
				if ( '' !== ( $r['value'] ?? '' ) ) {
					$list[] = $r['value'];
				}
			}
			if ( $list ) {
				$node[ $prop ] = $list;
			}
		}
		$catalog = self::v( $d, 'catalog_name', '', $post );
		if ( '' !== $catalog ) {
			$node['includedInDataCatalog'] = array( '@type' => 'DataCatalog', 'name' => $catalog );
		}
		$parts = array();
		foreach ( self::rows( $d, 'datasets', $post ) as $r ) {
			$p_name = $r['name'] ?? '';
			$p_desc = $r['description'] ?? '';
			$p_lic  = $r['license'] ?? '';
			$c_name = $r['creator_name'] ?? '';
			$c_url  = $r['creator_url'] ?? '';
			if ( '' === $p_name && '' === $p_desc && '' === $p_lic && '' === $c_name && '' === $c_url ) {
				continue;
			}
			$part = array(
				'@type'       => 'Dataset',
				'name'        => $p_name,
				'description' => $p_desc,
				'license'     => $p_lic,
			);
			if ( '' !== $c_name || '' !== $c_url ) {
				$c_type          = in_array( $r['creator_type'] ?? '', array( 'Organization', 'Person' ), true ) ? $r['creator_type'] : 'Person';
				$part['creator'] = array( '@type' => $c_type, 'name' => $c_name, 'sameAs' => $c_url );
			}
			$parts[] = $part;
		}
		if ( $parts ) {
			$node['hasPart'] = $parts;
		}
		$files = array();
		foreach ( self::rows( $d, 'distribution', $post ) as $r ) {
			if ( '' === ( $r['encoding_format'] ?? '' ) && '' === ( $r['content_url'] ?? '' ) ) {
				continue;
			}
			$files[] = array( '@type' => 'DataDownload', 'encodingFormat' => $r['encoding_format'] ?? '', 'contentUrl' => $r['content_url'] ?? '' );
		}
		if ( $files ) {
			$node['distribution'] = $files;
		}
		$node['mainEntityOfPage'] = array( '@id' => get_permalink( $post ) . '#webpage' );
		return self::clean( $node );
	}

	/** A Person page (an individual). Not connected to the site's Person or Organization schema. */
	private static function person( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%seo_title%', $post );
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$address = array(
			'streetAddress'   => self::v( $d, 'street', '', $post ),
			'addressLocality' => self::v( $d, 'city', '', $post ),
			'addressRegion'   => self::v( $d, 'region', '', $post ),
			'postalCode'      => self::v( $d, 'postal_code', '', $post ),
			'addressCountry'  => self::v( $d, 'country', '', $post ),
		);
		// no address parts at all: no empty PostalAddress
		$address = ( self::$raw || array_filter( $address, 'strlen' ) ) ? array_merge( array( '@type' => 'PostalAddress' ), $address ) : array();
		$node    = array(
			'@type'            => 'Person',
			'@id'              => self::suffix_id( $post, 'person', $n ),
			'name'             => $name,
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'email'            => self::v( $d, 'email', '', $post ),
			'address'          => $address,
			'gender'           => self::v( $d, 'gender', '', $post ),
			'jobTitle'         => self::v( $d, 'job_title', '', $post ),
			'sameAs'           => array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', self::v( $d, 'same_as', '', $post ) ) ) ) ),
			'mainEntityOfPage' => array( '@id' => get_permalink( $post ) . '#webpage' ),
		);
		return self::clean( $node );
	}

	private static function personorg( $d, $post, $n ) {
		$o      = SFE_Settings::get();
		$kind   = (string) ( $d['entity_type'] ?? '' );
		$kind   = in_array( $kind, array( 'Person', 'Organization' ), true ) ? $kind : ( 'Person' === ( $o['entity_kind'] ?? '' ) ? 'Person' : 'Organization' );
		$is_org = 'Organization' === $kind;
		$site_p = 'Person' === ( $o['entity_kind'] ?? '' ); // the website itself is a Person: its Settings fill the Person's defaults
		if ( $is_org ) {
			$name  = self::v( $d, 'name', self::$raw && '' !== (string) $o['org_name'] ? '%org_name%' : (string) $o['org_name'], $post );
			$image = self::v( $d, 'image', self::$raw && '' !== (string) $o['org_logo'] ? '%org_logo%' : (string) $o['org_logo'], $post );
			$url   = self::v( $d, 'url', self::$raw ? '%org_url%' : (string) ( $o['org_url'] ?: home_url( '/' ) ), $post );
			$desc  = self::v( $d, 'description', '%sitedesc%', $post );
			$mail  = self::v( $d, 'email', self::$raw && '' !== (string) $o['org_email'] ? '%org_email%' : (string) $o['org_email'], $post );
			$tel   = self::v( $d, 'phone', self::$raw && '' !== (string) $o['org_phone'] ? '%org_phone%' : (string) $o['org_phone'], $post );
			$same  = self::v( $d, 'same_as', (string) $o['org_sameas'], $post );
		} else {
			$name  = self::v( $d, 'name', $site_p && '' !== (string) $o['org_name'] ? ( self::$raw ? '%org_name%' : (string) $o['org_name'] ) : '%author%', $post );
			$image = self::v( $d, 'image', $site_p ? ( self::$raw && '' !== (string) $o['org_logo'] ? '%org_logo%' : (string) $o['org_logo'] ) : '', $post );
			$url   = self::v( $d, 'url', $site_p ? ( self::$raw ? '%org_url%' : (string) ( $o['org_url'] ?: home_url( '/' ) ) ) : '%author_url%', $post );
			$desc  = self::v( $d, 'description', $site_p ? '%sitedesc%' : '%user_description%', $post );
			$mail  = self::v( $d, 'email', $site_p ? ( self::$raw && '' !== (string) $o['org_email'] ? '%org_email%' : (string) $o['org_email'] ) : '', $post );
			$tel   = self::v( $d, 'phone', $site_p ? ( self::$raw && '' !== (string) $o['org_phone'] ? '%org_phone%' : (string) $o['org_phone'] ) : '', $post );
			$same  = self::v( $d, 'same_as', $site_p ? (string) $o['org_sameas'] : '', $post );
		}
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$node = array(
			'@type'       => $is_org ? 'Organization' : 'Person',
			'@id'         => self::entity_id( $post, $is_org ? 'org-entity' : 'person-entity', $n ),
			'name'        => $name,
			'url'         => $url,
			'description' => $desc,
			'email'       => $mail,
			'telephone'   => $tel,
		);
		if ( $is_org ) {
			$node['logo']  = self::image_node( $image, $post );
			$node['image'] = self::image_node( $image, $post );
		} else {
			$node['image']    = self::image_node( $image, $post );
			$node['jobTitle'] = self::v( $d, 'job_title', '', $post );
			$works            = self::v( $d, 'works_for', '', $post );
			if ( '' !== $works || self::$raw ) {
				$node['worksFor'] = array( '@type' => 'Organization', 'name' => $works );
			}
		}
		$node['sameAs'] = $same ? array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $same ) ) ) ) : array();
		return self::clean( $node );
	}

	private static function notes( array $lines ) {
		$items = array();
		foreach ( $lines as $i => $text ) {
			$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $text );
		}
		return $items ? array( '@type' => 'ItemList', 'itemListElement' => $items ) : null;
	}

	private static function review( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$item   = self::v( $d, 'item_name', '%title%', $post );
		$is_woo = 'product' === $post->post_type;
		$rating = self::v( $d, 'rating_value', '', $post );
		$best   = self::v( $d, 'best_rating', '5', $post );
		$best   = self::tok( $best ) || ( is_numeric( $best ) && (float) $best > 1 ) ? $best : '5';
		// no item, no rating, or a rating outside 1..best: nothing is output rather than wrong markup
		$free   = self::tok( $rating ) || self::tok( $best );
		if ( ! self::$raw && ( '' === $item || ( ! $free && ( ! is_numeric( $rating ) || (float) $rating < 1 || (float) $rating > (float) $best ) ) ) ) {
			return null;
		}
		$itype = self::v( $d, 'item_type', '', $post );
		$itype = in_array( $itype, self::review_item_types(), true ) ? $itype : 'Product';
		$url   = get_permalink( $post );
		$aid   = (int) $post->post_author;
		$node  = array(
			'@type'            => 'Review',
			'@id'              => self::suffix_id( $post, 'review', $n ),
			'name'             => self::v( $d, 'name', '%seo_title%', $post ),
			'reviewBody'       => self::v( $d, 'body', '%excerpt%', $post ),
			'itemReviewed'     => array(
				'@type' => $itype,
				'name'  => $item,
				'url'   => self::v( $d, 'item_url', $is_woo ? '%url%' : '', $post ),
				'image' => self::v( $d, 'item_image', $is_woo ? '%image%' : '', $post ),
			),
			'reviewRating'     => array(
				'@type'       => 'Rating',
				'ratingValue' => $rating,
				'bestRating'  => $best,
				'worstRating' => '1',
			),
			'author'           => array(
				'@type' => 'Person',
				'@id'   => self::$raw ? '%author_id%' : home_url( '/#/schema/person/' . md5( (string) $aid ) ),
				'name'  => self::v( $d, 'author_name', '%author%', $post ),
			),
			'datePublished'    => get_post_time( 'c', false, $post ),
			'dateModified'     => get_post_modified_time( 'c', false, $post ),
			'positiveNotes'    => self::notes( self::lines( $d, 'pros', $post ) ),
			'negativeNotes'    => self::notes( self::lines( $d, 'cons', $post ) ),
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);
		if ( ! isset( $d['author_name'] ) || '' === trim( (string) $d['author_name'] ) ) {
			$node['author']['url'] = self::$raw ? '%author_url%' : get_author_posts_url( $aid );
		}
		if ( SFE_Settings::get( 'org_name' ) ) {
			$node['publisher'] = array( '@id' => home_url( '/#organization' ) );
		}
		return self::clean( $node );
	}

	private static function software( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%title%', $post );
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$app = self::v( $d, 'app_type', '', $post );
		$app = in_array( $app, array( 'WebApplication', 'MobileApplication' ), true ) ? $app : 'SoftwareApplication';
		$cat = self::v( $d, 'category', '', $post );
		$cat = in_array( $cat, self::software_categories(), true ) ? $cat : '';
		$url = get_permalink( $post );
		$img = self::v( $d, 'image', '%image%', $post );
		$node = array(
			'@type'               => $app,
			'@id'                 => self::suffix_id( $post, 'software', $n ),
			'name'                => $name,
			'description'         => self::v( $d, 'description', '%seo_description%', $post ),
			'image'               => $img ? array( $img ) : null,
			'url'                 => self::v( $d, 'url', '%url%', $post ),
			'applicationCategory' => $cat,
			'operatingSystem'     => self::v( $d, 'operating_system', '', $post ),
			'mainEntityOfPage'    => array( '@id' => $url . '#webpage' ),
		);
		$price = self::v( $d, 'price', '', $post );
		$cur   = strtoupper( self::v( $d, 'currency', '', $post ) );
		if ( self::$raw ? ( '' !== $price || '' !== $cur ) : ( '' !== $price && ( self::tok( $price ) || ( is_numeric( $price ) && (float) $price >= 0 ) ) && '' !== $cur ) ) {
			$node['offers'] = array( '@type' => 'Offer', 'price' => $price, 'priceCurrency' => $cur );
		}
		$rating = self::v( $d, 'rating_value', '', $post );
		$count  = self::v( $d, 'rating_count', '', $post );
		if ( self::$raw ? ( '' !== $rating || '' !== $count ) : ( ( self::tok( $rating ) || ( is_numeric( $rating ) && (float) $rating >= 1 && (float) $rating <= 5 ) ) && ( self::tok( $count ) || ( is_numeric( $count ) && (int) $count > 0 ) ) ) ) {
			$node['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $rating,
				'ratingCount' => self::tok( $count ) || ! is_numeric( $count ) ? $count : (int) $count,
				'bestRating'  => '5',
				'worstRating' => '1',
			);
		}
		return self::clean( $node );
	}

	private static function video( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%seo_title%', $post );
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$thumb = self::v( $d, 'thumbnail', '%image%', $post );
		$date  = self::v( $d, 'upload_date', '', $post );
		if ( self::$raw && '' === trim( (string) ( $d['upload_date'] ?? '' ) ) ) {
			$date = '%date(Y-m-d)%'; // the Advanced Editor keeps following the post date
		} elseif ( ! self::tok( $date ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}(?:[T ].*)?$/', $date ) ) {
			$date = (string) get_post_time( 'Y-m-d', false, $post );
		}
		$url = get_permalink( $post );
		return self::clean( array(
			'@type'            => 'VideoObject',
			'@id'              => self::suffix_id( $post, 'video', $n ),
			'name'             => $name,
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'thumbnailUrl'     => $thumb ? array( $thumb ) : null,
			'uploadDate'       => $date,
			'contentUrl'       => self::v( $d, 'content_url', '', $post ),
			'embedUrl'         => self::v( $d, 'embed_url', '', $post ),
			'duration'         => self::iso_duration( self::v( $d, 'duration', '', $post ) ),
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		) );
	}

	private static function music( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%seo_title%', $post );
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$type = self::v( $d, 'music_type', '', $post );
		$url  = get_permalink( $post );
		return self::clean( array(
			'@type'            => 'MusicAlbum' === $type ? 'MusicAlbum' : 'MusicGroup',
			'@id'              => self::suffix_id( $post, 'music', $n ),
			'name'             => $name,
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'url'              => self::v( $d, 'url', '%url%', $post ),
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		) );
	}

	private static function book( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name   = self::v( $d, 'name', '%seo_title%', $post );
		$author = self::v( $d, 'author_name', '%author%', $post );
		if ( ! self::$raw && ( '' === $name || '' === $author ) ) {
			return null;
		}
		$url  = get_permalink( $post );
		$node = array(
			'@type'            => 'Book',
			'@id'              => self::suffix_id( $post, 'book', $n ),
			'name'             => $name,
			'url'              => self::v( $d, 'url', '%url%', $post ),
			'author'           => array( '@type' => 'Person', 'name' => $author ),
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);
		$review = self::review_node( $d, $post );
		if ( $review ) {
			$node['review'] = $review;
		}
		$formats  = array( 'EBook', 'Hardcover', 'Paperback', 'AudiobookFormat' );
		$editions = array();
		foreach ( self::rows( $d, 'editions', $post ) as $r ) {
			$title   = $r['title'] ?? '';
			$edition = $r['edition'] ?? '';
			$isbn    = $r['isbn'] ?? '';
			$date    = $r['date_published'] ?? '';
			$ed_url  = $r['url'] ?? '';
			// a row with nothing but the format (or only the author) is not an edition
			if ( '' === $title && '' === $edition && '' === $isbn && '' === $date && '' === $ed_url ) {
				continue;
			}
			if ( '' !== $date && ! self::tok( $date ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}/', $date ) ) {
				$date = '';
			}
			$format      = $r['book_format'] ?? '';
			$format      = in_array( $format, $formats, true ) ? $format : 'Hardcover';
			$ed_author   = '' !== ( $r['author_name'] ?? '' ) ? $r['author_name'] : $author;
			$editions[] = array(
				'@type'         => 'Book',
				'name'          => '' !== $title ? $title : $name,
				'bookEdition'   => $edition,
				'bookFormat'    => 'https://schema.org/' . $format,
				'isbn'          => $isbn,
				'url'           => $ed_url,
				'author'        => array( '@type' => 'Person', 'name' => $ed_author ),
				'datePublished' => $date,
			);
		}
		if ( $editions ) {
			$node['workExample'] = $editions;
		}
		return self::clean( $node );
	}

	/** 50.00 -> 50, 2.5 -> 2.5 (a number for the schema). */
	private static function plain_number( $v ) {
		$f = (float) $v;
		return floor( $f ) === $f ? (int) $f : $f;
	}

	private static function jobposting( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%seo_title%', $post );
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$o   = SFE_Settings::get();
		$url = get_permalink( $post );

		$posted = self::event_date( self::v( $d, 'date_posted', '', $post ) );
		if ( self::$raw && '' === trim( (string) ( $d['date_posted'] ?? '' ) ) ) {
			$posted = '%date(Y-m-d)%'; // the Advanced Editor keeps following the post date
		} elseif ( '' === $posted ) {
			$posted = (string) get_post_time( 'Y-m-d', false, $post );
		}
		$expiry = self::event_date( self::v( $d, 'expiry_date', '', $post ) );

		$types = array();
		foreach ( explode( ',', (string) ( $d['employment_type'] ?? '' ) ) as $t ) {
			$t = trim( $t );
			if ( '' !== $t && 'none' !== $t && preg_match( '/^[A-Z_]+$/', $t ) ) {
				$types[] = $t;
			}
		}

		// Hiring organization: what is typed, else the organization of Settings
		$org_name = self::v( $d, 'org_name', self::$raw && '' !== (string) $o['org_name'] ? '%org_name%' : (string) $o['org_name'], $post );
		$org      = array(
			'@type'   => 'Organization',
			'name'    => $org_name,
			'sameAs'  => self::v( $d, 'org_url', self::$raw ? '%org_url%' : (string) ( $o['org_url'] ?: home_url( '/' ) ), $post ),
			'logo'    => self::v( $d, 'org_logo', self::$raw && '' !== (string) $o['org_logo'] ? '%org_logo%' : (string) $o['org_logo'], $post ),
		);

		$address = self::clean( array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => self::v( $d, 'street_address', '', $post ),
			'addressLocality' => self::v( $d, 'city', '', $post ),
			'addressRegion'   => self::v( $d, 'region', '', $post ),
			'postalCode'      => self::v( $d, 'postal_code', '', $post ),
			'addressCountry'  => strtoupper( self::v( $d, 'country', '', $post ) ),
		) );

		// Salary: an amount (50.00) or a range (40.00-50.00), with the currency; Payroll is the unit (year, month ...)
		$currency = strtoupper( self::v( $d, 'currency', '', $post ) );
		$amount   = str_replace( array( ',', ' ' ), '', self::v( $d, 'salary', '', $post ) );
		$unit     = self::v( $d, 'payroll', '', $post );
		$quant    = null;
		if ( preg_match( '/^(\d+(?:\.\d+)?)$/', $amount, $m ) ) {
			$quant = array( '@type' => 'QuantitativeValue', 'value' => self::plain_number( $m[1] ) );
		} elseif ( preg_match( '/^(\d+(?:\.\d+)?)[-\x{2013}](\d+(?:\.\d+)?)$/u', $amount, $m ) ) {
			$quant = array( '@type' => 'QuantitativeValue', 'minValue' => self::plain_number( $m[1] ), 'maxValue' => self::plain_number( $m[2] ) );
		}
		if ( $quant && in_array( $unit, array( 'YEAR', 'MONTH', 'WEEK', 'DAY', 'HOUR' ), true ) ) {
			$quant['unitText'] = $unit;
		}
		$salary = $quant && preg_match( '/^[A-Z]{3}$/', $currency ) ? array( '@type' => 'MonetaryAmount', 'currency' => $currency, 'value' => $quant ) : null;

		$posting_id = self::v( $d, 'posting_id', '', $post );
		$node       = array(
			'@type'              => 'JobPosting',
			'@id'                => self::suffix_id( $post, 'jobposting', $n ),
			'title'              => $name,
			'description'        => self::v( $d, 'description', '%seo_description%', $post ),
			'datePosted'         => $posted,
			'validThrough'       => $expiry,
			'employmentType'     => 1 === count( $types ) ? $types[0] : $types,
			'hiringOrganization' => $org,
			'jobLocation'        => count( $address ) > 1 ? array( '@type' => 'Place', 'address' => $address ) : null,
			'baseSalary'         => $salary,
			'identifier'         => '' !== $posting_id ? array( '@type' => 'PropertyValue', 'name' => $org_name, 'value' => $posting_id ) : null,
			'isPartOf'           => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage'   => array( '@id' => $url . '#webpage' ),
		);
		return self::clean( $node );
	}

	/**
	 * Job Posting > Unpublish when expired: once the day of the Expiry Posted has passed, the post goes back to Draft
	 * and its address answers with a 404 (the Rich Result guidelines ask for that). "No" leaves the post alone.
	 */
	public static function maybe_unpublish() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! ( $post instanceof WP_Post ) || 'publish' !== $post->post_status ) {
			return;
		}
		$entries = self::get_saved( $post->ID, 'post' );
		if ( ! $entries ) {
			return;
		}
		$today = function_exists( 'wp_date' ) ? wp_date( 'Y-m-d' ) : gmdate( 'Y-m-d' );
		foreach ( $entries as $e ) {
			$dd = is_array( $e['data'] ?? null ) ? $e['data'] : array();
			if ( 'jobposting' !== ( $e['type'] ?? '' ) || 'no' === ( $dd['unpublish'] ?? '' ) ) {
				continue;
			}
			if ( ! preg_match( '/^(\d{4}-\d{2}-\d{2})/', trim( (string) ( $dd['expiry_date'] ?? '' ) ), $m ) || $today <= $m[1] ) {
				continue; // no expiry date, or the job is still open (the last day included)
			}
			wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'draft' ) );
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}
	}

	private static function course( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%seo_title%', $post );
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$o   = SFE_Settings::get();
		$url = get_permalink( $post );

		// Provider: what is typed, else your own organization (or, for a Person, the author of the page)
		$person = 'Person' === self::v( $d, 'provider_type', '', $post );
		if ( $person ) {
			$pname = self::v( $d, 'provider_name', '%author%', $post );
			$purl  = self::v( $d, 'provider_url', '', $post );
		} else {
			$pname = self::v( $d, 'provider_name', self::$raw && '' !== (string) $o['org_name'] ? '%org_name%' : (string) $o['org_name'], $post );
			$purl  = self::v( $d, 'provider_url', self::$raw ? '%org_url%' : (string) ( $o['org_url'] ?: home_url( '/' ) ), $post );
		}

		// Course Instance: mode, workload and the schedule
		$count = self::v( $d, 'repeat_count', '', $post );
		$count = self::tok( $count ) ? $count : ( preg_match( '/^\d+$/', $count ) && (int) $count > 0 ? (int) $count : '' );
		$freq  = self::v( $d, 'repeat_frequency', '', $post );
		$sched = self::clean( array(
			'@type'           => 'Schedule',
			'duration'        => self::iso_duration( self::v( $d, 'duration', '', $post ) ),
			'repeatCount'     => $count,
			'repeatFrequency' => in_array( $freq, array( 'Daily', 'Weekly', 'Monthly', 'Yearly' ), true ) ? $freq : '',
			'startDate'       => self::event_date( self::v( $d, 'start_date', '', $post ) ),
			'endDate'         => self::event_date( self::v( $d, 'end_date', '', $post ) ),
		) );
		$mode     = self::v( $d, 'course_mode', 'Online', $post );
		$instance = self::clean( array(
			'@type'          => 'CourseInstance',
			'courseMode'     => in_array( $mode, array( 'Online', 'Onsite', 'Blended' ), true ) ? $mode : 'Online',
			'courseWorkload' => self::iso_duration( self::v( $d, 'workload', '', $post ) ),
			'courseSchedule' => count( $sched ) > 1 ? $sched : null,
		) );

		// Offers: the category and the price with its currency
		$price = self::v( $d, 'price', '', $post );
		$cur   = strtoupper( self::v( $d, 'currency', '', $post ) );
		$offer = self::clean( array(
			'@type'         => 'Offer',
			'category'      => self::v( $d, 'category', '', $post ),
			'price'         => '' !== $price && ( self::tok( $price ) || ( is_numeric( $price ) && (float) $price >= 0 ) ) ? $price : '',
			'priceCurrency' => self::tok( $cur ) || preg_match( '/^[A-Z]{3}$/', $cur ) ? $cur : '',
		) );

		$node = array(
			'@type'             => 'Course',
			'@id'               => self::suffix_id( $post, 'course', $n ),
			'name'              => $name,
			'description'       => self::v( $d, 'description', '%seo_description%', $post ),
			'provider'          => array( '@type' => $person ? 'Person' : 'Organization', 'name' => $pname, 'sameAs' => $purl ),
			'hasCourseInstance' => count( $instance ) > 2 || ( self::$raw && count( $instance ) > 1 ) ? $instance : null,
			'offers'            => count( $offer ) > 1 ? $offer : null,
			'isPartOf'          => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage'  => array( '@id' => $url . '#webpage' ),
		);
		$review = self::review_node( $d, $post );
		if ( $review ) {
			$node['review'] = $review;
		}
		return self::clean( $node );
	}

	private static function service( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%seo_title%', $post );
		if ( '' === $name && ! self::$raw ) {
			return null;
		}
		$url  = get_permalink( $post );
		$node = array(
			'@type'            => 'Service',
			'@id'              => self::suffix_id( $post, 'service', $n ),
			'name'             => $name,
			'description'      => self::v( $d, 'description', '%seo_description%', $post ),
			'serviceType'      => self::v( $d, 'service_type', '', $post ),
			'isPartOf'         => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);
		$price = self::v( $d, 'price', '', $post );
		$cur   = strtoupper( self::v( $d, 'currency', '', $post ) );
		if ( self::$raw ? ( '' !== $price || '' !== $cur ) : ( '' !== $price && ( self::tok( $price ) || ( is_numeric( $price ) && (float) $price >= 0 ) ) && '' !== $cur ) ) {
			$node['offers'] = array( '@type' => 'Offer', 'price' => $price, 'priceCurrency' => $cur );
		}
		return self::clean( $node );
	}

	/** An event date or date-time: 2026-12-31 or 2026-12-31T19:00 (a space instead of the T is accepted). Anything else -> ''. */
	private static function event_date( $v ) {
		$v = trim( (string) $v );
		if ( self::tok( $v ) ) {
			return $v;
		}
		$v = preg_replace( '/^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2})/', '$1T$2', $v );
		return preg_match( '/^\d{4}-\d{2}-\d{2}(?:T\d{2}:\d{2}(?::\d{2})?(?:Z|[+-]\d{2}:?\d{2})?)?$/', $v ) ? $v : '';
	}

	/** The Review of an Event or a Recipe: a rating inside its own minimum and maximum (1 and 5 when empty), by the author of the page. */
	private static function review_node( $d, $post ) {
		$rating  = self::v( $d, 'rating_value', '', $post );
		$min     = self::v( $d, 'rating_min', '', $post );
		$max     = self::v( $d, 'rating_max', '', $post );
		$min     = '' === $min ? '1' : $min;
		$max     = '' === $max ? '5' : $max;
		$numeric = ( is_numeric( $rating ) && is_numeric( $min ) && is_numeric( $max ) && (float) $min < (float) $max && (float) $rating >= (float) $min && (float) $rating <= (float) $max ) || self::tok( $rating );
		if ( '' === $rating || ( ! self::$raw && ! $numeric ) ) {
			return null;
		}
		return array(
			'@type'        => 'Review',
			'author'       => array( '@type' => 'Person', 'name' => self::$raw ? '%author%' : self::resolve( '%author%', $post ) ),
			'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => $rating, 'bestRating' => $max, 'worstRating' => $min ),
		);
	}

	/** PT1H30M -> 90 (minutes), or null when it is not a plain hours and minutes duration. */
	private static function duration_minutes( $iso ) {
		return preg_match( '/^PT(?:(\d+)H)?(?:(\d+)M)?$/', (string) $iso, $m ) && ( isset( $m[1] ) || isset( $m[2] ) ) ? (int) ( $m[1] ?? 0 ) * 60 + (int) ( $m[2] ?? 0 ) : null;
	}

	private static function event( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name  = self::v( $d, 'name', '%seo_title%', $post );
		$start = self::event_date( self::v( $d, 'start_date', '', $post ) );
		$end   = self::event_date( self::v( $d, 'end_date', '', $post ) );

		$address = self::clean( array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => self::v( $d, 'street_address', '', $post ),
			'addressLocality' => self::v( $d, 'city', '', $post ),
			'addressRegion'   => self::v( $d, 'region', '', $post ),
			'postalCode'      => self::v( $d, 'postal_code', '', $post ),
			'addressCountry'  => strtoupper( self::v( $d, 'country', '', $post ) ),
		) );
		$address    = count( $address ) > 1 ? $address : null;
		$venue_name = self::v( $d, 'venue_name', '', $post );
		$venue_url  = self::v( $d, 'venue_url', '', $post );

		$mode = self::v( $d, 'attendance_mode', '', $post );
		$modes = array( 'Offline' => 'OfflineEventAttendanceMode', 'Online' => 'OnlineEventAttendanceMode', 'Mixed' => 'MixedEventAttendanceMode' );
		if ( ! isset( $modes[ $mode ] ) ) {
			$mode = 'Offline';
		}
		// Offline: a Place (name, link, address). Online: a VirtualLocation (the link). Online + Offline: both.
		$places = array();
		if ( 'Online' !== $mode && ( '' !== $venue_name || $address || '' !== $venue_url ) ) {
			$places[] = self::clean( array(
				'@type'   => 'Place',
				'name'    => $venue_name,
				'url'     => 'Mixed' === $mode ? '' : $venue_url,
				'address' => $address,
			) );
		}
		if ( 'Offline' !== $mode && '' !== $venue_url ) {
			$places[] = self::clean( array( '@type' => 'VirtualLocation', 'url' => $venue_url, 'name' => 'Online' === $mode ? $venue_name : '' ) );
		}
		// Google needs a name, a start date and a location: without them nothing is output rather than wrong markup
		if ( ! self::$raw && ( '' === $name || '' === $start || ! $places ) ) {
			return null;
		}

		$status   = self::v( $d, 'event_status', '', $post );
		$statuses = array( 'EventCancelled', 'EventMovedOnline', 'EventPostponed', 'EventRescheduled' );
		$status   = in_array( $status, $statuses, true ) ? $status : ( 'none' === $status ? '' : 'EventScheduled' );
		$type     = self::v( $d, 'event_type', '', $post );
		$type     = isset( self::EVENT_TYPES[ $type ] ) ? $type : 'Event';

		$url  = get_permalink( $post );
		$node = array(
			'@type'               => $type,
			'@id'                 => self::suffix_id( $post, 'event', $n ),
			'name'                => $name,
			'description'         => self::v( $d, 'description', '%seo_description%', $post ),
			'startDate'           => $start,
			'endDate'             => $end,
			'eventStatus'         => '' !== $status ? 'https://schema.org/' . $status : '',
			'eventAttendanceMode' => 'https://schema.org/' . $modes[ $mode ],
			'location'            => count( $places ) > 1 ? $places : ( $places ? $places[0] : null ),
			'isPartOf'            => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage'    => array( '@id' => $url . '#webpage' ),
		);

		$price = self::v( $d, 'price', '', $post );
		$cur   = strtoupper( self::v( $d, 'currency', '', $post ) );
		if ( self::$raw ? ( '' !== $price || '' !== $cur ) : ( '' !== $price && ( self::tok( $price ) || ( is_numeric( $price ) && (float) $price >= 0 ) ) && '' !== $cur ) ) {
			$avail = self::v( $d, 'availability', '', $post );
			$avail = in_array( $avail, array( 'SoldOut', 'PreOrder' ), true ) ? $avail : 'InStock';
			$stock = self::v( $d, 'inventory_level', '', $post );
			$offer = array(
				'@type'         => 'Offer',
				'url'           => self::v( $d, 'ticket_url', '%url%', $post ),
				'price'         => $price,
				'priceCurrency' => $cur,
				'availability'  => 'https://schema.org/' . $avail,
				'validFrom'     => self::event_date( self::v( $d, 'valid_from', '', $post ) ),
			);
			if ( self::tok( $stock ) || ( preg_match( '/^\d+$/', $stock ) ) ) {
				$offer['inventoryLevel'] = array( '@type' => 'QuantitativeValue', 'value' => self::tok( $stock ) ? $stock : (int) $stock );
			}
			$node['offers'] = $offer;
		}

		$performer = self::v( $d, 'performer', '', $post );
		if ( '' !== $performer ) {
			$ptype = self::v( $d, 'performer_type', '', $post );
			$node['performer'] = array(
				'@type' => 'Organization' === $ptype ? 'Organization' : 'Person',
				'name'  => $performer,
				'url'   => self::v( $d, 'performer_url', '', $post ),
			);
		}

		$review = self::review_node( $d, $post );
		if ( $review ) {
			$node['review'] = $review;
		}
		return self::clean( $node );
	}

	private static function recipe( $d, $post, $n ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		$name = self::v( $d, 'name', '%seo_title%', $post );
		$ingr = self::lines( $d, 'ingredients', $post );

		// Instructions: one text field, or a list of steps (a recipe saved before this choice existed keeps its steps)
		$mode = self::v( $d, 'instruction_type', '', $post );
		if ( 'Single' !== $mode && 'HowToStep' !== $mode ) {
			$mode = ! empty( $d['steps'] ) && empty( $d['instructions'] ) ? 'HowToStep' : 'Single';
		}
		$steps = array();
		if ( 'HowToStep' === $mode ) {
			foreach ( self::rows( $d, 'steps', $post ) as $r ) {
				if ( '' === ( $r['text'] ?? '' ) && ! ( self::$raw && '' !== ( $r['name'] ?? '' ) ) ) {
					continue;
				}
				$steps[] = array(
					'@type' => 'HowToStep',
					'name'  => '' !== ( $r['name'] ?? '' ) ? $r['name'] : ( $r['text'] ?? '' ),
					'text'  => $r['text'] ?? '',
					'image' => self::image_node( $r['image'] ?? '', $post ),
				);
			}
		} else {
			$steps = self::v( $d, 'instructions', '', $post );
		}
		// a recipe needs a name and something to cook: without them nothing is output rather than wrong markup
		if ( ! self::$raw && ( '' === $name || ( ! $ingr && ! $steps ) ) ) {
			return null;
		}

		$prep  = self::iso_duration( self::v( $d, 'prep_time', '', $post ) );
		$cook  = self::iso_duration( self::v( $d, 'cook_time', '', $post ) );
		$total = self::iso_duration( self::v( $d, 'total_time', '', $post ) );
		if ( '' === $total && null !== self::duration_minutes( $prep ) && null !== self::duration_minutes( $cook ) ) {
			$sum   = self::duration_minutes( $prep ) + self::duration_minutes( $cook );
			$total = 'PT' . ( $sum >= 60 ? intdiv( $sum, 60 ) . 'H' : '' ) . ( $sum % 60 || $sum < 60 ? $sum % 60 . 'M' : '' );
		}

		$url  = get_permalink( $post );
		$aid  = (int) $post->post_author;
		$img  = self::v( $d, 'image', '%image%', $post );
		$cal  = self::v( $d, 'calories', '', $post );
		$node = array(
			'@type'              => 'Recipe',
			'@id'                => self::suffix_id( $post, 'recipe', $n ),
			'name'               => $name,
			'description'        => self::v( $d, 'description', '%seo_description%', $post ),
			'image'              => $img ? array( $img ) : null,
			'author'             => array(
				'@type' => 'Person',
				'@id'   => self::$raw ? '%author_id%' : home_url( '/#/schema/person/' . md5( (string) $aid ) ),
				'name'  => self::v( $d, 'author_name', '%author%', $post ),
			),
			'datePublished'      => get_post_time( 'c', false, $post ),
			'dateModified'       => get_post_modified_time( 'c', false, $post ),
			'prepTime'           => $prep,
			'cookTime'           => $cook,
			'totalTime'          => $total,
			'recipeYield'        => self::v( $d, 'yield', '', $post ),
			'recipeCategory'     => self::v( $d, 'category', '', $post ),
			'recipeCuisine'      => self::v( $d, 'cuisine', '', $post ),
			'keywords'           => self::v( $d, 'keywords', '', $post ),
			'nutrition'          => '' !== $cal ? array( '@type' => 'NutritionInformation', 'calories' => $cal ) : null,
			'recipeIngredient'   => $ingr,
			'recipeInstructions' => $steps,
			'isPartOf'           => array( '@id' => $url . '#webpage' ),
			'mainEntityOfPage'   => array( '@id' => $url . '#webpage' ),
		);
		if ( ! isset( $d['author_name'] ) || '' === trim( (string) $d['author_name'] ) ) {
			$node['author']['url'] = self::$raw ? '%author_url%' : get_author_posts_url( $aid );
		}
		if ( SFE_Settings::get( 'org_name' ) ) {
			$node['publisher'] = array( '@id' => home_url( '/#organization' ) );
		}
		$review = self::review_node( $d, $post );
		if ( $review ) {
			$node['review'] = $review;
		}

		// The recipe video: needs a name; the thumbnail is the recipe image and the upload date the post date when left empty
		$vname = self::v( $d, 'video_name', '', $post );
		$vurl  = self::v( $d, 'video_url', '', $post );
		$vfile = self::v( $d, 'video_content_url', '', $post );
		if ( '' !== $vname && ( '' !== $vurl || '' !== $vfile || self::$raw ) ) {
			$vthumb = self::v( $d, 'video_thumbnail', '', $post );
			$vthumb = '' !== $vthumb ? $vthumb : $img;
			$vdate  = self::v( $d, 'video_upload_date', '', $post );
			if ( ! self::tok( $vdate ) && ! preg_match( '/^\d{4}-\d{2}-\d{2}(?:[T ].*)?$/', $vdate ) ) {
				$vdate = (string) get_post_time( 'Y-m-d', false, $post );
			}
			$node['video'] = array(
				'@type'        => 'VideoObject',
				'name'         => $vname,
				'description'  => self::v( $d, 'video_description', '', $post ),
				'embedUrl'     => $vurl,
				'contentUrl'   => $vfile,
				'thumbnailUrl' => $vthumb ? array( $vthumb ) : null,
				'duration'     => self::iso_duration( self::v( $d, 'video_duration', '', $post ) ),
				'uploadDate'   => $vdate,
			);
		}
		return self::clean( $node );
	}
}

/**
 * A "virtual" archive with no database object of its own (date, search, post type archive).
 * It only carries what the variables need: %title%, %excerpt%, %url%.
 */
class SFE_Archive {

	public $key;
	public $url;
	public $title;
	public $description;

	public function __construct( $key, $url, $title, $description = '' ) {
		$this->key         = $key;
		$this->url         = $url;
		$this->title       = $title;
		$this->description = $description;
	}

	/**
	 * Context for a global archive key.
	 * $live = true  : built from the current front-end query
	 * $live = false : a sample, used by the editor's Code Validation preview
	 *
	 * @return SFE_Archive|WP_User|null (author archives use the WP_User)
	 */
	public static function for_key( $key, $live = false ) {
		if ( 'author' === $key ) {
			if ( $live ) {
				$u = get_queried_object();
				return $u instanceof WP_User ? $u : null;
			}
			$u = wp_get_current_user();
			return $u && $u->ID ? $u : null;
		}

		if ( 'date' === $key ) {
			if ( $live ) {
				if ( is_day() ) {
					$url = get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
				} elseif ( is_month() ) {
					$url = get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
				} else {
					$url = get_year_link( get_query_var( 'year' ) );
				}
				return new self( 'date', $url, wp_strip_all_tags( get_the_archive_title() ), '' );
			}
			return new self( 'date', get_month_link( (int) gmdate( 'Y' ), (int) gmdate( 'n' ) ), 'Month: ' . gmdate( 'F Y' ), '' );
		}

		if ( 'search' === $key ) {
			$term = $live ? get_search_query( false ) : 'example';
			/* translators: %s: search query */
			return new self( 'search', get_search_link( $term ), sprintf( 'Search results for "%s"', $term ), '' );
		}

		if ( 'blog' === $key ) {
			$pid = (int) get_option( 'page_for_posts' );
			if ( $pid && 'publish' === get_post_status( $pid ) ) {
				return new self( 'blog', (string) get_permalink( $pid ), wp_strip_all_tags( get_the_title( $pid ) ), '' );
			}
			return new self( 'blog', home_url( '/blog/' ), 'Blog', '' );
		}

		if ( 0 === strpos( $key, 'pt_' ) ) {
			$obj = get_post_type_object( substr( $key, 3 ) );
			if ( ! $obj ) {
				return null;
			}
			$url = get_post_type_archive_link( $obj->name );
			return $url ? new self( $key, $url, (string) $obj->labels->name, (string) $obj->description ) : null;
		}
		return null;
	}
}
