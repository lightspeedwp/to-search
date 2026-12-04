// Since 2.0.0 the plugin ships no compiled CSS or JavaScript; gulp only
// regenerates the translation template.
const gulp  = require('gulp');
const sort  = require('gulp-sort');
const wppot = require('gulp-wp-pot');

const potOptions = {
	domain: 'to-search',
	package: 'to-search',
	bugReport: 'https://github.com/lightspeedwp/to-search/issues',
	team: 'LightSpeed <webmaster@lsdev.biz>'
};

function wordpressPot() {
	return gulp.src(['**/*.php', '!node_modules/**', '!vendor/**'])
		.pipe(sort())
		.pipe(wppot(potOptions))
		.pipe(gulp.dest('languages/to-search.pot'));
}

exports['wordpress-pot'] = wordpressPot;
exports.default = wordpressPot;
