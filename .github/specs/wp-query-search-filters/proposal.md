---
file_type: openspec
title: "WP_Query search filters for Tour Operator"
description: "Replace FacetWP and SearchWP in to-search with WP_Query-driven filter, results-count and sort blocks"
created_date: 2026-12-01
last_updated: 2026-12-01
status: draft
---

# Proposal: WP_Query search filters for Tour Operator

## Why

to-search depends on FacetWP (its index table, facets and shortcodes) and SearchWP (search engines) to filter Tour Operator archives. Both are paid plugins, both keep their own index tables that must be rebuilt, and neither fits the block theme (`tsp-theme`) that now renders the archives with core Query Loop blocks.

The Tour Operator data set is small (The Safari Partners has 232 published tours). Plain `WP_Query` with `tax_query` and `meta_query` filters it fast enough, so an index is not needed.

ls-plugin (`beta/wp-content/plugins/ls-plugin`) already has a working pattern: a Query Loop child block that reads `filter-*` URL parameters, changes the query through `pre_get_posts` and `query_loop_block_query_vars`, and navigates with the Interactivity API router. This change ports that pattern to to-search and extends it for Tour Operator.

## Reference: what the live site does today

Source: <https://www.thesafaripartners.com/safari-style/flying-safaris/> and the local `facetwp_settings` option.

| Live facet | Label | Source | Control | Operator | Order |
| --- | --- | --- | --- | --- | --- |
| `where` | Where (Country) | `cf/destination_to_tour`, top-level destinations only | checkboxes + counts | OR | raw value |
| `what` | What (Safari Style) | `tax/travel-style` | checkboxes + counts | OR | raw value |
| `who` | Type of Traveller | `tax/who` | checkboxes + counts | OR | raw value |
| `when` | When (Time of Year) | `tax/when` | checkboxes + counts | OR | term order |
| `budget` | Budget | `tax/budget` | checkboxes + counts | OR | raw value |
| `results_count` | — | pager, counts | text | — | `[total] trips found` / `1 trip` / `No trips found` |
| `sort_` | Sort by | sort | dropdown | — | Name A–Z, Name Z–A, Duration low–high, Duration high–low (`cf/duration`, numeric) |
| `pagination` | — | pager | numbers | — | 12 per page |

Several filters combine with AND. Options with no results still show (FacetWP "ghosts"), with their counts.

## What changes

- **New blocks** (all children of `core/query`):
  - `to-search/taxonomy-filter`: ported from `ls-plugin/taxonomy-filter`, with **dropdown**, **checkbox (multi-select)** and **radio (single-select)** displays.
  - `to-search/field-filter`: **new**. Filters by a registered custom field. It ships with a Tour Operator "Country" source (`destination_to_tour` → top-level `destination` posts).
  - `to-search/results-count`: "30 trips found", with editable singular, plural and none text.
  - `to-search/sort`: an order-by dropdown with the same options as the live FacetWP sort facet.
  - `to-search/pagination`: numbered pagination that changes page through the Interactivity API router, without a page reload.
- **New query layer:** one PHP service turns allowed URL parameters into `tax_query`, `meta_query` and `orderby` on the main query and on Query Loop queries.
- **Build process:** move to the ls-plugin layout (`src/blocks/<block>/block.json`, a `webpack.config.cjs` with an entry per block, `build/blocks/<block>/`, `register_block_type()` from build metadata, view script modules).
- **Deprecation:** move all FacetWP and SearchWP code into `classes/deprecated/`. It loads only when FacetWP or SearchWP is active and is removed in 4.0.0.

## Capabilities

### New capabilities

- `query-filtering`: parse URL parameters, apply taxonomy, field and sort filters with `WP_Query`, compute option counts.
- `taxonomy-filter-block`: a taxonomy filter with three displays.
- `field-filter-block`: a custom-field filter with a source registry.
- `results-count-block`: a result-count text with tokens.
- `sort-block`: an order-by dropdown with a sort-option registry.
- `pagination-block`: page links that navigate without a reload.
- `block-build-pipeline`: build tooling in the ls-plugin style.

### Modified capabilities

- `legacy-search-deprecation`: the existing FacetWP and SearchWP integration becomes conditional and deprecated.

## Impact

- **Code:** to-search `to-search.php`, `classes/`, `src/`, `build/`, `package.json`, `webpack.config.*`, `.github/workflows/ci.yml`.
- **Sites:** The Safari Partners (`tsp-theme` templates `taxonomy-travel-style.html` and `archive-tour.html` will need the new blocks; that work is in the theme repo and outside this change). Other Tour Operator sites keep the legacy behaviour while FacetWP is active.
- **Requirements:** WordPress 6.5+ (Interactivity API, script modules), PHP 8.0+.
- **Version:** 2.0.0 (major: new architecture, legacy code deprecated).
- **Data:** none migrated. FacetWP's index table is ignored, not dropped.

## Out of scope

- Keyword search: a later change can add a search-input block ported from `ls-plugin/search-filter`.
- Price range or slider filters, A–Z filters, map views.
- Changing `tsp-theme` templates (separate repo and PR).
- Removing the deprecated code (that is a future major version).
