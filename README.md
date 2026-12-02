<p align="center"><a target="_blank" href="https://tour-operator.lsdev.biz/"><img width="100px;" src="https://tour-operator.lsdev.biz/wp-content/uploads/2019/04/icon-search.svg" alt="Tour Operator Search Extension"></a>

</p>
<h1 align="center">Tour Operator Search</h1>

<p align="center">
    <a href="https://www.gnu.org/licenses/gpl-3.0.en.html"><img src="https://poser.pugx.org/woocommerce/woocommerce/license" alt="license"></a>
    <a href="https://gulpjs.com/"><img src="https://img.shields.io/badge/built%20with-gulp.js-green.svg" alt="Built with gulp.js"></a> 
    <a href="https://travis-ci.org/lightspeeddevelopment/to-search"><img src="https://travis-ci.org/lightspeeddevelopment/to-search.svg?branch=master" alt="Build Status"></a>
    <a href="https://tour-operator.lsdev.biz/"><img src="https://lsx.lsdev.biz/wp-content/uploads/2019/06/Designed-for-Tour-Operator-plugin-1098ad.png" alt="Tour Operator"></a>
</p>

Welcome to the [Tour Operator Search extension](https://tour-operator.lsdev.biz/extensions/search/).

If you haven't yet had the chance to [install and configure the Tour Operator Plugin](https://tour-operator.lsdev.biz), you should do that before proceeding here! 

So here's a little info on the Tour Operator Search Extension; it adds robust search functionality to your Tour Operator website by enhancing Search capabilities. 

Our favourite part, the Search extension is integrated with FacetWP. So if you are looking to display filters on your search results, this is the plugin for you. 

Remember that in order to use this, the FacetWP plugin installed. The [Tour Operator plugin](https://tour-operator.lsdev.biz/) adds settings to enable or disable facets/filters on archive pages.

## Works with the LSX Theme

The [Tour Operator Plugin](https://tour-operator.lsdev.biz) and [Extensions](https://tour-operator.lsdev.biz/extensions/) are designed to work seamlessly with the LSX theme. 

We are always updating our software to add functionality, and maintain latest security protocols. 

## Gutenberg Compatible Plugin

Have you updated to the new WordPress Gutenberg editor? We've got you covered! The Tour Operator Search Plugin has been optimised for the Gutenberg update. 

Check out our [our Tour Operator dedicated website](https://tour-operator.lsdev.biz/) to check out all our available extensions and features.

## It's free, and always will be.
We’re firm believers in open source - that’s why this extension is free, and that won't change. 

We are constantly maintaining and updating our extension so you have the latest and greatest abilities on your LSX Theme powered site. 

## Tour Operator Search Documentation

Anything you need to double check, or simply need a walkthrough for setting up the extension? Visit the [Tour Operator Search documentation](https://tour-operator.lsdev.biz/documentation/extension/search/).

## Tour Operator Search Help & Support

We offer premium support for this plugin. Premium support that can be purchased [via our website](https://www.lsdev.biz/services/support/).

If you are experiencing issues with the Tour Operator Search Plugin & have experience with Github, please log any bug issues you are having on the [Tour Operator Search Github Issues](https://github.com/lightspeeddevelopment/to-search/issues/) page.

You can also send an email to our Support Team at [support@lsdev.biz](mailto:support@lsdev.biz) if you have a request for the LightSpeed Development team.

## Contributing to the Tour Operator Search Plugin

If you're a developer who's spotted a bug issue and have a fix, or simply have the functionality you think would extend our core theme, we are always happy to accept your contribution! 

Visit the [Tour Operator Search Plugin on Github](https://github.com/lightspeeddevelopment/to-search/) and submit a Pull Request with your updates.

## Like what you see?
<a href="https://www.lsdev.biz/contact/"><img src="https://www.lsdev.biz/wp-content/uploads/2020/02/work-with-lightspeed.png" width="850" alt="Work with us at LightSpeed"></a>

## Filter blocks (2.0.0)

Add these blocks inside a **Query Loop**. They filter with `WP_Query`, so no search index is needed, and they change the results without reloading the page (Interactivity API router).

| Block | What it does |
| --- | --- |
| Taxonomy Filter (`to-search/taxonomy-filter`) | Filters by a taxonomy. Shows as a dropdown, checkboxes (multi-select) or radio buttons (single select), with result counts. |
| Field Filter (`to-search/field-filter`) | Filters by a registered custom field, e.g. Country (`destination_to_tour`). |
| Results Count (`to-search/results-count`) | "30 trips found". Singular, plural and none text are editable; tokens `[total]`, `[lower]`, `[upper]`, `[page]`, `[pages]`. |
| Sort (`to-search/sort`) | An order-by dropdown: Name A-Z / Z-A, Duration low-high / high-low, Price, Newest. |
| Search Pagination (`to-search/pagination`) | Page links that keep the filters and sort and change page without reloading. |

The **Tour search with filters** pattern combines them.

### URL parameters

- `filter-{taxonomy}=slug,slug` (public taxonomies only)
- `filter-{field}=value,value` (registered field sources only; Country uses destination post IDs)
- `sort={key}` (registered sort options only)

### Extending

```php
// Add a custom field filter source.
add_filter( 'to_search_field_sources', function ( $sources ) {
	$sources['region'] = array(
		'label'      => 'Region',
		'meta_key'   => 'destination_to_tour',
		'post_types' => array( 'tour' ),
		'type'       => 'post_relation',
		'related'    => array( 'post_type' => 'destination' ),
	);
	return $sources;
} );

// Add a sort option.
add_filter( 'to_search_sort_options', function ( $options ) {
	$options['price-asc']['label'] = 'Cheapest first';
	return $options;
} );
```

### Deprecated FacetWP / SearchWP integration

The old integration lives in `classes/deprecated/`. It loads only when FacetWP or SearchWP is active (override with the `to_search_load_legacy` filter) and will be removed in **4.0.0**.

### Development

```bash
npm ci
npm run build      # blocks (build/blocks) and legacy block (build/legacy)
npx gulp build     # legacy CSS/JS in assets/
npm run lint:js && npm run lint:css
composer install && vendor/bin/phpcs --standard=.phpcs.xml --ignore='*/deprecated/*' classes src/blocks to-search.php
```

The specification is in [.github/specs/wp-query-search-filters](.github/specs/wp-query-search-filters/proposal.md).
