// Turn the reply into something a voice can read: no Markdown, links or symbols.
// Each line (list item) ends with a full stop so the voice pauses between them.
return String(ctx.reply || "")
  .replace(/```[\s\S]*?```/g, " ")
  .replace(/!\[[^\]]*\]\([^)]*\)/g, " ")
  .replace(/\[([^\]]+)\]\([^)]*\)/g, "$1")
  .replace(/https?:\/\/\S+/g, "the link")
  .replace(/^\s{0,3}(#{1,6}|[-*+]|\d+[.)])\s+/gm, "")
  .replace(/[*_~`>|#]/g, "")
  .split(/\n+/)
  .map((line) => line.replace(/\s+/g, " ").trim())
  .filter(Boolean)
  .map((line) => (/[.!?:;,]$/.test(line) ? line : line + "."))
  .join(" ")
  .slice(0, 4000);
