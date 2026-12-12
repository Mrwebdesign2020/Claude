/**
 * Extends the @wordpress/scripts webpack config with the plugin's entry points.
 */
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		admin: path.resolve( __dirname, 'src/admin/index.ts' ),
		colors: path.resolve( __dirname, 'src/admin/colors.scss' ),
		settings: path.resolve( __dirname, 'src/settings/index.tsx' ),
		variations: path.resolve( __dirname, 'src/variations/index.tsx' ),
		product: path.resolve( __dirname, 'src/product/index.tsx' ),
		'product-list': path.resolve( __dirname, 'src/product-list/index.ts' ),
		swatches: path.resolve( __dirname, 'src/swatches/index.ts' ),
	},
};
