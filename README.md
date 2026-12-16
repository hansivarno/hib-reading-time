[![HIB Reading Time](.github/assets/banner-1544x500.png)](https://www.hansivar.no/hib-reading-time.html)

# HIB Reading Time

Show estimated reading time, word count, and a reading progress bar. Adjust reading speed and allow extra time for images.

[Download the plugin ZIP](https://github.com/hansivarno/hib-reading-time/releases/latest/download/hib-reading-time.zip) · [User guide](https://www.hansivar.no/hib-reading-time.html#how) · [Norsk veiledning](https://www.hansivar.no/no/hib-reading-time.html#how) · [Release history](https://github.com/hansivarno/hib-reading-time/releases)

WordPress 6.6+ · PHP 8.1+ · English and Norwegian Bokmål

## Features

- Estimate time from the article and refine it using visible content in the browser.
- Choose words per minute and how long readers spend on each image.
- Show progress or time remaining, and place the estimate automatically or by hand.

## Install and update

- **From GitHub with [hub2wp](https://github.com/WP-Autoplugin/hub2wp)** — install `hansivarno/hib-reading-time` and keep release tracking enabled to receive updates in WordPress.
- **Manual installation** — download `hib-reading-time.zip` above, go to **Plugins → Add New Plugin → Upload Plugin**, select the ZIP and activate it. To get future releases from GitHub, set up tracking in hub2wp or install each new release manually.

Use one update source per installation. The WordPress.org update information in the packaged readme applies to directory installations once available.

## Get started

Start with the automatic estimate above posts at 225 words per minute. Open a long post, enable word count to check the estimate and choose a bar position. To place the estimate yourself, insert the HIB Reading Time block or the shortcode. An explicit placement suppresses the automatic one.

```text
[hib_reading_time wpm="180" words="1" remaining="1" progress="bottom"]
```

If the result differs from the editor, check hidden sections and collapsed details. The first estimate comes from the post content, then the browser checks visible text. Menus, scripts, sidebars and comments are skipped. A short article can be fully visible as soon as the page opens.

## Screenshots

![A studio journal article shows its estimated reading time and word count.](.github/assets/screenshot-1.png)

A studio journal article shows its estimated reading time and word count.

![Reading speed and display settings with a preview.](.github/assets/screenshot-2.png)

Reading speed and display settings with a preview.

![The Reading Time block in the WordPress editor.](.github/assets/screenshot-3.png)

The Reading Time block in the WordPress editor.

![The progress bar follows the reader through an article on a phone.](.github/assets/screenshot-4.png)

The progress bar follows the reader through an article on a phone.

## Support and licensing

[Get help from HIB Tools](https://www.hansivar.no/shop/support/) · [Browse HIB Essentials](https://www.hansivar.no/shop/free/)

Released under [GPL-2.0-or-later](LICENSE.txt). See [credits and source information](readme.txt) for bundled libraries and fonts.

Stable tag: 1.0.1
