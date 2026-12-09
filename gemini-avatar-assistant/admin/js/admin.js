/* global jQuery, geminiAvatarAdmin, wp */
(function ($) {
	'use strict';

	$(function () {
		// Tab Switching
		$('.gemini-tab-nav .nav-tab').on('click', function (e) {
			e.preventDefault();
			var target = $(this).data('tab');

			$('.gemini-tab-nav .nav-tab').removeClass('nav-tab-active');
			$(this).addClass('nav-tab-active');

			$('.gemini-tab-content').removeClass('active');
			$('#' + target).addClass('active');

			if (window.location.hash !== '#' + target) {
				window.location.hash = target;
			}
		});

		// Activate tab from URL hash if exists
		if (window.location.hash) {
			var hash = window.location.hash.substring(1);
			var $tabLink = $('.gemini-tab-nav .nav-tab[data-tab="' + hash + '"]');
			if ($tabLink.length) {
				$tabLink.trigger('click');
			}
		}

		// Media Uploader for Avatar Image
		var mediaUploader;
		$('#btn-upload-avatar').on('click', function (e) {
			e.preventDefault();

			if (mediaUploader) {
				mediaUploader.open();
				return;
			}

			mediaUploader = wp.media({
				title: 'Valitse avattaren profiilikuva',
				button: {
					text: 'Aseta avatariksi'
				},
				multiple: false,
				library: {
					type: 'image'
				}
			});

			mediaUploader.on('select', function () {
				var attachment = mediaUploader.state().get('selection').first().toJSON();
				$('#gemini_avatar_image_url').val(attachment.url);
				$('#gemini_avatar_image_id').val(attachment.id);

				$('#avatar-img-preview').html('<img src="' + attachment.url + '" alt="Avatar Preview" />');
				$('#btn-remove-avatar').show();
			});

			mediaUploader.open();
		});

		$('#btn-remove-avatar').on('click', function (e) {
			e.preventDefault();
			$('#gemini_avatar_image_url').val('');
			$('#gemini_avatar_image_id').val(0);
			$('#avatar-img-preview').html('<span class="dashicons dashicons-admin-users"></span>');
			$(this).hide();
		});

		// Media Uploaders for Darth Vader & Emperor Palpatine Character Avatars
		$('.btn-upload-character-avatar').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var targetInput = $btn.data('target-input');
			var targetPreview = $btn.data('target-preview');
			var modalTitle = $btn.data('title') || 'Valitse hahmon avatar-kuva';

			var charUploader = wp.media({
				title: modalTitle,
				button: { text: 'Aseta hahmon avatariksi' },
				multiple: false,
				library: { type: 'image' }
			});

			charUploader.on('select', function () {
				var attachment = charUploader.state().get('selection').first().toJSON();
				$(targetInput).val(attachment.url);
				$(targetPreview).html('<img src="' + attachment.url + '" alt="Character Avatar" />');
			});

			charUploader.open();
		});

		$('.btn-reset-character-avatar').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var targetInput = $btn.data('target-input');
			var targetPreview = $btn.data('target-preview');
			var defUrl = $btn.data('default-url');
			$(targetInput).val(defUrl);
			$(targetPreview).html('<img src="' + defUrl + '" alt="Default Character Avatar" />');
		});

		// Test Gemini API Connection
		$('#btn-test-api').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var $spinner = $('#test-api-spinner');
			var $result = $('#test-api-result');

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$result.removeClass('success error').hide().text('');

			$.ajax({
				url: geminiAvatarAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'gemini_avatar_test_api',
					nonce: geminiAvatarAdmin.nonce
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');

					if (res.success && res.data) {
						var msg = '<strong>✓ ' + res.data.message + '</strong><br/>';
						msg += '• Tekstimallin vasteaika: ' + res.data.text_time + '<br/>';
						msg += '• Esimerkkivastaus: "' + res.data.text_sample + '"<br/>';
						if (res.data.tts_ok) {
							msg += '• Puhesynteesi (' + (res.data.tts_voice || 'TTS') + '): Toimii loistavasti (viive: ' + res.data.tts_time + ')';
						} else {
							msg += '• Puhesynteesi: ' + (res.data.tts_error || 'Ei audiota');
						}
						$result.addClass('success').html(msg).show();
					} else {
						var errMsg = (res.data && res.data.message) ? res.data.message : 'Yhteysvirhe.';
						$result.addClass('error').html('<strong>Virhe:</strong> ' + errMsg).show();
					}
				},
				error: function (xhr, status, error) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					$result.addClass('error').html('<strong>Yhteysvirhe:</strong> ' + error).show();
				}
			});
		});

		// Fish Audio: Auto-discover Darth Vader & Emperor Palpatine voice reference IDs
		$('#btn-discover-fish-voices').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var $spinner = $('#fish-test-spinner');
			var $result = $('#fish-test-result');

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$result.removeClass('success error').hide().text('');

			$.ajax({
				url: geminiAvatarAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'gemini_avatar_discover_fish_voices',
					nonce: geminiAvatarAdmin.nonce,
					fish_api_key: $('#gemini_fish_audio_api_key').val() || ''
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					if (res.success && res.data) {
						var lines = ['<strong>✓ ' + res.data.message + '</strong>'];
						if (res.data.darth_vader && res.data.darth_vader.reference_id) {
							$('#gemini_fish_vader_ref').val(res.data.darth_vader.reference_id);
							lines.push('• Darth Vader ID: <code>' + res.data.darth_vader.reference_id + '</code>' + (res.data.darth_vader.model_title ? ' (' + res.data.darth_vader.model_title + ')' : ''));
						}
						if (res.data.emperor_palpatine && res.data.emperor_palpatine.reference_id) {
							$('#gemini_fish_palpatine_ref').val(res.data.emperor_palpatine.reference_id);
							lines.push('• Emperor Palpatine ID: <code>' + res.data.emperor_palpatine.reference_id + '</code>' + (res.data.emperor_palpatine.model_title ? ' (' + res.data.emperor_palpatine.model_title + ')' : ''));
						}
						if (res.data.mark_cash_emperor_hamliton && res.data.mark_cash_emperor_hamliton.reference_id) {
							$('#gemini_fish_mark_cash_ref').val(res.data.mark_cash_emperor_hamliton.reference_id);
							lines.push('• MARK Cash Emperor HAMLITON ID: <code>' + res.data.mark_cash_emperor_hamliton.reference_id + '</code>' + (res.data.mark_cash_emperor_hamliton.model_title ? ' (' + res.data.mark_cash_emperor_hamliton.model_title + ')' : ''));
						} else if (res.data.mark_cash_emperor_hamliton && res.data.mark_cash_emperor_hamliton.error) {
							lines.push('• MARK Cash Emperor HAMLITON: ' + res.data.mark_cash_emperor_hamliton.error);
						}
						$result.addClass('success').html(lines.join('<br/>')).show();
					} else {
						var err = (res.data && res.data.message) ? res.data.message : 'Äänien haku epäonnistui.';
						$result.addClass('error').html('<strong>Virhe:</strong> ' + err).show();
					}
				},
				error: function (xhr, status, err) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					$result.addClass('error').html('<strong>Yhteysvirhe:</strong> ' + err).show();
				}
			});
		});

		// Fish Audio: Live TTS test for Darth Vader or Emperor Palpatine
		function runFishVoiceTest(voiceId, $btn) {
			var $spinner = $('#fish-test-spinner');
			var $result = $('#fish-test-result');
			var $playerWrap = $('#fish-audio-player-wrap');
			var player = document.getElementById('fish-test-audio-player');

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$result.removeClass('success error').hide().text('');

			$.ajax({
				url: geminiAvatarAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'gemini_avatar_test_fish_tts',
					nonce: geminiAvatarAdmin.nonce,
					voice: voiceId,
					fish_api_key: $('#gemini_fish_audio_api_key').val() || '',
					vader_id: $('#gemini_fish_vader_ref').val() || '',
					palpatine_id: $('#gemini_fish_palpatine_ref').val() || '',
					mark_cash_id: $('#gemini_fish_mark_cash_ref').val() || ''
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					if (res.success && res.data && res.data.audio_base64) {
						if (voiceId === 'darth_vader' && res.data.reference_id && !$('#gemini_fish_vader_ref').val()) {
							$('#gemini_fish_vader_ref').val(res.data.reference_id);
						}
						if (voiceId === 'emperor_palpatine' && res.data.reference_id && !$('#gemini_fish_palpatine_ref').val()) {
							$('#gemini_fish_palpatine_ref').val(res.data.reference_id);
						}
						if (voiceId === 'mark_cash_emperor_hamliton' && res.data.reference_id && !$('#gemini_fish_mark_cash_ref').val()) {
							$('#gemini_fish_mark_cash_ref').val(res.data.reference_id);
						}
						$result.addClass('success').html('<strong>✓ ' + res.data.message + '</strong> (ID: <code>' + res.data.reference_id + '</code>)').show();
						if (player) {
							player.src = 'data:' + (res.data.mime_type || 'audio/mpeg') + ';base64,' + res.data.audio_base64;
							$playerWrap.show();
							player.play().catch(function () { });
						}
					} else {
						var err = (res.data && res.data.message) ? res.data.message : 'Fish Audio -testi epäonnistui.';
						$result.addClass('error').html('<strong>Virhe:</strong> ' + err).show();
					}
				},
				error: function (xhr, status, err) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					$result.addClass('error').html('<strong>Yhteysvirhe:</strong> ' + err).show();
				}
			});
		}

		$('#btn-test-fish-vader').on('click', function (e) {
			e.preventDefault();
			runFishVoiceTest('darth_vader', $(this));
		});
		$('#btn-test-fish-palpatine').on('click', function (e) {
			e.preventDefault();
			runFishVoiceTest('emperor_palpatine', $(this));
		});
		$('#btn-test-fish-mark-cash').on('click', function (e) {
			e.preventDefault();
			runFishVoiceTest('mark_cash_emperor_hamliton', $(this));
		});

		// B2B Outreach SMTP: auto-suggest standard port when changing encryption
		$('#gemini_outreach_smtp_encryption').on('change', function () {
			var enc = $(this).val();
			var $port = $('#gemini_outreach_smtp_port');
			var cur = String($port.val() || '');
			if (cur === '' || cur === '587' || cur === '465' || cur === '25') {
				if (enc === 'ssl') {
					$port.val('465');
				} else if (enc === 'tls') {
					$port.val('587');
				} else {
					$port.val('25');
				}
			}
		});

		// B2B Outreach SMTP: live test email dispatch
		$('#btn-test-outreach-smtp').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var $spinner = $('#outreach-smtp-test-spinner');
			var $result = $('#outreach-smtp-test-result');
			var testTo = ($('#gemini_outreach_smtp_test_to').val() || '').trim();

			if (!testTo) {
				$result.removeClass('success').addClass('error').html('<strong>Virhe:</strong> Syötä vastaanottajan sähköpostiosoite testiviestille.').show();
				return;
			}

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$result.removeClass('success error').hide().text('');

			$.ajax({
				url: geminiAvatarAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'gemini_outreach_test_smtp',
					nonce: geminiAvatarAdmin.nonce,
					test_to: testTo,
					smtp_enabled: $('#gemini_outreach_smtp_enabled').is(':checked') ? 1 : 0,
					smtp_host: $('#gemini_outreach_smtp_host').val() || '',
					smtp_port: $('#gemini_outreach_smtp_port').val() || 587,
					smtp_encryption: $('#gemini_outreach_smtp_encryption').val() || 'tls',
					smtp_auth: $('#gemini_outreach_smtp_auth').is(':checked') ? 1 : 0,
					smtp_username: $('#gemini_outreach_smtp_username').val() || '',
					smtp_password: $('#gemini_outreach_smtp_password').val() || '',
					smtp_allow_self_signed: $('#gemini_outreach_smtp_allow_self_signed').is(':checked') ? 1 : 0,
					sender_name: $('#gemini_outreach_sender_name').val() || '',
					sender_email: $('#gemini_outreach_sender_email').val() || '',
					reply_to: $('#gemini_outreach_reply_to').val() || ''
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					if (res.success && res.data) {
						$result.addClass('success').html('<strong>✓ ' + $('<div>').text(res.data.message).html() + '</strong>').show();
					} else {
						var errMsg = (res.data && res.data.message) ? res.data.message : 'SMTP-testi epäonnistui.';
						$result.addClass('error').html('<strong>Virhe:</strong> ' + $('<div>').text(errMsg).html()).show();
					}
				},
				error: function (xhr, status, error) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					$result.addClass('error').html('<strong>Yhteysvirhe:</strong> ' + $('<div>').text(error).html()).show();
				}
			});
		});

		// Rebuild Knowledge Base Index
		$('#btn-rebuild-index').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var $spinner = $('#rebuild-index-spinner');
			var $result = $('#rebuild-index-result');

			$btn.prop('disabled', true);
			$spinner.addClass('is-active');
			$result.removeClass('success error').hide().text('');

			$.ajax({
				url: geminiAvatarAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'gemini_avatar_rebuild_index',
					nonce: geminiAvatarAdmin.nonce
				},
				success: function (res) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');

					if (res.success && res.data) {
						$result.addClass('success').html(res.data.message).show();
						if (res.data.stats) {
							$('#stat-total-chunks').text(res.data.stats.total_chunks);
							$('#stat-last-updated').text(res.data.stats.last_updated);
						}
					} else {
						var errMsg = (res.data && res.data.message) ? res.data.message : 'Indeksointi epäonnistui.';
						$result.addClass('error').html('<strong>Virhe:</strong> ' + errMsg).show();
					}
				},
				error: function (xhr, status, error) {
					$btn.prop('disabled', false);
					$spinner.removeClass('is-active');
					$result.addClass('error').html('<strong>Virhe:</strong> ' + error).show();
				}
			});
		});
	});
})(jQuery);
