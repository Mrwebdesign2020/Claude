const defaultConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...defaultConfig,
	{
		rules: {
			// Props are typed in TypeScript; @param lines would repeat them.
			'jsdoc/require-param': 'off',
			'jsdoc/check-tag-names': [ 'error', { definedTags: [ 'vitest-environment' ] } ],
			// Wrapping the input in its label is enough.
			'jsx-a11y/label-has-associated-control': [ 'error', { assert: 'either' } ],
		},
	},
];
