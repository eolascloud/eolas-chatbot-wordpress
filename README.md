<p align="center">
  <img src="docs/images/banner.webp" alt="Eolas Cloud Chatbot for WordPress: a chat window and a live voice call side by side" width="100%">
</p>

<p align="center">
  <a href="LICENSE"><img alt="License: GPL v2 or later" src="https://img.shields.io/badge/license-GPL--2.0--or--later-297975"></a>
  <img alt="WordPress 6.0 or newer" src="https://img.shields.io/badge/WordPress-6.0%2B-21759b?logo=wordpress&logoColor=white">
  <img alt="PHP 7.4 or newer" src="https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white">
  <img alt="Works with WooCommerce" src="https://img.shields.io/badge/WooCommerce-ready-7f54b3?logo=woocommerce&logoColor=white">
</p>

<p align="center">
  <a href="#set-it-up"><b>Set it up</b></a> ·
  <a href="docs/settings.md">Settings</a> ·
  <a href="docs/workflow.md">The workflow</a> ·
  <a href="docs/developers.md">For developers</a> ·
  <a href="docs/troubleshooting.md">Troubleshooting</a>
</p>

An AI assistant for your WordPress site that visitors can type to, send voice messages to, or call. It looks things up on your site before it answers, and it runs on an [Eolas Cloud](https://eolas.cloud) workflow you can open, read and change.

<p align="center">
  <img src="docs/images/chat.gif" alt="A visitor asks which plant is safe for a cat. The assistant recommends the Boston Fern with its price and stock, then works out the total with delivery to Galway." width="900">
</p>

That recording is the real plugin, in real time. Nobody told it the answer: it found the fern, its price and the delivery cost on the shop's own pages, and added them up. (Fern & Kettle is a made-up shop for this demo.)

## Three ways to talk

| Type | Send a voice message | Call |
|---|---|---|
| Replies with links, bold text and lists, plus suggested questions to get started. | The visitor records, Eolas Cloud writes it down, and the reply can be read aloud. | A live conversation. Visitors can interrupt, and the transcript stays in the chat. |

<p align="center">
  <a href="docs/video/live-call.mp4"><img src="docs/images/live-call.webp" alt="Play the recording of a live call with the assistant, one minute, with sound" width="900"></a>
</p>

That's a real call. Only the caller's voice is computer-generated.

However visitors reach it, the assistant replies in their language, unless you choose one.

## What you get

- **Answers from your own site.** It indexes your pages, posts, products and categories, and searches them only when a question needs facts.
- **A shop assistant for WooCommerce.** Prices, sales, stock, variations, shipping zones and payment methods, kept current as your stock changes.
- **Memory.** It remembers the conversation across pages and knows which page the visitor is on.
- **Your personality.** Give it a name, a tone, rules, and somewhere to send people when it can't help.
- **Your design.** Colours, dark mode, popup or side panel, bubble styles, avatar, button, fonts and custom CSS, with a live preview.
- **Limits you control.** Messages per visitor, message length, call length, a consent prompt and automatic deletion of old chats.
- **A private key that stays private.** It never leaves your server.

## Set it up

You need a WordPress site and an [Eolas Cloud account](https://eolas.cloud/account#signup).

**1. Download two files**

- [**eolas-cloud-chatbot.zip**](eolas-cloud-chatbot.zip?raw=true), the plugin
- [**WordPress Chatbot.eworkflow**](WordPress%20Chatbot.eworkflow?raw=true), the workflow that answers

**2. Import the workflow.** In [Eolas Cloud](https://app.eolas.cloud), go to **Workflows → Import** and choose the `.eworkflow` file. Open its **Connect** node and press **Generate Keys**. Copy the public key and the secret key now: the secret is shown only once.

**3. Install the plugin.** In WordPress, go to **Plugins → Add New → Upload Plugin**, choose the zip and activate it.

**4. Connect them.** In **Settings → Eolas Cloud Chatbot**, paste the public key, and paste the secret key into **Private key**. Press **Test connection**, then **Save changes**. Leave the workflow URL as it is.

<p align="center">
  <img src="docs/images/settings-connection.webp" alt="The Connection tab after a successful test: Connected to the Eolas Cloud workflow WordPress Chatbot. The chatbot is ready." width="900">
</p>

**5. Let it read your site.** Open the **Site knowledge** tab and press **Scan website**.

That's it: the chat button is on your site. Give your assistant a name and a personality in the **Assistant** tab, then ask it something only your site would know.

> [!TIP]
> The AI models, speech recognition and voices are already set up in Eolas Cloud, so typed chat, voice messages and calls all work straight away. Don't want voice? Turn off the microphone or the call button in the plugin's **Voice** tab.

## It knows your site

Choose what the assistant may read, press **Scan website**, and check the result. Every entry has a switch, so you can leave out anything you don't want it to use.

<p align="center">
  <img src="docs/images/settings-index.webp" alt="The scan result: 16 entries, with an on/off switch for each page, product and category" width="900">
</p>

Nothing from your site is sent along with a "hello". When a question needs facts, the assistant searches the index on your own server and gets only the few entries that match. That keeps answers grounded and costs down. **Try a search** shows you exactly what it would receive.

It never indexes drafts, private or password-protected pages, pages only members can open, hidden WooCommerce products, or pages your SEO plugin marks *noindex*.

<details>
<summary><b>Plugins it understands</b></summary>

| Plugin | What the assistant learns |
|---|---|
| WooCommerce | Prices, sales, stock, SKUs, attributes, variations, ratings, store address, shipping zones and costs, payment methods |
| Yoast SEO, Rank Math, All in One SEO, SEOPress, SiteSEO | Meta descriptions, and which pages to skip |
| Advanced Custom Fields | Custom fields that are shown on the page |
| The Events Calendar | Dates, venues and costs |
| Easy Digital Downloads | Download prices |
| WPML, Polylang | The language of each page, so it links to the right one |

Custom post types and taxonomies work too.

</details>

## Make it look like yours

<p align="center">
  <img src="docs/images/looks.webp" alt="The same conversation in four designs: green, dark with indigo, light with orange, and a square minimal style" width="900">
</p>

Those are four sets of options, with no custom CSS. Pick a colour preset or your theme's palette, and watch the preview change as you edit.

<table>
<tr>
<td width="62%"><img src="docs/images/side-panel.webp" alt="The chat as a full-height side panel, with the shop moved aside to make room"></td>
<td width="38%"><img src="docs/images/phone.webp" alt="The chat button and the full-screen chat on a phone"></td>
</tr>
<tr>
<td>The side panel moves your site aside instead of covering it.</td>
<td>On phones the chat fills the screen.</td>
</tr>
</table>

To place the chat inside a page, use the shortcode:

```text
[eolas_chatbot height="560"]
```

Every option is described in the [settings guide](docs/settings.md).

## The workflow is yours too

What happens after a visitor presses send isn't hidden. It's a workflow you can open:

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/workflow-dark.webp">
    <img src="docs/images/workflow.webp" alt="The WordPress Chatbot workflow in Eolas Cloud: a message is typed, spoken or a call, the chat history is loaded, the AI replies, and the chat is saved and optionally read aloud" width="100%">
  </picture>
</p>

AI does the talking. Plain code does the rest: loading the history, saving the chat and deleting old ones. Change the model, email yourself when someone asks for a human, or look up an order in your own system. The [workflow guide](docs/workflow.md) explains each step and shows how to extend it.

## Privacy and security

- **The private key stays on your server.** WordPress signs a one-time token for each connection.
- **Typed and voice messages go through WordPress.** The browser never connects to your workflow for them.
- **Live calls connect the visitor's browser to Eolas Cloud**, with a one-time token that only works for that call. The call's settings pass through the browser encrypted, so a caller can't read or change your instructions.
- **Limits protect your credits**, per visitor and for the whole site.
- **Don't tell the assistant secrets.** It's told not to reveal its instructions, but an AI can be talked into it. Only write what you'd tell a customer.
- **Conversations are kept in your workflow's files** in Eolas Cloud, and in the visitor's browser. A daily clean-up deletes chats left untouched for 30 days; you can change the number of days.
- **Messages are processed by the AI and speech providers you use in Eolas Cloud.** Mention this in your privacy policy, and turn on the consent prompt if you need it.

More detail is in [how it works](docs/developers.md#how-a-message-travels).

## What it costs

The plugin and the workflow are free and open source. Eolas Cloud runs the workflow, and each message uses credits from your [Eolas Cloud plan](https://eolas.cloud/#pricing), mostly for the AI model. Live calls use the most, because speech costs more than text. To spend less, use a smaller model, shorten the memory, lower **Results per search**, or set a shorter limit for calls. See [plans and credits](https://eolas.cloud/docs/plans).

## Requirements

- WordPress 6.0 or newer and PHP 7.4 or newer
- A server that allows outgoing connections to `api.eolas.cloud` on port 443
- HTTPS on your site, for voice messages and calls (browsers require it for the microphone)
- An [Eolas Cloud](https://eolas.cloud) account; there's a free plan

## Common questions

<details>
<summary><b>Do I need WooCommerce?</b></summary>

No. It works on any WordPress site. With WooCommerce it also knows your products and shipping.
</details>

<details>
<summary><b>Can it make things up?</b></summary>

It's told to state facts about your business only when they're in your site, your notes or your workflow, and to say so when it doesn't know. AI can still get things wrong, so test it with real questions, and use the **Privacy notice** setting to tell visitors they're talking to an AI.
</details>

<details>
<summary><b>Does it work with page caching?</b></summary>

Yes, the chat itself runs outside the cached page. After you change the plugin's settings, clear your cache so visitors get the new ones.
</details>

<details>
<summary><b>Does it show "Powered by Eolas Cloud"?</b></summary>

Not unless you want it to. Turn on **Footer credit** under **Appearance** to show it, or to show your own text and link.
</details>

<details>
<summary><b>Can I use it on several sites?</b></summary>

Yes. Import the workflow once per site so each has its own keys and chats. **Export** and **Import** in the plugin copy your design from one site to the next.
</details>

<details>
<summary><b>What happens if I uninstall it?</b></summary>

WordPress deletes the plugin's settings and index. Conversations stay in the workflow's files in Eolas Cloud until you delete them there.
</details>

Something not working? Try [troubleshooting](docs/troubleshooting.md).

## Documentation

| Guide | What's in it |
|---|---|
| [Settings](docs/settings.md) | Every option, its limits and its default |
| [The workflow](docs/workflow.md) | What each step does, and ideas for changing it |
| [For developers](docs/developers.md) | Architecture, REST API, filters, styling and building from source |
| [Troubleshooting](docs/troubleshooting.md) | Error messages and what to do about them |

To connect something else to a workflow, use the [PHP SDK](https://github.com/eolascloud/workflow-sdk-php) or the [JavaScript SDK](https://www.npmjs.com/package/@eolas.cloud/workflow-sdk).

## License

[GPL-2.0-or-later](LICENSE). The bundled Eolas Cloud workflow SDKs, for [PHP](https://github.com/eolascloud/workflow-sdk-php) and [JavaScript](https://www.npmjs.com/package/@eolas.cloud/workflow-sdk), are MIT licensed.
