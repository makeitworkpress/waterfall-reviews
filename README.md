# Waterfall Reviews

Waterfall Reviews adds a review post type to the [Waterfall theme](https://github.com/makeitworkpress/waterfall). Reviews can have an overall rating, ratings per criteria, visitor ratings, custom properties, prices from several suppliers, advantages and disadvantages. The plugin adds these to the single review and archive templates of the theme, and provides a filter, charts and comparison tables. Its components are available as Gutenberg blocks, shortcodes, widgets and Elementor widgets.

- **Version:** 0.3.1
- **Text domain:** `wfr`
- **License:** GPL-3.0

## Table of contents

- [Requirements](#requirements)
- [Installation and updates](#installation-and-updates)
- [Features](#features)
- [Gutenberg blocks](#gutenberg-blocks)
- [Block themes](#block-themes)
- [Shortcodes](#shortcodes)
- [Widgets](#widgets)
- [Settings](#settings)
- [Developers](#developers)
- [Development](#development)
- [Documentation](#documentation)
- [Changelog](#changelog)
- [About](#about)

## Requirements

- The [Waterfall theme](https://github.com/makeitworkpress/waterfall), or a child theme of it, must be active. Without it, the plugin stays inactive and shows an admin notice to users who can activate plugins.
- **PHP 8.1** or higher (`Requires PHP` in the plugin header).
- **WordPress:** the plugin header sets no minimum version. The current Waterfall theme requires WordPress 6.9.
- Optional: [Elementor](https://wordpress.org/plugins/elementor/) for the Elementor widgets, and [ElasticPress](https://wordpress.org/plugins/elasticpress/) for the integration described under [ElasticPress](#elasticpress).

## Installation and updates

1. Install and activate the Waterfall theme.
2. Download the latest release of this repository, make sure the plugin folder is named `waterfall-reviews`, and upload it under Plugins > Add New Plugin > Upload Plugin, or place it in `wp-content/plugins/waterfall-reviews`.
3. Activate the plugin.
4. If review URLs return a 404 error, save the permalinks once under Settings > Permalinks.

The plugin includes [WP Updater](https://github.com/makeitworkpress/wp-updater) (`vendor/makeitworkpress/wp-updater`). It checks the tags of `https://github.com/makeitworkpress/waterfall-reviews` and offers a new version in the WordPress updates screen when a tag is newer than the installed version. The update check runs while the plugin is active, also when the Waterfall theme is not. The folder must be named `waterfall-reviews` for updates to be recognized.

## Features

### Post type and taxonomies

| Name | Type | Slug | Notes |
| --- | --- | --- | --- |
| `reviews` | Post type | `reviews` | Has an archive. Supports title, editor, author, thumbnail, comments and custom fields. Available in the REST API. |
| `reviews_category` | Taxonomy | `reviews/category` | Hierarchical. Shown as admin column and in the REST API. |
| `reviews_tag` | Taxonomy | `reviews/tag` | Not hierarchical. Shown as admin column and in the REST API. |

### Review fields

Reviews have a **Review Settings** meta box with these tabs:

- **General**: overall rating, visitor rating (when visitor ratings are enabled), an option to disable the automatic rating calculation for this review (when the calculation is automatic), summary, name of the reviewed product, advantages, disadvantages, *Manual Templating* (removes the default review elements from the content, for use with page builders) and an option to hide the properties table.
- **Prices**: price prefix (such as "From"), currency (overrides the general currency), price unit (such as "per month"), the best price, a list of prices and an optional list of plans. Each price has an amount, an optional affiliate URL, supplier name and button text, and can be marked as the best price. Each plan has a unique name, a price and an optional description.
- **Media**: additional images (shown in a slider in the title section), a logo (can be used instead of the featured image in overviews) and a video URL.
- **Relations**: similar reviews and related reviews. Related reviews replace the general related posts of the theme.
- **One tab per rating criteria**: the rating for the criteria, the average visitor rating for the criteria (when visitor ratings are enabled) and the custom attributes of the criteria.
- **Properties**: the custom properties defined in the theme settings.

Properties and criteria attributes can be a text input, number, textarea, select or checkboxes. A repeatable property or attribute holds several values, each linked to one of the plans of the review, with an optional custom name and price.

**Best price.** When a review is saved, the `price` field is set to the price marked as best price. Without a marked price, the lowest price is used.

**Meta keys.** Properties are stored under their key, or under the sanitized name with the suffix `_property`. Criteria attributes are stored under their key, or under `{name}_{criteria}_attribute`. Criteria ratings are stored as `{criteria}_rating`.

### Ratings

The overall rating is calculated in one of three ways (*Rating Calculation* in the theme settings):

- **Manual**: the editor enters the overall rating.
- **Automatic**: when a review is saved, the overall rating is the weighted average of the criteria ratings. Each criteria has a weight (1 to 10, default 1). Criteria without a rating are skipped. The calculation can be disabled per review.
- **Visitors**: the overall rating and the criteria ratings are the averages of the visitor ratings.

Ratings are stored with one decimal. The maximum rating is set in the theme settings (default 5). Ratings are displayed as stars, bars, circles, numbers, smileys or percentages.

### Visitor ratings

When *Enable Visitor Ratings* is on, the comment form of a review gets a range slider (1 to the maximum rating) for the overall rating and one for each criteria. An optional checkbox lets visitors reply without rating; its label is set in the customizer, and an empty label hides it.

The visitor ratings of a review are recalculated from scratch when one of its comments is approved, unapproved, spammed, trashed, deleted or edited:

- Only approved comments are counted. Comments posted as reply only, and ratings below 1, are skipped.
- Ratings above the maximum are capped at the maximum.
- The average is rounded to one decimal and stored as `visitors_rating`, and per criteria as `visitors_rating_{criteria}`. Without ratings, these fields are removed.

The visitor rating can affect the overall rating (*Combine Visitor and Review Ratings*):

- **Disable visitor influence**: no effect.
- **Influence overall rating**: overall rating = (editor rating + visitor rating × weight) / (1 + weight), where weight is the *Visitors Rating Weight* (0.1 to 10, default 1). The editor rating is stored separately (`_wfr_rating_base`), so the visitor rating is not added again on every save.
- **Act as a criteria**: with automatic calculation, the visitor rating is added as an extra criteria, with the *Visitors Rating Weight* as its weight.

The rating of each comment is shown above the comment text.

### Single reviews

The plugin uses the hooks of the Waterfall theme to add elements to single reviews. Each element is turned on or off in the customizer:

- Title section: media slider, overall rating, visitor rating, criteria ratings and prices (optionally with the best price on top).
- Before the content: rating, summary with advantages and disadvantages, prices and the properties table.
- After the content: rating, summary, prices and the properties table, followed by a section with the similar reviews selected for the review.
- Above the comments: the average visitor ratings.
- Related reviews: price, rating, summary and the logo as image.

With *Manual Templating* enabled on a review, the elements before and after the content are left out, so the content can be built with blocks or Elementor.

### Archives

Review archives and category archives use the reviews component, with the price, rating, summary and logo options from the customizer.

- **Filter**: add the Filter widget, block or Elementor widget next to a list of reviews. It filters by search term, category, minimum rating and price range, and sorts the results. Results load over AJAX, either directly on change or after pressing the filter button. The filter updates the list of reviews with the same target ID (default `wfr-reviews-component`, which is also the ID of the archive list).
- **Sorting**: by date, price, rating, title, value (price against rating) and, with visitor ratings enabled, visitor rating, each ascending or descending. When sorting by price, rating or visitor rating, reviews without that value are listed last. Sorting by value only includes reviews that have both a price and a rating.
- **Pagination**: after filtering, the pagination links load the requested page of filtered results over AJAX, so the filter is kept. Lists with infinite scroll append the next page.
- **Compare tab**: when enabled in the customizer, the archive gets a *List* and a *Compare* tab. The Compare tab has a chart, where visitors choose the data to show, and a comparison table, where visitors select the reviews to compare. The tab can be limited to category archives and can show price-weighted values. On a category or tag archive, the chart and table only use reviews from that term.

**Price-weighted values** divide a value by the price of the review. They are available for number properties and attributes with *Weighted Values* enabled.

**Charts** use the bundled Chart.js 2.9.4 and show horizontal bar charts. The data can be the price, the overall rating, the criteria ratings, and number properties and attributes. Chart data includes up to 500 published reviews without a password and is cached in the object cache.

### Structured data

`Views\Schema` adds the reviewed item as schema.org JSON-LD to single reviews, following the guidelines of Google for review snippets, product snippets and pros and cons. The item is added to the JSON-LD graph of the Waterfall theme (see the Structured data section of WP Components), as the `mainEntity` of the webpage. Without that graph, it is printed as a separate script in the footer.

- The type of the item is chosen under *Rating Scheme*: `Product`, `Book`, `Movie`, `Game` or `CreativeWork`. *Article* and *Blog Post* describe the page itself rather than the reviewed item, so the item is a `CreativeWork` for these. The item has a `name` (the *Product Reviewed*, or the title), an `image` (the featured image and the logo) and a `description` (the summary, or the excerpt).
- The `review` of the editor has the `reviewRating` (`ratingValue`, `bestRating` as the maximum rating, `worstRating`), the `author`, the publisher, `datePublished` and `dateModified`, and the advantages and disadvantages as `positiveNotes` and `negativeNotes`. When visitors influence the overall rating, the rating of the editor without that influence is used. When only visitors rate (*Rating Calculation*), the review has no rating of its own. A review without a rating, advantages and disadvantages is left out.
- With visitor ratings, the average visitor rating is added as an `AggregateRating` with the `ratingCount`: the approved comments with a rating, as counted for the average.
- The prices are added as an `Offer`, or as an `AggregateOffer` with the lowest and highest price when there are several, with the supplier as seller and `priceCurrency` as an ISO 4217 code. The currency is converted with `wfr_get_currency_code()`: three-letter codes are used as they are, and common symbols (such as `€`, `$`, `£` and `R$`) are mapped to their code. Unknown currencies are left out. Mappings are added or changed with the `wfr_currency_codes` filter.

There is no output for password protected reviews, or when reviews are excluded from structured data in the theme settings. Change or remove the data with the `wfr_review_schema` filter, for example when an SEO plugin already adds review markup.

The theme describes the page itself: a `WebPage`, an `Article` with the *Article* scheme, or a `BlogPosting` with the *Blog Post* scheme. Ratings, prices, summaries and comments don't add structured data of their own, so the review is not described twice. Lists of reviews, such as archives, are described as a list (`ItemList`) of the reviews, without ratings or prices: rich results for reviews are only shown for pages about a single item, so archives do not get review data. No microdata is used. The `schema` attribute of the prices, rating and summary blocks and widgets is deprecated and has no effect.

### ElasticPress

- The `filter_reviews` AJAX action sets `ep_integrate`, so ElasticPress handles the query when it is active. Searches cover the title, content, excerpt, categories and the meta fields `advantages`, `disadvantages`, `reviewed_item` and `summary`.
- The Similar widget, with *Instead of Similar, load Related Reviews* enabled, uses `ep_find_related()` when it exists. Otherwise, it shows reviews that share a term with the current review.

## Gutenberg blocks

All blocks are in the *Waterfall Reviews* category, are rendered on the server, and support wide and full alignment and the styles of the block editor (see [Styles of blocks](#styles-of-blocks)). Blocks that display a single review use the current post when no ID is set, and only show reviews the current user may read.

| Block | Purpose | Main attributes |
| --- | --- | --- |
| `wfr/charts` | A chart of review data, optionally with a data selector. | `meta`, `form`, `groups`, `categories`, `tags`, `include`, `weight`, `label`, `select`, `normal`, `weighted`, `id` |
| `wfr/filter` | A filter for a list of reviews on the same page. | `target`, `category`, `instant`, `search`, `search_placeholder`, `sort`, `price`, `rating`, `taxonomy`, `label`, and a label for each field |
| `wfr/prices` | The prices of a review, with buttons to suppliers. | `id`, `best`, `single`, `button`, `button_label`, `names` (`schema` is deprecated) |
| `wfr/rating` | The overall, visitor or criteria ratings of a review. | `id`, `source` (`overall`, `users`, `criteria`), `criteria`, `names`, `display_style` (`style` in shortcodes and widgets), `nothing` (`schema` is deprecated) |
| `wfr/reviews` | A grid or list of reviews. | `inherit` (use the main query on review archives, default false), `number` (1 to 100, default 3), `offset`, `sort`, `categories`, `tags`, `include`, `exclude`, `pagination`, `view`, `grid`, `title`, `height`, `target`, `button`, `excerpt`, `price`, `price_button`, `rating`, `summary`, `image`, `featured` (`standard`, `logo`), `image_enlarge`, `image_float`, `image_size` |
| `wfr/summary` | The summary, advantages and disadvantages of a review. | `id`, `summary`, `details`, `advantages_title`, `disadvantages_title` (`schema` is deprecated) |
| `wfr/tables` | The properties and attributes of one or more reviews in a (comparison) table. | `reviews`, `categories`, `tags`, `groups`, `properties`, `attributes`, `form`, `label`, `load`, `price`, `price_label`, `title`, `view` (`table`, `tabs`), `weight` |

The attributes and their defaults are defined in the `get_atts()` method of each component in `classes/views/components/`.

### Styles of blocks

Blocks have the styles of the block editor: text, background and link colors (with the palette and gradients of the theme), a background image, typography, margin, padding and borders. Set them for a single block under Styles in the block settings, or for all blocks of a type under Styles, Blocks in the site editor.

Under *Part Styles*, every block has styles for its parts, such as the title, text, price or button of the items in a list. Each part opens a popover with the styles it supports: text color, background (a color or gradient), typography (font, size, appearance, line height, letter spacing, letter case and decoration), border color and radius, and padding. The colors, gradients, fonts and font sizes are those of the theme. Hover and active states, such as buttons on hover, are parts of their own.

| Block | Parts |
| --- | --- |
| `wfr/charts` | Labels, Data Selector, Buttons, Buttons on Hover, Active Button, Chart Background, Chart Bars, Chart Text |
| `wfr/filter` | Fields, Labels, Inputs, Rating Slider, Rating Value, Button, Button on Hover |
| `wfr/prices` | Prices, Best Price, Names, Values, Numbers, Currency, Prefix and Unit, Buttons, Buttons on Hover |
| `wfr/rating` | Rating Names, Overall Rating Name, Criteria and Visitor Rating Names, Stars and Smileys, Numbers and Percentages, Bars, Bar Backgrounds, Circles, Text Without Ratings |
| `wfr/reviews` | Items, Images, Titles, Titles on Hover, Text, Buttons, Buttons on Hover, Pagination, Current Page, Rating, Rating Bars, Summary, Prices, Price Numbers, Price Buttons, Price Buttons on Hover |
| `wfr/summary` | Summary, Advantages and Disadvantages, Columns, Titles, Advantages, Disadvantages, Advantages Icons, Disadvantages Icons |
| `wfr/tables` | Form Labels, Form Fields, Tabs, Tabs on Hover, Active Tab, Table, Headers, Review Titles, Group Labels, Cells, Rating, Prices |

The chart is drawn in a canvas, so the colors and font of *Chart Bars* and *Chart Text* are set as css custom properties, which the chart script reads. The parts of a block are defined by `Component::get_parts()`, with a css selector and the styles they support. The styles are stored in the `styles` attribute of the block, as `part => [style => value]`, and the Part Styles of WP Components (part of the Waterfall theme, version 4.0 and higher) turn them into css for a class that is unique for these styles (`wpc-parts-{hash}`). This css is printed in the head of block themes or in the footer of other themes, and included in the previews of the block editor. Values are validated: colors and gradients have a strict format, and other values are checked with `safecss_filter_attr()`.

The `style` attribute of blocks holds the block supports of WordPress, so the display style of the rating is the `display_style` attribute in blocks (`Component::BLOCK_ALIASES`). Blocks saved with a `style` such as `bars` keep working, and are converted when they are edited. Shortcodes, widgets and Elementor widgets still use `style`.

## Block themes

When Waterfall runs as a block theme (Block Theme under the theme settings, General), the plugin adds block templates for reviews. They follow the default lay-out of reviews in the classic theme, and can be changed in the site editor, under Appearance, Editor, Templates.

| Template | Used for | Contents |
| --- | --- | --- |
| Single Review (`single-reviews`) | Single reviews | Title, featured image and prices, then the rating, summary and content, then the comments. |
| Reviews Archive (`archive-reviews`) | The review archive | The archive title and the reviews of the archive (`wfr/reviews` with `inherit`), with pagination. |
| Review Category Archive (`taxonomy-reviews_category`), Review Tag Archive (`taxonomy-reviews_tag`) | Review categories and tags | As the reviews archive. |

The templates are in `templates/blocks/` and are registered with `register_block_template()`. Templates and template parts of the theme or a child theme with the same name take precedence, and changes made in the site editor are saved by WordPress.

- **Customizer:** block themes don't use the customizer, so the plugin does not add its customizer settings there, and the saved settings are not applied. The views use the defaults of the settings instead, such as for the elements of the reviews archive. The saved settings are kept, and apply again when the classic theme is used.
- **Manual editing:** blocks with the class `wfr-automatic`, such as the rating and summary in the Single Review template, are not displayed for reviews with *Manual Templating* enabled.
- **Theme hooks:** the hooks of the classic theme, such as `waterfall_before_reviews_content`, are not used by block templates. Add the blocks of the plugin to the templates instead.

## Shortcodes

The shortcodes use the same components as the blocks. Lists of IDs or keys are separated by commas.

### `[wfr_charts]`

| Attribute | Default | Description |
| --- | --- | --- |
| `meta` | | The data loaded by default, such as `price`, `rating` or a criteria rating (`{criteria}_rating`). |
| `label` | | Label of the data selector. The selector is only shown when a label is set. |
| `select` | `Select data` | Text of the empty option in the selector. |
| `groups` | | Limits the selector to these groups: `general`, `rating`, `properties` or criteria keys. |
| `categories` | | Review category IDs. |
| `tags` | | Review tag IDs. |
| `include` | | Review IDs. |
| `weight` | `false` | Allows switching to price-weighted values. |
| `normal` | `Normal Values` | Label of the button for normal values. |
| `weighted` | `Price Weighted Values` | Label of the button for price-weighted values. |
| `id` | `wfr_chart_data` | ID of the chart. |

```
[wfr_charts meta="rating" label="Compare by" groups="general,rating"]
[wfr_charts meta="price" categories="12" weight="true"]
```

### `[wfr_reviews]`

The defaults of the shortcode differ from those of the block.

| Attribute | Default | Description |
| --- | --- | --- |
| `number` | `10` | Number of reviews (1 to 100). |
| `offset` | `0` | Number of reviews to skip. |
| `sort` | `rating_desc` | `date_asc`, `date_desc`, `price_asc`, `price_desc`, `rating_asc`, `rating_desc`, `title_asc`, `title_desc`, `value_asc`, `value_desc`, `visitor_rating_asc` or `visitor_rating_desc`. |
| `categories` | | Review category IDs. |
| `tags` | | Review tag IDs. |
| `include` | | Only these review IDs. |
| `exclude` | | Leaves out these review IDs. |
| `pagination` | `false` | Shows numbered pagination. |
| `view` | `list` | The display style, as offered by the theme (such as `grid` or `list`). |
| `grid` | `full` | The number of columns, as offered by the theme (such as `half` or `third`). |
| `title` | `h3` | Heading tag of the titles: `h2`, `h3`, `h4` or `h5`. |
| `height` | `0` | Minimum height of each review in pixels (0 to 2000). `0` uses the archive height from the customizer. |
| `target` | `wfr-reviews-component` | ID that a filter can target. |
| `button` | | Label of a button to the review. Hidden when empty. |
| `excerpt` | `false` | Shows the excerpt. |
| `price` | `true` | Shows the price. |
| `price_button` | | Label of a button to the supplier. Hidden when empty. |
| `rating` | `true` | Shows the rating. |
| `summary` | `false` | Shows the summary. |
| `image` | `true` | Shows an image. |
| `featured` | `logo` | `standard` (featured image) or `logo` (logo from the review media). |
| `image_enlarge` | `true` | Enlarges the image on hover. |
| `image_float` | `left` | Image position, as offered by the theme. |
| `image_size` | `thumbnail` | Image size. |

```
[wfr_reviews number="5" sort="price_asc" categories="12" view="grid" grid="third" featured="standard"]
[wfr_reviews include="34,56,78" price_button="Visit shop"]
```

### `[wfr_tables]`

| Attribute | Default | Description |
| --- | --- | --- |
| `reviews` | | Review IDs to show. |
| `categories` | | Review category IDs. |
| `tags` | | Review tag IDs. |
| `groups` | | Limits the table to these groups: `general`, `properties` or criteria keys. |
| `properties` | | Limits the table to these property keys. |
| `attributes` | | Limits the table to these criteria attribute keys. |
| `label` | | Label of a form where visitors select the reviews to compare. The form is only shown when a label is set. |
| `load` | `true` | Loads the table directly. Without `reviews`, `categories` or `tags`, this loads all reviews. |
| `price` | `Get` | Label of the button to the supplier. Use `false` or an empty value to hide it. |
| `title` | `true` | Shows the titles of the reviews. |
| `view` | `table` | `table` or `tabs`. |
| `weight` | `false` | Shows price-weighted values. |

```
[wfr_tables reviews="34,56" groups="general,properties"]
[wfr_tables categories="12" label="Select reviews to compare" load="false"]
```

## Widgets

### Classic widgets

| Widget | Description | Settings |
| --- | --- | --- |
| Waterfall Reviews Filter | A filter for review archives. | Title; search, sorting, price, rating and category fields, each with a label; search placeholder; instant filter; button label; only display in a certain category. On a category archive, it filters within that category. |
| Waterfall Reviews Prices | The prices of the current review. | Title, rating, summary, best price on top, buttons to suppliers, button label, supplier names, fixed position. |
| Waterfall Reviews Similar | Similar or related reviews of the current review. | Title, number, related instead of similar, button and its label, excerpt, enlarge image, logo or featured image, prices and button text, rating, summary, display style. |

### Elementor widgets

With Elementor active, these widgets are available in the *Waterfall* category: Review Charts, Reviews Filter, Review Prices, Review Rating, Reviews, Review Summary and Review Tables. Their settings match the attributes of the blocks.

The Reviews widget also has a color control for the titles. In the Elementor editor and the block editor, the scripts for charts, tables and filters are loaded, so previews behave as on the front-end.

When an Elementor theme builder template is assigned to single reviews or review archives, the related review settings are removed from the customizer.

## Settings

### Theme settings

The plugin adds three tabs to the Waterfall theme settings (Waterfall in the admin menu):

- **Review Settings**: rating style, rating scheme (schema.org type), maximum rating (default 5), review currency (default `$`), rating calculation, visitor ratings, the influence of visitor ratings and the visitors rating weight.
- **Review Criteria**: the rating criteria, each with a name, an optional unique key, a weight and a description. For each criteria, custom attributes can be added, each with a name, key, field type, values (for selects and checkboxes, separated by commas, with `key:Label` for a fixed key), *Weighted Values* (for numbers) and *Repeatable*.
- **Review Properties**: the general properties of reviews, with the same settings as attributes.

Keys are derived from the name when no key is set. Changing a key, or renaming an item without a key, disconnects the values already saved on reviews. The admin script fills in an empty key field from the name.

### Customizer

- **Layout > Reviews**: the elements in the title section, before and after the content, the advantages and disadvantages titles, the price button label, related reviews, the similar reviews section (title, number, style, columns, height, image, button, price, rating, summary) and, with visitor ratings enabled, the visitor rating settings.
- **Layout > Reviews Archives**: the compare tab (enable, category archives only, weighted comparisons), the featured image (standard or logo), price, price button, rating and summary.
- **Typography > Reviews**: overall rating, best price, review summary, and advantages and disadvantages titles.
- **Colors > Reviews Colors**: rating element, summary background, advantages icon and disadvantages icon.

The defaults of these settings are defined in `wfr_get_layout_defaults()`. They are saved when the customizer is saved, without overwriting saved values.

## Developers

### Filters

| Filter | Parameters | Description |
| --- | --- | --- |
| `waterfall_reviews_configurations` | `array $configurations` | The configurations the plugin adds to the theme. Only the keys `register`, `options`, `enqueue` and `elementor` are used. |
| `wfr_language_path` | `string $path` | Path for `load_plugin_textdomain()`, relative to the plugins folder. |
| `wfr_review_schema` | `array $schema`, `int $id` | The JSON-LD of a single review. Return an empty array to remove it. |
| `wfr_currency_codes` | `array $codes` | Maps currency symbols to ISO 4217 codes for structured data, such as `['€' => 'EUR']`. |
| `wfr_layout_defaults` | `array $defaults` | The default customizer values for reviews. |
| `wfr_block_templates` | `array $templates` | The block templates for block themes, as `slug => ['file', 'title', 'description']`. The file is the name of a template in `templates/blocks/`. |
| `wfr_block_settings` | `array $settings`, `string $name` | The settings passed to `register_block_type()` for `wfr/{$name}`. |
| `wfr_components_template_{$component}` | `string $path` | The template file of a component. `{$component}` is `charts`, `filter`, `prices`, `rating`, `summary` or `tables`. The default templates are in `templates/components/`. |
| `wfr_components_props_{$component}` | `array $props`, `array $params` | The properties passed to the template of a component, and the parameters of the component. |

The shortcodes pass `charts`, `reviews` and `tables` to `shortcode_atts()`, so the WordPress filters `shortcode_atts_charts`, `shortcode_atts_reviews` and `shortcode_atts_tables` apply. The plugin also respects the `wp_custom_fields_save_defaults` filter of WP Custom Fields when it saves the customizer defaults.

The plugin defines no actions of its own. It hooks into actions and filters of the Waterfall theme, such as `waterfall_before_reviews_content`, `waterfall_after_reviews_content`, `waterfall_before_reviews_related`, `waterfall_before_archive_posts`, `waterfall_after_archive_posts`, `waterfall_archive_posts_args`, `waterfall_related_args` and `waterfall_singular_schema`.

```php
// Map an additional currency symbol to its ISO 4217 code
add_filter( 'wfr_currency_codes', function( $codes ) {
    $codes['SFr.'] = 'CHF';
    return $codes;
} );

// Use a custom template for the prices component
add_filter( 'wfr_components_template_prices', function( $path ) {
    return get_stylesheet_directory() . '/waterfall-reviews/prices.php';
} );
```

### Scripts and styles

The styles of all components (`wfr-style`) are loaded on the front-end. The scripts are registered on `init` by `Plugin::register_assets()` and only loaded where they are used:

| Handle | Loaded by |
| --- | --- |
| `wfr-scripts` | The charts and filter components, the tables component with a selection form, and the rating fields of the comment form. Elementor widgets declare it as a dependency. |
| `wfr-chart` | Chart.js, loaded by the charts component. |
| `wfr-admin` | The edit screen of reviews and the theme options page. |

To use the scripts in your own markup, enqueue them with `wp_enqueue_script( 'wfr-scripts' )`. The scripts initialize the charts, filters, comparison tables and comment rating fields once the document is ready, and also those that are added later by Elementor or as block previews in the block editor. Each element is initialized once. Call `window.App.initialize( element )` for markup that you add yourself.

The chart component prints its data as JSON in the `data-wfr-config` attribute. Templates that still print the data as the global `window["chart{id}"]` variable keep working.

### AJAX actions

The actions are sent to `admin-ajax.php` and are available to visitors and logged-in users. They are read-only, and visitors only receive data from published reviews without a password. The URL and nonce are available in the `wfr` JavaScript object (`wfr.ajaxUrl`, `wfr.nonce`), which is added to the `wfr-scripts` script when it is printed. The nonce (action `we-love-good-reviews`, field `nonce`) is only checked for logged-in users, because cached pages may contain outdated nonces for visitors. A logged-in user with an invalid nonce gets a 403 error.

| Action | Parameters | Response |
| --- | --- | --- |
| `get_chart_data` | `key` (the meta key), `categories`, `tags`, `include` | The chart labels and values, both normal and price-weighted. Only the meta keys offered in the chart selector are accepted. |
| `load_tables` | `reviews[]` (required, up to 20 IDs), `attributes`, `categories`, `groups`, `properties`, `tags`, `view` (`tabs` or `table`), `weight` | The HTML of the comparison table. Returns a 400 error without reviews. |
| `filter_reviews` | `search`, `term` or `category`, `price_min`, `price_max`, `rating`, `sort`, `number` (up to 100), `page`, `target`, `settings` (the JSON display settings of the targeted list of reviews) | `html` with the rendered reviews, and `posts` with the IDs of up to 500 matching reviews, used by the chart in the compare tab. |

### Utility functions

Defined in `functions/utilities.php`:

| Function | Description |
| --- | --- |
| `wfr_get_sorting_arguments()` | The query arguments for each sorting option. |
| `wfr_get_meta_sorting_arguments( $key, $order )` | The query arguments to sort by a numeric meta value, keeping reviews without the value. |
| `wfr_sorting_arguments( $args, $sort )` | Merges the arguments of a sorting option into query arguments. `sorting_arguments()` is a deprecated alias. |
| `wfr_get_sort_options( $date, $visitors )` | The sorting options as key => label. |
| `wfr_sort_missing_last( $orderby, $query )` | Hooked to `posts_orderby`; lists reviews without the sorted value last. |
| `wfr_offset_found_posts( $found_posts, $query )` | Hooked to `found_posts`; corrects the pagination when an offset is used. |
| `wfr_get_currency_code( $currency )` | Converts a currency or symbol into an ISO 4217 code, or an empty string. |
| `wfr_get_item_key( $item, $suffix )` | The key of a criteria, property or attribute. |
| `wfr_get_rating_criteria()` | The rating criteria as key => name. |
| `wfr_get_rating_maximum()` | The maximum rating from the theme settings, 5 by default. |
| `wfr_parse_id_list( $value, $limit )` | Converts a comma-separated string or array into unique positive integers. |
| `wfr_parse_key_list( $value )` | Converts a comma-separated string or array into unique sanitized keys. |
| `wfr_get_layout( $key )` | The customizer layout values including the plugin defaults, or a single value. In the customizer preview, these include the previewed values. |
| `wfr_get_layout_defaults( $key )` | The default customizer values, or a single value. |
| `wfr_parse_layout( $layout )` | Adds the defaults to saved customizer values. |
| `wfr_json( $data )` | Encodes data as JSON that can be printed safely in a script tag or HTML attribute. |

### Components and template overrides

Everything is rendered by classes in `Waterfall_Reviews\Views\Components`, which extend `Component`:

```php
use Waterfall_Reviews\Views\Components as Components;

// From untrusted attributes, as blocks, shortcodes and widgets do: sanitized first
echo Components\Prices::render_attributes( ['id' => get_the_ID(), 'best' => true] );

// From parameters, returning the markup
$summary = new Components\Summary( ['id' => get_the_ID()] );
$markup  = $summary->render( false );
```

Templates are in `templates/components/{name}.php`. The plugin does **not** look for templates in the theme. Override a template with a filter. In a template, the properties of the component are available as `$props`, and as a variable named after the component, such as `$prices`.

A custom component extends `Component` and implements `initialize()`, which sets the default parameters, and `format()`, which queries the data and sets the properties. The attributes for blocks, shortcodes and widgets are defined in `get_atts()`. Each attribute has a `type` (`string`, `boolean`, `integer`, `number` or `array`) and a `default`, and optionally `enum`, `min`, `max`, `items` (`integer`, `key` or `string`) and `format` (`text`, `key`, `textarea`, `url`, `json` or `locale`). Components that still implement the deprecated `query()` method keep working.

```php
add_filter( 'wfr_components_template_prices', function( $path ) {
    return get_stylesheet_directory() . '/waterfall-reviews/prices.php';
} );

add_filter( 'wfr_components_props_prices', function( $props, $params ) {
    $props['prices'] = array_slice( $props['prices'], 0, 3 );
    return $props;
}, 10, 2 );
```

### Stored data

- Post meta available in the REST API (editable by users who can edit the review): `rating`, `visitors_rating`, `price`, `price_prefix`, `price_currency`, `price_unit`, `{criteria}_rating` and `visitors_rating_{criteria}`.
- Comment meta: `rating`, `rating_{criteria}` and `rating_not_counted`.
- The option `wfr_review_maxima`: the highest price and rating of all published reviews, used for the price slider of the filter.
- The settings are stored in the `waterfall_options` option and the `waterfall_layout` theme mod of the theme.

The plugin has no uninstall routine, so this data stays when the plugin is deleted.

### Constants

- `WFR_VERSION`: read from the `Version` header of `waterfall-reviews.php`, and used as the version of the assets.
- `WFR_PATH`: plugin directory path.
- `WFR_URI`: plugin directory URL.

## Development

The front-end scripts are written in TypeScript and the styles in LESS. They are compiled with [esbuild](https://esbuild.github.io/) through `esbuild.mjs`.

```sh
npm install
npm run build        # minified, without source maps
npm run watch        # rebuilds on change, unminified with source maps
npm run type-check   # tsc --noEmit (esbuild does not type-check)
```

The tests cover the calculation of ratings. They run against a local WordPress installation with Waterfall and this plugin active, and remove the data they create:

```sh
php tests/run.php /path/to/wp-load.php example.local   # the host of the (main) site, required for a multisite
```

The build creates:

- `assets/css/waterfall-reviews.min.css` from `assets/less/waterfall-reviews.less`.
- `assets/js/waterfall-reviews.min.js` from `assets/scripts/waterfall-reviews.ts`, which bundles `assets/scripts/components/`, and `assets/js/wfr-admin.min.js` from `assets/scripts/wfr-admin.ts`.
- `assets/js/blocks/wfr-{name}-edit.min.js` for each `assets/scripts/blocks/{name}/edit.tsx`. The block settings and attributes are registered in PHP (`classes/views/class-blocks.php`).

The build output is committed, so the plugin works without a build step. A production build removes the source maps of earlier watch builds.

PHP dependencies (only `makeitworkpress/wp-updater`) are installed with `composer install` and committed in `vendor/`. They are loaded by the plugin's own autoloader, not by Composer's.

### Folder structure

```
waterfall-reviews/
├── waterfall-reviews.php     Plugin header, autoloader, constants and boot
├── assets/
│   ├── css/                  Compiled styles
│   ├── js/                   Compiled scripts, block editor scripts and Chart.js (vendor/)
│   ├── less/                 LESS sources
│   └── scripts/              TypeScript sources: components/ (front-end), blocks/, editor/ (block editor helpers), types.ts, admin
├── classes/
│   ├── class-plugin.php      Boots the plugin, checks for the theme and adds the configurations (after_setup_theme, priority 5)
│   ├── class-base.php        Base class that registers actions and filters
│   ├── controllers/          AJAX actions, the customizer defaults, the review meta and the rating calculations (score)
│   └── views/                Single and archive views, schema (JSON-LD), blocks and shortcodes
│       ├── components/       Components (charts, filter, prices, rating, reviews, summary, tables)
│       ├── elementor/        Elementor widgets
│       └── widgets/          Classic widgets
├── config/                   Post types, meta boxes, theme settings and customizer fields
├── functions/
│   ├── utilities.php         Utility functions (wfr_*)
│   └── deprecated.php        Deprecated classes and functions, kept for backwards compatibility
├── languages/                Translation template (wfr.pot)
├── templates/blocks/         Block templates for block themes
├── templates/components/     Templates of the components
└── vendor/                   Composer dependencies (WP Updater)
```

## Documentation

More documentation is available in the [wiki](https://github.com/makeitworkpress/waterfall-reviews/wiki) of this repository.

## Changelog

**0.3.1**

- Blocks support colors with gradients, a background image, typography and borders, and styles for each of their parts, such as the title, text, price and button of the items in a list (*Part Styles*), with colors, typography, borders and padding. The style attribute of the rating block is renamed to `display_style`, as `style` holds the block supports; saved blocks keep working.
- The reviewed item is added to the JSON-LD graph of the theme, as the main entity of the webpage. Lists of reviews no longer pass microdata attributes, as WP Components and the theme use JSON-LD.
- Block templates for single reviews and the review archives in block themes, such as Waterfall with its block theme enabled. See [Block themes](#block-themes). The `wfr/reviews` block and the reviews component support `inherit`, which displays the reviews of the main query on review archives. Adds the `wfr_block_templates` filter.
- Gutenberg blocks and Elementor widgets for all components, which share one attribute schema with the shortcodes.
- Security: escaped templates, chart data limited to selectable meta keys, and private, draft and password protected reviews are no longer exposed through blocks, shortcodes, widgets or AJAX actions.
- Part Styles use those of WP Components (Waterfall 4.0 and higher), and their css classes are `wpc-parts-{hash}`. Charts, comparison tables and comment ratings load the data of all reviews in a few queries, instead of several queries per review.
- Fixes for the score calculation, pagination and sorting of filtered reviews, prices, similar reviews, the customizer preview and the translations folder. The reviews shortcode supports `height`.
- Price, visitor ratings and criteria ratings are available in the REST API.
- Views and components read the customizer values through `wfr_parse_layout()` and `wfr_get_layout()`, which include the defaults. In the customizer preview, the values are reloaded on `wp_loaded`, so settings that change the query are previewed as well.
- The AJAX actions, the customizer defaults and the rating calculations moved to `classes/controllers/` (`Controllers\Ajax`, `Controllers\Customizer` and `Controllers\Score`), and the REST API meta to `Controllers\Reviews`. The old class names remain available as aliases.
- Scripts are only loaded on pages that use them, and the AJAX nonce is only created when the script is printed. The admin script only loads on the review edit screen and the theme options.
- Components implement `format()` instead of `query()`, as in Waterfall Events, receive the parameters in the props filter and the `$props` variable in templates. Classic widgets sanitize their settings against the attributes of their component. Charts with an id, such as from the shortcode or the Elementor widget, are rendered again.
- The Elementor widget base and `Views\Blocks` follow Waterfall Events. Adds `wfr_json()`.
- Charts render in the Elementor and block editor previews, also after a widget or block changes. The single review blocks select the review by its title.
- Structured data is added as JSON-LD instead of microdata, see [Structured data](#structured-data). Adds the `wfr_review_schema` filter.
- Requires PHP 8.1. The version is read from the plugin header (`WFR_VERSION`) and added to the assets. The build adds source maps in watch mode.
- The plugin stays inactive with a notice when the theme is missing, also during multisite upgrades.

## About

Maintained by [Make it WorkPress](https://makeitwork.press).
