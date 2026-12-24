=== Eolas Chatbot ===
Contributors: eolas
Tags: chatbot, ai, assistant, voice, chat
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.1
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
* Custom footer credit and custom CSS
* Floating button on all or selected pages, or the [eolas_chatbot] shortcode inside a page
* Settings page with a live preview (desktop/phone, light/dark, open/closed), conditional options, export/import and per-tab reset
* Message limits per visitor and for the whole site, message length limit, consent prompt, privacy notice, conversation retention
* The private key stays on your server

== Installation ==

1. In Eolas, import "WordPress Chatbot.eworkflow". Open its Connect node and press Generate Keys.
2. Upload and activate this plugin.
3. Go to Settings → Eolas Chatbot and paste the public key and the private key (the Connect node's Secret Key). Press Test connection.

== Frequently Asked Questions ==

= Where are conversations stored? =

In your Eolas workflow's Files, in chats/<session>.json, and in each visitor's browser so the chat survives page changes. Set how long Eolas keeps them under Behaviour & privacy.

= Live calls don't connect =

The visitor's browser connects to Eolas directly for a call, so a company network or browser extension that blocks WebSockets also blocks calls. Text and voice messages go through WordPress and keep working. Also check that your Eolas account has credits left.

== Changelog ==

= 1.0.1 =
* Updated the bundled Eolas workflow SDK for JavaScript to 1.1.1.
* WordPress now talks to Eolas with the Eolas workflow SDK for PHP.

= 1.0.0 =
* First release.
