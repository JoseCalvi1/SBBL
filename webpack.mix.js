const mix = require('laravel-mix');

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel application. By default, we are compiling the Sass
 | file for the application as well as bundling up all the JS files.
 |
 */

mix.js('resources/js/app.js', 'public/js')
    .vue()
    .autoload({
        jQuery:  ['$', 'window.jQuery', 'jQuery']
    })
    .sass('resources/sass/app.scss', 'public/css')
    .copy('resources/js/hub.js', 'public/js/hub.js')
    .copy('resources/js/hub-camera.js', 'public/js/hub-camera.js')
    .copy('resources/js/stats.js', 'public/js/stats.js');
