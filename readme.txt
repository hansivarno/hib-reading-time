=== HIB Reading Time ===
Contributors: hansivar
Tags: reading time, reading progress, progress bar, word count
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show estimated reading time, word count, and a reading progress bar. Adjust reading speed and allow extra time for images.

== Description ==

Someone opening your article on the bus wants to know whether there is time to finish it. Give them an estimate that follows the words and pictures in the article, even when your footer is much longer than the story.

**Features**

* Estimate time from the article and refine it using visible content in the browser.
* Choose words per minute and how long readers spend on each image.
* Show progress or time remaining, and place the estimate automatically or by hand.

**Ways to use it**

* Set 160 words per minute for a technical tutorial and show the total word count.
* Give each photo 10 seconds in a detailed travel diary.

**Getting started**

Start with the automatic estimate above posts at 225 words per minute. Open a long post, enable word count to check the estimate and choose a bar position. To place the estimate yourself, insert the HIB Reading Time block or the shortcode. An explicit placement suppresses the automatic one.

**Shortcode example**

`[hib_reading_time wpm="180" words="1" remaining="1" progress="bottom"]`

If the result differs from the editor, check hidden sections and collapsed details. The first estimate comes from the post content, then the browser checks visible text. Menus, scripts, sidebars and comments are skipped. A short article can be fully visible as soon as the page opens.

[Read the HIB Reading Time guide](https://www.hansivar.no/hib-reading-time.html#how)

**Privacy**

The plugin runs on your site and does not send usage data to HIB Tools.

== Installation ==

1. Install HIB Reading Time from Plugins > Add New Plugin or upload the plugin ZIP.
2. Activate it and open HIB Tools > Reading Time in your dashboard.
3. Review the defaults in the live preview and save your changes. Add the HIB Reading Time block or use the shortcode above to place it in a post or page.

== Frequently Asked Questions ==

= Do photos add time? =

Only when you set seconds per image. Five images at 12 seconds each add one minute before rounding.

= Can I change the wording? =

Use About {minutes} for a number with a localized unit or {n} min for a shorter version. You can also customize the time remaining.

= What happens if I deactivate or delete the plugin? =

Deactivation keeps your settings. To remove them on deletion, select Erase settings in Plugin preferences and save before deleting the plugin.

== Screenshots ==

1. A studio journal article shows its estimated reading time and word count.
2. Reading speed and display settings with a preview.
3. The Reading Time block in the WordPress editor.
4. The progress bar follows the reader through an article on a phone.

== Changelog ==

= 1.0.1 =

* Use literal translation strings and validate settings before preview and save.
* Improve handling of labels, form attributes, and save confirmations.
* Load component styles inside the block editor canvas.
* Limit checks for hidden content to elements with class or style attributes.
* Use WordPress.org updates and keep the settings page focused on this plugin.

= 1.0.0 =

* First public release of HIB Reading Time.
* Estimate the reading time of an article and follow the reader’s progress from the first line to the last.
* Includes US English and Norwegian Bokmål.

== Upgrade Notice ==

= 1.0.1 =

This edition uses WordPress.org updates. Existing settings and content are preserved when you replace the previous HIB edition in place.

== Credits ==

Developed by Hans Ivar Bendiksen, HIB Tools. The settings panel uses Fraunces and Inter under the SIL Open Font License 1.1. Both license notices are included in the fonts folder.

== Source code ==

The PHP, JavaScript, and CSS are included in this plugin. No build step is required to use it.
