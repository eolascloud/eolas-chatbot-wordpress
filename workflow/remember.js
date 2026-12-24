// ── Save this turn (or live call) to chats/<session_id>.json ──
const fs = await import("node:fs");
const path = await import("node:path");

const dir = path.join(process.cwd(), "chats");
fs.mkdirSync(dir, { recursive: true });
const sessionId = String(inputs.session_id || "").replace(/[^A-Za-z0-9_-]/g, "").slice(0, 64);
const file = path.join(dir, sessionId + ".json");

let chat = {};
try { chat = JSON.parse(fs.readFileSync(file, "utf8")); } catch (e) { chat = {}; }
const now = new Date().toISOString();
const mode = String(inputs.mode || "").trim().toLowerCase();
const turns = Array.isArray(chat.turns) ? chat.turns : [];
const before = turns.length;

if (mode === "call") {
  // The Live call node's output: one "speaker: text" line per turn.
  for (const line of String(ctx.call || "").split("\n")) {
    const match = line.match(/^\s*([A-Za-z_]+):\s?(.*)$/);
    if (!match || !match[2].trim()) continue;
    turns.push({ role: match[1].toLowerCase() === "user" ? "visitor" : "assistant", text: match[2].trim(), channel: "call", at: now });
  }
} else {
  const channel = mode === "voice" ? "voice" : "text";
  turns.push({ role: "visitor", text: String(ctx.listen || ""), channel, at: now });
  turns.push({ role: "assistant", text: String(ctx.reply || ""), channel, at: now });
}
chat = {
  session_id: sessionId,
  created_at: chat.created_at || now,
  updated_at: now,
  last_page: String(inputs.page_url || ""),
  turns: turns.slice(-200),
};
fs.writeFileSync(file, JSON.stringify(chat, null, 2), "utf8");

return `Saved ${turns.length - before} message(s) to ${sessionId}`;
