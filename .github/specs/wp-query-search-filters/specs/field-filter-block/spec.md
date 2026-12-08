## ADDED Requirements

### Requirement: A field-source registry SHALL define which custom fields can be filtered

The plugin SHALL expose a `to_search_field_sources` filter. Each source SHALL declare `label`, `meta_key`, `post_types`, `type` (`post_relation` or `meta_value`), and for `post_relation` sources the related post query. Values in the URL are the stored meta values (post IDs for `post_relation`). Registered sources SHALL be listed to editors through `GET /to-search/v1/field-sources`, which requires the `edit_posts` capability.

#### Scenario: Built-in Country source

- **WHEN** Tour Operator is active
- **THEN** a `country` source SHALL exist with `meta_key` `destination_to_tour`, post type `tour`, and options limited to published `destination` posts with `post_parent = 0`

#### Scenario: Key clash with a taxonomy

- **WHEN** a site registers a field source whose key matches a registered taxonomy name
- **THEN** the source SHALL be rejected and `_doing_it_wrong()` SHALL be called

### Requirement: Field filter block SHALL render a registered source with the three displays

`to-search/field-filter` SHALL be insertable only inside `core/query`. It SHALL offer a source picker (sources for the Query Loop's post type), `displayType` (`dropdown`, `checkbox`, `radio`), label, all-items text, show-count, hide-empty, order (`label`, `count`, `menu_order`), optional thumbnail (for `post_relation`), and a "show N more" limit.

#### Scenario: Recreate the live "Where" filter

- **WHEN** an editor adds the block with source `country`, display `checkbox`, show count on
- **THEN** the front end SHALL list only countries that have at least one matching tour (or all countries, disabled, when hide-empty is off), each with a contextual tour count

#### Scenario: Country URL value

- **WHEN** a visitor ticks Botswana and Kenya
- **THEN** the URL SHALL be `?filter-country=132978,132980` and the query SHALL use those IDs in a `meta_query` `IN` clause on `destination_to_tour`

### Requirement: Field options SHALL be cached and invalidated

#### Scenario: New tour published

- **WHEN** a tour linked to a country that had no tours is published
- **THEN** the cached option list for `country` SHALL be cleared and the country SHALL appear on the next request
