// ── Delete chats nobody has touched for `retention_days` (0 keeps them forever) ──
// The WordPress plugin starts this once a day. Nothing else in the workflow runs with it.
const fs = await import("node:fs");
const path = await import("node:path");

const dir = path.join(process.cwd(), "chats");
const days = parseInt(inputs.retention_days || "30", 10) || 0;
let deleted = 0;
if (days > 0 && fs.existsSync(dir)) {
  const cutoff = Date.now() - days * 86400000;
  for (const name of fs.readdirSync(dir)) {
    if (!name.endsWith(".json")) continue;
    const file = path.join(dir, name);
    try {
      if (fs.statSync(file).mtimeMs < cutoff) { fs.unlinkSync(file); deleted += 1; }
    } catch (e) { /* another run removed it */ }
  }
}
return `Deleted ${deleted} old chat(s)`; // the plugin reads the number
