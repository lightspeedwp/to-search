## ADDED Requirements

### Requirement: Taxonomy filter block SHALL offer dropdown, checkbox and radio displays

`to-search/taxonomy-filter` SHALL be insertable only inside `core/query`. Its `displayType` attribute SHALL be `dropdown` (single select, with an "All" option), `checkbox` (multi-select) or `radio` (single select, with an "All" option).

#### Scenario: Checkbox multi-select

- **WHEN** a visitor ticks "Solo Traveller" and then "Romance Seekers" in a checkbox `who` filter
- **THEN** the URL SHALL become `?filter-who=solo-traveller,romance-seekers` and both boxes SHALL stay ticked after navigation

#### Scenario: Radio single-select

- **WHEN** a visitor picks "On a budget" and then "Going all out" in a radio `budget` filter
- **THEN** only `going-all-out` SHALL be in the URL

#### Scenario: Dropdown reflects the active value on load

- **WHEN** the page loads with `filter-when=june`
- **THEN** the dropdown SHALL show "June" as selected

### Requirement: The block SHALL configure the TSP filters without code

The editor SHALL provide a taxonomy picker (limited to taxonomies on the Query Loop's post type), a label and a show-label toggle, all-items text, show-count, hide-empty, order (`name`, `count`, `term_order`, `slug`), include and exclude term lists, and a "show N more" limit with expand and collapse text.

#### Scenario: Recreate the live "When" filter

- **WHEN** an editor adds the block with taxonomy `when`, display `checkbox`, order `term_order`, show count on
- **THEN** the front end SHALL list January–December in term order, each with its contextual count

### Requirement: Empty options SHALL follow the hide-empty setting

#### Scenario: Ghost options

- **WHEN** hide-empty is off and an option's contextual count is 0
- **THEN** the option SHALL render disabled (`aria-disabled="true"`) with "(0)" when counts are shown

### Requirement: The block SHALL work without JavaScript

#### Scenario: No-JS submit

- **WHEN** JavaScript is off and a visitor ticks two checkboxes and presses "Apply filters"
- **THEN** the GET request SHALL be accepted (array or comma format) and the results SHALL be filtered

### Requirement: Controls SHALL be accessible

Checkbox and radio groups SHALL use `fieldset` and `legend`. The dropdown SHALL have an associated `label`. Keyboard users SHALL be able to reach and change every option, and focus SHALL return to the changed control after client-side navigation.
