/**
 * ESLint flat config: the @wordpress/scripts defaults.
 *
 * WordPress packages are provided by WordPress at runtime (dependency
 * extraction), so they are not npm dependencies of this plugin.
 */
const defaultConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...defaultConfig,
	{
		ignores: [ 'build/**', 'assets/**', 'src/legacy/**', 'vendor/**' ],
	},
	{
		files: [ 'src/**/*.js' ],
		rules: {
			'import/no-extraneous-dependencies': 'off',
			'import/no-unresolved': [ 'error', { ignore: [ '^@wordpress/' ] } ],
		},
	},
];
