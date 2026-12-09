=== microSlider ===
Contributors: johnnynt
Tags: slider, image slider, carousel, gallery, responsive
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.7
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Fast and simple image slider. Create as many sliders as you need and place them with a shortcode or a block.

== Description ==

microSlider is a small image slider for people who want a slider and nothing else. You pick images from the Media Library, set a few options, and place the slider with a shortcode or with the microSlider block.

It prints plain, minimal markup that is easy to restyle with your own CSS, and it only loads its files on pages that actually show a slider.

= Features =

* Unlimited sliders, each with its own images and options
* `[microslider id="1"]` shortcode and a microSlider block for the block editor
* Drag and drop to reorder images
* Autoplay with adjustable speed
* Fade or slide transition
* Fullscreen button
* Navigation arrows and dots, each can be turned off
* Several images per view: choose the slide width (10% to 100%), group slides and set their alignment
* Adaptive height, or a fixed height that fits the tallest image
* Responsive images (`srcset` and `sizes`), lazy loading and the alt text you set in the Media Library
* Touch and keyboard friendly
* No jQuery on the front end
* Settings are stored in the options table: no custom tables and no extra posts

= How to use it =

1. Go to Settings > microSlider.
2. Click "Add new slider" and give it a name, or edit the demo slider that is created for you.
3. Click "Add Images", choose images from the Media Library and drag them into the order you want.
4. Set the options and save.
5. Copy the shortcode shown at the top, for example `[microslider id="1"]`, into a post or page. In the block editor you can add the "microSlider" block instead and pick the slider from a list.

`[microslider]` without an ID shows your first slider.

= For developers =

* `microslider_flickity_options` filters the Flickity options of a slider.
* `microslider_image_size` filters the image size used for the slides (default `full`).
* `microslider_aria_label` filters the accessible name of the slider.
* `microslider_load_assets_everywhere` loads the CSS and JavaScript on every page, as versions before 1.0.7 did.
* To show a slider from a theme template: `<?php echo do_shortcode( '[microslider id="1"]' ); ?>`

= Third-party libraries =

The slider itself is [Flickity](https://flickity.metafizzy.co/) 2.3.0 by Metafizzy, with its [fullscreen](https://github.com/metafizzy/flickity-fullscreen) and [fade](https://github.com/metafizzy/flickity-fade) add-ons, used under the GPLv3 license. Flickity is bundled as the minified file its author distributes; the readable source is at [github.com/metafizzy/flickity](https://github.com/metafizzy/flickity).

The plugin does not connect to any external service and does not collect any data.

== Installation ==

1. In your WordPress admin go to Plugins > Add New, search for "microSlider" and click Install Now. Or upload the `microslider` folder to `/wp-content/plugins/`.
2. Activate the plugin on the Plugins screen.
3. Go to Settings > microSlider. A demo slider is waiting there: replace its images with your own, or add a new slider.
4. Copy the shortcode from the top of that screen into a post or page, or add the microSlider block.

== Frequently Asked Questions ==

= Where do I add, change or remove images? =

Settings > microSlider. Choose the slider on the left, then use "Add Images", drag the images to reorder them, or use the X button on an image to remove it. Save when you are done.

= Can I have more than one slider on the same page? =

Yes. Place as many shortcodes or blocks as you like, also the same slider twice.

= How do I show a slider in a theme template? =

`<?php echo do_shortcode( '[microslider id="1"]' ); ?>`

= How do I change how the slider looks? =

Add your own CSS. The slider has the classes `microslider` and `microslider-{ID}`, and every image has the class `microslider-image`. The class names used before 1.0.7 (`carousel`, `carousel-image`) are still there, so existing custom CSS keeps working.

= Where does the alt text of the images come from? =

From the "Alternative Text" field of each image in the Media Library.

= I updated from 1.0.6. Do I have to change anything? =

No. Your sliders, images, options and shortcodes stay as they are and look the same. Images that are in the Media Library automatically get responsive sizes and their alt text.

= The scripts are not loaded when I print the slider from my own code. =

The plugin loads its files when a slider is printed. If your code prints the slider in an unusual way and that does not work, add this to your theme: `add_filter( 'microslider_load_assets_everywhere', '__return_true' );`

= What happens to my data when I delete the plugin? =

Deactivating keeps everything. Deleting the plugin from the Plugins screen removes its settings from the database. Your images stay in the Media Library.

= Where can I get help? =

In the [support forum](https://wordpress.org/support/plugin/microslider/) on WordPress.org.

== Screenshots ==

1. Settings screen: images, options and the shortcode of a slider
2. A slider on the front end
3. The microSlider block in the block editor

== Changelog ==

= 1.0.7 =
* New: microSlider block for the block editor.
* New: drag and drop to reorder images.
* New: sliders can be renamed.
* New: slide alignment option (left, center, right). Existing sliders keep their look.
* New: `[microslider]` without an ID shows the first slider; the `name` attribute can be used instead of an ID.
* New: images from the Media Library get `srcset`, `sizes`, width, height and their alt text. All images but the first are lazy-loaded.
* New: "Settings" link on the Plugins screen and filters for developers.
* Improved: CSS and JavaScript are only loaded on pages that show a slider, scripts moved to the footer, jQuery is no longer needed on the front end.
* Improved: the plugin CSS only affects microSlider, not other Flickity sliders on the site.
* Improved: settings screen rebuilt with standard WordPress controls, labels and keyboard support; its files load on that screen only.
* Improved: deleting a slider asks for confirmation, and its ID is never reused.
* Improved: all texts can be translated.
* Fixed: PHP error with the `[microslider]` shortcode without attributes.
* Fixed: the settings screen could not be opened after the last slider was deleted (PHP 8).
* Fixed: 35% slide width was shown as 30%.
* Fixed: refreshing the page after adding a slider created it again.
* Fixed: browsers kept an old cached copy of Flickity after an update.
* Fixed: removing an image that was added twice.
* Security: stricter sanitising and escaping on the settings screen.
* Removed: unused files left from an older slider library.
* The settings are now removed from the database when the plugin is deleted.
* License changed to GPLv3 or later, to match the bundled Flickity library.
* Requires WordPress 7.0 and PHP 7.4.

= 1.0.6 =
* Updated Flickity library to 2.3.0
* Fixes in admin area tooltips wording

= 1.0.5 =
* Added fade transition effect
* Support forum URL

= 1.0.1 =
* Updated plugin icon and banner

= 1.0 =
* Initial version

== Upgrade Notice ==

= 1.0.7 =
Fixes PHP 8 errors, loads files only where a slider is shown, adds a block and drag-and-drop ordering. Your sliders and shortcodes keep working.
