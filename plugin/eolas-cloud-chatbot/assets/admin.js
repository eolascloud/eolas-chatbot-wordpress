/* Settings → Eolas Cloud Chatbot: tabs, conditional fields, pickers, presets, export/import,
   connection test and the live preview. */
(function ($) {
	'use strict';
	var data = window.EolasChatbotAdmin || {};
	var i18n = data.i18n || {};
	var $form = $('#ecb-form');
	if (!$form.length) return;
	var SECRET_KEYS = ['workflow_url', 'public_key', 'private_key'];

	// ── Reading and writing fields ───────────────────────────────────────────
	function fieldsFor(key) { return $form.find('[data-key="' + key + '"]'); }

	function value(key) {
		var $f = fieldsFor(key);
		if (!$f.length) return undefined;
		if ($f.hasClass('ecb-checklist')) return $f.find('input:checkbox:checked').map(function () { return this.value; }).get();
		if ($f.is(':checkbox')) return $f.is(':checked') ? 1 : 0;
		if ($f.is(':radio')) return $f.filter(':checked').val();
		var v = $f.val();
		return $f.attr('type') === 'range' || $f.attr('type') === 'number' ? parseInt(v, 10) || 0 : v;
	}

	function setValue(key, v) {
		var $f = fieldsFor(key);
		if (!$f.length) return;
		if ($f.hasClass('ecb-checklist')) {
			var list = Array.isArray(v) ? v.map(String) : [];
			$f.find('input:checkbox').each(function () { this.checked = list.indexOf(this.value) >= 0; }).first().trigger('change');
			return;
		}
		if ($f.is(':checkbox')) $f.prop('checked', Boolean(Number(v))).trigger('change');
		else if ($f.is(':radio')) $f.prop('checked', false).filter(function () { return this.value === String(v); }).prop('checked', true).trigger('change');
		else if ($f.hasClass('ecb-color')) {
			if (v) $f.wpColorPicker('color', v);
			else { $f.val('').trigger('change'); $f.closest('.wp-picker-container').find('.wp-color-result').css('background-color', ''); }
		} else $f.val(v).trigger('input').trigger('change');
	}

	// ── Tabs ─────────────────────────────────────────────────────────────────
	function showTab(tab) {
		var known = $form.find('.ecb-tab[data-tab="' + tab + '"]').length ? tab : 'connection';
		$form.find('.ecb-tab-link').removeClass('is-active').attr('aria-selected', 'false')
			.filter('[data-tab="' + known + '"]').addClass('is-active').attr('aria-selected', 'true');
		$form.find('.ecb-tab').attr('hidden', true).filter('[data-tab="' + known + '"]').removeAttr('hidden');
		try { window.localStorage.setItem('eolasChatbot.adminTab', known); } catch (e) { /* ignore */ }
	}
	$form.on('click', '.ecb-tab-link', function (event) {
		event.preventDefault();
		showTab($(this).data('tab'));
		history.replaceState(null, '', '#' + $(this).data('tab'));
	});
	var initial = window.location.hash.slice(1);
	try { initial = initial || window.localStorage.getItem('eolasChatbot.adminTab'); } catch (e) { /* ignore */ }
	showTab(initial || 'connection');

	// Required fields are checked here (the form has novalidate so hidden tabs don't block saving silently).
	$form.on('submit', function (event) {
		var missing = $form.find('[required]').filter(function () { return !String(this.value).trim(); }).first();
		if (missing.length) {
			event.preventDefault();
			showTab(missing.closest('.ecb-tab').data('tab'));
			missing.trigger('focus');
			missing.closest('.ecb-field').addClass('has-error');
			return;
		}
		dirty = false;
	});

	// ── Conditional fields ───────────────────────────────────────────────────
	function applyConditions() {
		$form.find('[data-show-if]').each(function () {
			var rules = $(this).data('showIf') || {};
			var show = Object.keys(rules).every(function (key) {
				var want = rules[key];
				var have = value(key);
				if (want === '*') return have !== undefined && String(have).trim() !== '';
				var list = Array.isArray(want) ? want : [want];
				return list.some(function (w) { return String(w) === String(have); });
			});
			$(this).toggleClass('is-hidden', !show);
		});
	}

	// ── Sliders, counters, pickers ───────────────────────────────────────────
	$form.on('input change', 'input[type="range"]', function () {
		$(this).siblings('output').find('span').text(this.value);
	});
	function count(textarea) {
		var max = parseInt($(textarea).data('count'), 10);
		$(textarea).siblings('.ecb-count').text(textarea.value.length.toLocaleString() + ' / ' + max.toLocaleString())
			.toggleClass('is-over', textarea.value.length > max);
	}
	$form.find('textarea[data-count]').each(function () { count(this); }).on('input', function () { count(this); });

	$form.find('.ecb-color').wpColorPicker({
		change: function () { setTimeout(function () { markDirty(); schedule(); }, 0); },
		clear: function () { setTimeout(function () { markDirty(); schedule(); }, 0); }
	});

	$form.on('click', '.ecb-media', function (event) {
		event.preventDefault();
		var target = $('#' + $(this).data('target'));
		var frame = wp.media({ title: i18n.chooseIcon, button: { text: i18n.useImage }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			target.val(frame.state().get('selection').first().toJSON().url).trigger('input').trigger('change');
		});
		frame.open();
	});
	$form.on('input change', '.ecb-media-row input', function () {
		$(this).siblings('.ecb-thumb').css('background-image', this.value ? 'url("' + this.value.replace(/"/g, '') + '")' : '');
	});

	// The public key is the end of the workflow URL: fill it in when it's empty.
	$('#ecb-workflow_url').on('change', function () {
		var match = String(this.value).match(/\/api\/wf-external\/([^/?#]+)\/?$/);
		var key = $('#ecb-public_key');
		if (match && !key.val()) key.val(decodeURIComponent(match[1]));
	});

	// ── Colour presets ───────────────────────────────────────────────────────
	$form.on('click', '.ecb-preset', function () {
		setValue('primary_color', $(this).data('primary'));
		setValue('primary_text', $(this).data('text'));
		setValue('user_bubble', '');
		setValue('user_text', '');
	});
	if (data.palette && data.palette.length) {
		var $palette = $form.find('.ecb-theme-palette');
		$palette.append($('<span class="ecb-palette-label">').text(i18n.yourTheme));
		data.palette.forEach(function (swatch) {
			$('<button type="button" class="ecb-swatch">').attr({ title: swatch.name, 'aria-label': swatch.name })
				.css('background', swatch.color).data('color', swatch.color).appendTo($palette);
		});
		$palette.on('click', '.ecb-swatch', function () { setValue('primary_color', $(this).data('color')); });
	}

	// ── Test connection ──────────────────────────────────────────────────────
	$('#ecb-test').on('click', function () {
		var $button = $(this).prop('disabled', true);
		var $result = $('#ecb-test-result').removeClass('ecb-ok ecb-fail').text(i18n.testing);
		$.post(data.ajaxUrl, {
			action: 'eolas_chatbot_test',
			nonce: data.nonce,
			workflow_url: $('#ecb-workflow_url').val(),
			public_key: $('#ecb-public_key').val(),
			private_key: $('#ecb-private_key').val(),
			verify_ssl: value('verify_ssl')
		}).done(function (response) {
			var message = response && response.data && response.data.message;
			$result.addClass(response.success ? 'ecb-ok' : 'ecb-fail').text(message || '');
		}).fail(function () {
			$result.addClass('ecb-fail').text('Request failed.');
		}).always(function () { $button.prop('disabled', false); });
	});

	// ── Copy shortcode, export, import, reset ────────────────────────────────
	$('.ecb-copy').on('click', function () {
		var $b = $(this);
		if (navigator.clipboard) navigator.clipboard.writeText($b.data('copy'));
		var original = $b.html();
		$b.text(i18n.copied);
		setTimeout(function () { $b.html(original); }, 1200);
	});

	function allKeys() {
		var keys = {};
		$form.find('[data-key]').each(function () { keys[$(this).data('key')] = true; });
		return Object.keys(keys).filter(function (k) { return SECRET_KEYS.indexOf(k) < 0; });
	}

	$('#ecb-export').on('click', function () {
		var settings = {};
		allKeys().forEach(function (k) { settings[k] = value(k); });
		var blob = new Blob([JSON.stringify({ plugin: 'eolas-chatbot', exported: new Date().toISOString(), settings: settings }, null, 2)], { type: 'application/json' });
		var a = document.createElement('a');
		a.href = URL.createObjectURL(blob);
		a.download = 'eolas-chatbot-settings.json';
		document.body.appendChild(a);
		a.click();
		setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 0);
	});

	$('#ecb-import-file').on('change', function () {
		var file = this.files && this.files[0];
		this.value = '';
		if (!file) return;
		file.text().then(function (text) {
			var parsed = JSON.parse(text);
			if (!parsed || parsed.plugin !== 'eolas-chatbot' || typeof parsed.settings !== 'object') throw new Error('format');
			allKeys().forEach(function (k) { if (k in parsed.settings) setValue(k, parsed.settings[k]); });
			markDirty();
			applyConditions();
			schedule();
			window.alert(i18n.imported);
		}).catch(function () { window.alert(i18n.importFailed); });
	});

	$form.on('click', '.ecb-reset', function () {
		if (!window.confirm(i18n.resetConfirm)) return;
		$(this).closest('.ecb-tab').find('[data-key]').each(function () {
			var key = $(this).data('key');
			if (SECRET_KEYS.indexOf(key) < 0 && data.defaults && key in data.defaults) setValue(key, data.defaults[key]);
		});
		markDirty();
		applyConditions();
		schedule();
	});

	// ── Unsaved changes ──────────────────────────────────────────────────────
	var dirty = false;
	var $dirty = $form.find('.ecb-dirty');
	function markDirty() {
		dirty = true;
		$dirty.text(i18n.unsaved).addClass('is-dirty');
	}
	$form.on('input change', 'input, textarea, select', function (event) {
		if (event.originalEvent || $(this).is('.ecb-color')) markDirty();
		$(this).closest('.ecb-field').removeClass('has-error');
	});
	window.addEventListener('beforeunload', function (event) {
		if (!dirty) return;
		event.preventDefault();
		event.returnValue = '';
	});

	// ── Live preview ─────────────────────────────────────────────────────────
	var MAP = {
		bot_name: 'botName', header_subtitle: 'subtitle', avatar_url: 'avatar', welcome_message: 'welcome',
		placeholder: 'placeholder', position: 'position', theme: 'theme', launcher_icon: 'launcherIcon',
		launcher_image: 'launcherImage', launcher_label: 'launcherLabel', launcher_shape: 'launcherShape', launcher_size: 'launcherSize',
		width: 'width', height: 'height', radius: 'radius', offset_x: 'offsetX', offset_y: 'offsetY', font: 'font',
		show_branding: 'branding', branding_text: 'brandingText', branding_url: 'brandingUrl', custom_css: 'customCss',
		voice_input: 'voiceInput', speak_replies: 'speakReplies', live_calls: 'liveCalls', privacy_notice: 'privacyNotice',
		max_length: 'maxLength', layout: 'layout', allow_expand: 'allowExpand', header_style: 'headerStyle',
		show_status_dot: 'statusDot', avatar_shape: 'avatarShape', bubble_style: 'bubbleStyle', density: 'density',
		text_size: 'textSize', show_timestamps: 'timestamps', show_copy: 'copyButton', show_new_chat: 'newChatButton',
		suggestions_mode: 'suggestionsMode', teaser_text: 'teaser', sound: 'sound'
	};
	var BOOLEANS = ['branding', 'voiceInput', 'liveCalls', 'allowExpand', 'statusDot', 'timestamps', 'copyButton', 'newChatButton', 'sound'];
	var COLORS = {
		primary_color: 'primary', primary_text: 'primaryText', background_color: 'background', bot_bubble: 'botBubble', bot_text: 'botText',
		user_bubble: 'userBubble', user_text: 'userText', dark_background: 'darkBg', dark_bubble: 'darkBubble', dark_text: 'darkText'
	};
	var view = { device: 'desktop', theme: '', state: 'open' };
	var host = document.getElementById('ecb-preview');
	var timer = null;

	function config() {
		var c = $.extend(true, {}, data.config);
		Object.keys(MAP).forEach(function (key) {
			var v = value(key);
			if (v === undefined) return;
			c[MAP[key]] = BOOLEANS.indexOf(MAP[key]) >= 0 ? Boolean(Number(v)) : v;
		});
		Object.keys(COLORS).forEach(function (key) { var v = value(key); if (v !== undefined) c.colors[COLORS[key]] = v; });
		c.title = value('header_title') || c.botName;
		c.suggestions = String(value('suggestions') || '').split('\n').map(function (s) { return s.trim(); }).filter(Boolean).slice(0, 6);
		c.requireConsent = false;
		c.autoOpen = 0;
		if (view.theme) c.theme = view.theme;
		return c;
	}

	function draw() {
		if (!host || !window.EolasChatbotWidget) return;
		var fresh = host.cloneNode(false);
		host.parentNode.replaceChild(fresh, host);
		host = fresh;
		$(host).closest('.ecb-stage').toggleClass('is-phone', view.device === 'phone');
		window.EolasChatbotWidget.mount(host, config(), {
			mode: 'floating', preview: true, phone: view.device === 'phone', open: view.state === 'open',
			sample: { question: 'Do you ship to Ireland?', answer: 'Yes! Orders to **Ireland** usually arrive in 2–3 working days.\n\n- Free over €50\n- [Shipping details](https://example.com/shipping)' }
		});
	}
	function schedule() { clearTimeout(timer); timer = setTimeout(draw, 200); }

	$('.ecb-segmented').on('click', 'button', function () {
		var $group = $(this).closest('.ecb-segmented');
		$group.find('button').attr('aria-pressed', 'false');
		$(this).attr('aria-pressed', 'true');
		view[$group.data('preview')] = $(this).data('value');
		draw();
	});

	$form.on('input change', 'input, textarea, select', function () { applyConditions(); schedule(); });

	// ── Site knowledge: scan, browse, try ────────────────────────────────────
	var indexItems = [];
	function post(action, extra) {
		return $.post(data.ajaxUrl, $.extend({ action: action, nonce: data.nonce }, extra || {}));
	}
	function esc(text) { return $('<div>').text(text == null ? '' : String(text)).html(); }

	function renderStats(stats) {
		if (!stats || !stats.total) { $('#ecb-index-stats').html(''); return; }
		var types = Object.keys(stats.types).map(function (t) { return '<span class="ecb-pill">' + esc(t) + ' <b>' + stats.types[t] + '</b></span>'; }).join('');
		var html = '<p><strong>' + stats.total + '</strong> ' + esc(i18n.entries) + (stats.built ? ' · ' + esc(i18n.lastScan) + ' ' + esc(stats.built) : '') +
			(stats.excluded ? ' · ' + stats.excluded + ' ' + esc(i18n.excluded) : '') + ' · ' + Math.round(stats.chars / 1000) + 'k ' + esc(i18n.chars) + '</p><p>' + types + '</p>';
		if (stats.skipped && stats.skipped.length) {
			html += '<details><summary>' + esc(i18n.skipped.replace('%d', stats.skipped.length)) + '</summary><p class="description">' + stats.skipped.map(esc).join('<br>') + '</p></details>';
		}
		$('#ecb-index-stats').html(html);
	}

	function renderList() {
		var filter = String($('#ecb-index-filter').val() || '').toLowerCase();
		var type = $('#ecb-index-type').val();
		var shown = indexItems.filter(function (item) {
			return (!type || item.type === type) && (!filter || (item.title + ' ' + item.type + ' ' + item.url).toLowerCase().indexOf(filter) >= 0);
		});
		if (!indexItems.length) { $('#ecb-index-list').html('<p class="description">' + esc(i18n.notScanned) + '</p>'); return; }
		$('#ecb-index-list').html(shown.slice(0, 300).map(function (item) {
			return '<div class="ecb-entry' + (item.excluded ? ' is-excluded' : '') + '">' +
				'<label class="ecb-switch ecb-switch-sm"><input type="checkbox" data-entry="' + esc(item.key) + '"' + (item.excluded ? '' : ' checked') + ' aria-label="' + esc(i18n.useEntry) + '"><span aria-hidden="true"></span></label>' +
				'<div class="ecb-entry-body"><div class="ecb-entry-head"><a href="' + esc(item.url) + '" target="_blank" rel="noopener">' + esc(item.title) + '</a><span class="ecb-pill">' + esc(item.type) + '</span></div>' +
				'<div class="ecb-entry-text">' + esc(item.preview) + '</div></div></div>';
		}).join('') + (shown.length > 300 ? '<p class="description">' + esc(i18n.more.replace('%d', shown.length - 300)) + '</p>' : ''));
	}

	function loadIndex() {
		if (!$('#ecb-index-list').length) return;
		post('eolas_chatbot_index_list').done(function (response) {
			if (!response.success) return;
			indexItems = response.data.items;
			var types = {};
			indexItems.forEach(function (item) { types[item.type] = true; });
			var $type = $('#ecb-index-type');
			var current = $type.val();
			$type.find('option:not(:first)').remove();
			Object.keys(types).sort().forEach(function (t) { $type.append($('<option>').val(t).text(t)); });
			$type.val(current);
			renderStats(response.data.stats);
			renderList();
		});
	}
	$('#ecb-index-filter').on('input', renderList);
	$('#ecb-index-type').on('change', function (event) { event.stopPropagation(); renderList(); });
	$('#ecb-index-list').on('change', 'input[data-entry]', function (event) {
		event.stopPropagation();
		var key = $(this).data('entry');
		var excluded = !this.checked;
		$(this).closest('.ecb-entry').toggleClass('is-excluded', excluded);
		indexItems.forEach(function (item) { if (item.key === key) item.excluded = excluded; });
		post('eolas_chatbot_index_exclude', { key: key, excluded: excluded ? 1 : 0 });
	});

	$('#ecb-scan').on('click', function () {
		var $button = $(this).prop('disabled', true);
		var $status = $('#ecb-scan-status').removeClass('ecb-ok ecb-fail').text(i18n.scanPlanning);
		var $bar = $('#ecb-progress').removeAttr('hidden').find('i').css('width', '0%');
		post('eolas_chatbot_scan', {
			step: 'plan',
			types: value('index_post_types'),
			taxonomies: value('index_taxonomies'),
			integrations: value('index_integrations'),
			source: value('index_source'),
			chars: value('index_chars')
		}).then(function (response) {
			if (!response.success) throw new Error(response.data && response.data.message);
			var jobs = response.data.jobs;
			var size = response.data.batch;
			var total = jobs.reduce(function (n, job) { return n + job.total; }, 0) || 1;
			var done = 0;
			var chain = $.Deferred().resolve().promise();
			jobs.forEach(function (job) {
				var offset = 0;
				var step = function () {
					$status.text(i18n.scanning.replace('%s', job.label) + ' ' + Math.min(done, total) + ' / ' + total);
					return post('eolas_chatbot_scan', { step: 'batch', kind: job.kind, name: job.name, offset: offset, size: size }).then(function (r) {
						if (!r.success) throw new Error(r.data && r.data.message);
						offset += size;
						done += r.data.found;
						$bar.css('width', Math.min(100, Math.round(done / total * 100)) + '%');
						return r.data.done ? null : step();
					});
				};
				chain = chain.then(step);
			});
			return chain.then(function () { return post('eolas_chatbot_scan', { step: 'finish' }); });
		}).then(function (response) {
			$status.addClass('ecb-ok').text(i18n.scanDone.replace('%d', response.data.total));
			$bar.css('width', '100%');
			loadIndex();
		}).fail(function () {
			$status.addClass('ecb-fail').text(i18n.scanFailed);
		}).always(function () {
			$button.prop('disabled', false);
			setTimeout(function () { $('#ecb-progress').attr('hidden', true); }, 1500);
		});
	});

	function tryQuery() {
		var query = String($('#ecb-try-query').val() || '').trim();
		if (!query) return;
		$('#ecb-try-result').html('<p class="description">…</p>');
		post('eolas_chatbot_index_test', { query: query }).done(function (response) {
			if (!response.success) return;
			var d = response.data;
			var matches = d.matches.length
				? '<ol class="ecb-matches">' + d.matches.map(function (m) { return '<li>' + (m.url ? '<a href="' + esc(m.url) + '" target="_blank" rel="noopener">' + esc(m.title) + '</a>' : esc(m.title)) + ' <span class="description">' + esc(i18n.score) + ' ' + m.score + '</span></li>'; }).join('') + '</ol>'
				: '<p class="description">' + esc(i18n.noMatches) + '</p>';
			$('#ecb-try-result').html(matches + '<details><summary>' + esc(i18n.fullContext.replace('%d', d.chars)) + '</summary><pre class="ecb-context">' + esc(d.context || '—') + '</pre></details>');
		});
	}
	$('#ecb-try').on('click', tryQuery);
	$('#ecb-try-query').on('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); tryQuery(); } });
	// The try/filter inputs aren't settings: keep them out of "unsaved changes" and the preview.
	$('#ecb-index-filter, #ecb-try-query').on('input change', function (event) { event.stopPropagation(); });
	loadIndex();
	applyConditions();
	draw();
})(jQuery);
