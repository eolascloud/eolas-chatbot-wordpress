# Troubleshooting

Start with **Settings → Eolas Cloud Chatbot → Connection → Test connection**. It checks the address, both keys and the workflow in one go.

## Connecting

| Message | What to do |
|---|---|
| **Eolas Cloud refused the private key (401)** | Copy the secret key again. If you no longer have it, press **Generate Keys** on the **Connect** node and paste both new keys |
| **Eolas Cloud refused the connection (403)** | The **Connect** node only allows certain websites or IP addresses. Add your site's address, and your server's IP address if you use an IP list |
| **Eolas Cloud does not know this public key (404)** | The keys were replaced, or the workflow was deleted. Copy the public key again |
| **It is not the WordPress Chatbot workflow** | The keys belong to another workflow. Use the ones on this workflow's **Connect** node |
| **This is an older version of the workflow** | It works, but sends site content with every message and costs more. [Update the workflow](workflow.md#update-to-a-newer-version) |
| A timeout, or no connection at all | Your host may block outgoing connections. Ask them to allow `api.eolas.cloud` on port 443 |

## Updating from "Eolas Chatbot"

The plugin used to be called Eolas Chatbot, in the folder `eolas-chatbot`. WordPress sees Eolas Cloud Chatbot (`eolas-cloud-chatbot`) as another plugin, so replace the old one by hand:

1. Upload the new zip, but don't activate it yet.
2. Deactivate **Eolas Chatbot**, then activate **Eolas Cloud Chatbot**. Your settings, keys and site index are already there.
3. Delete **Eolas Chatbot**. Do this last: if the new plugin isn't active, deleting the old one also deletes the settings.

Both can't be active at once: WordPress then says the plugin caused a fatal error and leaves it off.

## The chat button doesn't show

- Both keys must be saved. The badge at the top of the settings should say **Live on your site**.
- In **Behaviour & privacy**, check **Show the chat button on**, **Hide on phones** and **Hide for logged-in administrators**.
- In **Appearance**, **Display** may be set to show the chat only where the shortcode is used.
- Clear your page cache.

## Answers

**It says it doesn't know something that's on the site.** Open **Site knowledge** and use **Try a search** with the same question.

- *The page isn't in the results:* the scan leaves out pages that visitors can't open, such as members-only ones. For others, run **Scan website**, and check that its content type is ticked and the page is switched on in the list.
- *The page is there without the detail you need:* raise **Text kept per entry**, or set **Read pages** to *As visitors see them* if your theme or page builder adds the text.
- *The site uses different words from your visitors:* add those words to the page or to the Knowledge box.

**Its answers are out of date.** Turn on **Keep it up to date**. Updates use WP-Cron, so if it's disabled on your site, set up a real cron job. Run **Scan website** after an import or a price change made directly in the database.

**"The assistant could not answer right now."** Press **Test connection** first: visitors get this message for connection problems too. If that passes, open the workflow in Eolas Cloud and look at its **Run history**. The most common cause is running out of credits.

**"The assistant took too long to answer."** Use a faster model, or raise **Answer timeout** in the **Connection** tab. Your host may have its own, shorter limit.

## Voice messages and calls

**The microphone doesn't work.** Browsers allow it only over HTTPS, and only after the visitor accepts. If your site sends a `Permissions-Policy` header, it must not block `microphone`.

**"I couldn't hear anything in that recording."** Check the microphone. If it works in other apps, check that the browser is allowed to use it on your site.

**Replies arrive as text but aren't spoken.** Check **Speak replies** in the **Voice** tab, and try the **OpenAI** voice engine, which is the default.

**Calls don't start.**

- Check that your account has credits left. Calls use more than typed messages.
- The visitor's browser connects to Eolas Cloud directly for a call, so a company network or browser extension that blocks WebSockets also blocks calls.
- If your site has a Content Security Policy, allow `wss://api.eolas.cloud` in `connect-src`.
- If the **Connect** node only allows certain IP addresses, visitors can't call. Restrict it by website instead.

## "You're sending messages too quickly"

The limit is 30 messages per visitor every 10 minutes, counted by IP address. If your site is behind a proxy or CDN that hides visitors' addresses, WordPress sees everyone as one visitor and the limit is reached quickly. Ask your host to pass on the real visitor address (`REMOTE_ADDR`), use the [`eolas_chatbot_client_ip` filter](developers.md#filters), or raise **Messages per visitor**.

## "The chat is very busy right now"

Your site reached **Messages for the whole site**: 500 messages or 100 calls in an hour, from all visitors together. If that's normal for you, raise it in **Behaviour & privacy**. If not, look at the workflow's **Run history** for a flood of messages. It clears by itself at the next hour.

## Old conversations aren't deleted

Look under **Behaviour & privacy → Delete conversations in Eolas Cloud after**. It shows when the last clean-up ran, and why it failed if it did.

- **There's no last clean-up, or it was days ago.** The clean-up uses WP-Cron, which runs when someone visits your site. If it's disabled, or your site has very few visits, set up a real cron job.
- **"This version of the workflow can't do it."** In Eolas Cloud, press **New workflow** and choose **WordPress Chatbot**. Then press **Generate Keys** on its **Connect** step and paste the new keys into the plugin.

## Scanning stops with an error

Reading pages *as visitors see them* means your server opens its own pages. Some hosts and security plugins block that, and password-protected staging sites do too. Switch **Read pages** to *Editor content only* and scan again.

## See what went wrong

Turn on the WordPress log in `wp-config.php`. Lines from the plugin start with `[Eolas Cloud Chatbot]` in `wp-content/debug.log`.

```php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

Turn it off again when you're done. In Eolas Cloud, **Run history** shows every step of every message.
