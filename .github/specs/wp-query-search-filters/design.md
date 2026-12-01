---
file_type: openspec
title: "Design: WP_Query search filters for Tour Operator"
created_date: 2026-12-01
last_updated: 2026-12-01
status: draft
---

# Design

## Context

- **Current plugin:** to-search 1.4.3. `LSX_TO_Search` always loads `class-lsx-to-search-admin.php`, `class-lsx-to-search-frontend.php` and `class-lsx-to-search-facetwp.php`. One legacy block (`to-search/to-search-block`) is built by `wp-scripts build` from `src/index.js`. Legacy CSS and JS come from gulp (`assets/`). CI checks that the committed `build/` and `assets/` are up to date.
- **Reference plugin:** ls-plugin. `inc/class-taxonomy-filter.php`, `src/blocks/taxonomy-filter/` (block.json, edit.js, render.php) and `src/js/taxonomy-filter-view-module.js`, built by `webpack.config.cjs` into `build/blocks/<name>`.
- **Theme:** `tsp-theme` is a block theme. `taxonomy-travel-style.html` uses `core/query` with `inherit: true` (the main query). `archive-tour.html` uses `inherit: false` with `postType: tour`. Both use `core/query-pagination`.
- **Data findings on thesafaripartners.local:**
  - Countries are `destination` posts with `post_parent = 0`. Tours link to destinations in the repeating meta key `destination_to_tour` (one row per ID, country and region IDs mixed).
  - `destination_to_tour` holds **36,126 rows but only 424 distinct (post_id, value) pairs**, a heavy duplication from imports. Queries must use `DISTINCT`. Cleaning the data is a separate task.
  - `duration` is numeric text (e.g. `5`). Only 91 of 232 tours have it.
  - `travel-style` is shared by six post types and contains junk terms (`april`, `budget-high`, `currency-eur`…). `term->count` cannot be used for tour counts.
  - FacetWP is installed but inactive locally. SearchWP is not installed.

## Goals and non-goals

**Goals:** match the live FacetWP filters with no index; work with both main (`inherit`) and custom Query Loops; navigate without a page reload using the Interactivity API router; still work without JavaScript; keep legacy sites working.

**Non-goals:** a general search engine, relevance ranking, or a replacement for FacetWP's admin UI.

## Decisions

### 1. Query service, not an index

A single `TO_Search\Filter_Query` class:

- hooks `pre_get_posts` (main query, front end, `is_main_query()`) and `query_loop_block_query_vars` (custom Query Loops);
- reads only **allowed** parameters (decision 2) and builds:
  - `tax_query` with one clause per taxonomy, `operator => IN` (OR within a filter), and `relation => AND` across filters, merged with any `tax_query` already set (for example the archive's own term);
  - `meta_query` with the same OR/AND rules; field sources use `compare => IN`;
  - `orderby` and `meta_query` named clauses for sorting (decision 5).

*Alternative rejected:* our own index table. It adds cron jobs and rebuilds for no gain at this data size.

### 2. URL contract and allowlist

| Parameter | Meaning | Example |
| --- | --- | --- |
| `filter-{taxonomy}` | comma-separated term slugs | `filter-who=solo-traveller,romance-seekers` |
| `filter-{field-key}` | comma-separated field values (post IDs for post-relation sources, as FacetWP used) | `filter-country=132978,132980` |
| `sort` | a key from the sort registry | `sort=duration-asc` |

- Only taxonomies that are `public` and attached to the queried post type are accepted. Unknown keys are ignored.
- Field filters accept **only** keys from the PHP field-source registry, so a visitor cannot query arbitrary or private post meta through the URL. Registry keys must not clash with taxonomy names; registering a clashing key raises `_doing_it_wrong`.
- Sort accepts only keys from the sort registry.
- No query ID goes in the URL. ls-plugin's `filter-{queryId}-{taxonomy}` format cannot tell `filter-travel-style` apart from query `travel`, taxonomy `style`. Instead, every parameter applies to the main query and to each Query Loop **that contains a filter block for that key** (found by walking the inner blocks in `render_block_data`, as ls-plugin already does). Limitation: two Query Loops on one page that filter by the same key share their state. This is documented.
- Changing any filter or the sort removes the page number (`/page/N/` or `query-{id}-page`).

### 3. Field-source registry

```php
add_filter( 'to_search_field_sources', function ( $sources ) {
    $sources['country'] = array(
        'label'      => __( 'Country', 'to-search' ),
        'meta_key'   => 'destination_to_tour',
        'post_types' => array( 'tour' ),
        'type'       => 'post_relation',      // value = related post ID
        'related'    => array( 'post_type' => 'destination', 'post_parent' => 0 ),
    );
    return $sources;
} );
```

Built-in sources: `country` (tour) and `accommodation-country` (`destination_to_accommodation`, accommodation). Duration is a sort option only (see decision 5), not a field source. The field-filter block lists the registry through `GET /to-search/v1/field-sources` (needs `edit_posts`).

Source types: `post_relation` (the options are the related posts) and `meta_value` (the options are the distinct meta values, labelled by a filter).

### 4. Option lists and counts

- **Options:**
  - Taxonomies: `get_terms()` with `object_ids` limited to the post type's published posts, so junk terms with no tours are left out. There is an include/exclude list.
  - Fields: one `SELECT DISTINCT meta_value … JOIN posts` query, then the related posts are resolved.
  - Options are cached in a transient keyed by source and post type, and flushed on `save_post_{type}`, `deleted_post`, `set_object_terms` and `updated_post_meta` for registered keys.
- **Counts are contextual,** matching FacetWP's behaviour. For filter X, run the current query with every active filter **except X**, using `fields => ids`, `posts_per_page => -1`, `no_found_rows => true`. Then count term relationships or meta values across those IDs (with `DISTINCT`). Options with a count of 0 still render, but disabled, like FacetWP's "ghosts". The block has a "hide empty options" setting.
- Each page view runs one extra ID query per active filter at most. That is fine for hundreds of posts. A `to_search_option_counts` filter lets a site turn counts off or override them.

### 5. Sort registry

```php
'title-asc'     => title ASC
'title-desc'    => title DESC
'duration-asc'  => meta 'duration' NUMERIC ASC
'duration-desc' => meta 'duration' NUMERIC DESC
'price-asc' / 'price-desc' => meta 'price' NUMERIC (TO price)
'date-desc'     => date DESC
```

Sorting by meta uses a named `meta_query` clause with `relation => OR` [`EXISTS`, `NOT EXISTS`], so tours **without** a duration stay in the results (sorted last) and are not dropped. Plain `meta_key` ordering would drop 141 of the 232 tours. A `to_search_sort_options` filter can extend the registry.

### 6. Blocks

All blocks use `apiVersion: 3`, `ancestor: ["core/query"]`, `usesContext: ["queryId","query","enhancedPagination"]`, `supports.interactivity: true`, dynamic `render.php`, and a `viewScriptModule`.

| Block | Key attributes |
| --- | --- |
| `to-search/taxonomy-filter` | `taxonomy`, `label`, `showLabel`, `displayType` (`dropdown` / `checkbox` / `radio`), `allItemsText`, `showCount`, `hideEmpty`, `orderBy` (`name`, `count`, `term_order`, `slug`), `include`, `exclude`, `limitVisibleItems`, `visibleItemsNumber`, `expandText`, `collapseText` |
| `to-search/field-filter` | `source` (registry key), `label`, `showLabel`, `displayType`, `allItemsText`, `showCount`, `hideEmpty`, `orderBy` (`label`, `count`, `menu_order`), `showThumbnail`, `limitVisibleItems`, `visibleItemsNumber`, `expandText`, `collapseText` |
| `to-search/results-count` | `singularText` (`[total] trip found`), `pluralText` (`[total] trips found`), `noneText` (`No trips found`); tokens `[total]`, `[lower]`, `[upper]`, `[page]`, `[pages]`; `tagName` |
| `to-search/sort` | `label` (`Sort by`), `options` (ordered list of registry keys plus optional custom labels), `defaultOption` |
| `to-search/pagination` | `showPrevNext`, `prevText` (`Previous page`), `nextText` (`Next page`), `midSize` (2), `showFirstLast` |

ls-plugin's "buttons" display is not carried over. The three requested displays cover the TSP design, and a buttons display can be added later.

### 7. Markup and interaction

- Every filter renders inside a `<form method="get">` whose action is the current URL. Without JavaScript, an "Apply filters" button submits it. With JavaScript, the view module hides the button.
- Checkbox: `<fieldset><legend>` holding `<input type="checkbox" name="filter-who[]">` controls. Radio: the same with `type="radio"` and an "All" option. Dropdown: `<label>` and `<select>`. The view module turns changes into the comma-separated URL contract.
- Navigation: `@wordpress/interactivity-router` `actions.navigate( url )` inside a `data-wp-router-region` (Query Loop enhanced pagination). Changes are debounced by 300 ms for checkboxes. Results, counts, sort and the result count all re-render, because they all sit inside the Query Loop region.
- **Pagination:** `to-search/pagination` renders page links (`<nav aria-label>`, numbers, previous and next) as real `<a href>` links, so they work without JavaScript. With JavaScript, its view module calls the router's `navigate()` directly, so the page does not reload even when core has turned client navigation off for the Query Loop (see the next point). It keeps the active filters and sort, and scrolls to the top of the Query Loop after navigation. It can be used instead of `core/query-pagination`.
- Enhanced pagination is switched on in `render_block_data` for Query Loops that contain a to-search filter block (as in ls-plugin).
- ls-plugin's inline `<script>` that overrides `clientNavigationDisabled` is **not** carried over. Core turns client navigation off for the whole page when a Query Loop holds any block without interactivity support (the `tsp-theme` tour card does). Instead, `Filter_Query::keep_client_navigation()` sets `core/router` `clientNavigationDisabled => false` on the server for Query Loops that contain to-search blocks. Sites can opt out with the `to_search_force_client_navigation` filter if a loop holds blocks with their own front-end scripts. If the router cannot load, the view module falls back to `window.location.assign`.
- Nested Query Loops (inside groups in a template) are rendered through `render_block()`, because `WP_Block` reads a nested block's attributes before `render_block_data` runs. Loops without a `queryId` get one, because core only adds the router region when there is one.
- Accessibility: every control has a visible or screen-reader label. The result count has `role="status"` and `aria-live="polite"`. Disabled options use `aria-disabled` and stay focusable. Focus returns to the control that changed after navigation.

### 8. Code layout

```text
to-search.php                     bootstrap, constants, version 2.0.0
classes/
  class-plugin.php                TO_Search\Plugin: loads services, registers blocks
  class-filter-query.php          TO_Search\Filter_Query
  class-field-sources.php         TO_Search\Field_Sources (registry + REST route)
  class-sort-options.php          TO_Search\Sort_Options
  class-option-counts.php         TO_Search\Option_Counts (options, counts, cache)
  deprecated/
    class-deprecated-loader.php   conditional loader + notices
    class-lsx-to-search.php       (moved, unchanged)
    class-lsx-to-search-admin.php (moved)
    class-lsx-to-search-frontend.php (moved)
    class-lsx-to-search-facetwp.php  (moved)
    class-to-search-destination-facet.php (moved)
    pluggable.php                 (moved from includes/)
    block-init.php                (moved from src/init.php, legacy block)
src/blocks/{taxonomy-filter,field-filter,results-count,sort}/
src/legacy/block-to-search/       legacy block source (built only while deprecated)
build/blocks/…
templates/search.php              stays; only loaded by the deprecated frontend
```

### 9. Deprecation policy

- The loader runs on `plugins_loaded` (priority 20, after FacetWP and SearchWP have loaded). It requires the legacy classes only when `class_exists( 'FacetWP' )`, `defined( 'SEARCHWP_VERSION' )` or `class_exists( 'SWP_Query' )`. A `to_search_load_legacy` filter can force it on or off.
- When legacy code loads, it calls `_deprecated_file()` once (only shown when `WP_DEBUG` is on) and shows a dismissible admin notice to `manage_options` users.
- The legacy block `to-search/to-search-block` is still registered whenever legacy code loads, so saved content does not break.
- **Timeline (confirmed):** deprecated in **2.0.0**, still shipped in 2.x and 3.x, **removed in 4.0.0**.

### 10. Build

- Copy ls-plugin's `webpack.config.cjs` pattern: the default `@wordpress/scripts` config plus `webpack-remove-empty-scripts`, with `build/` as the output path. Blocks are found from `src/blocks/*/block.json`. Build with `wp-scripts build --experimental-modules` so `viewScriptModule` files compile as ES modules. ls-plugin loads `src/js/*-view-module.js` unbuilt, and we will not copy that.
- Keep the Sentry `hidden-source-map` switch from the current `webpack.config.js`.
- Scripts: `build`, `start`, `lint:js`, `lint:css`, `i18n` (`wp-scripts makepot`), `plugin-zip`. Gulp stays, but only for `assets/` (legacy CSS) until 4.0.0.
- CI: the `assets` job keeps checking that `build/` is up to date. PHP lint stays. We add `phpcs` on `classes/` (not `classes/deprecated/`).
- `.nvmrc` stays at 24.20.0.

## Risks and trade-offs

| Risk | Mitigation |
| --- | --- |
| The duplicated `destination_to_tour` rows inflate counts | `DISTINCT` in every count query; a separate data-cleanup task |
| Contextual counts cost one ID query per active filter | ID-only queries with `no_found_rows`; results cached per request; `to_search_option_counts` filter to switch counts off on large sites |
| Core turns off client navigation for non-interactive Query Loop children | Full-page-load fallback; follow-up in `tsp-theme` |
| A legacy site has both FacetWP and the new blocks on one page | `_` FacetWP params and `filter-` params do not clash; documented as unsupported |
| URL parameters could expose private meta | Field allowlist registry; public taxonomies only |
| WP < 6.5 or PHP < 8.0 | Set `Requires at least: 6.5` and `Requires PHP: 8.0`; blocks are not registered on older WordPress |

## Resolved questions (2026-12-01)

1. Deprecated code is removed in **4.0.0**.
2. Field filters use **post IDs** in the URL, with no slug conversion. Old FacetWP `_where` links are not redirected.
3. The spec lives in to-search.
4. PHP minimum is **8.0** (`Requires PHP: 8.0`, `composer.json` `php >=8.0`, CI matrix 8.0–8.4).
5. A **pagination block** that uses the Interactivity API (no page reload) is in scope. A per-page selector is not.
