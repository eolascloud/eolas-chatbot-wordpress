=== Eolas Chatbot ===
Contributors: eolascloud
Tags: chatbot, ai, assistant, voice, chat
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A fully customizable text and voice chatbot, answered by your Eolas workflow.

== Description ==

Eolas Chatbot adds an assistant to your site that visitors can type to, send voice messages to, or call for a live spoken conversation. The answers come from the **WordPress Chatbot** workflow running in your Eolas, so you can change how it thinks in the Eolas workflow editor.

* Text chat with Markdown answers, suggested questions and a welcome message
* Voice messages, transcribed by Eolas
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

You need an [Eolas account](https://eolas.cloud/account#signup). There is a free plan; messages and calls use credits from your [Eolas plan](https://eolas.cloud/#pricing).

1. Install and activate this plugin.
2. Download the workflow that answers your visitors: [WordPress Chatbot.eworkflow](https://github.com/eolascloud/eolas-chatbot-wordpress/raw/main/WordPress%20Chatbot.eworkflow).
3. In [Eolas](https://app.eolas.cloud), go to Workflows → Import and choose that file. Open its Connect node and press Generate Keys. Copy both keys now: the secret key is shown only once.
4. In WordPress, go to Settings → Eolas Chatbot. Paste the public key, and paste the secret key into Private key. Press Test connection, then Save changes.
5. Open the Site knowledge tab and press Scan website, so the assistant can look things up on your site.

The [full guide](https://github.com/eolascloud/eolas-chatbot-wordpress) has pictures, every setting and troubleshooting.

== External services ==

This plugin needs Eolas Cloud, an online service that runs the workflow that answers your visitors. The plugin does nothing without it. It connects to `api.eolas.cloud`, and only after you enter your keys in its settings.

**When you test the connection:** your server sends your public key and a one-time token signed with your private key. The private key itself is never sent.

**When a visitor sends a message:** your server sends Eolas the message or voice recording, a random conversation ID, your site's name and address, the title and address of the page the visitor is on (if "Know the current page" is on), and your assistant's settings, such as its name, instructions, knowledge, contact details and voice. When the assistant searches your site, the matching parts of your public content are sent too. With older versions of the workflow, matching content is sent with every message.

**When a visitor starts a live call:** the visitor's browser connects to Eolas directly. Eolas receives the sound of the call and the visitor's IP address, along with the same settings and page details.

**Once a day:** your server asks Eolas to delete old conversations, if you set a number of days for it.

Eolas keeps the conversations in your workflow's files until they are deleted. To answer, it passes messages, recordings and the text to read aloud to the AI and speech providers used by your workflow and by the voice engine you choose in the settings (OpenAI by default; ElevenLabs, Google or Deepgram if you pick them).

Tell your visitors about this in your site's privacy policy. The plugin has a consent prompt and a privacy notice you can turn on.

* Service: [Eolas Cloud](https://eolas.cloud)
* [Terms of service](https://eolas.cloud/terms)
* [Privacy policy](https://eolas.cloud/privacy)

== Frequently Asked Questions ==

= Where are conversations stored? =

In your Eolas workflow's Files, in chats/<session>.json, and in each visitor's browser so the chat survives page changes. Set how long Eolas keeps them under Behaviour & privacy.

= Live calls don't connect =

The visitor's browser connects to Eolas directly for a call, so a company network or browser extension that blocks WebSockets also blocks calls. Text and voice messages go through WordPress and keep working. Also check that your Eolas account has credits left.

= Where is the source code? =

Everything in the plugin is readable source; nothing is minified or compiled. It is developed at [github.com/eolascloud/eolas-chatbot-wordpress](https://github.com/eolascloud/eolas-chatbot-wordpress). It includes two MIT-licensed libraries, also as source: the Eolas workflow SDK for [PHP](https://github.com/eolascloud/workflow-sdk-php) and for [JavaScript](https://github.com/eolascloud/workflow-sdk-js).

== Changelog ==

= 1.0.2 =
* The footer credit is off unless you turn it on.
* The setup notice can be dismissed.
* The readme explains what is sent to Eolas, and when.
* Tested with WordPress 7.2.

= 1.0.1 =
* Updated the bundled Eolas workflow SDK for JavaScript to 1.1.1.
* WordPress now talks to Eolas with the Eolas workflow SDK for PHP.

= 1.0.0 =
* First release.
