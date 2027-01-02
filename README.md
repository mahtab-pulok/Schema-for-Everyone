# Schema for Everyone

**A complete JSON-LD schema manager for WordPress.** Add multiple schemas to any page, post, product, category or archive from one popup, auto-fill the fields from page data, set Global Schemas with Display Conditions, and validate the generated code before it goes live.

**Version:** 1.67.11 | **Requires:** WordPress 5.8+ and PHP 7.4+ | **License:** GPL-2.0-or-later | **Author:** Mahtab Pulok

---

## Why this plugin

Most schema plugins make you choose one schema per page, or hide the generated code. Schema for Everyone is built around a different idea: schema is data you should be able to see, combine and control.

- Put **as many schemas as you need** on one page (for example Article + FAQPage + BreadcrumbList).
- Everything is printed as **one connected JSON-LD `@graph`** in the page head. Organization, WebSite, WebPage and Author are shared between schemas and never repeated.
- Fields **fill themselves** from the page (title, excerpt, image, author, SEO title and description, WooCommerce price and rating) and update when the page is edited.
- Every form has a **Code Validation** tab with the generated JSON-LD and one-click links to Google's Rich Results Test and the Schema.org Validator.
- **Nothing broken is printed.** If a schema is missing the data it needs (for example an Event without a start date), it is left out instead of outputting invalid markup.

---

## Features

### Schema Generator
- One popup (the **Schema Generator**) on posts, pages, products, categories, tags, authors and archives.
- A **Schema in Use** list shows what is on the page. Every schema can be edited or deleted.
- Works in the editor you already use:
  - **Gutenberg**: sidebar panel
  - **Classic editor**: meta box
  - **Elementor**: Page Settings > Schema for Everyone
  - The same screen is used on category, tag and author edit pages.

### Built-in schema types (32)
Article (Article, Blog Post, News Article), Product, Product Group, EDD Product, QAPage, Podcast Episode, CollectionPage, WebSite, AboutPage, ContactPage, FAQPage, HowTo, Review, SoftwareApplication, VideoObject, Event, Recipe, Service, Music, Book, Job Posting, Course, LocalBusiness, ItemList, BreadcrumbList, SiteNavigationElement, FactCheck, Movie, Carousel, Dataset, Person, Person or Organization, plus **Custom Schema** where you paste your own JSON-LD.

### AboutPage and ContactPage
Choose your About page and your Contact page in **Settings > Defaults** (About Page / Contact Page). The chosen page gets the AboutPage or ContactPage schema with its name, description and image. Both are a kind of WebPage, so they replace the normal WebPage node of that page instead of adding a second one.

### Auto-filled fields and variables
Type a variable in any field and it is replaced with real page data when the page loads.

- `%title%`, `%excerpt%`, `%image%`, `%author%`, `%url%`
- `%seo_title%` and `%seo_description%` (SEO title and meta description, with a fallback to the page title and excerpt)
- Dates, categories, tags, terms, page numbers, Organization details
- `%customfield(name)%` reads a custom field of the page in any schema field

The full list is in the **Variables List** tab.

### Global Schema and Display Conditions
Create a schema once and show it on many pages.

- Rules: **Include**, **Exclude**, **Insert** and **Custom** (match on Page URL, Page Title or Slug, with 12 operators including Regex).
- **Insert** adds extra properties to the Organization, WebSite, WebPage or Author node instead of creating a new node.
- A more specific rule wins over "Entire site"; at the same level, Exclude wins over Include.

### Archives
Schema for categories, tags, product categories, author archives, date archives, the search results page, your blog page (Post Archive) and post type archives such as `/shop/`.

- **Set the default per archive** in Settings, and override it on each category / tag / author edit screen.
- The **Posts page** (Settings > Reading) and the **WooCommerce Shop page** are shown on the site as archives. Their edit screen shows the defaults from Settings > Other Archives, and schemas you add on the page itself stay on that page (the same model as author archive and author profile).

### ItemList: automatic on archives and on pages with a grid
- On **archive, category and shop pages** the ItemList lists the posts or products of the main query, in order, with the page offset, and the featured image.
- On a **single page or post** you can type the items by hand. If you leave the items empty, the plugin lists the posts or products that a grid inside the page content shows (a WooCommerce `[products]` block, an Elementor or Gutenberg posts grid). Menus, sidebars, footers and related-product blocks are not counted.
- If a single page has no such grid, **no ItemList is output**.

### Schema Conflict Handle
On by default. If another plugin, your theme or a script already outputs the same schema type, only one copy is kept so the page has no duplicate schema. It can be switched off in Settings > Conflict Settings.

### Custom Schema Templates
Save your Custom JSON-LD under a name and reuse it from the Schema Generator on any page. Up to 100 templates, with search, rename, edit and delete.

### Advanced Editor
In any schema form, switch to the **Advanced Editor** to see every property as a tree. Add, duplicate or delete properties and property groups, for example an extra property the standard form does not have. In a Global Schema the editor starts from a sample page and turns page values back into variables.

### Local business
Fill in the **Local SEO** tab once (business type, address, opening hours in 12 or 24 hour format). These are the defaults of the LocalBusiness schema, in both the Standard and the Advanced editor.

### WooCommerce, EDD and bbPress
- WooCommerce price, SKU, currency and rating are filled in for products. Variable products and product reviews are supported, and Product Group is available for variable products.
- Easy Digital Downloads products have their own type.
- bbPress topics can be output as QAPage, with the replies of the topic as answers.

### Import / Export / Reset
Back up the plugin's data to a `.json` file, move it to another site, or return the plugin to a fresh-install state. Posts, terms and authors are matched by slug on import.

---

## Requirements

| | |
|---|---|
| WordPress | 5.8 or newer |
| PHP | 7.4 or newer |

---

## Installation

1. Download the latest `schema-for-everyone-v<version>.zip` from the Releases page: https://github.com/mahtab-pulok/Schema-for-Everyone/releases
2. In WordPress go to **Plugins > Add New > Upload Plugin**, choose the zip and click **Install Now**.
3. Click **Activate**.
4. Open **Settings > Schema for Everyone** to set the defaults, the Organization and WebSite details, and the archive schemas.

Or upload the `schema-for-everyone` folder to `wp-content/plugins/` by FTP and activate it from the Plugins screen.

To work from the source instead:

```
git clone https://github.com/mahtab-pulok/Schema-for-Everyone.git
```

Copy the plugin folder (the one that contains `schema-for-everyone.php`) into `wp-content/plugins/`.

---

## Quick start

1. **Settings > Schema for Everyone > Defaults**: choose the default schema type for each post type, and pick your About and Contact pages. New and untouched content gets the defaults automatically.
2. **Organization** and **WebSite** tabs: fill in your site details once; they are shared by every page.
3. Edit any page or post and open the **Schema for Everyone** panel. Click **Schema Generator**, pick a type, check the auto-filled fields and click **Save for this Post**.
4. Open the **Code Validation** tab to copy the JSON-LD or test it with Google's Rich Results Test.

---

## Settings overview

| Tab | What it does |
|---|---|
| **Settings** | Defaults per post type, Archives, Other Archives, Conflict Settings, Organization, Local SEO, WebSite |
| **Global Schema** | Schemas shown on many pages by Display Conditions |
| **Available Schema Types** | All types the Schema Generator offers |
| **Custom Schema Templates** | Saved Custom JSON-LD, ready to reuse |
| **Variables List** | Every `%variable%` you can use |
| **Import/Export** | Backup, restore, reset, and the "delete data on uninstall" option |
| **Info** | Feature notes and things to keep in mind |

---

## Good to know

- **Cache:** schema is part of the page HTML. If you use a cache plugin or a CDN, purge the cache after you change any schema or setting.
- **Other SEO plugins:** if another SEO plugin also outputs schema, turn its schema output off. Schema Conflict Handle removes same-type duplicates, but one source per type is always cleaner.
- **Valid is not the same as a rich result.** Test important pages with the Rich Results Test (https://search.google.com/test/rich-results). Markup must match what visitors can see on the page. Google shows FAQ rich results only for a limited set of sites and no longer shows HowTo rich results, but the markup is still valid.
- **Uninstall:** deleting the plugin keeps your saved data by default. For a clean removal, tick "Delete all plugin data when the plugin is deleted" in Import/Export before you delete it.
- **Required data:** a schema without the data it needs is left out. For example an Event needs a name, a start date and a location; a Recipe needs a name and at least one ingredient or step; a FAQPage needs at least one complete question and answer.

---

## For developers

### Where data is stored

| Storage | Content |
|---|---|
| `_sfe_schemas` (post / term / user meta) | Schemas saved on one post, term or user |
| `_sfe_global_off` (meta) | Global Schemas switched off on one post, term or user |
| `sfe_settings` (option) | Settings |
| `sfe_archive_schemas` (option) | Schemas of archives (author, date, search, blog page, shop and so on) |
| `sfe_global_schemas` (option) | Global Schemas |
| `sfe_custom_templates` (option) | Custom Schema Templates |
| `sfe_archive_global_off` (option) | Global Schemas switched off on an archive |

### Filters

| Filter | Purpose |
|---|---|
| `sfe_schema_graph` | Change the final `@graph` array before it is printed |
| `sfe_supported_post_types` | Add or remove post types the plugin supports |
| `sfe_supported_taxonomies` | Add or remove supported taxonomies |
| `sfe_supported_archives` | Add or remove supported archive types |
| `sfe_detect_page_grid` | Return `false` to switch off the automatic item grid detection on single pages |
| `sfe_grid_items` | Change the ListItems found for a grid on a single page |
| `sfe_product_variants_max` | Maximum number of product variants in the output (default 100) |
| `sfe_product_reviews_max` | Maximum number of WooCommerce reviews in the output (default 20) |
| `sfe_qapage_answers_max` | Maximum number of answers in a QAPage (default 100) |
| `sfe_customfield_allowed` | Allow `%customfield()%` to read a custom field whose name starts with `_` |
| `sfe_separator` | Change the title separator variable (default `-`) |

Example: add one extra node to every graph.

```php
add_filter( 'sfe_schema_graph', function ( $graph ) {
	$graph[] = array(
		'@type' => 'Thing',
		'@id'   => home_url( '/#example' ),
		'name'  => 'Example',
	);
	return $graph;
} );
```

### REST API

Namespace `sfe/v1`. The editor screens use these routes, and they follow WordPress capabilities (editing a post needs the right to edit it; Settings and Global Schema need Settings access).

| Route | Use |
|---|---|
| `/<kind>/<id>` | Read and save the schemas of one object. `<kind>` is `post`, `term`, `user` or `archive` |
| `/<kind>/<id>/globals` | Global Schemas switched on or off for that object |
| `/global` | Global Schemas |
| `/ctemplates` and `/ctemplates/<id>` | Custom Schema Templates |
| `/lookup` | Lookup used by the Display Conditions |
| `/preview` | Generated JSON-LD for the Code Validation tab |

### Structure

```
schema-for-everyone/
|-- schema-for-everyone.php      plugin header and loader
|-- uninstall.php                removes data only if the option is ticked
|-- assets/                      admin and editor JS / CSS
`-- includes/
    |-- class-sfe-settings.php   settings screen and defaults
    |-- class-sfe-templates.php  schema types, fields, builders, variables
    |-- class-sfe-global.php     Global Schema and Display Conditions
    |-- class-sfe-grid.php       item grids inside single pages (ItemList)
    |-- class-sfe-ctemplates.php Custom Schema Templates
    |-- class-sfe-rest.php       REST API
    |-- class-sfe-output.php     builds and prints the JSON-LD graph, conflict handling
    |-- class-sfe-editors.php    Gutenberg, Classic and Elementor integration
    `-- class-sfe-tools.php      import, export, reset
```

---

## License

GPL-2.0-or-later. See the plugin header for details.

Repository: https://github.com/mahtab-pulok/Schema-for-Everyone
Issues and bug reports: https://github.com/mahtab-pulok/Schema-for-Everyone/issues
