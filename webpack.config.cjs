/**
 * Webpack config for to-search.
 *
 * Extends the @wordpress/scripts defaults (the same layout as ls-plugin):
 * - every src/blocks/<name>/block.json is found automatically and built to
 *   build/blocks/<name>/, with viewScriptModule files built as ES modules
 *   (npm run build passes --experimental-modules);
 * - the deprecated FacetWP search block builds from src/legacy/ to
 *   build/legacy/ until it is removed in 4.0.0;
 * - CI sets SENTRY_SOURCEMAPS to upload maps to Sentry. hidden-source-map
 *   writes .map files without changing the built JS, so the committed build/
 *   stays the same.
 */
const path = require( 'path' );
const RemoveEmptyScriptsPlugin = require( 'webpack-remove-empty-scripts' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

const legacyEntries = {
	'legacy/index': path.resolve(
		process.cwd(),
		'src/legacy/block-to-search',
		'index.js'
	),
};

const resolveEntry = ( entry ) =>
	typeof entry === 'function' ? entry() : entry;

const withShared = ( config ) => ( {
	...config,
	devtool: process.env.SENTRY_SOURCEMAPS
		? 'hidden-source-map'
		: config.devtool,
	plugins: [
		...config.plugins,
		new RemoveEmptyScriptsPlugin( {
			stage: RemoveEmptyScriptsPlugin.STAGE_AFTER_PROCESS_PLUGINS,
		} ),
	],
} );

const withLegacy = ( config ) => ( {
	...config,
	entry: () => ( {
		...resolveEntry( config.entry ),
		...legacyEntries,
	} ),
} );

// With --experimental-modules the default export is [ scriptConfig, moduleConfig ].
module.exports = Array.isArray( defaultConfig )
	? [
			withShared( withLegacy( defaultConfig[ 0 ] ) ),
			...defaultConfig.slice( 1 ).map( withShared ),
	  ]
	: withShared( withLegacy( defaultConfig ) );
