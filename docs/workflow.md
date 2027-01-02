# The workflow

[**WordPress Chatbot**](https://eolas.cloud/templates/wordpress-chatbot) is the workflow behind the plugin, a free template in Eolas Cloud. Each message a visitor sends is one run, and a live call is one run from start to finish. Once a day, a short run without AI deletes old conversations.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="images/workflow-dark.webp">
  <img src="images/workflow.webp" alt="The WordPress Chatbot workflow on the Eolas Cloud canvas" width="100%">
</picture>

## What each step does

| Step | Type | What it does |
|---|---|---|
| **Typed or spoken?** | Code | Sends voice messages to *Listen*, and everything else straight to *Load the chat* |
| **Listen** | Speech to text | Writes down a voice message |
| **Load the chat** | Code | Builds the instructions: your personality and rules, your notes, the current page and the conversation so far |
| **Reply** | AI agent | Answers typed and voice messages |
| **Live call** | Realtime speech | Holds the spoken conversation until the visitor hangs up or says goodbye |
| **Save the chat** | Code | Saves the new messages |
| **Speak it?** | If | Continues only when the reply should be read aloud |
| **Tidy for speech** | Code | Removes links and formatting, so the voice reads clean sentences |
| **Speak** | Text to speech | Reads the reply aloud. If this fails, the visitor still gets the text |
| **Delete old chats** | Code | Runs once a day, on its own, and deletes chats older than your limit |
| **Search the website** | Function | A tool that *Reply* and *Live call* use when a question needs facts |
| **WordPress searches** | Human input | Pauses the run while the plugin searches your site and fills in the result |
| **Connect** | Workflow SDK | Holds the keys the plugin connects with |

## Where it gets its facts

The assistant is told to state facts about your business only from these places:

1. **Your site**, through the search. This is the best place for anything that changes, such as prices and stock.
2. **The Knowledge box** in the plugin's **Assistant** tab, for facts that aren't on a page. It's searched too, unless you send it with every message.
3. **`knowledge.md`** in the workflow's **Files**. It's added to every message, so keep it short.
4. **The conversation so far.**

## Change the model

Open **Reply** and pick a model, or leave it on the default. A small, fast model is enough for most sites. The model for calls is set on **Live call**, along with the voice.

## Ideas for making it yours

Add steps on the canvas yourself, or ask **Eolas Cloud Assist** in plain words.

- **Tell a person.** After **Save the chat**, add an AI condition ("Is the visitor asking for a human?") and an email step.
- **Look up orders.** Add a function such as `check_order(order_number)` that calls your shop's API, and switch it on in the functions list of **Reply** and **Live call**. Check something only the customer knows, such as their email address, before you share order details.
- **Read the week's questions.** Build a second, scheduled workflow that summarises what visitors asked.
- **Answer differently by page.** The workflow receives the page's address, so **Load the chat** can add rules for some pages.

> [!IMPORTANT]
> Visitors are strangers. Any tool you add can be triggered by whatever they type, so give it only what a visitor may see or do. Variables such as `{{env.KEY}}` typed into the chat are treated as plain text and never replaced.

## Keep these as they are

The plugin finds steps by their key (the small grey name on each card), so you can rename a step's title but not these keys:

| Key | Why |
|---|---|
| `reply` | The plugin reads the answer from this step |
| `listen` | The plugin sends voice recordings to this step |
| `site_search` (step and input) | The plugin answers searches here |
| `prepare` | The plugin watches it for errors |
| `call` and `speak` | They produce the sound visitors hear |
| `cleanup` (step and input) | The plugin starts the daily clean-up with it |
| Inputs `message`, `mode`, `session_id`, `speak` | **Test connection** checks for them |

Also keep **Stream output** off on **Reply**. With it on, a few words written before a search can be sent as the whole answer.

## Conversations

Each conversation is a file in the workflow's **Files**: `chats/<session>.json`. It holds up to 200 messages, the last page the visitor was on, and whether each message was typed, spoken or part of a call. Chats nobody has touched for 30 days are deleted. Change the number of days in the plugin under **Behaviour & privacy**, or set it to 0 to keep them forever.

The plugin starts this clean-up once a day. It runs only the **Delete old chats** step, so it uses no AI. The plugin shows when it last ran, and how many conversations it deleted, under the setting.

```json
{
  "session_id": "…",
  "created_at": "2026-12-23T22:25:01.000Z",
  "updated_at": "2026-12-23T22:25:19.000Z",
  "last_page": "https://example.com/",
  "turns": [
    { "role": "visitor", "text": "Which plant is safe for my cat?", "channel": "text", "at": "…" },
    { "role": "assistant", "text": "The Boston Fern is non-toxic to cats…", "channel": "text", "at": "…" }
  ]
}
```

To answer a request to delete someone's data, find their conversation in `chats/` and delete the file.

## Update to a newer version

The workflow is a [template in Eolas Cloud](https://eolas.cloud/templates/wordpress-chatbot). When there's a new version, the app offers it on the workflow you made from the template. Your keys and conversations stay.

Did you import it from a file, before it was a template? Press **New workflow** and choose **WordPress Chatbot**. It's added next to your current one, which keeps working. Copy over any changes you made, press **Generate Keys** on its **Connect** step, and paste the new keys into the plugin. Conversations stay with the old workflow.
