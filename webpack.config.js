const defaultConfig = require('@wordpress/scripts/config/webpack.config');

module.exports = {
	...defaultConfig,
	entry: {
		'blocks/rating/index': './src/blocks/rating/index.js',
		quickpostr: './src/quickpostr/index.js',
	},
};
