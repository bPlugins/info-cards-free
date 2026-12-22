import gulp from 'gulp';
import zip from 'gulp-zip';

// Only the files that ship to users (same list as .github/scripts/stage-dist.sh).
export const bundle = () => gulp.src([
	'info-cards.php',
	'uninstall.php',
	'readme.txt',
	'build/**',
	'assets/**',
	'includes/**',
	'languages/**'
], { base: '.', encoding: false }).pipe(
	zip('info-cards.zip')
).pipe(
	gulp.dest('bundled')
);
