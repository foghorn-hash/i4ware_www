/* global jQuery, geminiOutreachAdmin */
(function ($) {
	'use strict';

	if (typeof geminiOutreachAdmin === 'undefined') {
		return;
	}

	var currentOffers = [];
	var activeModalOffer = null;

	function escHtml(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function truncate(str, maxLen) {
		str = String(str || '').trim();
		if (str.length <= maxLen) return str;
		return str.substring(0, maxLen) + '…';
	}

	function getSelectedCategories(selector) {
		var cats = [];
		$(selector + ':checked').each(function () {
			cats.push($(this).val());
		});
		return cats.length ? cats.join(',') : 'tuotteet,palvelut,pelit,lahjoitus,affiliate';
	}

	function updateKpis(stats) {
		if (!stats) return;
		$('#kpi-total').text(stats.total || 0);
		$('#kpi-ready').text(stats.ready_count || 0);
		$('#kpi-sent').text(stats.sent_count || 0);
		$('#kpi-clicks').text(stats.total_clicks || 0);
		$('#kpi-chats').text(stats.total_chats || 0);
	}

	function showBanner($el, type, htmlMsg) {
		$el.removeClass('success error').addClass(type).html(htmlMsg).show();
	}

	function roleLabel(role) {
		if (role === 'ceo') return 'Toimitusjohtaja (CEO)';
		if (role === 'cto') return 'Teknologiajohtaja (CTO)';
		return 'Info-sähköposti';
	}

	function statusLabel(status) {
		var map = {
			new: 'Uusi',
			ready: 'Valmis',
			sent: 'Lähetetty',
			clicked: 'Avattu (klikkaus)',
			failed: 'Virhe'
		};
		return map[status] || status;
	}

	function loadOffers() {
		var $tbody = $('#outreach-table-body');
		$.ajax({
			url: geminiOutreachAdmin.ajaxUrl,
			type: 'POST',
			data: {
				action: 'gemini_outreach_list',
				nonce: geminiOutreachAdmin.nonce,
				status: $('#filter-status').val() || 'all',
				search: $('#filter-search').val() || ''
			},
			success: function (res) {
				if (res.success && res.data) {
					currentOffers = res.data.offers || [];
					updateKpis(res.data.stats);
					renderTable(currentOffers);
				} else {
					$tbody.html('<tr><td colspan="6" style="text-align:center;color:#b91c1c;">Lataus epäonnistui.</td></tr>');
				}
			},
			error: function () {
				$tbody.html('<tr><td colspan="6" style="text-align:center;color:#b91c1c;">Verkkovirhe listaa ladattaessa.</td></tr>');
			}
		});
	}

	function renderTable(offers) {
		var $tbody = $('#outreach-table-body');
		$('#outreach-select-all').prop('checked', false);
		updateBulkButtons();

		if (!offers || !offers.length) {
			$tbody.html('<tr><td colspan="6" style="text-align:center;padding:28px;color:#64748b;">Ei vielä yrityksiä. Aloita yllä olevalla <strong>OpenAI Web Search</strong> -yrityshaulla!</td></tr>');
			return;
		}

		var rowsHtml = offers.map(function (o) {
			var websiteHtml = o.website
				? '<a href="' + escHtml(o.website) + '" target="_blank" rel="noopener" style="font-size:11.5px;">' + escHtml(o.website.replace(/^https?:\/\//, '')) + '</a>'
				: '';

			var sellText = o.what_they_sell || o.company_description || '';
			var emailHtml = o.recipient_email
				? '<div style="font-weight:600;color:#0f172a;word-break:break-all;">' + escHtml(o.recipient_email) + '</div>'
				: '<div class="outreach-email-missing">⚠️ Sähköposti puuttuu (muokkaa)</div>';

			var altContacts = [];
			if (o.info_email && o.info_email !== o.recipient_email) altContacts.push('Info: ' + o.info_email);
			if (o.ceo_name || o.ceo_email) altContacts.push('TJ: ' + [o.ceo_name, o.ceo_email].filter(Boolean).join(' '));
			if (o.cto_name || o.cto_email) altContacts.push('CTO: ' + [o.cto_name, o.cto_email].filter(Boolean).join(' '));

			var altHtml = altContacts.length
				? '<div style="font-size:11px;color:#64748b;margin-top:4px;line-height:1.35;">' + escHtml(altContacts.join(' • ')) + '</div>'
				: '';

			var subjectSnippet = o.email_subject
				? '<div style="font-size:11.5px;color:#0369a1;margin-top:4px;"><strong>Otsikko:</strong> ' + escHtml(truncate(o.email_subject, 65)) + '</div>'
				: '<div style="font-size:11.5px;color:#94a3b8;margin-top:4px;">Viestiä ei vielä luotu</div>';

			var errorHtml = o.last_error
				? '<div style="font-size:11px;color:#b91c1c;margin-top:4px;">' + escHtml(truncate(o.last_error, 80)) + '</div>'
				: '';

			return '<tr data-id="' + o.id + '">' +
				'<td><input type="checkbox" class="outreach-row-cb" value="' + o.id + '" /></td>' +
				'<td>' +
					'<span class="outreach-company-title">' + escHtml(o.company_name) + '</span>' +
					(o.industry ? '<span class="outreach-industry-tag">' + escHtml(o.industry) + '</span> ' : '') +
					websiteHtml +
					'<div class="outreach-sell-snippet">' + escHtml(truncate(sellText, 130)) + '</div>' +
				'</td>' +
				'<td>' +
					'<span class="outreach-role-badge role-' + escHtml(o.recipient_role) + '">' + escHtml(roleLabel(o.recipient_role)) + '</span>' +
					(o.recipient_name ? '<div style="font-size:12px;color:#334155;">' + escHtml(o.recipient_name) + '</div>' : '') +
					emailHtml +
					altHtml +
				'</td>' +
				'<td>' +
					'<span class="outreach-hash-code">#offer=' + escHtml(o.offer_hash) + '</span>' +
					'<div style="display:flex;gap:5px;flex-wrap:wrap;">' +
						'<button type="button" class="button button-small btn-copy-hash" data-url="' + escHtml(o.offer_url) + '">📋 Kopioi linkki</button>' +
						'<a href="' + escHtml(o.offer_url) + '" target="_blank" rel="noopener" class="button button-small">🤖 Avaa AI-avustaja</a>' +
					'</div>' +
					subjectSnippet +
				'</td>' +
				'<td>' +
					'<span class="outreach-status-pill status-' + escHtml(o.status) + '">' + escHtml(statusLabel(o.status)) + '</span>' +
					'<div style="font-size:11.5px;color:#475569;margin-top:6px;">' +
						'👁️ Avaukset: <strong>' + (o.clicks_count || 0) + '</strong><br/>' +
						'💬 AI-viestit: <strong>' + (o.chats_count || 0) + '</strong>' +
					'</div>' +
					errorHtml +
				'</td>' +
				'<td>' +
					'<div class="outreach-row-actions">' +
						'<button type="button" class="button button-small btn-row-enrich" data-id="' + o.id + '" title="Hae info@, Toimitusjohtaja ja CTO yrityksen sivuilta ja verkkohaulla">🔎 Yhteystiedot</button>' +
						'<button type="button" class="button button-small btn-row-generate" data-id="' + o.id + '">✨ Luo viesti</button>' +
						'<button type="button" class="button button-small btn-row-edit" data-id="' + o.id + '">👁️ Muokkaa</button>' +
						'<button type="button" class="button button-primary button-small btn-row-send" data-id="' + o.id + '"' + (!o.recipient_email || !o.email_subject ? ' title="Luo ensin viesti ja tarkista sähköposti"' : '') + '>📧 Lähetä</button>' +
						'<button type="button" class="button button-link-delete button-small btn-row-delete" data-id="' + o.id + '">Poista</button>' +
					'</div>' +
				'</td>' +
			'</tr>';
		}).join('');

		$tbody.html(rowsHtml);
	}

	function getSelectedIds() {
		var ids = [];
		$('.outreach-row-cb:checked').each(function () {
			ids.push(parseInt($(this).val(), 10));
		});
		return ids;
	}

	function updateBulkButtons() {
		var ids = getSelectedIds();
		$('#bulk-selected-count').text(ids.length + ' valittu');
		$('#btn-bulk-enrich, #btn-bulk-generate, #btn-bulk-send').prop('disabled', ids.length === 0);
	}

	function openEditModal(id) {
		var $modal = $('#gemini-outreach-modal');
		$('#modal-status-msg').hide().removeClass('success error');
		$('#modal-spinner').addClass('is-active');
		$modal.show();

		$.ajax({
			url: geminiOutreachAdmin.ajaxUrl,
			type: 'POST',
			data: {
				action: 'gemini_outreach_get',
				nonce: geminiOutreachAdmin.nonce,
				id: id
			},
			success: function (res) {
				$('#modal-spinner').removeClass('is-active');
				if (res.success && res.data && res.data.offer) {
					populateModal(res.data.offer);
				} else {
					showBanner($('#modal-status-msg'), 'error', 'Tarjouksen lataus epäonnistui.');
				}
			},
			error: function () {
				$('#modal-spinner').removeClass('is-active');
				showBanner($('#modal-status-msg'), 'error', 'Verkkovirhe tarjousta ladattaessa.');
			}
		});
	}

	function populateModal(o) {
		activeModalOffer = o;
		$('#modal-offer-id').val(o.id);
		$('#outreach-modal-title').text('Räätälöity tarjous: ' + o.company_name);
		$('#modal-hash-url-display').text(o.offer_url);
		$('#btn-modal-preview-ai').attr('href', o.offer_url);

		$('#modal-company-name').val(o.company_name || '');
		$('#modal-industry').val(o.industry || '');
		$('#modal-website').val(o.website || '');
		$('#modal-description').val(o.company_description || '');
		$('#modal-what-they-sell').val(o.what_they_sell || '');
		$('#modal-recipient-role').val(o.recipient_role || 'info');
		$('#modal-language').val(o.language || 'fi');
		$('#modal-recipient-name').val(o.recipient_name || '');
		$('#modal-recipient-email').val(o.recipient_email || '');

		$('input[name="modal_categories[]"]').prop('checked', false);
		(o.categories_list || ['tuotteet', 'palvelut', 'pelit', 'lahjoitus', 'affiliate']).forEach(function (cat) {
			$('input[name="modal_categories[]"][value="' + cat + '"]').prop('checked', true);
		});

		$('#modal-email-subject').val(o.email_subject || '');
		$('#modal-email-body').val(o.email_body || '');
		$('#modal-ai-greeting').val(o.ai_greeting || '');
		$('#modal-ai-pitch').val(o.ai_offer_pitch || '');
		$('#modal-ai-starters').val(Array.isArray(o.ai_starters) ? o.ai_starters.join('\n') : '');

		// Quick contact switcher buttons (discovered info / CEO / CTO)
		var $quick = $('#modal-quick-contacts');
		var btns = [];
		if (o.info_email) {
			btns.push('<button type="button" class="button button-small btn-pick-contact" data-role="info" data-name="" data-email="' + escHtml(o.info_email) + '">Info: ' + escHtml(o.info_email) + '</button>');
		}
		if (o.ceo_name || o.ceo_email) {
			btns.push('<button type="button" class="button button-small btn-pick-contact" data-role="ceo" data-name="' + escHtml(o.ceo_name) + '" data-email="' + escHtml(o.ceo_email || o.info_email) + '">TJ: ' + escHtml(o.ceo_name || 'CEO') + (o.ceo_email ? ' (' + escHtml(o.ceo_email) + ')' : '') + '</button>');
		}
		if (o.cto_name || o.cto_email) {
			btns.push('<button type="button" class="button button-small btn-pick-contact" data-role="cto" data-name="' + escHtml(o.cto_name) + '" data-email="' + escHtml(o.cto_email || o.info_email) + '">CTO: ' + escHtml(o.cto_name || 'CTO') + (o.cto_email ? ' (' + escHtml(o.cto_email) + ')' : '') + '</button>');
		}
		if (btns.length) {
			$quick.html('<strong>Löydetyt yhteyshenkilöt (klikkaa valitaksesi):</strong><br/>' + btns.join('')).show();
		} else {
			$quick.hide();
		}
	}

	function saveModalData(callback) {
		var id = $('#modal-offer-id').val();
		$('#modal-spinner').addClass('is-active');
		$.ajax({
			url: geminiOutreachAdmin.ajaxUrl,
			type: 'POST',
			data: {
				action: 'gemini_outreach_update',
				nonce: geminiOutreachAdmin.nonce,
				id: id,
				company_name: $('#modal-company-name').val(),
				industry: $('#modal-industry').val(),
				website: $('#modal-website').val(),
				company_description: $('#modal-description').val(),
				what_they_sell: $('#modal-what-they-sell').val(),
				recipient_role: $('#modal-recipient-role').val(),
				recipient_name: $('#modal-recipient-name').val(),
				recipient_email: $('#modal-recipient-email').val(),
				offer_categories: getSelectedCategories('input[name="modal_categories[]"]'),
				language: $('#modal-language').val(),
				email_subject: $('#modal-email-subject').val(),
				email_body: $('#modal-email-body').val(),
				ai_greeting: $('#modal-ai-greeting').val(),
				ai_offer_pitch: $('#modal-ai-pitch').val(),
				ai_starters: $('#modal-ai-starters').val()
			},
			success: function (res) {
				$('#modal-spinner').removeClass('is-active');
				if (res.success && res.data) {
					populateModal(res.data.offer);
					updateKpis(res.data.stats);
					loadOffers();
					if (typeof callback === 'function') {
						callback(true);
					} else {
						showBanner($('#modal-status-msg'), 'success', '✓ ' + res.data.message);
					}
				} else {
					showBanner($('#modal-status-msg'), 'error', (res.data && res.data.message) ? res.data.message : 'Tallennus epäonnistui.');
					if (typeof callback === 'function') callback(false);
				}
			},
			error: function () {
				$('#modal-spinner').removeClass('is-active');
				showBanner($('#modal-status-msg'), 'error', 'Verkkovirhe tallennettaessa.');
				if (typeof callback === 'function') callback(false);
			}
		});
	}

	$(function () {
		loadOffers();

		// Industry preset chips
		$('.outreach-preset-chip').not('.outreach-itewiki-chip, .outreach-tampere-ai-chip, .outreach-tampere-games-chip').on('click', function () {
			$('#search-industry').val($(this).data('industry')).focus();
		});

		// Ite wiki specialty preset chips
		$('.outreach-itewiki-chip').on('click', function () {
			$('#itewiki-query').val($(this).data('query')).focus();
		});

		// Tampere.AI specialty preset chips
		$('.outreach-tampere-ai-chip').on('click', function () {
			$('#tampere-ai-query').val($(this).data('query')).focus();
		});

		// Tampere.Games specialty preset chips
		$('.outreach-tampere-games-chip').on('click', function () {
			$('#tampere-games-query').val($(this).data('query')).focus();
		});

		// Toggle subpanels
		$('#btn-toggle-itewiki-search').on('click', function () {
			$('#tampere-ai-search-box, #tampere-games-search-box, #single-research-box, #manual-add-box').hide();
			$('#itewiki-search-box').slideToggle(180);
		});
		$('#btn-toggle-tampere-ai-search').on('click', function () {
			$('#itewiki-search-box, #tampere-games-search-box, #single-research-box, #manual-add-box').hide();
			$('#tampere-ai-search-box').slideToggle(180);
		});
		$('#btn-toggle-tampere-games-search').on('click', function () {
			$('#itewiki-search-box, #tampere-ai-search-box, #single-research-box, #manual-add-box').hide();
			$('#tampere-games-search-box').slideToggle(180);
		});
		$('#btn-toggle-single-research').on('click', function () {
			$('#itewiki-search-box, #tampere-ai-search-box, #tampere-games-search-box, #manual-add-box').hide();
			$('#single-research-box').slideToggle(180);
		});
		$('#btn-toggle-manual-add').on('click', function () {
			$('#itewiki-search-box, #tampere-ai-search-box, #tampere-games-search-box, #single-research-box').hide();
			$('#manual-add-box').slideToggle(180);
		});

		// Run Tampere.Games (https://tampere.games) studio search
		$('#btn-run-tampere-games-search').on('click', function () {
			var $btn = $(this);
			var $spinner = $('#tampere-games-spinner');
			var $banner = $('#search-result-banner');
			var $sources = $('#search-grounding-sources');

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$banner.hide();
			$sources.hide().empty();

			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				timeout: 120000,
				data: {
					action: 'gemini_outreach_search_tampere_games',
					nonce: geminiOutreachAdmin.nonce,
					query: $('#tampere-games-query').val() || '',
					count: $('#tampere-games-count').val() || 5,
					page: $('#tampere-games-page').val() || 1,
					target_role: $('#search-target-role').val(),
					language: $('#search-language').val(),
					offer_categories: getSelectedCategories('input[name="search_categories[]"]')
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					if (res.success && res.data) {
						showBanner($banner, 'success', '<strong>✓ ' + escHtml(res.data.message) + '</strong> Voit nyt luoda räätälöidyt viestit ja AI-tarjoukset alla olevasta listasta.');
						if (res.data.sources && res.data.sources.length) {
							var srcHtml = '<strong>Tampere.Games &amp; Web Search -lähteet:</strong> ';
							srcHtml += res.data.sources.map(function (s) {
								return '<a href="' + escHtml(s.url) + '" target="_blank" rel="noopener">↗ ' + escHtml(s.title) + '</a>';
							}).join('');
							$sources.html(srcHtml).show();
						}
						var curPage = parseInt($('#tampere-games-page').val(), 10) || 1;
						$('#tampere-games-page').val(Math.min(20, curPage + 1));
						updateKpis(res.data.stats);
						loadOffers();
					} else {
						showBanner($banner, 'error', '<strong>Virhe:</strong> ' + escHtml((res.data && res.data.message) ? res.data.message : 'Tampere.Games-haku epäonnistui.'));
					}
				},
				error: function (xhr, status, err) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					showBanner($banner, 'error', '<strong>Yhteysvirhe:</strong> ' + escHtml(err || status));
				}
			});
		});

		// Run Tampere.AI (https://tampere.ai/fi/ekosysteemin-jasenet/) member search
		$('#btn-run-tampere-ai-search').on('click', function () {
			var $btn = $(this);
			var $spinner = $('#tampere-ai-spinner');
			var $banner = $('#search-result-banner');
			var $sources = $('#search-grounding-sources');

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$banner.hide();
			$sources.hide().empty();

			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				timeout: 120000,
				data: {
					action: 'gemini_outreach_search_tampere_ai',
					nonce: geminiOutreachAdmin.nonce,
					query: $('#tampere-ai-query').val() || '',
					count: $('#tampere-ai-count').val() || 5,
					page: $('#tampere-ai-page').val() || 1,
					target_role: $('#search-target-role').val(),
					language: $('#search-language').val(),
					offer_categories: getSelectedCategories('input[name="search_categories[]"]')
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					if (res.success && res.data) {
						showBanner($banner, 'success', '<strong>✓ ' + escHtml(res.data.message) + '</strong> Voit nyt luoda räätälöidyt viestit ja AI-tarjoukset alla olevasta listasta.');
						if (res.data.sources && res.data.sources.length) {
							var srcHtml = '<strong>Tampere.AI &amp; Web Search -lähteet:</strong> ';
							srcHtml += res.data.sources.map(function (s) {
								return '<a href="' + escHtml(s.url) + '" target="_blank" rel="noopener">↗ ' + escHtml(s.title) + '</a>';
							}).join('');
							$sources.html(srcHtml).show();
						}
						var curPage = parseInt($('#tampere-ai-page').val(), 10) || 1;
						$('#tampere-ai-page').val(Math.min(30, curPage + 1));
						updateKpis(res.data.stats);
						loadOffers();
					} else {
						showBanner($banner, 'error', '<strong>Virhe:</strong> ' + escHtml((res.data && res.data.message) ? res.data.message : 'Tampere.AI-haku epäonnistui.'));
					}
				},
				error: function (xhr, status, err) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					showBanner($banner, 'error', '<strong>Yhteysvirhe:</strong> ' + escHtml(err || status));
				}
			});
		});

		// Run Ite wiki (https://www.itewiki.fi/yritykset) company search
		$('#btn-run-itewiki-search').on('click', function () {
			var $btn = $(this);
			var $spinner = $('#itewiki-spinner');
			var $banner = $('#search-result-banner');
			var $sources = $('#search-grounding-sources');

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$banner.hide();
			$sources.hide().empty();

			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				timeout: 120000,
				data: {
					action: 'gemini_outreach_search_itewiki',
					nonce: geminiOutreachAdmin.nonce,
					query: $('#itewiki-query').val() || '',
					city: $('#itewiki-city').val() || '',
					count: $('#itewiki-count').val() || 5,
					page: $('#itewiki-page').val() || 1,
					target_role: $('#search-target-role').val(),
					language: $('#search-language').val(),
					offer_categories: getSelectedCategories('input[name="search_categories[]"]')
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					if (res.success && res.data) {
						showBanner($banner, 'success', '<strong>✓ ' + escHtml(res.data.message) + '</strong> Voit nyt luoda räätälöidyt viestit ja AI-tarjoukset alla olevasta listasta.');
						if (res.data.sources && res.data.sources.length) {
							var srcHtml = '<strong>Ite wiki &amp; Web Search -lähteet:</strong> ';
							srcHtml += res.data.sources.map(function (s) {
								return '<a href="' + escHtml(s.url) + '" target="_blank" rel="noopener">↗ ' + escHtml(s.title) + '</a>';
							}).join('');
							$sources.html(srcHtml).show();
						}
						// Auto-increment page counter for convenient next batch discovery
						var curPage = parseInt($('#itewiki-page').val(), 10) || 1;
						$('#itewiki-page').val(Math.min(20, curPage + 1));
						updateKpis(res.data.stats);
						loadOffers();
					} else {
						showBanner($banner, 'error', '<strong>Virhe:</strong> ' + escHtml((res.data && res.data.message) ? res.data.message : 'Ite wiki -haku epäonnistui.'));
					}
				},
				error: function (xhr, status, err) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					showBanner($banner, 'error', '<strong>Yhteysvirhe:</strong> ' + escHtml(err || status));
				}
			});
		});

		// Run Gemini AI Pro Industry Google Search
		$('#outreach-search-form').on('submit', function (e) {
			e.preventDefault();
			var $btn = $('#btn-run-industry-search');
			var $spinner = $('#search-spinner');
			var $banner = $('#search-result-banner');
			var $sources = $('#search-grounding-sources');

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$banner.hide();
			$sources.hide().empty();

			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				timeout: 120000,
				data: {
					action: 'gemini_outreach_search',
					nonce: geminiOutreachAdmin.nonce,
					industry: $('#search-industry').val(),
					region: $('#search-region').val(),
					keywords: $('#search-keywords').val(),
					count: $('#search-count').val(),
					target_role: $('#search-target-role').val(),
					language: $('#search-language').val(),
					offer_categories: getSelectedCategories('input[name="search_categories[]"]')
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					if (res.success && res.data) {
						showBanner($banner, 'success', '<strong>✓ ' + escHtml(res.data.message) + '</strong> Voit nyt luoda räätälöidyt viestit ja AI-tarjoukset alla olevasta listasta.');
						if (res.data.sources && res.data.sources.length) {
							var srcHtml = '<strong>OpenAI Web Search -lähteet:</strong> ';
							srcHtml += res.data.sources.map(function (s) {
								return '<a href="' + escHtml(s.url) + '" target="_blank" rel="noopener">↗ ' + escHtml(s.title) + '</a>';
							}).join('');
							$sources.html(srcHtml).show();
						}
						updateKpis(res.data.stats);
						loadOffers();
					} else {
						showBanner($banner, 'error', '<strong>Virhe:</strong> ' + escHtml((res.data && res.data.message) ? res.data.message : 'Haku epäonnistui.'));
					}
				},
				error: function (xhr, status, err) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					showBanner($banner, 'error', '<strong>Yhteysvirhe:</strong> ' + escHtml(err || status));
				}
			});
		});

		// Research single company
		$('#btn-run-single-research').on('click', function () {
			var query = $('#single-company-query').val().trim();
			if (!query) {
				alert('Syötä yrityksen nimi tai verkkosivu.');
				return;
			}
			var $btn = $(this);
			var $spinner = $('#single-research-spinner');
			$btn.prop('disabled', true);
			$spinner.addClass('is-active');

			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				timeout: 90000,
				data: {
					action: 'gemini_outreach_research_one',
					nonce: geminiOutreachAdmin.nonce,
					query: query,
					target_role: $('#search-target-role').val(),
					language: $('#search-language').val(),
					offer_categories: getSelectedCategories('input[name="search_categories[]"]')
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					if (res.success && res.data) {
						$('#single-company-query').val('');
						showBanner($('#search-result-banner'), 'success', '✓ ' + escHtml(res.data.message));
						updateKpis(res.data.stats);
						loadOffers();
					} else {
						showBanner($('#search-result-banner'), 'error', escHtml((res.data && res.data.message) ? res.data.message : 'Analysointi epäonnistui.'));
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					showBanner($('#search-result-banner'), 'error', 'Verkkovirhe yritystä tutkittaessa.');
				}
			});
		});

		// Manual add company
		$('#btn-save-manual').on('click', function () {
			var name = $('#manual-company-name').val().trim();
			if (!name) {
				alert('Yrityksen nimi on pakollinen.');
				return;
			}
			var $btn = $(this);
			$btn.prop('disabled', true);
			$('#manual-spinner').addClass('is-active');

			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'gemini_outreach_add_manual',
					nonce: geminiOutreachAdmin.nonce,
					company_name: name,
					industry: $('#manual-industry').val(),
					website: $('#manual-website').val(),
					recipient_role: $('#manual-role').val(),
					recipient_name: $('#manual-recipient-name').val(),
					recipient_email: $('#manual-recipient-email').val(),
					company_description: $('#manual-description').val(),
					what_they_sell: $('#manual-what-they-sell').val(),
					offer_categories: getSelectedCategories('input[name="search_categories[]"]'),
					language: $('#search-language').val()
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$('#manual-spinner').removeClass('is-active');
					if (res.success && res.data) {
						$('#manual-company-name, #manual-industry, #manual-website, #manual-recipient-name, #manual-recipient-email, #manual-description, #manual-what-they-sell').val('');
						$('#manual-add-box').slideUp(180);
						showBanner($('#outreach-global-notice'), 'success', '✓ ' + escHtml(res.data.message));
						updateKpis(res.data.stats);
						loadOffers();
					} else {
						showBanner($('#outreach-global-notice'), 'error', escHtml((res.data && res.data.message) ? res.data.message : 'Lisäys epäonnistui.'));
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					$('#manual-spinner').removeClass('is-active');
					showBanner($('#outreach-global-notice'), 'error', 'Verkkovirhe.');
				}
			});
		});

		// Filters & refresh
		$('#filter-status').on('change', loadOffers);
		$('#btn-refresh-list').on('click', loadOffers);
		var searchTimer = null;
		$('#filter-search').on('input', function () {
			clearTimeout(searchTimer);
			searchTimer = setTimeout(loadOffers, 300);
		});

		// Selection checkboxes
		$('#outreach-select-all').on('change', function () {
			$('.outreach-row-cb').prop('checked', $(this).is(':checked'));
			updateBulkButtons();
		});
		$(document).on('change', '.outreach-row-cb', updateBulkButtons);

		// Copy hash link
		$(document).on('click', '.btn-copy-hash', function () {
			var url = $(this).data('url');
			var $btn = $(this);
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(url).then(function () {
					var orig = $btn.text();
					$btn.text('✓ Kopioitu!');
					setTimeout(function () { $btn.text(orig); }, 1500);
				});
			} else {
				window.prompt('Kopioi henkilökohtainen hash-linkki:', url);
			}
		});

		// Row: Enrich info@, CEO (TJ), and CTO contacts
		$(document).on('click', '.btn-row-enrich', function () {
			var id = $(this).data('id');
			var $btn = $(this);
			$btn.prop('disabled', true).text('⏳ Haetaan...');
			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				timeout: 90000,
				data: {
					action: 'gemini_outreach_enrich',
					nonce: geminiOutreachAdmin.nonce,
					id: id
				},
				success: function (res) {
					if (res.success && res.data) {
						showBanner($('#outreach-global-notice'), 'success', '✓ ' + escHtml(res.data.message));
						updateKpis(res.data.stats);
						loadOffers();
					} else {
						$btn.prop('disabled', false).text('🔎 Yhteystiedot');
						showBanner($('#outreach-global-notice'), 'error', escHtml((res.data && res.data.message) ? res.data.message : 'Yhteystietojen haku epäonnistui.'));
					}
				},
				error: function () {
					$btn.prop('disabled', false).text('🔎 Yhteystiedot');
					showBanner($('#outreach-global-notice'), 'error', 'Verkkovirhe yhteystietoja haettaessa.');
				}
			});
		});

		// Row: Generate tailored email & AI offer
		$(document).on('click', '.btn-row-generate', function () {
			var id = $(this).data('id');
			var $btn = $(this);
			$btn.prop('disabled', true).text('⏳ Luodaan...');
			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				timeout: 90000,
				data: {
					action: 'gemini_outreach_generate',
					nonce: geminiOutreachAdmin.nonce,
					id: id
				},
				success: function (res) {
					if (res.success && res.data) {
						showBanner($('#outreach-global-notice'), 'success', '✓ ' + escHtml(res.data.message));
						updateKpis(res.data.stats);
						loadOffers();
					} else {
						$btn.prop('disabled', false).text('✨ Luo viesti');
						showBanner($('#outreach-global-notice'), 'error', escHtml((res.data && res.data.message) ? res.data.message : 'Viestin luonti epäonnistui.'));
					}
				},
				error: function () {
					$btn.prop('disabled', false).text('✨ Luo viesti');
					showBanner($('#outreach-global-notice'), 'error', 'Verkkovirhe viestiä luotaessa.');
				}
			});
		});

		// Row: Edit / Preview modal
		$(document).on('click', '.btn-row-edit', function () {
			openEditModal($(this).data('id'));
		});

		// Row: Send email
		$(document).on('click', '.btn-row-send', function () {
			var id = $(this).data('id');
			var offer = currentOffers.find(function (item) { return item.id === id; });
			if (offer && (!offer.recipient_email || !offer.email_subject)) {
				openEditModal(id);
				return;
			}
			if (!window.confirm('Lähetetäänkö räätälöity markkinointisähköposti osoitteeseen ' + (offer ? offer.recipient_email : '') + '?')) {
				return;
			}
			var $btn = $(this);
			$btn.prop('disabled', true).text('⏳ Lähettää...');
			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'gemini_outreach_send',
					nonce: geminiOutreachAdmin.nonce,
					id: id
				},
				success: function (res) {
					if (res.success && res.data) {
						showBanner($('#outreach-global-notice'), 'success', '✓ ' + escHtml(res.data.message));
						updateKpis(res.data.stats);
						loadOffers();
					} else {
						$btn.prop('disabled', false).text('📧 Lähetä');
						showBanner($('#outreach-global-notice'), 'error', escHtml((res.data && res.data.message) ? res.data.message : 'Lähetys epäonnistui.'));
					}
				},
				error: function () {
					$btn.prop('disabled', false).text('📧 Lähetä');
					showBanner($('#outreach-global-notice'), 'error', 'Verkkovirhe lähetettäessä.');
				}
			});
		});

		// Row: Delete
		$(document).on('click', '.btn-row-delete', function () {
			var id = $(this).data('id');
			if (!window.confirm('Poistetaanko tämä yritys ja sen hash-tarjous?')) return;
			$.ajax({
				url: geminiOutreachAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'gemini_outreach_delete',
					nonce: geminiOutreachAdmin.nonce,
					id: id
				},
				success: function (res) {
					if (res.success) {
						updateKpis(res.data.stats);
						loadOffers();
					}
				}
			});
		});

		// Bulk sequential processor (generate or send)
		function runBulkSequential(ids, actionName, label) {
			var idx = 0;
			var okCount = 0;
			var failCount = 0;
			$('#bulk-spinner').addClass('is-active');
			$('#btn-bulk-generate, #btn-bulk-send').prop('disabled', true);

			function next() {
				if (idx >= ids.length) {
					$('#bulk-spinner').removeClass('is-active');
					$('#bulk-progress-text').text('');
					showBanner(
						$('#outreach-global-notice'),
						failCount === 0 ? 'success' : 'error',
						label + ' valmis: ' + okCount + ' onnistui, ' + failCount + ' epäonnistui.'
					);
					loadOffers();
					return;
				}
				var currentId = ids[idx];
				$('#bulk-progress-text').text(label + ' (' + (idx + 1) + ' / ' + ids.length + ')...');
				$.ajax({
					url: geminiOutreachAdmin.ajaxUrl,
					type: 'POST',
					timeout: 90000,
					data: {
						action: actionName,
						nonce: geminiOutreachAdmin.nonce,
						id: currentId
					},
					complete: function (xhr) {
						var res = xhr.responseJSON;
						if (res && res.success) okCount++;
						else failCount++;
						idx++;
						setTimeout(next, 400);
					}
				});
			}
			next();
		}

		$('#btn-bulk-enrich').on('click', function () {
			var ids = getSelectedIds();
			if (!ids.length) return;
			runBulkSequential(ids, 'gemini_outreach_enrich', 'Yhteystietojen (Info/TJ/CTO) haku');
		});

		$('#btn-bulk-generate').on('click', function () {
			var ids = getSelectedIds();
			if (!ids.length) return;
			runBulkSequential(ids, 'gemini_outreach_generate', 'Räätälöityjen viestien luonti');
		});

		$('#btn-bulk-send').on('click', function () {
			var ids = getSelectedIds();
			if (!ids.length) return;
			if (!window.confirm('Lähetetäänkö sähköposti ' + ids.length + ' valitulle yritykselle?')) return;
			runBulkSequential(ids, 'gemini_outreach_send', 'Sähköpostien lähetys');
		});

		// Modal controls
		function closeModal() {
			$('#gemini-outreach-modal').hide();
			activeModalOffer = null;
		}
		$('#btn-close-modal, .outreach-modal-backdrop').on('click', closeModal);
		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' && $('#gemini-outreach-modal').is(':visible')) {
				closeModal();
			}
		});

		$(document).on('click', '.btn-pick-contact', function () {
			$('#modal-recipient-role').val($(this).data('role'));
			$('#modal-recipient-name').val($(this).data('name'));
			$('#modal-recipient-email').val($(this).data('email'));
		});

		$('#btn-modal-save').on('click', function () {
			saveModalData();
		});

		$('#btn-modal-enrich').on('click', function () {
			var id = $('#modal-offer-id').val();
			saveModalData(function (saved) {
				if (!saved) return;
				$('#modal-spinner').addClass('is-active');
				$('#btn-modal-enrich').prop('disabled', true);
				$.ajax({
					url: geminiOutreachAdmin.ajaxUrl,
					type: 'POST',
					timeout: 90000,
					data: {
						action: 'gemini_outreach_enrich',
						nonce: geminiOutreachAdmin.nonce,
						id: id
					},
					success: function (res) {
						$('#modal-spinner').removeClass('is-active');
						$('#btn-modal-enrich').prop('disabled', false);
						if (res.success && res.data && res.data.offer) {
							populateModal(res.data.offer);
							updateKpis(res.data.stats);
							loadOffers();
							showBanner($('#modal-status-msg'), 'success', '✓ ' + escHtml(res.data.message));
						} else {
							showBanner($('#modal-status-msg'), 'error', escHtml((res.data && res.data.message) ? res.data.message : 'Yhteystietojen haku epäonnistui.'));
						}
					},
					error: function () {
						$('#modal-spinner').removeClass('is-active');
						$('#btn-modal-enrich').prop('disabled', false);
						showBanner($('#modal-status-msg'), 'error', 'Verkkovirhe yhteystietoja haettaessa.');
					}
				});
			});
		});

		$('#btn-modal-regenerate').on('click', function () {
			var id = $('#modal-offer-id').val();
			// First save edits (company description, what they sell, role, categories), then regenerate
			saveModalData(function (saved) {
				if (!saved) return;
				$('#modal-spinner').addClass('is-active');
				$('#btn-modal-regenerate').prop('disabled', true);
				$.ajax({
					url: geminiOutreachAdmin.ajaxUrl,
					type: 'POST',
					timeout: 90000,
					data: {
						action: 'gemini_outreach_generate',
						nonce: geminiOutreachAdmin.nonce,
						id: id
					},
					success: function (res) {
						$('#modal-spinner').removeClass('is-active');
						$('#btn-modal-regenerate').prop('disabled', false);
						if (res.success && res.data && res.data.offer) {
							populateModal(res.data.offer);
							updateKpis(res.data.stats);
							loadOffers();
							showBanner($('#modal-status-msg'), 'success', '✓ ' + escHtml(res.data.message));
						} else {
							showBanner($('#modal-status-msg'), 'error', escHtml((res.data && res.data.message) ? res.data.message : 'Generointi epäonnistui.'));
						}
					},
					error: function () {
						$('#modal-spinner').removeClass('is-active');
						$('#btn-modal-regenerate').prop('disabled', false);
						showBanner($('#modal-status-msg'), 'error', 'Verkkovirhe generoitaessa.');
					}
				});
			});
		});

		$('#btn-modal-send').on('click', function () {
			var id = $('#modal-offer-id').val();
			var email = $('#modal-recipient-email').val().trim();
			if (!email) {
				showBanner($('#modal-status-msg'), 'error', 'Syötä vastaanottajan sähköpostiosoite ennen lähettämistä.');
				return;
			}
			if (!window.confirm('Tallennetaan muutokset ja lähetetään sähköposti osoitteeseen ' + email + '?')) {
				return;
			}
			saveModalData(function (saved) {
				if (!saved) return;
				$('#modal-spinner').addClass('is-active');
				$('#btn-modal-send').prop('disabled', true);
				$.ajax({
					url: geminiOutreachAdmin.ajaxUrl,
					type: 'POST',
					data: {
						action: 'gemini_outreach_send',
						nonce: geminiOutreachAdmin.nonce,
						id: id
					},
					success: function (res) {
						$('#modal-spinner').removeClass('is-active');
						$('#btn-modal-send').prop('disabled', false);
						if (res.success && res.data) {
							populateModal(res.data.offer);
							updateKpis(res.data.stats);
							loadOffers();
							showBanner($('#modal-status-msg'), 'success', '✓ ' + escHtml(res.data.message));
						} else {
							showBanner($('#modal-status-msg'), 'error', escHtml((res.data && res.data.message) ? res.data.message : 'Lähetys epäonnistui.'));
						}
					},
					error: function () {
						$('#modal-spinner').removeClass('is-active');
						$('#btn-modal-send').prop('disabled', false);
						showBanner($('#modal-status-msg'), 'error', 'Verkkovirhe lähetettäessä.');
					}
				});
			});
		});
	});
})(jQuery);
