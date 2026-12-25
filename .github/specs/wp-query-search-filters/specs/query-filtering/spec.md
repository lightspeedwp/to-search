## ADDED Requirements

### Requirement: Filters SHALL be applied with WP_Query only

The plugin SHALL filter results by changing `WP_Query` arguments (`tax_query`, `meta_query`, `orderby`). It SHALL NOT read or write any search index table (FacetWP `facetwp_index`, SearchWP tables).

#### Scenario: Filtering works with FacetWP and SearchWP inactive

- **WHEN** FacetWP and SearchWP are both inactive and a visitor opens `/safari-style/flying-safaris/?filter-who=solo-traveller`
- **THEN** the Query Loop SHALL list only published tours in the `flying-safaris` travel style that have the `solo-traveller` term

### Requirement: Values within a filter SHALL combine with OR, and filters SHALL combine with AND

#### Scenario: Multiple values in one filter

- **WHEN** the URL has `filter-country=132978,132980` (Botswana, Kenya)
- **THEN** results SHALL include tours linked to Botswana **or** Kenya

#### Scenario: Several filters at once

- **WHEN** the URL has `filter-country=132980&filter-budget=going-all-out`
- **THEN** results SHALL include only tours linked to Kenya **and** in the `going-all-out` budget term

#### Scenario: Archive context is kept

- **WHEN** filters are applied on a taxonomy archive (main query, `inherit: true`)
- **THEN** the archive's own term condition SHALL stay in the query alongside the filter clauses

### Requirement: Only allowlisted parameters SHALL affect the query

The plugin SHALL accept `filter-{taxonomy}` only for public taxonomies registered to the queried post type, `filter-{key}` only for keys in the field-source registry, and `sort` only for keys in the sort registry. Every value SHALL be sanitised. Unknown keys and values SHALL be ignored without error.

#### Scenario: Unregistered meta key in the URL

- **WHEN** the URL has `filter-_edit_lock=1`
- **THEN** the query SHALL be unchanged

#### Scenario: Unknown term slug

- **WHEN** the URL has `filter-who=not-a-term`
- **THEN** that value SHALL be ignored and no PHP warning SHALL be raised

### Requirement: Filters SHALL apply to both the main query and custom Query Loops

#### Scenario: Custom Query Loop

- **WHEN** a `core/query` block with `inherit: false` contains a `to-search/taxonomy-filter` for `who`, and the URL has `filter-who=solo-traveller`
- **THEN** that Query Loop's query vars SHALL include the `who` clause

#### Scenario: Query Loop without a matching filter block

- **WHEN** a second Query Loop on the same page has no filter block for `who`
- **THEN** its query SHALL NOT be changed by `filter-who`

### Requirement: Changing filters SHALL reset pagination

#### Scenario: Filter changed on page 2

- **WHEN** a visitor on page 2 changes any filter or the sort
- **THEN** the new URL SHALL contain no page number and SHALL show page 1

### Requirement: Option counts SHALL be contextual and de-duplicated

The count for each option SHALL be the number of distinct published posts of the queried post type that match all active filters except the filter the option belongs to, plus that option. Counts SHALL NOT use `term->count`.

#### Scenario: Shared taxonomy

- **WHEN** `travel-style` terms are attached to accommodation and tours
- **THEN** counts shown in a tour Query Loop SHALL count tours only

#### Scenario: Duplicate meta rows

- **WHEN** a tour has the same `destination_to_tour` value stored more than once
- **THEN** that tour SHALL be counted once for that country
