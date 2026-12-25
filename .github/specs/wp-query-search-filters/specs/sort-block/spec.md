## ADDED Requirements

### Requirement: Sort options SHALL come from a registry

The plugin SHALL expose a `to_search_sort_options` filter. Each option has a key, a default label, and `orderby` rules (`title`, `date`, `menu_order`, or a meta key with a type and order). The built-in options SHALL be `title-asc`, `title-desc`, `duration-asc`, `duration-desc`, `price-asc`, `price-desc` and `date-desc`.

### Requirement: Sort block SHALL render an order-by dropdown like the live FacetWP sort

`to-search/sort` SHALL be insertable only inside `core/query`. It SHALL render a labelled `<select>` with a placeholder option (default "Sort by") and the options chosen and ordered by the editor, with optional custom labels.

#### Scenario: Recreate the live sort

- **WHEN** an editor selects `title-asc` ("Name A - Z"), `title-desc` ("Name Z - A"), `duration-asc` ("Duration Low to High") and `duration-desc` ("Duration High to Low")
- **THEN** the front end SHALL show exactly those four options after "Sort by"

#### Scenario: Choosing a sort

- **WHEN** a visitor picks "Duration Low to High"
- **THEN** the URL SHALL gain `sort=duration-asc`, keep the current filters, drop the page number, and order results by numeric `duration` ascending

### Requirement: Meta sorts SHALL NOT drop posts that lack the field

#### Scenario: Tours without a duration

- **WHEN** results are sorted by `duration-asc` and some matching tours have no `duration` meta
- **THEN** those tours SHALL still be in the results, after the tours that have a duration, and the total SHALL equal the unsorted total

### Requirement: Unknown sort keys SHALL be ignored

#### Scenario: Tampered URL

- **WHEN** the URL has `sort=meta_value_secret`
- **THEN** the query order SHALL be the Query Loop's configured default
