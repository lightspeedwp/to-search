## MODIFIED Requirements

### Requirement: FacetWP and SearchWP code SHALL move to `classes/deprecated/` and load only when needed

All code that depends on FacetWP or SearchWP SHALL move, unchanged in behaviour, to `classes/deprecated/`. This covers `class-lsx-to-search.php`, `class-lsx-to-search-admin.php`, `class-lsx-to-search-frontend.php`, `class-lsx-to-search-facetwp.php`, `class-to-search-destination-facet.php`, `includes/pluggable.php`, and the legacy block registration in `src/init.php`. A loader SHALL require it on `plugins_loaded` only when FacetWP (`class_exists( 'FacetWP' )`) or SearchWP (`defined( 'SEARCHWP_VERSION' )` or `class_exists( 'SWP_Query' )`) is active. The `to_search_load_legacy` filter SHALL be able to override that decision.

#### Scenario: FacetWP active

- **WHEN** FacetWP is active
- **THEN** the legacy classes, the `to-search/to-search-block` block, the legacy assets and the TO settings fields SHALL load and behave as in 1.4.3

#### Scenario: Neither plugin active

- **WHEN** FacetWP and SearchWP are both inactive
- **THEN** no file in `classes/deprecated/` SHALL be loaded, no `facetwp_*` or `searchwp_*` hook SHALL be added, and the new blocks SHALL still work

#### Scenario: Deprecation notice

- **WHEN** the legacy code loads and `WP_DEBUG` is on
- **THEN** `_deprecated_file()` SHALL be called once per request with version `2.0.0` and the replacement blocks named

#### Scenario: Admin notice

- **WHEN** the legacy code loads
- **THEN** users with `manage_options` SHALL see a dismissible notice naming the removal version and the replacement blocks

### Requirement: The deprecated code SHALL be removed in 4.0.0

The code SHALL be marked `@deprecated 2.0.0` with a removal target of 4.0.0 in each file's docblock, in `readme.txt` and in `changelog.txt`.
