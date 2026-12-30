/**
 * Eolas Cloud Chatbot widget.
 *
 * Text and voice messages go to WordPress (POST …/eolas-chatbot/v1/chat), which
 * runs the Eolas Cloud workflow and streams the answer back as NDJSON. Live calls get a
 * one-time token from WordPress (…/call) that only reaches the browser's own run,
 * then talk to the workflow's Realtime node with the Eolas Cloud workflow SDK.
 *
 * Everything renders inside a shadow root so the site's theme can't break it.
 */
(function () {
	'use strict';

	var ICONS = {
		chat: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.6A8 8 0 1 1 21 12z"/></svg>',
		sparkle: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/></svg>',
		help: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4.5"/><path d="M12 17.5h.01"/></svg>',
		close: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>',
		down: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>',
		send: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h13M13 6l6 6-6 6"/></svg>',
		mic: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>',
		micOff: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18M9 9v2a3 3 0 0 0 5.1 2.1M15 10V6a3 3 0 0 0-5.7-1.3"/><path d="M5 11a7 7 0 0 0 11.5 5.4M19 11a7 7 0 0 1-.4 2.3M12 18v3"/></svg>',
		stop: '<svg viewBox="0 0 24 24" fill="currentColor"><rect x="7" y="7" width="10" height="10" rx="2"/></svg>',
		phone: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg>',
		hangup: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 15.5c5-4.7 13-4.7 18 0l-2 2.5-3.5-1.2v-2.5a9 9 0 0 0-7 0v2.5L5 18z"/></svg>',
		volume: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9v6h4l5 4V5L8 9z"/><path d="M16 9a4 4 0 0 1 0 6M19 6a8 8 0 0 1 0 12"/></svg>',
		mute: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9v6h4l5 4V5L8 9z"/><path d="M17 9l5 6M22 9l-5 6"/></svg>',
		refresh: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4v6h6"/><path d="M20 12A8 8 0 0 0 5.3 7.6L4 10M20 20v-6h-6"/><path d="M4 12a8 8 0 0 0 14.7 4.4L20 14"/></svg>',
		play: '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M7 5v14l12-7z"/></svg>',
		expand: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>',
		shrink: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7"/></svg>',
		copy: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>',
		check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>'
	};

	var FONTS = {
		inherit: 'inherit',
		system: 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
		serif: 'Georgia, "Iowan Old Style", "Times New Roman", serif',
		rounded: 'ui-rounded, "SF Pro Rounded", "Nunito", "Varela Round", system-ui, sans-serif'
	};

	// ── Small helpers ─────────────────────────────────────────────────────────
	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		if (attrs) {
			Object.keys(attrs).forEach(function (key) {
				var value = attrs[key];
				if (value === null || value === undefined || value === false) return;
				if (key === 'class') node.className = value;
				else if (key === 'html') node.innerHTML = value;
				else if (key === 'text') node.textContent = value;
				else if (key.slice(0, 2) === 'on') node.addEventListener(key.slice(2), value);
				else node.setAttribute(key, value === true ? '' : value);
			});
		}
		(children || []).forEach(function (child) {
			if (child) node.appendChild(typeof child === 'string' ? document.createTextNode(child) : child);
		});
		return node;
	}

	function store(key, value) {
		try {
			if (value === undefined) return JSON.parse(window.localStorage.getItem('eolasChatbot.' + key));
			if (value === null) window.localStorage.removeItem('eolasChatbot.' + key);
			else window.localStorage.setItem('eolasChatbot.' + key, JSON.stringify(value));
		} catch (e) { /* storage unavailable (private mode, blocked) */ }
		return null;
	}

	/** Flags for this browser tab only (e.g. a dismissed teaser). */
	function sessionFlag(key, value) {
		try {
			if (value === undefined) return window.sessionStorage.getItem('eolasChatbot.' + key) === '1';
			window.sessionStorage.setItem('eolasChatbot.' + key, '1');
		} catch (e) { /* storage unavailable */ }
		return false;
	}

	function timeLabel(at) {
		try { return new Date(at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); } catch (e) { return ''; }
	}

	function chime(ctx) {
		if (!ctx) return;
		var now = ctx.currentTime;
		[[880, 0], [1320, 0.09]].forEach(function (tone) {
			var osc = ctx.createOscillator();
			var gain = ctx.createGain();
			osc.type = 'sine';
			osc.frequency.value = tone[0];
			gain.gain.setValueAtTime(0.0001, now + tone[1]);
			gain.gain.exponentialRampToValueAtTime(0.08, now + tone[1] + 0.02);
			gain.gain.exponentialRampToValueAtTime(0.0001, now + tone[1] + 0.35);
			osc.connect(gain);
			gain.connect(ctx.destination);
			osc.start(now + tone[1]);
			osc.stop(now + tone[1] + 0.4);
		});
	}

	function randomId() {
		var bytes = new Uint8Array(18);
		(window.crypto || window.msCrypto).getRandomValues(bytes);
		return Array.prototype.map.call(bytes, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
	}

	function escapeHtml(text) {
		return String(text).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	/** Only web addresses may become the footer's link (an imported settings file can hold anything). */
	function safeUrl(url) {
		return /^https?:\/\//i.test(String(url || '')) ? String(url) : '';
	}

	/** Light Markdown: paragraphs, lists, **bold**, *italic*, `code`, [links](https://…). Input is escaped first. */
	function markdown(text) {
		// Finished pieces (code, links) are set aside behind \uE000n\uE001 marks and put back last,
		// so no rule ever runs on HTML another rule made: that is how a link could grow attributes.
		function inline(line) {
			var pieces = [];
			function keep(html) { pieces.push(html); return '\uE000' + (pieces.length - 1) + '\uE001'; }
			function restore(html) { return html.replace(/\uE000(\d+)\uE001/g, function (m, i) { return restore(pieces[i]); }); }
			function emphasis(raw) {
				return escapeHtml(raw)
					.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
					.replace(/(^|[^*])\*([^*\s][^*]*)\*/g, '$1<em>$2</em>');
			}
			function link(href, label) {
				return keep('<a href="' + escapeHtml(href) + '" target="_blank" rel="noopener noreferrer">' + label + '</a>');
			}
			return restore(emphasis(String(line).replace(/[\uE000\uE001]/g, '')
				.replace(/`([^`]+)`/g, function (m, code) { return keep('<code>' + escapeHtml(code) + '</code>'); })
				.replace(/\[([^\]]+)\]\(((?:https?:\/\/|mailto:|tel:)[^\s)"<>\uE000\uE001]+)\)/g, function (m, label, href) { return link(href, emphasis(label)); })
				.replace(/(^|[\s(])(https?:\/\/[^\s)"<>\uE000\uE001]+[^\s)"'<>.,!?;:\uE000\uE001])/g, function (m, before, href) { return before + link(href, escapeHtml(href)); })));
		}
		var html = [];
		var list = null;
		var para = [];
		function flushPara() { if (para.length) { html.push('<p>' + para.join('<br>') + '</p>'); para = []; } }
		function flushList() { if (list) { html.push('<' + list.tag + '>' + list.items.join('') + '</' + list.tag + '>'); list = null; } }
		String(text || '').split('\n').forEach(function (raw) {
			var line = raw.replace(/^#{1,6}\s+/, '');
			var bullet = line.match(/^\s*[-*•]\s+(.*)$/);
			var number = line.match(/^\s*\d+[.)]\s+(.*)$/);
			if (bullet || number) {
				flushPara();
				var tag = bullet ? 'ul' : 'ol';
				if (!list || list.tag !== tag) { flushList(); list = { tag: tag, items: [] }; }
				list.items.push('<li>' + inline((bullet || number)[1]) + '</li>');
			} else if (!line.trim()) {
				flushPara(); flushList();
			} else {
				flushList(); para.push(inline(line));
			}
		});
		flushPara(); flushList();
		return html.join('');
	}

	function blobToBase64(blob) {
		return new Promise(function (resolve, reject) {
			var reader = new FileReader();
			reader.onload = function () { resolve(String(reader.result).split(',')[1] || ''); };
			reader.onerror = reject;
			reader.readAsDataURL(blob);
		});
	}

	function base64ToBytes(b64) {
		var binary = atob(b64 || '');
		var bytes = new Uint8Array(binary.length);
		for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
		return bytes;
	}

	function bytesToBase64(bytes) {
		var binary = '';
		for (var i = 0; i < bytes.length; i += 0x8000) binary += String.fromCharCode.apply(null, bytes.subarray(i, i + 0x8000));
		return btoa(binary);
	}

	/** PCM bytes from Eolas Cloud (raw 16-bit LE, or 8-bit unsigned when compressed) → Float32 samples. */
	function pcmToFloat(bytes, format) {
		var out;
		if (format === 'pcm_u8') {
			out = new Float32Array(bytes.length);
			for (var j = 0; j < bytes.length; j++) out[j] = (bytes[j] - 128) / 128;
			return out;
		}
		var view = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength);
		out = new Float32Array(Math.floor(bytes.byteLength / 2));
		for (var i = 0; i < out.length; i++) out[i] = view.getInt16(i * 2, true) / 0x8000;
		return out;
	}

	function rmsDb(samples) {
		if (!samples.length) return -100;
		var sum = 0;
		for (var i = 0; i < samples.length; i++) { var s = samples[i] / 32768; sum += s * s; }
		var rms = Math.sqrt(sum / samples.length);
		return rms > 0 ? 20 * Math.log10(rms) : -100;
	}

	function pickRecorderType() {
		if (!window.MediaRecorder || !MediaRecorder.isTypeSupported) return '';
		var types = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/mpeg'];
		for (var i = 0; i < types.length; i++) if (MediaRecorder.isTypeSupported(types[i])) return types[i];
		return '';
	}

	// ── Audio output: queued PCM chunks, gapless ─────────────────────────────
	function Player(getContext) {
		this.getContext = getContext;
		this.sources = [];
		this.nextTime = 0;
		this.startedAt = 0;
	}
	Player.prototype.enqueue = function (samples, rate) {
		var ctx = this.getContext();
		if (!ctx || !samples.length) return;
		var buffer = ctx.createBuffer(1, samples.length, rate);
		buffer.copyToChannel ? buffer.copyToChannel(samples, 0) : buffer.getChannelData(0).set(samples);
		var source = ctx.createBufferSource();
		source.buffer = buffer;
		source.connect(ctx.destination);
		var now = ctx.currentTime;
		if (this.nextTime < now + 0.03) {
			this.nextTime = now + 0.06;
			if (!this.isPlaying()) this.startedAt = this.nextTime;
		}
		source.start(this.nextTime);
		this.nextTime += buffer.duration;
		var sources = this.sources;
		sources.push(source);
		source.onended = function () { var i = sources.indexOf(source); if (i >= 0) sources.splice(i, 1); };
	};
	Player.prototype.isPlaying = function () {
		var ctx = this.getContext();
		return Boolean(ctx && this.nextTime > ctx.currentTime);
	};
	Player.prototype.playedMs = function () {
		var ctx = this.getContext();
		return ctx ? Math.max(0, Math.round((ctx.currentTime - this.startedAt) * 1000)) : 0;
	};
	Player.prototype.flush = function () {
		this.sources.splice(0).forEach(function (s) { try { s.stop(); } catch (e) { /* already stopped */ } });
		this.nextTime = 0;
	};

	// ── Live call turn-taking (port of the Eolas Cloud app's RealtimeVoiceSession) ───
	// The provider's own VAD is off unless the model is "live" (providerTurns):
	// this decides when the visitor starts and stops talking and sends commits,
	// never forwards the mic while the model's voice plays (echo), and only lets
	// clearly louder, sustained speech barge in.
	var RATE = 24000;
	var VAD = {
		startAboveFloor: 14, continueAboveFloor: 8, minStartDb: -48, minContinueDb: -54,
		onsetMs: 120, endSilenceMs: 750, minVoicedMs: 300, maxTurnMs: 30000, preRollMs: 350,
		echoTailMs: 400, bargeInMs: 280, bargeAboveEcho: 6, minBargeDb: -42, bargeLearnMs: 400
	};

	function TurnTaker(transport, player, providerTurns, onStatus) {
		this.t = transport;
		this.player = player;
		this.providerTurns = providerTurns;
		this.onStatus = onStatus;
		this.userTurn = false; this.onset = 0; this.voiced = 0; this.silence = 0; this.turnMs = 0;
		this.noiseFloor = -60; this.preRoll = []; this.preRollSamples = 0;
		this.awaiting = false; this.awaitingSince = 0; this.dropModelAudio = false;
		this.lastPlayback = 0; this.playbackStartedAt = 0; this.echoPeak = -100; this.barge = 0;
		this.muted = false; this.level = -100;
	}
	TurnTaker.prototype.modelAudible = function () {
		if (this.player.isPlaying()) { this.lastPlayback = Date.now(); return true; }
		return this.lastPlayback && Date.now() - this.lastPlayback < VAD.echoTailMs;
	};
	TurnTaker.prototype.onMic = function (samples) {
		var db = this.muted ? -100 : rmsDb(samples);
		if (this.muted) samples = new Int16Array(samples.length);
		this.level = db;
		var ms = samples.length * 1000 / RATE;
		this.remember(samples);
		if (this.providerTurns) {
			if (this.modelAudible() && !this.userTurn) {
				this.watchBargeIn(db, ms);
				if (!this.userTurn) { this.t.sendAudio(new Int16Array(samples.length)); return; }
			}
			this.resetBarge();
			this.t.sendAudio(samples);
			this.trackStatusOnly(db, ms);
			return;
		}
		if (this.modelAudible() && !this.userTurn) { this.watchBargeIn(db, ms); return; }
		this.resetBarge();
		this.runVad(db, ms, samples);
	};
	TurnTaker.prototype.resetBarge = function () { this.barge = 0; this.echoPeak = -100; this.playbackStartedAt = 0; };
	TurnTaker.prototype.thresholds = function () {
		return [Math.max(this.noiseFloor + VAD.startAboveFloor, VAD.minStartDb), Math.max(this.noiseFloor + VAD.continueAboveFloor, VAD.minContinueDb)];
	};
	TurnTaker.prototype.trackFloor = function (db, ms, startTh) {
		if (db < this.noiseFloor) this.noiseFloor += (db - this.noiseFloor) * 0.2;
		else if (db < startTh) this.noiseFloor += Math.min(db - this.noiseFloor, ms * 0.004);
		this.noiseFloor = Math.min(-30, Math.max(-90, this.noiseFloor));
	};
	TurnTaker.prototype.runVad = function (db, ms, samples) {
		var th = this.thresholds();
		if (!this.userTurn) {
			this.trackFloor(db, ms, th[0]);
			if (db >= th[0]) { this.onset += ms; if (this.onset >= VAD.onsetMs) this.beginTurn(0); }
			else if (db < th[1]) this.onset = 0;
			return;
		}
		this.t.sendAudio(samples);
		this.turnMs += ms;
		if (db >= th[1]) { this.voiced += ms; this.silence = 0; } else this.silence += ms;
		if (this.silence >= VAD.endSilenceMs) this.finishTurn(this.voiced >= VAD.minVoicedMs);
		else if (this.turnMs >= VAD.maxTurnMs) this.finishTurn(true);
	};
	TurnTaker.prototype.trackStatusOnly = function (db, ms) {
		var th = this.thresholds();
		if (!this.userTurn) {
			this.trackFloor(db, ms, th[0]);
			if (db >= th[0]) {
				this.onset += ms;
				if (this.onset >= VAD.onsetMs) { this.userTurn = true; this.silence = 0; this.onset = 0; this.status(); }
			} else if (db < th[1]) this.onset = 0;
			return;
		}
		if (db >= th[1]) this.silence = 0;
		else {
			this.silence += ms;
			if (this.silence >= VAD.endSilenceMs) { this.resetVad(); this.awaiting = true; this.awaitingSince = Date.now(); this.status(); }
		}
	};
	TurnTaker.prototype.watchBargeIn = function (db, ms) {
		var now = Date.now();
		if (!this.playbackStartedAt) this.playbackStartedAt = now;
		var learning = now - this.playbackStartedAt < VAD.bargeLearnMs;
		var threshold = Math.max(this.echoPeak + VAD.bargeAboveEcho, VAD.minBargeDb);
		if (!learning && db >= threshold && !this.muted) {
			this.barge += ms;
			if (this.barge >= VAD.bargeInMs) {
				this.interruptModel();
				if (this.providerTurns) { this.userTurn = true; this.silence = 0; this.flushPreRoll(VAD.bargeInMs); this.status(); }
				else this.beginTurn(this.barge);
			}
			return;
		}
		this.barge = 0;
		this.echoPeak = Math.max(db, this.echoPeak - ms * 0.006);
	};
	TurnTaker.prototype.beginTurn = function (alreadyVoiced) {
		if (this.awaiting) this.interruptModel();
		this.userTurn = true;
		this.voiced = Math.max(this.onset, alreadyVoiced);
		this.silence = 0; this.turnMs = 0; this.onset = 0;
		this.flushPreRoll(VAD.preRollMs);
		this.status();
	};
	TurnTaker.prototype.finishTurn = function (commit) {
		this.resetVad();
		if (commit) this.commit(); else this.t.clear();
		this.status();
	};
	TurnTaker.prototype.resetVad = function () { this.userTurn = false; this.onset = 0; this.voiced = 0; this.silence = 0; this.turnMs = 0; this.barge = 0; };
	TurnTaker.prototype.commit = function () {
		this.player.flush();
		this.dropModelAudio = false;
		this.awaiting = true;
		this.awaitingSince = Date.now();
		this.t.commit();
	};
	TurnTaker.prototype.interruptModel = function () {
		var playing = this.player.isPlaying();
		var played = playing ? this.player.playedMs() : undefined;
		this.player.flush();
		this.lastPlayback = 0; this.playbackStartedAt = 0; this.echoPeak = -100; this.awaiting = false;
		if (this.providerTurns) return;
		this.dropModelAudio = true;
		this.t.interrupt(played);
	};
	TurnTaker.prototype.onModelAudio = function () {
		if (this.dropModelAudio) return false;
		this.awaiting = false;
		this.lastPlayback = Date.now();
		return true;
	};
	TurnTaker.prototype.onProviderSpeechStarted = function () { this.player.flush(); this.lastPlayback = 0; this.status(); };
	TurnTaker.prototype.remember = function (samples) {
		this.preRoll.push(samples);
		this.preRollSamples += samples.length;
		var max = RATE * VAD.preRollMs / 1000;
		while (this.preRoll.length > 1 && this.preRollSamples - this.preRoll[0].length >= max) this.preRollSamples -= this.preRoll.shift().length;
	};
	TurnTaker.prototype.flushPreRoll = function (ms) {
		var want = RATE * ms / 1000, chunks = [], total = 0;
		for (var i = this.preRoll.length - 1; i >= 0 && total < want; i--) { chunks.unshift(this.preRoll[i]); total += this.preRoll[i].length; }
		for (var j = 0; j < chunks.length; j++) this.t.sendAudio(chunks[j]);
		this.preRoll = []; this.preRollSamples = 0;
	};
	TurnTaker.prototype.status = function () {
		if (this.awaiting && Date.now() - this.awaitingSince > 20000) this.awaiting = false;
		var status = this.userTurn ? 'userSpeaking' : this.player.isPlaying() ? 'speaking' : this.awaiting ? 'thinking' : 'listening';
		this.onStatus(status);
	};

	/** Mic → 24 kHz mono Int16 frames of ~20 ms. */
	var WORKLET = 'class P extends AudioWorkletProcessor{constructor(){super();this.b=[];this.n=0}process(i){var c=i[0]&&i[0][0];if(c){this.b.push(c.slice(0));this.n+=c.length;if(this.n>=sampleRate/50){var o=new Float32Array(this.n),k=0;for(var x of this.b){o.set(x,k);k+=x.length}this.port.postMessage(o,[o.buffer]);this.b=[];this.n=0}}return true}}registerProcessor("ecb-mic",P);';

	function Resampler(from) {
		this.step = from / RATE;
		this.pos = 0;
		this.last = 0;
	}
	Resampler.prototype.process = function (input) {
		var out = [];
		var pos = this.pos;
		while (pos < input.length) {
			var i = Math.floor(pos), frac = pos - i;
			var a = i - 1 < 0 ? this.last : input[i - 1];
			var b = input[i];
			var s = a + (b - a) * frac;
			s = Math.max(-1, Math.min(1, s));
			out.push(s < 0 ? s * 0x8000 : s * 0x7fff);
			pos += this.step;
		}
		this.pos = pos - input.length;
		this.last = input[input.length - 1];
		return Int16Array.from(out);
	};

	// ── The widget ───────────────────────────────────────────────────────────
	function Widget(host, config, options) {
		this.host = host;
		this.config = config;
		this.mode = options.mode || 'floating'; // floating | embed
		this.preview = Boolean(options.preview);
		this.phone = Boolean(options.phone);       // preview: phone-sized stage
		this.previewOpen = options.open;           // preview: false shows the closed button
		this.unread = false;
		this.expanded = false;
		this.i18n = config.i18n || {};
		this.messages = [];
		this.busy = false;
		this.open = false;
		this.audioCtx = null;
		this.speakToggle = Boolean(store('speak'));
		this.session = this.preview ? 'preview-session-000000' : (store('session') || randomId());
		if (!this.preview) store('session', this.session);
		this.root = host.shadowRoot || host.attachShadow({ mode: 'open' });
		if (this.preview && options.sample) {
			var now = Date.now();
			this.messages = [
				{ role: 'user', text: options.sample.question, at: now - 60000 },
				{ role: 'bot', text: options.sample.answer, at: now - 55000 }
			];
		}
		this.render();
	}

	Widget.prototype.t = function (key) { return this.i18n[key] || key; };

	Widget.prototype.ctx = function () {
		if (!this.audioCtx) {
			var AC = window.AudioContext || window.webkitAudioContext;
			if (!AC) return null;
			this.audioCtx = new AC();
			this.player = new Player(this.ctx.bind(this));
		}
		if (this.audioCtx.state === 'suspended') this.audioCtx.resume();
		return this.audioCtx;
	};

	Widget.prototype.render = function () {
		var c = this.config;
		var self = this;
		this.root.innerHTML = '';
		this.panel = null;
		this.list = null;
		this.launcher = null;
		this.host.setAttribute('data-theme', c.theme || 'light');
		var colors = c.colors || {};
		var dark = '--ecb-bg:' + (colors.darkBg || '#16181d') + ';--ecb-bot-bubble:' + (colors.darkBubble || '#23262e') + ';' +
			'--ecb-bot-text:' + (colors.darkText || '#e8eaef') + ';--ecb-text:' + (colors.darkText || '#e8eaef') + ';--ecb-input-bg:' + (colors.darkBubble || '#23262e');
		var vars = ':host{' +
			'--ecb-primary:' + (colors.primary || '#4f46e5') + ';--ecb-primary-text:' + (colors.primaryText || '#fff') + ';' +
			'--ecb-user-bubble:' + (colors.userBubble || 'var(--ecb-primary)') + ';--ecb-user-text:' + (colors.userText || 'var(--ecb-primary-text)') + ';' +
			'--ecb-radius:' + (c.radius != null ? c.radius : 16) + 'px;--ecb-width:' + (c.width || 380) + 'px;--ecb-height:' + (c.height || 600) + 'px;' +
			'--ecb-offset-x:' + (c.offsetX != null ? c.offsetX : 20) + 'px;--ecb-offset-y:' + (c.offsetY != null ? c.offsetY : 20) + 'px;' +
			'--ecb-launcher:' + (c.launcherSize || 58) + 'px;--ecb-font:' + (FONTS[c.font] || 'inherit') + '}' +
			':host([data-theme="light"]),:host([data-theme="auto"]){' +
			'--ecb-bg:' + (colors.background || '#fff') + ';--ecb-bot-bubble:' + (colors.botBubble || '#f1f3f7') + ';--ecb-bot-text:' + (colors.botText || '#1f2430') + '}' +
			':host([data-theme="dark"]){' + dark + '}' +
			'@media (prefers-color-scheme: dark){:host([data-theme="auto"]){' + dark + '}}';
		this.root.appendChild(el('link', { rel: 'stylesheet', href: c.cssUrl }));
		this.root.appendChild(el('style', { text: vars + (c.customCss || '') }));

		var classes = [
			this.mode === 'embed' ? 'ecb-embed' : 'ecb-floating',
			c.position === 'left' ? 'ecb-left' : '',
			this.preview ? 'ecb-preview' : '',
			this.phone ? 'ecb-phone' : '',
			this.mode !== 'embed' && c.layout === 'drawer' ? 'ecb-drawer' : '',
			'ecb-header-' + (c.headerStyle || 'solid'),
			'ecb-bubbles-' + (c.bubbleStyle || 'rounded'),
			'ecb-density-' + (c.density || 'comfortable'),
			'ecb-text-' + (c.textSize || 'medium'),
			'ecb-avatar-' + (c.avatarShape || 'circle'),
			'ecb-launcher-' + (c.launcherShape || 'circle')
		];
		this.wrap = el('div', { class: classes.filter(Boolean).join(' ') });
		this.root.appendChild(this.wrap);
		this.restore();

		if (this.mode === 'embed') {
			this.buildPanel();
			return;
		}
		var iconHtml = c.launcherIcon === 'avatar' && c.avatar ? '<img alt="" src="' + escapeHtml(c.avatar) + '">'
			: c.launcherIcon === 'custom' && c.launcherImage ? '<img class="ecb-custom-icon" alt="" src="' + escapeHtml(c.launcherImage) + '">'
			: (ICONS[c.launcherIcon] || ICONS.chat);
		this.launcher = el('button', {
			class: 'ecb-launcher' + (c.launcherLabel ? ' ecb-has-label' : ''), type: 'button', 'aria-label': this.t('open'), 'aria-expanded': 'false',
			onclick: function () { self.toggle(); }
		});
		this.launcher.innerHTML = iconHtml;
		if (c.launcherLabel) this.launcher.appendChild(el('span', { text: c.launcherLabel }));
		var unseen = (c.welcome && !this.preview && !store('seen')) || this.unread;
		if (unseen) this.launcher.appendChild(el('span', { class: 'ecb-launcher-badge', 'aria-hidden': 'true' }));
		this.wrap.appendChild(this.launcher);

		if (this.previewOpen === false) {
			if (c.teaser) this.showTeaser();
			return;
		}
		if (this.preview || store('open')) this.toggle(true);
		else {
			if (c.autoOpen > 0 && !store('autoOpened')) {
				setTimeout(function () { if (!self.open) { store('autoOpened', true); self.toggle(true); } }, c.autoOpen * 1000);
			}
			if (c.teaser && !sessionFlag('teaserDismissed')) {
				clearTimeout(this.teaserTimer);
				this.teaserTimer = setTimeout(function () { if (!self.open) self.showTeaser(); }, (c.teaserDelay || 0) * 1000);
			}
		}
	};

	/** The small greeting bubble next to the closed chat button. */
	Widget.prototype.showTeaser = function () {
		var self = this;
		if (this.teaser || !this.launcher) return;
		this.teaser = el('div', { class: 'ecb-teaser', role: 'status' }, [
			el('button', { class: 'ecb-teaser-text', type: 'button', text: this.config.teaser, onclick: function () { self.toggle(true); } }),
			el('button', {
				class: 'ecb-teaser-close', type: 'button', 'aria-label': this.t('dismiss'), html: ICONS.close,
				onclick: function () { sessionFlag('teaserDismissed', true); self.hideTeaser(); }
			})
		]);
		this.wrap.insertBefore(this.teaser, this.launcher);
	};

	Widget.prototype.hideTeaser = function () {
		clearTimeout(this.teaserTimer);
		if (this.teaser) { this.teaser.remove(); this.teaser = null; }
	};

	Widget.prototype.toggle = function (force) {
		var open = force === undefined ? !this.open : force;
		this.open = open;
		if (!this.preview) store('open', open || null);
		if (open) {
			store('seen', true);
			this.unread = false;
			this.hideTeaser();
			sessionFlag('teaserDismissed', true);
			var badge = this.launcher && this.launcher.querySelector('.ecb-launcher-badge');
			if (badge) badge.remove();
			if (!this.panel) this.buildPanel();
			this.panel.hidden = false;
			this.launcher.innerHTML = ICONS.down;
			this.launcher.setAttribute('aria-label', this.t('close'));
			if (!this.preview && this.input && window.matchMedia('(min-width: 481px)').matches) this.input.focus();
		} else if (this.panel) {
			this.endCall();
			this.updatePush();
			this.render();
			return;
		}
		if (this.launcher) this.launcher.setAttribute('aria-expanded', String(open));
		if (this.wrap) this.wrap.classList.toggle('ecb-is-open', open);
		this.updatePush();
		this.scroll();
	};

	/**
	 * Side panel: move the website aside instead of covering it. The page's root
	 * element gets a margin as wide as the panel, so the site (including sticky
	 * headers) reflows into the remaining space. Themes switch layouts by window
	 * width, not by the space left, so the site must keep room for its desktop
	 * layout: push only when it keeps SITE_MIN_WIDTH, otherwise the panel opens over
	 * the page. The expanded panel widens over the page; the push stays the same.
	 */
	var SITE_MIN_WIDTH = 1000;
	Widget.prototype.updatePush = function () {
		if (this.preview || this.mode !== 'floating' || this.config.layout !== 'drawer') return;
		var html = document.documentElement;
		if (!document.getElementById('eolas-chatbot-push')) {
			var style = document.createElement('style');
			style.id = 'eolas-chatbot-push';
			style.textContent = 'html.ecb-push{transition:margin .25s cubic-bezier(.2,.9,.3,1)}' +
				'html.ecb-push-right{margin-right:var(--ecb-push,0px)!important}' +
				'html.ecb-push-left{margin-left:var(--ecb-push,0px)!important}' +
				'@media (prefers-reduced-motion:reduce){html.ecb-push{transition:none}}';
			document.head.appendChild(style);
		}
		html.classList.add('ecb-push');
		// The panel's width once open (it animates in, so it isn't measured mid-transition).
		var width = Math.round(this.config.width || 380);
		var on = this.open && this.panel && window.innerWidth - width >= SITE_MIN_WIDTH;
		if (on) {
			var left = this.config.position === 'left';
			html.style.setProperty('--ecb-push', width + 'px');
			html.classList.toggle('ecb-push-left', left);
			html.classList.toggle('ecb-push-right', !left);
			this.panel.style.width = this.expanded ? Math.min(720, window.innerWidth) + 'px' : width + 'px';
		} else {
			html.classList.remove('ecb-push-left', 'ecb-push-right');
			html.style.removeProperty('--ecb-push');
			if (this.panel) this.panel.style.width = '';
		}
		if (!this.pushResize) {
			var self = this;
			var timer = null;
			this.pushResize = function () { clearTimeout(timer); timer = setTimeout(function () { self.updatePush(); }, 120); };
			window.addEventListener('resize', this.pushResize);
		}
	};

	Widget.prototype.buildPanel = function () {
		var c = this.config;
		var self = this;
		this.panel = el('section', { class: 'ecb-panel' + (this.mode === 'floating' ? ' ecb-open-mobile' : ''), role: 'dialog', 'aria-label': c.title });
		var headAvatar = el('span', { class: 'ecb-head-avatar' }, [this.avatar(), c.statusDot ? el('i', { class: 'ecb-dot', 'aria-hidden': 'true' }) : null]);
		var header = el('header', { class: 'ecb-header' }, [
			headAvatar,
			el('div', { class: 'ecb-heading' }, [
				el('div', { class: 'ecb-title', text: c.title }),
				c.subtitle ? el('div', { class: 'ecb-subtitle', text: c.subtitle }) : null
			])
		]);
		if (c.liveCalls) {
			header.appendChild(el('button', { class: 'ecb-icon-btn', type: 'button', title: this.t('call'), 'aria-label': this.t('call'), html: ICONS.phone, onclick: function () { self.startCall(); } }));
		}
		if (c.speakReplies === 'toggle') {
			this.speakBtn = el('button', {
				class: 'ecb-icon-btn', type: 'button', 'aria-pressed': String(this.speakToggle),
				title: this.speakToggle ? this.t('speakOff') : this.t('speakOn'), 'aria-label': this.t('speakOn'),
				html: this.speakToggle ? ICONS.volume : ICONS.mute,
				onclick: function () { self.setSpeak(!self.speakToggle); }
			});
			header.appendChild(this.speakBtn);
		}
		if (c.newChatButton !== false) {
			header.appendChild(el('button', { class: 'ecb-icon-btn', type: 'button', title: this.t('newChat'), 'aria-label': this.t('newChat'), html: ICONS.refresh, onclick: function () { self.reset(); } }));
		}
		if (this.mode === 'floating' && c.allowExpand && !this.phone) {
			this.expandBtn = el('button', {
				class: 'ecb-icon-btn ecb-expand-btn', type: 'button', 'aria-pressed': String(this.expanded),
				title: this.t(this.expanded ? 'shrink' : 'expand'), 'aria-label': this.t('expand'),
				html: this.expanded ? ICONS.shrink : ICONS.expand,
				onclick: function () { self.setExpanded(!self.expanded); }
			});
			header.appendChild(this.expandBtn);
		}
		if (this.mode === 'floating') {
			header.appendChild(el('button', { class: 'ecb-icon-btn', type: 'button', 'aria-label': this.t('close'), html: ICONS.close, onclick: function () { self.toggle(false); } }));
		}
		this.list = el('div', { class: 'ecb-messages', role: 'log', 'aria-live': 'polite' });
		this.list.addEventListener('scroll', function () { if (self.nearBottom()) self.jumpBtn.hidden = true; });
		this.jumpBtn = el('button', {
			class: 'ecb-jump', type: 'button', hidden: true, html: ICONS.down + '<span>' + escapeHtml(this.t('newMessages')) + '</span>',
			onclick: function () { self.scroll(true); }
		});
		this.panel.appendChild(header);
		this.panel.appendChild(this.list);
		this.panel.appendChild(this.jumpBtn);
		if (this.expanded) this.panel.classList.add('ecb-expanded');
		this.panel.addEventListener('keydown', function (event) { if (event.key === 'Escape' && self.mode === 'floating' && !self.call) self.toggle(false); });

		if (c.welcome) this.list.appendChild(this.bubble({ role: 'bot', text: c.welcome, welcome: true }));
		this.messages.forEach(function (message) { self.list.appendChild(self.bubble(message)); });
		this.renderSuggestions();

		this.composer = el('div', { class: 'ecb-composer' });
		this.panel.appendChild(this.composer);
		if (c.requireConsent && !store('consent') && !this.preview) this.renderConsent();
		else this.renderInput();
		this.wrap.insertBefore(this.panel, this.launcher || null);
		this.scroll();
	};

	Widget.prototype.avatar = function () {
		var c = this.config;
		if (c.avatar) return el('img', { class: 'ecb-avatar', src: c.avatar, alt: '' });
		var a = el('span', { class: 'ecb-avatar', 'aria-hidden': 'true' });
		a.innerHTML = ICONS.sparkle;
		return a;
	};

	Widget.prototype.renderConsent = function () {
		var self = this;
		this.composer.innerHTML = '';
		this.composer.className = 'ecb-consent';
		this.composer.appendChild(el('div', { html: markdown(this.config.consentText) }));
		this.composer.appendChild(el('button', {
			class: 'ecb-button', type: 'button', text: this.t('agree'),
			onclick: function () { store('consent', true); self.composer.className = 'ecb-composer'; self.renderInput(); self.input.focus(); }
		}));
	};

	Widget.prototype.renderInput = function () {
		var c = this.config;
		var self = this;
		this.composer.innerHTML = '';
		this.input = el('textarea', { class: 'ecb-input', rows: '1', placeholder: c.placeholder, 'aria-label': c.placeholder, maxlength: String(c.maxLength || 1000) });
		this.input.addEventListener('input', function () { self.autosize(); self.syncButtons(); self.countChars(); });
		this.input.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); self.submit(); }
		});
		this.micBtn = c.voiceInput ? el('button', { class: 'ecb-mic', type: 'button', title: this.t('record'), 'aria-label': this.t('record'), html: ICONS.mic, onclick: function () { self.record(); } }) : null;
		this.sendBtn = el('button', { class: 'ecb-send', type: 'button', 'aria-label': this.t('send'), html: ICONS.send, onclick: function () { self.submit(); } });
		this.bar = el('div', { class: 'ecb-inputbar' }, [this.input, this.micBtn, this.sendBtn]);
		this.counter = el('div', { class: 'ecb-counter', 'aria-live': 'polite', hidden: true });
		this.composer.appendChild(this.counter);
		this.composer.appendChild(this.bar);
		var footer = el('div', { class: 'ecb-footer' });
		if (c.privacyNotice) footer.appendChild(el('span', { html: markdown(c.privacyNotice).replace(/^<p>|<\/p>$/g, '') }));
		if (c.branding) {
			var credit = c.brandingText || this.t('poweredBy');
			var href = safeUrl(c.brandingUrl) || (c.brandingText ? '' : 'https://eolas.cloud');
			footer.appendChild(href
				? el('a', { class: 'ecb-brand', href: href, target: '_blank', rel: 'noopener', text: credit })
				: el('span', { class: 'ecb-brand', text: credit }));
		}
		if (footer.childNodes.length) this.composer.appendChild(footer);
		this.syncButtons();
	};

	/** "N characters left" once a message nears the limit. */
	Widget.prototype.countChars = function () {
		if (!this.counter) return;
		var max = this.config.maxLength || 1000;
		var left = max - this.input.value.length;
		this.counter.hidden = left > max * 0.15;
		this.counter.textContent = this.t('charsLeft').replace('%d', String(Math.max(0, left)));
		this.counter.classList.toggle('ecb-counter-low', left <= 0);
	};

	Widget.prototype.autosize = function () {
		this.input.style.height = 'auto';
		this.input.style.height = Math.min(120, this.input.scrollHeight) + 'px';
	};

	Widget.prototype.syncButtons = function () {
		if (!this.sendBtn) return;
		var hasText = Boolean(this.input && this.input.value.trim());
		this.sendBtn.disabled = this.busy || !hasText;
		if (this.micBtn) {
			this.micBtn.disabled = this.busy;
			this.micBtn.hidden = hasText;
			this.sendBtn.hidden = !hasText && Boolean(this.micBtn);
		}
	};

	Widget.prototype.renderSuggestions = function () {
		var self = this;
		if (this.chips) this.chips.remove();
		this.chips = null;
		var list = this.config.suggestions || [];
		if (!list.length || this.busy || this.call) return;
		var asked = this.messages.some(function (m) { return m.role === 'user'; });
		if (asked && this.config.suggestionsMode !== 'always') return;
		var last = this.messages[this.messages.length - 1];
		if (last && (last.role !== 'bot' || last.pending)) return;
		this.chips = el('div', { class: 'ecb-suggestions' }, list.map(function (text) {
			return el('button', { class: 'ecb-chip', type: 'button', text: text, onclick: function () { self.send(text); } });
		}));
		this.list.appendChild(this.chips);
	};

	Widget.prototype.bubble = function (message) {
		var self = this;
		var isUser = message.role === 'user';
		var row = el('div', { class: 'ecb-row ' + (isUser ? 'ecb-row-user' : 'ecb-row-bot') });
		if (message.role === 'divider') {
			var divider = el('div', { class: 'ecb-divider' });
			divider.innerHTML = ICONS.phone;
			divider.appendChild(document.createTextNode(message.text));
			return divider;
		}
		var body = el('div', { class: 'ecb-msg ' + (message.role === 'error' ? 'ecb-msg-error' : isUser ? 'ecb-msg-user' : 'ecb-msg-bot') });
		if (message.kind === 'voice' && isUser) {
			var meta = el('div', { class: 'ecb-meta', html: ICONS.mic });
			meta.appendChild(document.createTextNode(this.t('transcribing')));
			body.appendChild(meta);
		}
		var content = el('div', { class: 'ecb-content' });
		var typingLabel = this.t('typing').replace('%s', this.config.botName || '');
		if (message.pending) content.innerHTML = '<span class="ecb-typing" role="img" aria-label="' + escapeHtml(typingLabel) + '"><span></span><span></span><span></span></span>';
		else content.innerHTML = isUser ? escapeHtml(message.text).replace(/\n/g, '<br>') : markdown(message.text);
		body.appendChild(content);
		var tools = el('div', { class: 'ecb-tools' });
		if (message.audio && message.audio.length) {
			tools.appendChild(el('button', {
				class: 'ecb-tool', type: 'button', html: ICONS.play + '<span>' + escapeHtml(this.t('play')) + '</span>',
				onclick: function () { self.replay(message); }
			}));
		}
		if (message.role === 'bot' && !message.pending && message.text && this.config.copyButton && !message.welcome) {
			var copyBtn = el('button', {
				class: 'ecb-tool ecb-copy', type: 'button', 'aria-label': this.t('copy'), title: this.t('copy'), html: ICONS.copy,
				onclick: function () {
					var done = function () {
						copyBtn.innerHTML = ICONS.check;
						copyBtn.title = self.t('copied');
						setTimeout(function () { copyBtn.innerHTML = ICONS.copy; copyBtn.title = self.t('copy'); }, 1500);
					};
					if (navigator.clipboard) navigator.clipboard.writeText(message.text).then(done, function () {});
				}
			});
			tools.appendChild(copyBtn);
		}
		if (message.role === 'error' && message.retry) {
			tools.appendChild(el('button', {
				class: 'ecb-tool ecb-retry', type: 'button', html: ICONS.refresh + '<span>' + escapeHtml(this.t('retry')) + '</span>',
				onclick: function () {
					if (self.busy) return;
					self.messages.splice(self.messages.indexOf(message), 1);
					row.remove();
					message.retry();
				}
			}));
		}
		if (this.config.timestamps && message.at && !message.pending) {
			tools.appendChild(el('time', { class: 'ecb-time', datetime: new Date(message.at).toISOString(), text: timeLabel(message.at) }));
		}
		if (tools.childNodes.length) body.appendChild(tools);
		if (!isUser && message.role !== 'error' && this.mode !== 'embed') row.appendChild(this.avatar());
		row.appendChild(body);
		message.node = row;
		message.content = content;
		message.body = body;
		return row;
	};

	Widget.prototype.add = function (message) {
		if (!message.at) message.at = Date.now();
		this.messages.push(message);
		if (this.chips) { this.chips.remove(); this.chips = null; }
		if (this.list) { this.list.appendChild(this.bubble(message)); this.scroll(); }
		return message;
	};

	Widget.prototype.refresh = function (message) {
		var old = message.node;
		var fresh = this.bubble(message);
		if (old && old.parentNode) old.parentNode.replaceChild(fresh, old);
		this.scroll();
	};

	Widget.prototype.nearBottom = function () {
		var list = this.list;
		return !list || list.scrollHeight - list.scrollTop - list.clientHeight < 80;
	};

	/** Follow new content unless the visitor scrolled up to read; then offer a "new messages" button. */
	Widget.prototype.scroll = function (force) {
		var list = this.list;
		var self = this;
		if (!list) return;
		if (force || this.nearBottom() || !this.scrolledOnce) {
			this.scrolledOnce = true;
			requestAnimationFrame(function () { list.scrollTop = list.scrollHeight; if (self.jumpBtn) self.jumpBtn.hidden = true; });
		} else if (this.jumpBtn) this.jumpBtn.hidden = false;
	};

	Widget.prototype.setExpanded = function (on) {
		this.expanded = on;
		if (this.panel) this.panel.classList.toggle('ecb-expanded', on);
		this.updatePush();
		if (this.expandBtn) {
			this.expandBtn.innerHTML = on ? ICONS.shrink : ICONS.expand;
			this.expandBtn.setAttribute('aria-pressed', String(on));
			this.expandBtn.title = this.t(on ? 'shrink' : 'expand');
		}
	};

	Widget.prototype.save = function () {
		if (this.preview || !this.config.rememberChat) return;
		store('messages', this.messages.filter(function (m) { return !m.pending && m.role !== 'error'; }).slice(-60).map(function (m) {
			return { role: m.role, text: m.text, kind: m.kind, at: m.at };
		}));
	};

	Widget.prototype.restore = function () {
		if (this.preview || !this.config.rememberChat || this.messages.length) return;
		var saved = store('messages');
		if (Array.isArray(saved)) this.messages = saved.filter(function (m) { return m && typeof m.text === 'string'; });
	};

	Widget.prototype.reset = function () {
		if (this.busy) return;
		this.endCall();
		this.messages = [];
		this.session = randomId();
		store('session', this.session);
		store('messages', null);
		if (this.player) this.player.flush();
		this.panel.remove();
		this.panel = null;
		this.buildPanel();
		if (this.mode === 'floating') this.panel.hidden = false;
		this.updatePush();
	};

	Widget.prototype.setSpeak = function (on) {
		this.speakToggle = on;
		store('speak', on || null);
		if (this.speakBtn) {
			this.speakBtn.setAttribute('aria-pressed', String(on));
			this.speakBtn.innerHTML = on ? ICONS.volume : ICONS.mute;
			this.speakBtn.title = on ? this.t('speakOff') : this.t('speakOn');
		}
		if (on) this.ctx();
		else if (this.player) this.player.flush();
	};

	/** A reply arrived: chime if enabled, and badge the closed button. */
	Widget.prototype.notify = function () {
		if (this.config.sound && this.audioCtx) chime(this.audioCtx);
		if (this.mode === 'floating' && !this.open) {
			this.unread = true;
			if (this.launcher && !this.launcher.querySelector('.ecb-launcher-badge')) {
				this.launcher.appendChild(el('span', { class: 'ecb-launcher-badge', 'aria-hidden': 'true' }));
			}
		}
	};

	Widget.prototype.setBusy = function (busy) {
		this.busy = busy;
		this.syncButtons();
	};

	Widget.prototype.submit = function () {
		var text = this.input.value.trim();
		if (!text || this.busy) return;
		this.input.value = '';
		this.autosize();
		this.send(text);
	};

	/** The visitor's recent messages (not the one being sent), so site search keeps the topic. */
	Widget.prototype.hint = function (current) {
		var texts = [];
		for (var i = this.messages.length - 1; i >= 0 && texts.length < 2; i--) {
			var m = this.messages[i];
			if (m.role === 'user' && m.text && m.text !== current && m.text !== '…') texts.push(m.text);
		}
		return texts.join(' ').slice(0, 600);
	};

	// ── Sending a turn ───────────────────────────────────────────────────────
	Widget.prototype.send = function (text) {
		if (this.busy) return;
		this.add({ role: 'user', text: text, kind: 'text' });
		this.turn({ message: text });
	};

	Widget.prototype.turn = function (payload, userMessage) {
		var self = this;
		var c = this.config;
		var wantsAudio = c.speakReplies === 'always' || (c.speakReplies === 'toggle' && this.speakToggle) || (c.speakReplies === 'voice' && payload.audio);
		if (wantsAudio || c.sound) this.ctx(); // Create audio inside the click, so autoplay rules allow it.
		this.setBusy(true);
		var reply = this.add({ role: 'bot', text: '', pending: true, audio: [] });
		this.save();

		if (this.preview) return this.fakeTurn(reply, userMessage);

		var body = Object.assign({
			session_id: this.session,
			hint: this.hint(payload.message),
			page_id: c.pageId || 0,
			page_url: window.location.href,
			page_title: document.title,
			speak: Boolean(c.speakReplies === 'toggle' && this.speakToggle)
		}, payload);

		var text = '';
		var gotReply = false;
		var finish = function (error) {
			reply.pending = false;
			if (error) {
				if (!gotReply) { self.messages.splice(self.messages.indexOf(reply), 1); reply.node && reply.node.remove(); }
				self.setBusy(false);
				self.add({ role: 'error', text: error, retry: gotReply ? null : function () { self.turn(payload, userMessage); } });
			} else {
				reply.text = reply.text || text;
				reply.at = Date.now();
				self.setBusy(false);
				self.refresh(reply);
				self.notify();
				self.renderSuggestions();
			}
			self.save();
		};
		var handle = function (event) {
			switch (event.type) {
				case 'transcript':
					if (userMessage) { userMessage.text = event.text || '…'; self.refresh(userMessage); }
					break;
				case 'searching':
					if (reply.pending && reply.content && !reply.content.querySelector('.ecb-searching')) {
						reply.content.appendChild(el('span', { class: 'ecb-searching', role: 'status', text: self.t('searching') }));
						self.scroll();
					}
					break;
				case 'delta':
					text += event.text;
					reply.text = text; reply.pending = false; gotReply = true;
					reply.content.innerHTML = markdown(text);
					self.scroll();
					break;
				case 'reply':
					reply.text = event.text; reply.pending = false; gotReply = true;
					self.refresh(reply);
					break;
				case 'audio':
					var samples = pcmToFloat(base64ToBytes(event.pcm), event.format);
					reply.audio.push({ samples: samples, rate: event.rate });
					reply.rate = event.rate;
					if (self.audioCtx && self.player) self.player.enqueue(samples, event.rate);
					if (reply.audio.length === 1) self.refresh(reply);
					break;
				case 'voice':
					// A whole WAV from a File Preview node.
					var bytes = base64ToBytes(event.data);
					var ctx = self.ctx();
					if (ctx) ctx.decodeAudioData(bytes.buffer.slice(0), function (buffer) {
						reply.audio.push({ samples: buffer.getChannelData(0), rate: buffer.sampleRate });
						self.player.enqueue(buffer.getChannelData(0), buffer.sampleRate);
						self.refresh(reply);
					});
					break;
				case 'error':
					throw new Error(event.message || self.t('error'));
			}
		};

		fetch(c.restUrl + 'chat', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', Accept: 'application/x-ndjson' },
			credentials: 'same-origin',
			body: JSON.stringify(body)
		}).then(function (response) {
			var type = response.headers.get('content-type') || '';
			if (!response.ok || type.indexOf('ndjson') < 0) {
				return response.json().catch(function () { return {}; }).then(function (data) {
					throw new Error((data && data.message) || self.t('error'));
				});
			}
			var reader = response.body && response.body.getReader ? response.body.getReader() : null;
			var decoder = new TextDecoder();
			var buffer = '';
			var lines = function (chunk, last) {
				buffer += chunk;
				var parts = buffer.split('\n');
				buffer = last ? '' : parts.pop();
				parts.forEach(function (line) { if (line.trim()) handle(JSON.parse(line)); });
			};
			if (!reader) return response.text().then(function (all) { lines(all, true); });
			var pump = function () {
				return reader.read().then(function (result) {
					if (result.done) { lines(decoder.decode(), true); return; }
					lines(decoder.decode(result.value, { stream: true }), false);
					return pump();
				});
			};
			return pump();
		}).then(function () {
			if (!gotReply) throw new Error(self.t('error'));
			finish();
		}).catch(function (error) {
			finish(navigator.onLine === false ? self.t('offline') : (error && error.message && error.message.indexOf('JSON') < 0 && error.message !== 'Failed to fetch' ? error.message : self.t('error')));
		});
	};

	Widget.prototype.fakeTurn = function (reply) {
		var self = this;
		var sample = 'This is a **preview**. On your site, your Eolas Cloud workflow answers here as ' + (this.config.botName || 'the assistant') + ', in your style and colours.';
		var words = sample.split(' ');
		var i = 0;
		var tick = function () {
			if (i === 0) reply.pending = false;
			reply.text = words.slice(0, ++i).join(' ');
			self.refresh(reply);
			if (i < words.length) setTimeout(tick, 45);
			else { reply.at = Date.now(); self.setBusy(false); self.refresh(reply); self.renderSuggestions(); }
		};
		setTimeout(tick, 500);
	};

	Widget.prototype.replay = function (message) {
		var ctx = this.ctx();
		if (!ctx) return;
		this.player.flush();
		var player = this.player;
		message.audio.forEach(function (part) { player.enqueue(part.samples, part.rate); });
	};

	// ── Voice messages ───────────────────────────────────────────────────────
	Widget.prototype.record = function () {
		var self = this;
		var c = this.config;
		if (this.busy) return;
		if (this.preview) { this.add({ role: 'error', text: 'Voice messages work on your site.' }); return; }
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder) {
			this.add({ role: 'error', text: this.t('micMissing') });
			return;
		}
		if (c.speakReplies !== 'off') this.ctx();
		navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } }).then(function (stream) {
			var type = pickRecorderType();
			var recorder = new MediaRecorder(stream, type ? { mimeType: type } : undefined);
			var chunks = [];
			var cancelled = false;
			var started = Date.now();
			recorder.ondataavailable = function (event) { if (event.data && event.data.size) chunks.push(event.data); };

			var levelBar = el('i');
			var time = el('span', { class: 'ecb-rec-time', text: '0:00' });
			var analyser = null;
			var levelCtx = self.audioCtx;
			if (levelCtx) {
				analyser = levelCtx.createAnalyser();
				analyser.fftSize = 512;
				levelCtx.createMediaStreamSource(stream).connect(analyser);
			}
			var data = new Uint8Array(512);
			var timer = setInterval(function () {
				var seconds = Math.floor((Date.now() - started) / 1000);
				time.textContent = Math.floor(seconds / 60) + ':' + ('0' + (seconds % 60)).slice(-2);
				if (analyser) {
					analyser.getByteTimeDomainData(data);
					var peak = 0;
					for (var i = 0; i < data.length; i++) peak = Math.max(peak, Math.abs(data[i] - 128));
					levelBar.style.width = Math.min(100, peak * 1.6) + '%';
				}
				if (seconds >= (c.maxRecording || 60)) stop();
			}, 100);

			var done = function () {
				clearInterval(timer);
				stream.getTracks().forEach(function (track) { track.stop(); });
				self.renderInput();
			};
			var stop = function () { if (recorder.state !== 'inactive') recorder.stop(); };
			recorder.onstop = function () {
				done();
				if (cancelled || Date.now() - started < 600 || !chunks.length) return;
				var blob = new Blob(chunks, { type: recorder.mimeType || type || 'audio/webm' });
				var message = self.add({ role: 'user', text: '…', kind: 'voice' });
				blobToBase64(blob).then(function (b64) {
					self.turn({ audio: b64, mime: (blob.type || 'audio/webm').split(';')[0] }, message);
				});
			};

			self.composer.innerHTML = '';
			self.composer.appendChild(el('div', { class: 'ecb-inputbar ecb-recording', role: 'status', 'aria-label': self.t('recording') }, [
				el('span', { class: 'ecb-rec-dot', 'aria-hidden': 'true' }),
				time,
				el('span', { class: 'ecb-level', 'aria-hidden': 'true' }, [levelBar]),
				el('button', { class: 'ecb-text-btn', type: 'button', text: self.t('cancel'), onclick: function () { cancelled = true; stop(); } }),
				el('button', { class: 'ecb-send', type: 'button', 'aria-label': self.t('stopRecording'), title: self.t('stopRecording'), html: ICONS.send, onclick: stop })
			]));
			recorder.start(250);
		}).catch(function () {
			self.add({ role: 'error', text: self.t('micDenied') });
		});
	};

	// ── Live call ────────────────────────────────────────────────────────────
	Widget.prototype.startCall = function () {
		var self = this;
		var c = this.config;
		if (this.call || this.busy) return;
		if (this.preview) { this.add({ role: 'error', text: 'Live calls work on your site.' }); return; }
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.AudioWorkletNode) {
			this.add({ role: 'error', text: this.t('micMissing') });
			return;
		}
		var ctx = this.ctx(); // inside the click
		var call = this.call = { turns: [], ended: false, status: 'connecting', started: 0, userSlot: null, cleanup: [] };
		this.renderCall();
		this.setCallStatus('connecting');

		var fail = function (message) {
			if (call.ended) return;
			self.endCall(message || self.t('callFailed'));
		};

		var micPromise = navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: 1 } });
		var sessionPromise = fetch(c.restUrl + 'call', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'same-origin',
			body: JSON.stringify({ session_id: this.session, hint: this.hint(), page_id: c.pageId || 0, page_url: window.location.href, page_title: document.title })
		}).then(function (response) {
			return response.json().then(function (data) {
				if (!response.ok) throw new Error(data && data.message);
				return data;
			});
		});

		Promise.all([micPromise, sessionPromise, import(c.sdkUrl)]).then(function (results) {
			var stream = results[0], info = results[1], sdk = results[2];
			call.stream = stream;
			if (call.ended) { stream.getTracks().forEach(function (t) { t.stop(); }); return; }
			var client = new sdk.EolasWorkflowClient({ url: info.url, accessToken: info.token, reconnect: false });
			call.client = client;
			client.on('close', function () { if (!call.ended) fail(); });
			return client.connect().then(function () { return client.run(info.inputs); }).then(function (run) {
				call.run = run;
				call.maxTimer = setTimeout(function () { self.endCall(); }, Math.max(60, info.maxSeconds || 600) * 1000);
				run.on('realtime', function (session) { self.attachSession(session, stream, ctx); });
				// The assistant called search_site: WordPress searches, the run continues with the result.
				run.on('input', function (pause) {
					if (pause.nodeKey !== 'site_search') return;
					self.siteSearch(pause.message).then(function (text) {
						try { if (!call.ended) run.resume(pause.nodeKey, { input: text }); } catch (e) { /* hung up */ }
					});
				});
				run.on('finished', function (result) {
					if (result.status !== 'completed' && !call.session) fail();
					else self.endCall();
				});
			});
		}).catch(function (error) {
			fail(error && error.name === 'NotAllowedError' ? self.t('micDenied') : (error && error.message) || null);
		});
	};

	/** Ask WordPress to search the site index (live calls). Always resolves, so the call never hangs. */
	Widget.prototype.siteSearch = function (query) {
		var unavailable = 'Site search is not available right now.';
		return fetch(this.config.restUrl + 'search', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'same-origin',
			body: JSON.stringify({ session_id: this.session, query: String(query || '').slice(0, 300), page_id: this.config.pageId || 0 })
		}).then(function (response) { return response.ok ? response.json() : {}; })
			.then(function (data) { return data.text || unavailable; })
			.catch(function () { return unavailable; });
	};

	Widget.prototype.attachSession = function (session, stream, ctx) {
		var self = this;
		var call = this.call;
		if (!call || call.ended) return;
		call.session = session;
		var providerTurns = Boolean(session.config && session.config.turn_taking === 'provider');
		var player = new Player(function () { return ctx; });
		call.player = player;
		var transport = {
			// Base64 strings travel as text frames, which also cross the eolas.cloud relay.
			sendAudio: function (samples) {
				if (!session.ended) session.sendAudio(bytesToBase64(new Uint8Array(samples.buffer, samples.byteOffset, samples.byteLength)));
			},
			commit: function () { call.userSlot = call.turns.length; session.commit(); },
			clear: function () { session.clear(); },
			interrupt: function (played) { session.interrupt(played); }
		};
		var turns = new TurnTaker(transport, player, providerTurns, function (status) { self.setCallStatus(status); });
		call.turnTaker = turns;

		session.on('audio', function (audio) {
			if (!turns.onModelAudio()) return;
			var view = new DataView(audio.data.buffer, audio.data.byteOffset, audio.data.byteLength);
			var samples = new Float32Array(Math.floor(audio.data.byteLength / 2));
			for (var i = 0; i < samples.length; i++) samples[i] = view.getInt16(i * 2, true) / 0x8000;
			player.enqueue(samples, audio.sampleRate || RATE);
		});
		session.on('speechStarted', function () { turns.onProviderSpeechStarted(); });
		session.on('transcript', function (part) { self.callTranscript(part); });
		session.on('end', function () { self.endCall(); });

		session.start({ audioFormat: 'mulaw16k' }).then(function () {
			if (call.ended) return;
			call.started = Date.now();
			var blob = new Blob([WORKLET], { type: 'application/javascript' });
			var url = URL.createObjectURL(blob);
			return ctx.audioWorklet.addModule(url).then(function () {
				URL.revokeObjectURL(url);
				if (call.ended) return;
				var source = ctx.createMediaStreamSource(stream);
				var node = new AudioWorkletNode(ctx, 'ecb-mic');
				var resampler = new Resampler(ctx.sampleRate);
				node.port.onmessage = function (event) { if (!call.ended) turns.onMic(resampler.process(event.data)); };
				source.connect(node);
				// The worklet only runs when connected to the output: through a muted gain.
				var sink = ctx.createGain();
				sink.gain.value = 0;
				node.connect(sink);
				sink.connect(ctx.destination);
				call.cleanup.push(function () { try { source.disconnect(); node.disconnect(); sink.disconnect(); } catch (e) { /* gone */ } });
				call.ticker = setInterval(function () { turns.status(); self.callTick(); }, 100);
			});
		}).catch(function () { self.endCall(self.t('callFailed')); });
	};

	Widget.prototype.renderCall = function () {
		var self = this;
		var c = this.config;
		var call = this.call;
		var orb = el('div', { class: 'ecb-call-orb', 'aria-hidden': 'true' });
		orb.innerHTML = c.avatar ? '<img alt="" src="' + escapeHtml(c.avatar) + '">' : ICONS.sparkle;
		call.statusEl = el('div', { class: 'ecb-call-status', role: 'status', 'aria-live': 'polite' });
		call.timeEl = el('div', { class: 'ecb-call-time', text: '0:00' });
		call.transcriptEl = el('div', { class: 'ecb-call-transcript', 'aria-live': 'polite' });
		call.muteBtn = el('button', {
			class: 'ecb-round', type: 'button', 'aria-pressed': 'false', 'aria-label': this.t('mute'), title: this.t('mute'), html: ICONS.mic,
			onclick: function () {
				if (!call.turnTaker) return;
				var muted = !call.turnTaker.muted;
				call.turnTaker.muted = muted;
				call.muteBtn.setAttribute('aria-pressed', String(muted));
				call.muteBtn.innerHTML = muted ? ICONS.micOff : ICONS.mic;
				call.muteBtn.title = muted ? self.t('unmute') : self.t('mute');
			}
		});
		call.el = el('div', { class: 'ecb-call', role: 'dialog', 'aria-label': this.t('call') }, [
			orb,
			el('div', { class: 'ecb-call-name', text: c.title }),
			call.statusEl,
			call.timeEl,
			call.transcriptEl,
			el('div', { class: 'ecb-call-controls' }, [
				call.muteBtn,
				el('button', { class: 'ecb-round ecb-hangup', type: 'button', 'aria-label': this.t('endCall'), title: this.t('endCall'), html: ICONS.hangup, onclick: function () { self.endCall(); } })
			])
		]);
		call.orb = orb;
		this.panel.appendChild(call.el);
	};

	Widget.prototype.setCallStatus = function (status) {
		var call = this.call;
		if (!call || call.ended || call.status === status) return;
		call.status = status;
		call.el.setAttribute('data-status', status);
		call.statusEl.textContent = this.t(status);
	};

	Widget.prototype.callTick = function () {
		var call = this.call;
		if (!call || call.ended) return;
		var seconds = Math.floor((Date.now() - call.started) / 1000);
		call.timeEl.textContent = Math.floor(seconds / 60) + ':' + ('0' + (seconds % 60)).slice(-2);
		var level = call.turnTaker ? Math.max(0, Math.min(1, (call.turnTaker.level + 60) / 60)) : 0;
		call.orb.style.setProperty('--ecb-level', call.status === 'userSpeaking' ? level.toFixed(2) : '0');
	};

	Widget.prototype.callTranscript = function (part) {
		var call = this.call;
		if (!call || !part.text || !part.text.trim()) return;
		var turn = null;
		for (var i = 0; i < call.turns.length; i++) if (call.turns[i].index === part.index) turn = call.turns[i];
		if (!turn) {
			turn = { index: part.index, speaker: part.speaker, text: part.text };
			// Visitor transcripts arrive after the reply has started: slot them where the turn was committed.
			if (part.speaker === 'user' && call.userSlot !== null && call.userSlot <= call.turns.length) {
				call.turns.splice(call.userSlot, 0, turn);
				call.userSlot = null;
			} else call.turns.push(turn);
		} else turn.text = part.text;
		var self = this;
		call.transcriptEl.innerHTML = '';
		call.turns.forEach(function (t) {
			call.transcriptEl.appendChild(el('p', {}, [el('b', { text: (t.speaker === 'user' ? self.t('you') : self.config.botName) + ': ' }), t.text]));
		});
		call.transcriptEl.scrollTop = call.transcriptEl.scrollHeight;
	};

	Widget.prototype.endCall = function (error) {
		var call = this.call;
		if (!call || call.ended) return;
		call.ended = true;
		this.call = null;
		clearInterval(call.ticker);
		clearTimeout(call.maxTimer);
		try { if (call.session && !call.session.ended) call.session.end(); } catch (e) { /* closed */ }
		var client = call.client;
		// Give the workflow a moment to receive the hang-up before closing the socket.
		setTimeout(function () { try { client && client.close(); } catch (e) { /* closed */ } }, 1500);
		if (call.stream) call.stream.getTracks().forEach(function (track) { track.stop(); });
		call.cleanup.forEach(function (fn) { fn(); });
		if (call.player) call.player.flush();
		if (call.el) call.el.remove();
		var self = this;
		if (call.turns.length) {
			this.add({ role: 'divider', text: this.t('voiceCall') });
			call.turns.forEach(function (t) { self.add({ role: t.speaker === 'user' ? 'user' : 'bot', text: t.text, kind: 'call' }); });
			this.add({ role: 'divider', text: this.t('callEnded') });
			this.save();
		}
		if (error) this.add({ role: 'error', text: error });
	};

	// ── Mounting ─────────────────────────────────────────────────────────────
	var api = {
		mount: function (host, config, options) {
			return new Widget(host, config, options || {});
		}
	};
	window.EolasChatbotWidget = api;

	function boot() {
		var config = window.EolasChatbotConfig;
		if (!config) return;
		var nodes = document.querySelectorAll('[data-eolas-chatbot]');
		Array.prototype.forEach.call(nodes, function (node) {
			if (node.__eolasChatbot) return;
			var mode = node.getAttribute('data-eolas-chatbot') === 'embed' ? 'embed' : 'floating';
			if (mode === 'floating') {
				if (document.querySelector('[data-eolas-chatbot="embed"]')) return; // the page already has the chat inline
				if (config.hideMobile && window.matchMedia('(max-width: 640px)').matches) return;
			}
			node.__eolasChatbot = api.mount(node, config, { mode: mode });
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
	else boot();
})();
