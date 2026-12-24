<div align="center">

<a href="https://wordpress.org/plugins/info-cards/">
  <img src="https://ps.w.org/info-cards/assets/banner-1544x500.png?rev=3623293" alt="Info Cards: team, product and info cards for WordPress" width="100%">
</a>

# Info Cards

**A WordPress block for showing text, images and links in neat, responsive cards. No code needed.**

[![Version](https://img.shields.io/wordpress/plugin/v/info-cards?label=version&color=4527a4)](https://wordpress.org/plugins/info-cards/)
[![Active installs](https://img.shields.io/wordpress/plugin/installs/info-cards?color=2563eb)](https://wordpress.org/plugins/info-cards/)
[![Rating](https://img.shields.io/wordpress/plugin/stars/info-cards?color=f59e0b)](https://wordpress.org/support/plugin/info-cards/reviews/)
[![Tested with WordPress](https://img.shields.io/wordpress/plugin/tested/info-cards)](https://wordpress.org/plugins/info-cards/)
[![License](https://img.shields.io/badge/license-GPLv3%2B-22c55e)](https://www.gnu.org/licenses/gpl-3.0.html)

[**Download from WordPress.org**](https://wordpress.org/plugins/info-cards/) &nbsp;·&nbsp;
[Try it in your browser](https://playground.wordpress.net/?plugin=info-cards&url=/wp-admin/post-new.php) &nbsp;·&nbsp;
[Demos](https://bplugins.com/products/info-cards/#demos) &nbsp;·&nbsp;
[Pricing](https://bplugins.com/products/info-cards/pricing/) &nbsp;·&nbsp;
[Support](https://wordpress.org/support/plugin/info-cards/)

</div>

## What is it?

Info Cards adds one block to the WordPress editor. Insert it, pick a theme, then give each card a title, a description, an image and a button. Use it for services, products, team members, features, or any set of links that should look good side by side.

You can also build cards once and show them anywhere, including other page builders, with a shortcode.

## Screenshots

| Default | Theme 1 |
| :---: | :---: |
| <img src="https://ps.w.org/info-cards/assets/screenshot-1.png?rev=3477723" alt="Default theme: image above the title, description and button" width="420"> | <img src="https://ps.w.org/info-cards/assets/screenshot-2.png?rev=3477723" alt="Theme 1: text and button above the image" width="420"> |
| **Theme 3** | **Theme 5** |
| <img src="https://ps.w.org/info-cards/assets/screenshot-4.png?rev=3477723" alt="Theme 3: image beside the text" width="420"> | <img src="https://ps.w.org/info-cards/assets/screenshot-6.png?rev=3477723" alt="Theme 5: colored cards with a raised image" width="420"> |

See all of them on the [WordPress.org page](https://wordpress.org/plugins/info-cards/#screenshots).

## Features

- **6 themes:** Default and Theme 1 to Theme 5.
- **Flexible layout:** vertical or horizontal cards, with columns set separately for desktop, tablet and mobile.
- **Full styling:** fonts, colors, gradients, spacing, rounded corners and shadows.
- **Shortcode:** show saved cards in any page builder with `[icb id="123"]`.
- **Click analytics:** clicks per card for the last 7, 30 or 90 days, with CSV export. The data stays in your own database.
- **Privacy-friendly:** Google Fonts are off by default on new sites.

## Getting started

**Requirements:** WordPress 6.5 or later, PHP 7.4 or later.

1. In your WordPress dashboard, go to **Plugins > Add New** and search for **Info Cards**.
2. Install and activate the plugin by **bPlugins**.
3. Edit a page or post, click **+** and add the **Info Cards** block.
4. Choose a theme, fill in your cards and publish.

**To use the shortcode:** build your cards under **Info Cards > ShortCodes**, then paste the shortcode where you want them to appear.

## Free and Pro

This repository holds the free plugin. [Info Cards Pro](https://bplugins.com/products/info-cards/pricing/) is a separate plugin.

| | Free | Pro |
| --- | :---: | :---: |
| Themes | 6 | 13 |
| Extra card blocks, such as News Cards and Expanding Flex Cards | – | 8 |
| Shortcode | ✓ | ✓ |
| Click analytics | 7, 30 or 90 days | Custom date ranges |
| Support | [Forum](https://wordpress.org/support/plugin/info-cards/) | Priority |

**[See Info Cards Pro pricing](https://bplugins.com/products/info-cards/pricing/)**

<details>
<summary><strong>See some Pro designs</strong></summary>
<br>

| Theme 7 | Theme 8 |
| :---: | :---: |
| <img src="https://ps.w.org/info-cards/assets/screenshot-8.png?rev=3477723" alt="Pro Theme 7: colorful tilted cards" width="420"> | <img src="https://ps.w.org/info-cards/assets/screenshot-9.png?rev=3477723" alt="Pro Theme 8: team profile cards" width="420"> |
| **Animated Gradient Cards** | **Expanding Flex Cards** |
| <img src="https://ps.w.org/info-cards/assets/screenshot-15.png?rev=3516951" alt="Pro block: cards with an animated gradient border" width="420"> | <img src="https://ps.w.org/info-cards/assets/screenshot-17.png?rev=3516951" alt="Pro block: image panels that expand" width="420"> |

</details>

## For developers

The block is built with React and `@wordpress/scripts`. It uses the shared component library [bpl-tools](https://github.com/bPlugins/bpl-tools), which must sit next to this repository:

```bash
git clone https://github.com/bPlugins/info-cards-free.git
git clone --branch v3.1.2 https://github.com/bPlugins/bpl-tools.git

cd info-cards-free
npm ci --legacy-peer-deps
npm run build
```

| Command | What it does |
| --- | --- |
| `npm start` | Rebuilds while you work (development build) |
| `npm run build` | Creates the production build in `build/` |
| `npm run guard` | Checks that saved cards stay compatible and nothing external is loaded |

| Folder | Contents |
| --- | --- |
| `src/blocks/info-cards/` | The block: editor, front end and styles |
| `src/admin/` | The plugin dashboard |
| `includes/` | PHP: plugin setup, settings, analytics |
| `tools/` | Build helpers |

Changes go to `development` first, then `test`, then `main`. Run `npm run build` and `npm run guard` before you commit.

## Help and feedback

- **Question or problem?** Ask in the [support forum](https://wordpress.org/support/plugin/info-cards/).
- **Like the plugin?** [Leave a review](https://wordpress.org/support/plugin/info-cards/reviews/). It helps others find it.
- **What changed?** See the changelog in [readme.txt](readme.txt).

## License

[GPLv3 or later](https://www.gnu.org/licenses/gpl-3.0.html). Made by [bPlugins](https://bplugins.com/).
