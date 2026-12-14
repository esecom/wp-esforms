=== [ESeCom] esForms ===
Contributors: esecom
Tags: form, contact form, newsletter, gdpr, survey
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed your esForms forms in WordPress: connect once, then pick a form in a block. GDPR-friendly, no cookies, no tracking.

== Description ==

[esForms](https://forms.esecom.de) is a form service by ES eCommerce from Germany: contact forms, newsletter sign-ups with double opt-in, surveys and callback requests, with answers by email, in your CRM or in Brevo.

This plugin brings your esForms forms into WordPress without copying code:

* **Connect once** under Settings → esForms. You confirm in esForms, no API key to copy.
* **Block „esForms Form“**: pick the form from a list, with a live preview in the editor.
* **Two ways to show it**: in a frame (looks exactly as designed in esForms) or adapted to your website (your theme can style colours and fonts with CSS).
* **Shortcode** for page builders and the classic editor: `[esforms form="slug"]` or `[esforms form="slug" mode="inline"]`.
* **No cookies, no tracking**, works with page caches. Your pages make no request to esForms while they are rendered.
* Works without connection, too: just enter the slug of a form.

You need an esForms account. Forms, answers and design are managed in esForms; the plugin only embeds them.

German translation included.

= External services =

This plugin connects to **esForms** (https://forms.esecom.de), operated by ES eCommerce, Germany.

* **When you connect** (Settings → esForms), your browser is sent to esForms with the address and the title of your website. After you confirm, your server exchanges a one-time code for a token. The token can only read the list of your forms.
* **In the block editor**, your server loads the list of forms (names, slugs, status, links) from esForms. Nothing is sent except the token.
* **On your website**, visitors' browsers load `embed.js` and the form from forms.esecom.de. What visitors enter and send in a form is processed by esForms. esForms sets no cookies.

Terms of use and privacy policy of esForms: https://forms.esecom.de and https://es-ecommerce.de/Impressum/

== Installation ==

1. Install and activate the plugin.
2. Go to Settings → esForms and click „Connect with esForms“. Log in to esForms and confirm.
3. Add the block „esForms Form“ to a page and choose a form.

== Frequently Asked Questions ==

= Do I need an esForms account? =

Yes. The plugin embeds forms that you create in esForms.

= Does the plugin set cookies? =

No. Neither the plugin nor the embedded form sets cookies, so no notice in the cookie banner is needed for the form.

= What does „Adapt to the website“ mean? =

The form is shown without a frame. The design from esForms is the default, but your theme can change colours, fonts and buttons with CSS. If loading fails, the form falls back to the frame automatically.

= Can I use it with Elementor, Divi or the classic editor? =

Yes, with the shortcode `[esforms form="slug"]`.

== Screenshots ==

1. The block „esForms Form“ with a live preview of the form and the settings in the sidebar.
2. Pick the form from the list of your esForms forms; paused and unpublished forms are marked.
3. The form on the website, adapted to the theme (no frame).
4. Settings → esForms after connecting.
5. Connecting: you confirm in esForms which website may list your forms.

== Changelog ==

= 1.0.0 =
* First release: connect with esForms, block „esForms Form“ with preview, shortcode, privacy policy suggestion.

== Support ==

Use the WordPress.org support forum or write to support@esecom.de.

Copyright (C) 2026 ES eCommerce – https://es-ecommerce.de
