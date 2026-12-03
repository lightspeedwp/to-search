---
file_type: openspec
title: "Tasks: WP_Query search filters for Tour Operator"
created_date: 2026-12-01
last_updated: 2026-12-01
status: draft
---

# Tasks: stacked PRs

Each PR branches from the one before it. The first branches from `develop`. Each PR targets the branch below it, so each diff stays small and can be reviewed on its own. Branch names follow `{type}/{scope}-{title}`. Testing is on <https://thesafaripartners.local/> (to-search is checked out in that Studio site's plugins folder).

```text
develop
 └─ PR1 docs/search-filters-spec
     └─ PR2 build/search-filters-block-pipeline
         └─ PR3 refactor/search-filters-deprecate-legacy
             └─ PR4 feat/search-filters-query-service
                 └─ PR5 feat/search-filters-taxonomy-filter
                     └─ PR6 feat/search-filters-field-filter
                         └─ PR7 feat/search-filters-results-count
                             └─ PR8 feat/search-filters-sort
                                 └─ PR9 feat/search-filters-pagination
                                     └─ PR10 chore/search-filters-release-2-0-0
```

## PR1: Spec (this change)

- [ ] 1.1 Add `.github/specs/wp-query-search-filters/` (proposal, design, tasks, capability specs).
- [x] 1.2 Resolve the open questions in design.md and update the spec.

## PR2: Build pipeline (`block-build-pipeline`)

- [ ] 2.1 Add `webpack.config.cjs` (default config + `webpack-remove-empty-scripts` + Sentry `hidden-source-map`), and remove `webpack.config.js`.
- [ ] 2.2 Move the legacy block source to `src/legacy/block-to-search/` and keep it building to the same handles.
- [ ] 2.3 Update `package.json` scripts (`build --experimental-modules`, `start`, `lint:*`, `i18n`, `plugin-zip`), and add `webpack-remove-empty-scripts`.
- [ ] 2.4 Add `classes/class-plugin.php` with a `register_blocks()` that globs `build/blocks/*/block.json`.
- [ ] 2.5 Update CI: build check, PHP matrix 8.0–8.4, `phpcs` for `classes/` excluding `classes/deprecated/`. Bump `composer.json` to `php >=8.0`.
- [ ] 2.6 Check: `npm ci && npm run build` is clean, and the legacy block still loads in the editor.

## PR3: Deprecate legacy (`legacy-search-deprecation`)

- [ ] 3.1 `git mv` the FacetWP and SearchWP classes, `includes/pluggable.php` and the legacy block init into `classes/deprecated/`.
- [ ] 3.2 Add `class-deprecated-loader.php` (`plugins_loaded` priority 20, FacetWP/SearchWP detection, `to_search_load_legacy` filter).
- [ ] 3.3 Add `_deprecated_file()` and a dismissible admin notice. Add `@deprecated 2.0.0` docblocks.
- [ ] 3.4 Change `to-search.php` to load `TO_Search\Plugin` and the deprecated loader only.
- [ ] 3.5 Check: with FacetWP active (local), behaviour matches 1.4.3. With FacetWP inactive, no legacy hooks are registered (`has_filter( 'facetwp_facet_html' )` is false).

## PR4: Query service (`query-filtering`)

- [ ] 4.1 `class-field-sources.php`: registry, built-in `country`, `accommodation-country` and `duration`, clash check, `GET /to-search/v1/field-sources`.
- [ ] 4.2 `class-sort-options.php`: registry, built-in options, `EXISTS`/`NOT EXISTS` meta clauses.
- [ ] 4.3 `class-filter-query.php`: URL parsing (comma and `[]` forms), allowlist, `pre_get_posts` + `query_loop_block_query_vars`, inner-block discovery in `render_block_data`, forced enhanced pagination.
- [ ] 4.4 `class-option-counts.php`: options, contextual counts with `DISTINCT`, transient cache and invalidation.
- [ ] 4.5 PHPUnit tests: allowlist, OR/AND building, archive term kept, sort keeps posts without meta, counts de-duplicated.
- [ ] 4.6 Check on thesafaripartners.local with URL parameters only (no blocks yet).

## PR5: Taxonomy filter block (`taxonomy-filter-block`)

- [ ] 5.1 Port `ls-plugin/taxonomy-filter` to `src/blocks/taxonomy-filter/`: drop the buttons display and colour attributes, add `checkbox` and `radio`, label, hide-empty, include/exclude, `term_order`.
- [ ] 5.2 `render.php`: form markup, fieldset/legend, disabled ghost options, no-JS Apply button.
- [ ] 5.3 `view.js` (script module): build the comma URL, debounce, router navigate, full-load fallback, focus restore.
- [ ] 5.4 `edit.js`: taxonomy picker limited to the Query Loop post type, `ServerSideRender` preview.
- [ ] 5.5 Check: build the Safari Style, Type of Traveller, Time of Year and Budget filters on the travel-style archive locally, and compare their counts with the live page.

## PR6: Field filter block (`field-filter-block`)

- [ ] 6.1 `src/blocks/field-filter/`, sharing render and view helpers with the taxonomy filter (`src/shared/`).
- [ ] 6.2 Source picker from the REST route, thumbnail option for `post_relation`.
- [ ] 6.3 Check: Country filter. Option list and counts match the live "Where" list (South Africa 1, Namibia 1, Botswana 8, Kenya 15, Zimbabwe 5, Tanzania 10 on flying-safaris, allowing for data differences between live and local).

## PR7: Results count block (`results-count-block`)

- [ ] 7.1 `src/blocks/results-count/` with singular, plural and none text, tokens, `role="status"`.
- [ ] 7.2 Check: "30 trips found" on flying-safaris, singular and none cases, updates after filtering.

## PR8: Sort block (`sort-block`)

- [ ] 8.1 `src/blocks/sort/`: option picker, ordering and custom labels, "Sort by" placeholder.
- [ ] 8.2 Check: the four live options. Duration sort keeps tours with no duration (total unchanged).

## PR9: Pagination block (`pagination-block`)

- [ ] 9.1 `src/blocks/pagination/`: numbers, previous and next, mid size, real links.
- [ ] 9.2 `view.js`: router `navigate()`, keep filters and sort, scroll to the Query Loop top, focus management.
- [ ] 9.3 Check: changing pages on flying-safaris does not reload the page (no document request in network log), works without JS, and works on both an `inherit` and a custom Query Loop.

## PR10: Release 2.0.0

- [ ] 10.1 Bump the version in `to-search.php`, `package.json` and `readme.txt`. Set `Requires at least: 6.5` and `Requires PHP: 8.0`.
- [ ] 10.2 Changelog, readme block docs, and a block pattern "Tour search: filters + results" (sidebar filters, count, sort, grid, pagination).
- [ ] 10.3 Full regression on thesafaripartners.local: no-JS, keyboard, mobile width, FacetWP active and inactive.
- [ ] 10.4 Follow-ups outside this repo: `tsp-theme` template update, `destination_to_tour` duplicate-row cleanup.
