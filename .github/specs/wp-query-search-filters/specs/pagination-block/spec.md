## ADDED Requirements

### Requirement: Pagination block SHALL change page without a page reload

`to-search/pagination` SHALL be insertable only inside `core/query`. It SHALL render a `<nav>` with an `aria-label`, page-number links, and optional previous and next links (default text "Previous page" and "Next page"). Its view script module SHALL navigate with the Interactivity API router, so the browser does not do a full document load.

#### Scenario: Next page

- **WHEN** a visitor on page 1 of flying-safaris (30 results, 12 per page) presses "Next page"
- **THEN** the Query Loop region SHALL show results 13–24, the URL SHALL update to page 2, the results count SHALL update, and no full page load SHALL happen

#### Scenario: Filters kept

- **WHEN** a visitor changes page while `filter-who=solo-traveller&sort=title-asc` is active
- **THEN** the page link SHALL keep both parameters

#### Scenario: Core client navigation disabled

- **WHEN** core has set `clientNavigationDisabled` for the Query Loop because it holds non-interactive blocks
- **THEN** the pagination block SHALL still navigate through the router without a reload

### Requirement: Pagination SHALL work without JavaScript and be accessible

#### Scenario: No JavaScript

- **WHEN** JavaScript is off
- **THEN** each page link SHALL be a normal `<a href>` that loads the right page

#### Scenario: Current page and focus

- **WHEN** a page is shown
- **THEN** the current page SHALL be marked with `aria-current="page"`, and after client-side navigation focus SHALL move to the top of the Query Loop results

#### Scenario: One page only

- **WHEN** all results fit on one page
- **THEN** the block SHALL render nothing
