// Where the message goes next. The connections match these words:
//   "chat text"  the visitor typed a message     (connection "chat")
//   "chat call"  a live voice call               (connection "chat")
//   "voice"      the visitor sent a recording    (connection "voice": Listen writes it down first)
//   "cleanup"    the plugin's daily clean-up     (connection "cleanup")
const mode = String(inputs.mode || "").trim().toLowerCase();
if (String(inputs.cleanup).toLowerCase() === "true") return "cleanup";
if (mode === "voice") return "voice";
return mode === "call" ? "chat call" : "chat text";
