=== Copy to Clipboard ===
Contributors: litonice13
Tags: clipboard, copy to clip, copy text clipboard, copy code to clipboard
Requires at least: 6.3
Tested up to: 7.2
Stable tag: 1.0.2
Requires PHP: 7.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Copy to Clipboard WordPress plugin helps you to copy anything to clipboard from your landing page.

== Description ==
Copy To Clipboard is a WordPress plugin that makes it simple to copy & paste text, paragraphs, blockquotes, coupons codes and source codes from your WP website with a single click. It's an efficient way to save effort and time while navigating through your WordPress site content.

Copy To Clipboard plugin add a copy button to any text, paragraph, blockquote, or coupon on your WordPress website. Once a user clicks on the copy button, the text is automatically copied to their clipboard, making it easy for them to share the content with others.

**Free features**

* Copy buttons on all code blocks and quotes of your site, switched on with one checkbox in "Copy2Clipboard", tab "Settings"
* Block and shortcode, with a Builder that shows a live preview
* Save as many buttons as you need in the Builder and use each with a short shortcode like `[copy2clip id="1"]`: change a saved button once and it changes everywhere
* Three layouts: field with button, text with button inside a sentence, or button only
* Show a different text than the one that is copied, for example a short name for a long link
* Colors, texts, button position and tooltip
* Shortcode `[pxlabsc2c_copy]` with four looks (inline, button, icon and cover) that copies text, HTML, images, JSON or SVG, from the shortcode or from any element of the page. `[copy]`, `[ctc]` and `[copy_inline]` do the same, unless another plugin uses these names
* Blocks: Copy Button, Copy Icon, Icon, Social Share and Term Title. In a Query Loop, the copy blocks copy each post
* 16 Elementor widgets: Copy Button, Copy Icon, Email Sample, Email Address, Phone Number, Blockquote, Code Snippet, Message, Wish, Shayari, SMS, Deal, Coupon, AI Prompt Generator, Table and Contact Information
* Scripts and styles load only on pages with a copy button
* Announces "Copied" to screen readers

**[Pro features](https://pixarlabs.com/copy-to-clipboard)**

* Copy Rules: add copy buttons to any element by CSS selector, with a live preview, eight positions and your own saved styles
* Conditions: show the buttons only on chosen pages, post types, addresses or devices, or to signed-in visitors or user roles
* Copy as text, HTML, image, JSON or SVG, and open a page after copying
* Copy buttons on any element of your site, by CSS selector and post type
* Coupons: hide the code until it is copied and open a link, such as your shop, at the same time
* Analytics: how often your buttons are used, by rule, page, source and device, with CSV export and without personal data

The plugin is fully customizable, allowing you to change the button text, button style, and button position to match your website's branding and design. You can also choose whether to include a tooltip or not, which will provide users with a message once they copy the text.

Copy To Clipboard is perfect for bloggers, marketers, and website owners who want to make it easy for their users to share content. Whether you're sharing a discount code, a product description, or a quote, this plugin will help you streamline the sharing process and improve the user experience on your website.

== Installation ==
1. Install the plugin from "Plugins > Add New", or upload the "copy-to-clipboard" folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Add the "Copy To Clipboard" block to your content, or create a shortcode in "Copy2Clipboard > Builder" and paste it in.

### Liked copy-to-clipboard Plugins?
Rate us on [WordPress Forum](https://wordpress.org/support/plugin/copy-to-clipboard/reviews/#new-post) 🙂


== External services ==
The plugin works without contacting any server. Only when you choose so, it sends data to Pixar Labs (`bo.jeweltheme.com`), the author of this plugin:

* **Discount form:** the name and email address you enter, when you submit the form.
* **Deactivation survey:** your answer, name and email address, when you click "Submit & Deactivate". "Skip" sends nothing.
* **Diagnostic data:** when you click "Allow" in the notice, once: server, PHP, MySQL and WordPress versions, theme, list of plugins, number of users, site language, name and URL, your name and email address, and the IP address of the server. The IP address is looked up at [icanhazip.com](https://icanhazip.com/), a service of [Cloudflare](https://www.cloudflare.com/privacypolicy/).

[Privacy Policy](https://pixarlabs.com/privacy-policy)

== Source Code ==
[Source Code](https://github.com/litonarefin/copy-to-clipboard)

== Support ==
[Support Forum](https://pixarlabs.com/contact)
[Pre-Sale Questions](https://pixarlabs.com/contact)

== ✋Want More - ==

If you like our copy-to-clipboard plugin then why not check some other plugins that developed by us:

🚀 [WP Adminify:](https://wordpress.org/plugins/adminify/) - The best WordPress Dashboard Customization plugin available in the market. With this plugin you will get 18+ modules like Dark Mode, Menu Editor, Folders, Dashboard Widget Manager, Login Customizer, Admin Columns, Activity Logs and many more.

🚀 [Master Blocks:](https://wordpress.org/plugins/ultimate-blocks-for-gutenberg/) - "Master Blocks" is a powerful WordPress plugin designed to enhance the functionality of the Gutenberg block editor. With this plugin, users can unlock a wide range of new blocks, offering greater flexibility and creativity when designing and customising their website's content.

🚀 [Master Addons:](https://wordpress.org/plugins/master-addons/) - One of the best Elementor Addon plugin that packed with 70+ elements and extensions. You will get all essential elements to design any type Website.

🚴🏻‍♂️ [Image Comparison for Elementor:](https://wordpress.org/plugins/image-comparison-elementor-addon/) - This plugin dedicatedly made for image comparison element. You will get a multiple variation for image comparison. Showcase your before after work easily with the help of this plugin.

🍡 [Master Accordion:](https://wordpress.org/plugins/wp-awesome-faq/) - If you are a default WordPress user and need a proper accordion plugin then Master Accordion is for you. You can add as much accordion as you need in multiple way.

🏕 [WordPress prettyPhoto:](https://wordpress.org/plugins/prettyphoto/) - This plugin helps you to enable lightbox for your any media file, flash, YouTube, iframes and ajax. Just enable PreetyPhoto in your desired media file and you are done.


== Frequently Asked Questions ==
= How do I add the copy button to my website? =

To add the copy button, simply wrap the text you want to copy in the following shortcode:

[copy2clip text_to_copied="copied text"]


= How do I add copy buttons to all code blocks? =

Go to "Copy2Clipboard", open the "Settings" tab, switch on code blocks and save. No post has to be edited.

= Which options does the [copy] shortcode have? =

`text`, `display`, `target`, `copy-as` (text, html, text_and_html, image, json, svg), `preset` (inline, button, icon, cover), `button-text`, `success-text`, `tooltip`, `icon`, `icon-position`, `show-icon`, `color`, `bg`, `hover-bg`, `icon-color`, `class` and `id`. For example:

[copy preset="button" text="SAVE20" button-text="Copy code"]

= Can I customize the button text and style? =

Yes. The Builder in the "Copy2Clipboard" menu sets the texts, colors, button position and tooltip with a live preview and gives you the shortcode. The block has the same options in its sidebar.

= Is the plugin compatible with my theme? =

Copy To Clipboard should be compatible with most WordPress themes. However, if you experience any issues with the plugin, please contact us for support.

== Screenshots ==
1. Shortcode - Gutenberg 
2. Frontend - Copy to Clipboard

== Changelog ==
= 1.0.2 =
* Added: Shortcodes `[pxlabsc2c_copy]`, `[copy]`, `[ctc]` and `[copy_inline]`
* Added: Copy Button, Copy Icon, Icon, Social Share and Term Title blocks
* Added: 16 Elementor widgets
* Added: Copy Rules with conditions, saved styles and analytics (Pro)
* Changed: WordPress 6.3 and PHP 7.4 or newer are required
* Added: Builder to create a shortcode with a live preview
* Added: Copy To Clipboard block
* Added: Automatic copy buttons for code and quotes
* Added: Inline and button only layouts, and a separate text to show
* Improved: Scripts and styles load only on pages with a copy button
* New: Save multiple buttons in the Builder, each with its own short shortcode
* Improved: No promotions are loaded from other servers, and forms say what they send
* Improved: Screen readers announce that the text was copied
* Added: Options for colors, button position, copied text and tooltip
* Fixed: Translations are no longer loaded too early
* Fixed: With several copy buttons on a page, each now copies its own text
* Fixed: Custom button text is restored after copying

= 1.0.1 (25-5-2022) =
* Compatiblity check with Gutenberg latest version

= 1.0.0 (12-17-2022) =
* Initial release of the plugin.

== Upgrade Notice ==
