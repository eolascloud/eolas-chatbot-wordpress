# Settings

Everything lives in **Settings → Eolas Cloud Chatbot**, in six tabs with a live preview beside them. Settings that depend on another one appear only when they apply.

- **Save changes** publishes them. Nothing changes on your site before that, except **Scan website** and the on/off switches in *Indexed content*, which work at once.
- **Export** downloads your settings as a file and **Import** loads one, so you can reuse a design on another site.
- **Reset this tab to defaults** is at the bottom of each tab.

On this page: [Connection](#connection) · [Assistant](#assistant) · [Site knowledge](#site-knowledge) · [Appearance](#appearance) · [Voice](#voice) · [Behaviour & privacy](#behaviour--privacy)

## Connection

<img src="images/settings-connection.webp" alt="The Connection tab of the plugin settings, with a live preview of the chat on the right" width="900">

### Eolas Cloud workflow

| Setting | What it does | Default |
|---|---|---|
| **Workflow URL** | Keep `https://api.eolas.cloud`. | `https://api.eolas.cloud` |
| **Public key** | The last part of the workflow URL. | Empty (required) |
| **Private key** | The Connect node's **Secret Key**. It stays on this server and is never sent to browsers. | Empty (required) |

### Advanced

| Setting | What it does | Default |
|---|---|---|
| **Verify SSL certificate** | Keep this on. It makes sure your site is really talking to Eolas Cloud. | On |
| **Answer timeout** | How long to wait for a reply before giving up. From 15 to 300. | 90 s |

## Assistant

<img src="images/settings-assistant.webp" alt="The Assistant tab of the plugin settings, with a live preview of the chat on the right" width="900">

### Personality

| Setting | What it does | Default |
|---|---|---|
| **Name** | The name visitors see, and the one it uses for itself. | Assistant |
| **Personality & instructions** | Tone, role and rules, e.g. "You are the friendly assistant of a bakery. Recommend products, never discuss competitors." | You help visitors of this website find products, information and answers. Be friendly, clear and honest. |
| **Reply language** | Empty: reply in the visitor's language. Or name one, e.g. "Portuguese". | Empty |
| **Reply length** | Options: Short, Medium, Detailed. | Medium |
| **When it can't help, send visitors to** | An email address, phone number or contact page URL. | Empty |

### Knowledge & memory

| Setting | What it does | Default |
|---|---|---|
| **Knowledge** | Opening hours, shipping, returns, prices, FAQs… | Empty |
| **Send this text** | When needed: the assistant finds it with its site search, so it costs nothing on messages that don't need it. With every message: for a few short facts it must always have. Options: When needed, With every message. | When needed |
| **Know the current page** | Tell the assistant which page the visitor is on (title and link). It searches the site for the page's content when it needs it. | On |
| **Memory** | How many earlier questions and answers it remembers in a conversation. They are sent again with every message, so fewer costs less. From 0 to 50. | 12 exchanges |

### Conversation starters

| Setting | What it does | Default |
|---|---|---|
| **Welcome message** | The first message visitors see. Empty for none. | Hi there! 👋 How can I help you today? |
| **Suggested questions** | One per line, up to six. Shown as buttons. | Empty |
| **Show suggestions** | Options: Until the first message, After every reply. | Until the first message |
| **Input placeholder** | Grey text in the empty message box. | Type your message… |
| **Teaser bubble** | A short message that pops up next to the chat button, e.g. "Questions? Ask me!" Empty for none. | Empty |
| **Show the teaser after** | Seconds after the page loads. From 0 to 60. | 4 s |

## Site knowledge

<img src="images/settings-knowledge.webp" alt="The Site knowledge tab of the plugin settings, with a live preview of the chat on the right" width="900">

### What the assistant can learn from your site

| Setting | What it does | Default |
|---|---|---|
| **Use site knowledge** | Off: the assistant only uses the Knowledge on the Assistant tab. | On |
| **Content types** | Posts, pages, products and any custom post types. | Pages, posts, products, events, downloads |
| **Categories & taxonomies** | Each category, tag or custom taxonomy term becomes an entry with its link and what it contains. | Categories, product categories |
| **Plugins** | What to read from the plugins on your site: WooCommerce, SEO plugins, ACF, The Events Calendar, Easy Digital Downloads, WPML or Polylang. Only the ones you have are listed. | Every supported plugin found |
| **Read pages** | As visitors see them includes content your theme adds in templates (slower to scan). Editor content only reads what's in the page editor. Options: As visitors see them, Editor content only. | As visitors see them |
| **Text kept per entry** | Longer pages are cut to this length in the index. From 300 to 8000. | 3000 characters |

### Using it in answers

| Setting | What it does | Default |
|---|---|---|
| **Results per search** | How many entries one search returns (up to about 600 characters each). Fewer costs less. From 1 to 10. | 4 entries |
| **Offer the site map** | When a search finds nothing, give the assistant the list of pages and categories so it can still point visitors somewhere. | On |
| **Keep it up to date** | Re-index a page, product or category whenever it changes (also when stock changes). | On |

### Scan, browse and try

<img src="images/settings-index.webp" alt="The scan card with 16 entries, and the list of indexed pages, products and categories, each with an on/off switch" width="900">

- **Scan website** reads everything you selected and builds the index. A new index replaces the old one only when the scan finishes, so the chat keeps working meanwhile.
- **Indexed content** lists every entry. Switch off anything the assistant should not use.
- **Try a search** shows exactly what the assistant gets back for a question. It runs on your own server and uses no credits.

## Appearance

<img src="images/settings-appearance.webp" alt="The Appearance tab of the plugin settings, with a live preview of the chat on the right" width="900">

### Colours & theme

| Setting | What it does | Default |
|---|---|---|
| **Theme** | Auto follows the visitor's light or dark system setting. Options: Light, Dark, Auto. | Light |
| **Brand colour** | Button, header and links. | `#4f46e5` |
| **Text on brand colour** | Text and icons shown on the brand colour. | `#ffffff` |
| **Visitor bubble** | Empty: the brand colour. | Empty |
| **Visitor text** | Empty: the text on brand colour. | Empty |
| **Window background** | Behind the messages, in the light theme. | `#ffffff` |
| **Assistant bubble** | Behind replies, in the light theme. | `#f1f3f7` |
| **Assistant text** | Reply text, in the light theme. | `#1f2430` |
| **Dark: window background** | Behind the messages, in the dark theme. | `#16181d` |
| **Dark: assistant bubble** | Behind replies, in the dark theme. | `#23262e` |
| **Dark: text** | Text, in the dark theme. | `#e8eaef` |

### Chat window

| Setting | What it does | Default |
|---|---|---|
| **Display** | Embed it inside any page with the shortcode `[eolas_chatbot]` (optional `height="520"`). Options: Floating button on the site (and shortcode), Only where the shortcode is used. | Floating button on the site (and shortcode) |
| **Window style** | Side panel opens full height along the edge and moves your site aside to make room, when the site still has at least 1000px for its desktop layout. On smaller screens it opens over the page. Options: Popup, Side panel. | Popup |
| **Position** | The side of the screen for the button and the window. Options: Left, Right. | Right |
| **Width** | From 300 to 640. | 380 px |
| **Height** | From 400 to 900. | 600 px |
| **Corner radius** | From 0 to 32. | 16 px |
| **Expand button** | Lets visitors make the window bigger. | On |
| **Font** | Options: My theme, System, Serif, Rounded. | My theme |

### Header

| Setting | What it does | Default |
|---|---|---|
| **Style** | Options: Solid, Gradient, Plain. | Solid |
| **Title** | Empty: the assistant's name. | Empty |
| **Subtitle** | The small line under the title. | Usually replies in a few seconds |
| **Online dot** | A green dot on the avatar. | On |
| **Avatar** | A square image. Empty: a sparkle icon. | Empty |
| **Avatar shape** | Options: Circle, Rounded, Square. | Circle |
| **New conversation button** | Lets visitors clear the chat and start again. | On |

### Messages

| Setting | What it does | Default |
|---|---|---|
| **Bubble style** | Options: Rounded, Soft, Square, Minimal. | Rounded |
| **Spacing** | Options: Comfortable, Compact. | Comfortable |
| **Text size** | Options: Small, Medium, Large. | Medium |
| **Show times** | The time under each message. | Off |
| **Copy button on replies** | Lets visitors copy a reply. | On |

### Chat button

| Setting | What it does | Default |
|---|---|---|
| **Icon** | Options: Bubble, Sparkle, Question, Avatar, Custom. | Bubble |
| **Custom icon** | An image or SVG shown on the button. | Empty |
| **Label** | Optional text next to the icon, e.g. "Ask us". | Empty |
| **Shape** | Options: Round, Rounded, Square. | Round |
| **Size** | From 44 to 80. | 58 px |
| **Distance from the side** | From 0 to 200. | 20 px |
| **Distance from the bottom** | From 0 to 300. | 20 px |

### Branding & custom CSS

| Setting | What it does | Default |
|---|---|---|
| **Footer credit** | A small "Powered by Eolas Cloud" link, or your own text, under the message box. | Off |
| **Credit text** | Empty: "Powered by Eolas Cloud". | Empty |
| **Credit link** | Where the credit links to. | Empty |
| **Custom CSS** | Applied inside the chat. Classes: `.ecb-panel`, `.ecb-header`, `.ecb-msg-bot`, `.ecb-msg-user`, `.ecb-launcher`, `.ecb-teaser`, `.ecb-input`, `.ecb-call`. | Empty |

## Voice

<img src="images/settings-voice.webp" alt="The Voice tab of the plugin settings, with a live preview of the chat on the right" width="900">

### Voice messages

<img src="images/voice-message.webp" alt="A voice message written out in the chat, with a Play button under the spoken reply" width="700">

| Setting | What it does | Default |
|---|---|---|
| **Microphone button** | Shows the microphone in the message box. | On |
| **Longest recording** | Recording stops after this long. From 5 to 120. | 60 s |

### Spoken replies

| Setting | What it does | Default |
|---|---|---|
| **Speak replies** | Options: Answer voice messages with voice, Visitors can switch voice on for every reply, Always, Never. | Answer voice messages with voice |
| **Voice engine** | The service that makes the voice. Options: OpenAI, ElevenLabs, Google, Deepgram. | OpenAI |
| **Voice** | OpenAI: alloy, coral, marin, sage, verse… ElevenLabs: a voice ID. Google: e.g. en-US-Chirp3-HD-Charon. Deepgram: e.g. aura-2-thalia-en. | coral |
| **Voice model** | Optional. OpenAI: gpt-4o-mini-tts, tts-1. ElevenLabs: eleven_flash_v2_5… | gpt-4o-mini-tts |
| **Speaking style** | OpenAI gpt-4o-mini-tts only: tone, emotion, accent, pace. | Warm, friendly and clear, like a helpful shop assistant. |

### Live voice calls

| Setting | What it does | Default |
|---|---|---|
| **Call button** | Shows the phone button in the header. | On |
| **Longest call** | The call ends after this long. From 1 to 15. | 10 min |

The voice used during live calls is not set here. Choose it on the **Live call** node of the workflow.

## Behaviour & privacy

<img src="images/settings-behaviour.webp" alt="The Behaviour & privacy tab of the plugin settings, with a live preview of the chat on the right" width="900">

### Where it appears

| Setting | What it does | Default |
|---|---|---|
| **Show the chat button on** | Options: Every page, Only these pages, Every page except these. | Every page |
| **Pages** | Comma-separated IDs or slugs. `front` is the home page; `shop`, `cart`, `checkout` are the WooCommerce pages. | Empty |
| **Hide on phones** | No chat on small screens. | Off |
| **Hide for logged-in administrators** | Handy while you work on the site. | Off |
| **Open by itself after** | 0 never opens it by itself. Once per visitor. From 0 to 120. | 0 s |
| **Sound on new replies** | A soft chime when the assistant answers. | Off |

### Limits

| Setting | What it does | Default |
|---|---|---|
| **Messages per visitor** | Per 10 minutes, and a fifth as many live calls. 0 turns the limit off. From 0 to 200. | 30 per 10 minutes |
| **Messages for the whole site** | All visitors together, per hour, and a fifth as many live calls. Protects your credits if someone floods the chat. 0 turns the limit off. From 0 to 5000. | 500 per hour |
| **Longest message** | For typed messages. From 50 to 4000. | 1000 characters |

### Privacy

| Setting | What it does | Default |
|---|---|---|
| **Keep the chat across pages** | Stored in the visitor's browser. | On |
| **Delete conversations in Eolas Cloud after** | Checked once a day, counted from the last message. The result of the last clean-up is shown below the setting. 0 keeps them forever. From 0 to 365. | 30 days |
| **Ask for consent first** | Visitors must agree before their first message. | Off |
| **Consent text** | What they agree to. | I agree that my messages are processed to answer my questions. |
| **Privacy notice** | Small print under the input. Links like [Privacy policy](https://…) work. | Empty |
