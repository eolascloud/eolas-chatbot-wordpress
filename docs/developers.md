# For developers

## What's in this repository

| Path | What it is |
|---|---|
| `plugin/eolas-cloud-chatbot/` | The WordPress plugin: PHP and plain JavaScript, with no build step |
| `eolas-cloud-chatbot.zip` | The plugin as people install it, made by `build.py` |
| `docs/` | These guides, with their images and video |

The workflow isn't in this repository. It's the [WordPress Chatbot template](https://eolas.cloud/templates/wordpress-chatbot) in Eolas Cloud, where you can read and change every step. That page also has it as a file.

## Build

```bash
python3 build.py
```

This needs only Python 3. It writes the zip, and an unchanged source always gives an identical one.

To work on the plugin, link it into a local WordPress site:

```bash
ln -s "$PWD/plugin/eolas-cloud-chatbot" /path/to/wordpress/wp-content/plugins/eolas-cloud-chatbot
```

## The two SDKs

The plugin talks to Eolas Cloud with the Eolas Cloud workflow SDKs. Both come with it, so there is nothing to install.

| SDK | Runs in | Does | In the plugin |
|---|---|---|---|
| PHP | WordPress | Messages, voice messages, site search, the daily clean-up, **Test connection**, and one-time access for live calls | `includes/vendor/eolas-workflow-sdk/` |
| JavaScript | The visitor's browser | The live call itself | `assets/vendor/eolas-workflow-sdk.js` |

`includes/class-eolas-chatbot-client.php` is where the plugin uses the PHP one. The plugin's copy has its own namespace, `EolasChatbot\WorkflowSdk`, so it can't clash with another plugin that brings the same SDK.

Don't edit the copies: change the [PHP SDK](https://github.com/eolascloud/workflow-sdk-php) itself. If its folder, `workflow-sdk-php`, is next to this one, `build.py` copies it in again.

## How a message travels

**Typed and voice messages** go through WordPress. The browser never sees your workflow's address or keys.

```mermaid
sequenceDiagram
    participant B as Visitor's browser
    participant W as WordPress (PHP)
    participant E as Eolas Cloud workflow
    B->>W: POST /chat (message or recording)
    W->>E: WebSocket: start a run
    E-->>W: search_site("cat safe plants")
    Note over W: Searches its own index
    W-->>E: The few entries that match
    E-->>W: Reply, and speech if it's on
    W-->>B: One JSON event per line
```

**Live calls** need sound in both directions at once, so the browser connects to Eolas Cloud itself. WordPress first signs a one-time token for that exact call: it starts one run, with the settings WordPress chose, and never reaches another visitor's (the `once` scope).

```mermaid
sequenceDiagram
    participant B as Visitor's browser
    participant W as WordPress (PHP)
    participant E as Eolas Cloud workflow
    B->>W: POST /call
    W-->>B: Address, one-time token, encrypted settings
    B->>E: WebSocket: live audio
    E-->>B: Live audio and transcript
    E-->>B: search_site("delivery Ireland")
    B->>W: POST /search
    W-->>B: Matching entries
    B-->>E: Matching entries
```

The call's settings pass through the browser encrypted (AES-256-GCM, with a key made from your private key), and the token is signed over them. The browser can't read or change them, and Eolas Cloud only sends it the sound, the transcript and the searches, not the prompt or the results of other steps. The assistant itself can still be talked into repeating what it was told, so don't put secrets in its instructions.

## REST API

The endpoints are under `/wp-json/eolas-chatbot/v1/`. They're public, because visitors don't have accounts, and they check that:

- the plugin is connected;
- the request doesn't come from another website (the `Origin` header), which stops other sites, not scripts;
- the session ID is valid (16 to 64 letters, digits, `-` or `_`);
- the visitor's IP address is under the rate limit. Live calls get a fifth as many as messages, and searches during a call four times as many;
- the whole site is under its hourly limit.

| Endpoint | Send | You get |
|---|---|---|
| `POST /chat` | `session_id` with either `message`, or `audio` (base64) and `mime`. Optional: `page_id`, `page_url`, `page_title`, `speak` | Events as newline-delimited JSON |
| `POST /call` | `session_id`. Optional: the same page fields | The address, a one-time token, the run's encrypted inputs and the time limit |
| `POST /search` | `session_id`, `query`. Optional: `page_id` | `{ "text": "…" }`. Used during live calls |

```bash
curl -N https://example.com/wp-json/eolas-chatbot/v1/chat \
  -H 'Content-Type: application/json' \
  -d '{"session_id":"my-test-session-01","message":"Which plant is safe for my cat?"}'
```

```text
{"type":"open","pad":"…"}
{"type":"start"}
{"type":"searching"}
{"type":"reply","text":"The [Boston Fern](https://example.com/product/boston-fern/) is non-toxic to cats…"}
{"type":"done"}
```

| Event | Meaning |
|---|---|
| `open` | The response has started. Ignore its padding |
| `start` | The run has started |
| `transcript` | What was heard in a voice message (`text`) |
| `searching` | The assistant is searching your site |
| `delta` | A piece of the reply, only when **Stream output** is on in the workflow |
| `reply` | The full reply (`text`, light Markdown). A later one replaces it |
| `audio` | A piece of the spoken reply (`pcm`, `rate`, `format`, `seq`) |
| `voice` | A whole spoken reply as one file (`mime`, `data`), for workflows that send one |
| `done` | Finished |
| `error` | It failed. `message` is written for visitors; the real cause goes to the PHP log when `WP_DEBUG` is on |

## Site search

The index is built in WordPress and stored in one option. Searching it needs no outside service:

- Words are lower-cased, stripped of accents and lightly stemmed. Rare words count for more, and so do words in a title.
- The page the visitor is on gets a small boost.
- Matches far weaker than the best one are dropped, and each entry is cut to the part about the question.
- When nothing matches, the assistant gets a list of pages and categories instead, if **Offer the site map** is on.

It matches words, not meanings. The AI chooses the keywords, which covers most of the gap. If something is hard to find, add the words people use for it to the page or to the Knowledge box, and check it with **Try a search**.

When something changes, its entry is rebuilt about 15 seconds later by WP-Cron. A page that stops being public leaves the results at once: every result is checked before it's used.

## Filters

`eolas_chatbot_post_content` changes a page's text before it's indexed. It runs when **Read pages** is set to *Editor content only*.

```php
add_filter( 'eolas_chatbot_post_content', function ( $html, WP_Post $post ) {
    if ( 'recipe' === $post->post_type ) {
        $html .= '<p>Cooking time: ' . esc_html( get_post_meta( $post->ID, 'minutes', true ) ) . ' minutes</p>';
    }
    return $html;
}, 10, 2 );
```

`eolas_chatbot_client_ip` sets the visitor's address for the limits. Use it when a proxy or CDN makes every visitor arrive with the same address. Only read a header that your proxy always sets itself, because visitors can send any header:

```php
add_filter( 'eolas_chatbot_client_ip', function ( $ip ) {
    return $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $ip; // Cloudflare, with direct access to the server blocked
} );
```

## Daily clean-up

The WP-Cron event `eolas_chatbot_cleanup` runs once a day while **Delete conversations in Eolas Cloud after** isn't 0. It starts a run with the inputs `cleanup` (`true`) and `retention_days`, which goes straight to the workflow's **Delete old chats** step. To run it now with WP-CLI:

```bash
wp cron event run eolas_chatbot_cleanup
```

## Styling

The chat lives in a shadow root, so your theme's CSS can't break it and it can't affect your theme. Use **Appearance → Custom CSS** to style it:

```css
.ecb-launcher { box-shadow: 0 10px 28px rgba(31, 90, 65, .35); }
.ecb-chip     { border-color: #1f5a41; }
```

| Class | Part |
|---|---|
| `.ecb-launcher`, `.ecb-teaser` | The button, and the bubble next to it |
| `.ecb-panel`, `.ecb-header` | The window and its header |
| `.ecb-msg-bot`, `.ecb-msg-user` | Messages |
| `.ecb-chip` | Suggested questions |
| `.ecb-input` | The message box |
| `.ecb-call` | The call screen |

## What it stores in WordPress

| Name | Contents |
|---|---|
| `eolas_chatbot_settings` | Your settings, including the private key |
| `eolas_chatbot_index` | The site index |
| `eolas_chatbot_exclude` | Entries you switched off |
| `eolas_chatbot_last_cleanup` | When old conversations were last deleted, and how many |

It also keeps short-lived counters and caches for the limits and searches. Uninstalling the plugin deletes everything. **Export** leaves out the workflow URL and both keys.

## Reporting a security problem

Please don't open a public issue. Write to [support@eolas.cloud](mailto:support@eolas.cloud).
