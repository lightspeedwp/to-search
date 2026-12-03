## ADDED Requirements

### Requirement: Blocks SHALL be built in the ls-plugin layout

Each block SHALL live in `src/blocks/<name>/` with `block.json`, `index.js`, `edit.js`, `render.php`, `style.scss` and, where interactive, `view.js`. A `webpack.config.cjs` based on the `@wordpress/scripts` default (with `webpack-remove-empty-scripts`) SHALL output to `build/blocks/<name>/`. `npm run build` SHALL run `wp-scripts build --experimental-modules --config webpack.config.cjs` so view scripts are built as script modules.

#### Scenario: Fresh build

- **WHEN** `npm ci && npm run build` runs on a clean checkout with Node 24
- **THEN** `build/blocks/{taxonomy-filter,field-filter,results-count,sort,pagination}/` SHALL each contain `block.json`, `index.js`, `index.asset.php` and `render.php`, plus `view.js` and `view.asset.php` where the block has a view module

#### Scenario: Registration from metadata

- **WHEN** the plugin loads on WordPress 6.5+
- **THEN** each block SHALL be registered with `register_block_type( LSX_TO_SEARCH_PATH . 'build/blocks/<name>' )`, and no script or module SHALL be registered by hand

### Requirement: The build SHALL keep Sentry source maps and the legacy assets

#### Scenario: Sentry release build

- **WHEN** `SENTRY_SOURCEMAPS` is set
- **THEN** webpack SHALL emit hidden source maps without changing the built JS

#### Scenario: Legacy assets

- **WHEN** the legacy code is still shipped
- **THEN** gulp SHALL still build `assets/css` and `assets/js`, and the legacy block SHALL build from `src/legacy/`

### Requirement: CI SHALL check the build and code standards

#### Scenario: Stale build

- **WHEN** a PR changes `src/` without rebuilding
- **THEN** the CI `assets` job SHALL fail

#### Scenario: Lint

- **WHEN** CI runs
- **THEN** `npm run lint:js`, `npm run lint:css` and `phpcs` on `classes/` (excluding `classes/deprecated/`) SHALL pass
