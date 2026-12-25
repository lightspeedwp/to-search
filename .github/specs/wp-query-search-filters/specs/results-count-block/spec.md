## ADDED Requirements

### Requirement: Results count block SHALL show the total with editable singular, plural and none text

`to-search/results-count` SHALL be insertable only inside `core/query`. It SHALL read the total from the Query Loop's query (`found_posts`). It SHALL have editable `singularText`, `pluralText` and `noneText` attributes, with defaults `[total] trip found`, `[total] trips found` and `No trips found`. It SHALL support the tokens `[total]`, `[lower]`, `[upper]`, `[page]` and `[pages]`.

#### Scenario: Plural

- **WHEN** 30 tours match
- **THEN** the block SHALL output "30 trips found"

#### Scenario: Singular

- **WHEN** 1 tour matches
- **THEN** the block SHALL output "1 trip found"

#### Scenario: None

- **WHEN** no tours match
- **THEN** the block SHALL output "No trips found"

#### Scenario: Range tokens

- **WHEN** `pluralText` is `Showing [lower]–[upper] of [total] trips` on page 2 with 12 per page and 30 results
- **THEN** the output SHALL be "Showing 13–24 of 30 trips"

### Requirement: The count SHALL update with the results and be announced

#### Scenario: Client-side navigation

- **WHEN** a filter changes and the router replaces the Query Loop region
- **THEN** the count SHALL show the new total, and its wrapper SHALL have `role="status"` and `aria-live="polite"`

### Requirement: The editor SHALL preview the text

#### Scenario: Editing

- **WHEN** the block is selected in the editor
- **THEN** the canvas SHALL preview the plural text with a sample total, and the sidebar SHALL edit all three texts and list the tokens
