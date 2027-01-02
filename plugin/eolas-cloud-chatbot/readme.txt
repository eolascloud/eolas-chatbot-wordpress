=== Eolas Cloud Chatbot ===
Contributors: eolascloud
Tags: chatbot, ai, woocommerce, voice, customer support
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI chatbot and voice assistant for WordPress and WooCommerce that answers from your own pages, products and stock.

== Description ==

Your visitors ask in their own words: "Which plant is safe for my cat?", "How much is delivery to Galway?" Eolas Cloud Chatbot looks it up in your pages, products and stock, and answers in their language.

They can type, send a voice message, or start a live call and talk. You decide its name, tone, colours and what it may use.

The answers come from the **WordPress Chatbot** workflow running in your Eolas Cloud, so you can change how it thinks in the Eolas Cloud workflow editor.

* Text chat with Markdown answers, suggested questions and a welcome message
* Voice messages, transcribed by Eolas Cloud
* Spoken replies (always, for voice messages, or a visitor toggle) with your choice of voice engine and voice
* Live voice calls with interruptions
* Remembers each conversation; knows which page the visitor is on
* Scans your site (pages, posts, products, custom types, categories, WooCommerce and other plugins) and searches it only when a question needs facts, to save credits
* Persona, knowledge, language, reply length, contact details
* Colour presets (or your theme's palette), separate visitor and dark-mode colours, light/dark/auto theme
* Popup or full-height side panel, expand button, size, corner radius, position, font, text size and spacing
* Header styles (solid, gradient, plain), online dot, avatar and avatar shape
* Bubble styles (rounded, soft, square, minimal), message times, copy button, retry on errors
* Chat button icon (or your own image), label, shape and size; a teaser bubble that invites visitors in
* Suggested questions at the start or after every reply, optional chime and unread badge
* Optional footer credit (off by default) and custom CSS
* Floating button on all or selected pages, or the [eolas_chatbot] shortcode inside a page
* Settings page with a live preview (desktop/phone, light/dark, open/closed), conditional options, export/import and per-tab reset
* Message limits per visitor and for the whole site, message length limit, consent prompt, privacy notice, conversation retention
* The private key stays on your server

== Installation ==

You need an [Eolas Cloud account](https://eolas.cloud/account#signup). There is a free plan; messages and calls use credits from your [Eolas Cloud plan](https://eolas.cloud/#pricing).

1. Install and activate this plugin.
2. In [Eolas Cloud](https://app.eolas.cloud), press New workflow and choose [WordPress Chatbot](https://eolas.cloud/templates/wordpress-chatbot), the workflow that answers your visitors.
3. Open its Connect step and press Generate Keys. Copy both keys now: the secret key is shown only once.
4. In WordPress, go to Settings → Eolas Cloud Chatbot. Paste the public key, and paste the secret key into Private key. Press Test connection, then Save changes.
5. Open the Site knowledge tab and press Scan website, so the assistant can look things up on your site.

The [full guide](https://github.com/eolascloud/eolas-chatbot-wordpress) has pictures, every setting and troubleshooting.

== External services ==

This plugin needs Eolas Cloud, an online service that runs the workflow that answers your visitors. The plugin does nothing without it. It connects to `api.eolas.cloud`, and only after you enter your keys in its settings.

**When you test the connection:** your server sends your public key and a one-time token signed with your private key. The private key itself is never sent.

**When a visitor sends a message:** your server sends Eolas Cloud the message or voice recording, a random conversation ID, your site's name and address, the title and address of the page the visitor is on (if "Know the current page" is on), and your assistant's settings, such as its name, instructions, knowledge, contact details and voice. When the assistant searches your site, the matching parts of your public content are sent too. With older versions of the workflow, matching content is sent with every message.

**When a visitor starts a live call:** the visitor's browser connects to Eolas Cloud directly. Eolas Cloud receives the sound of the call and the visitor's IP address, along with the same settings and page details.

**Once a day:** your server asks Eolas Cloud to delete old conversations, if you set a number of days for it.

Eolas Cloud keeps the conversations in your workflow's files until they are deleted. To answer, it passes messages, recordings and the text to read aloud to the AI and speech providers used by your workflow and by the voice engine you choose in the settings (OpenAI by default; ElevenLabs, Google or Deepgram if you pick them).

Tell your visitors about this in your site's privacy policy. The plugin has a consent prompt and a privacy notice you can turn on.

* Service: [Eolas Cloud](https://eolas.cloud)
* [Terms of service](https://eolas.cloud/terms)
* [Privacy policy](https://eolas.cloud/privacy)

== Frequently Asked Questions ==

= Is it free? =

The plugin is free. The answers come from Eolas Cloud, an online service with a free plan and no card needed. Messages and calls use the credits of your plan, and paid plans have more.

= Where are conversations stored? =

In your Eolas Cloud workflow's Files, in chats/<session>.json, and in each visitor's browser so the chat survives page changes. Set how long Eolas Cloud keeps them under Behaviour & privacy.

= Live calls don't connect =

The visitor's browser connects to Eolas Cloud directly for a call, so a company network or browser extension that blocks WebSockets also blocks calls. Text and voice messages go through WordPress and keep working. Also check that your Eolas Cloud account has credits left.

= Where is the source code? =

Everything in the plugin is readable source; nothing is minified or compiled. It is developed at [github.com/eolascloud/eolas-chatbot-wordpress](https://github.com/eolascloud/eolas-chatbot-wordpress). It includes two MIT-licensed libraries, also as source: the Eolas Cloud workflow SDK for [PHP](https://github.com/eolascloud/workflow-sdk-php) and for [JavaScript](https://github.com/eolascloud/workflow-sdk-js).

== Screenshots ==

1. The chat as a side panel, answering from the shop's own pages
2. A visitor sends a voice message, and can listen to the answer
3. A live call that visitors can interrupt
4. The chat button and the chat on a phone
5. Colours that match your site, light or dark
6. Settings: name, personality, language and length of the answers
7. Settings: what the assistant may look up on your site
8. Settings: colours and theme, with a live preview

== Changelog ==

= 1.0.4 =
* The workflow that answers your visitors is now a free template in Eolas Cloud: press New workflow and choose WordPress Chatbot. There is no file to download and import any more. Connected already? Nothing changes for you.

= 1.0.3 =
* The plugin is now called Eolas Cloud Chatbot and has a new folder, `eolas-cloud-chatbot`. WordPress sees it as another plugin: switch the old one off and this one on, then delete the old one. Your settings are kept.
* Updated the bundled Eolas Cloud workflow SDKs: JavaScript 1.2.2 and PHP 1.0.1.

= 1.0.2 =
* The footer credit is off unless you turn it on.
* The setup notice can be dismissed.
* The readme explains what is sent to Eolas Cloud, and when.
* Tested with WordPress 7.2.

= 1.0.1 =
* Updated the bundled Eolas Cloud workflow SDK for JavaScript to 1.1.1.
* WordPress now talks to Eolas Cloud with the Eolas Cloud workflow SDK for PHP.

= 1.0.0 =
* First release.
