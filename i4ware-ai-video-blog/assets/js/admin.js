/* i4ware AI Video Blog — Admin Scripts */
(function ($) {
	'use strict';

	$(function () {
		var mediaFrame = null;

		$('#i4aivb-pick-media').on('click', function (e) {
			e.preventDefault();
			if (mediaFrame) {
				mediaFrame.open();
				return;
			}
			mediaFrame = wp.media({
				title: i4wareAivbAdmin.mediaTitle || 'Valitse lähdekuva',
				button: { text: i4wareAivbAdmin.mediaButton || 'Käytä kuvaa' },
				library: { type: 'image' },
				multiple: false
			});

			mediaFrame.on('select', function () {
				var attachment = mediaFrame.state().get('selection').first().toJSON();
				$('#source_image_id').val(attachment.id);
				var thumb = (attachment.sizes && attachment.sizes.medium) ? attachment.sizes.medium.url : attachment.url;
				$('#i4aivb-source-preview').html($('<img>', { src: thumb, alt: attachment.alt || '' }));
				$('#i4aivb-clear-media').show();
			});

			mediaFrame.open();
		});

		$('#i4aivb-clear-media').on('click', function (e) {
			e.preventDefault();
			$('#source_image_id').val('0');
			$('#i4aivb-source-preview').empty();
			$(this).hide();
		});

		$('#i4aivb-copy-redirect').on('click', function () {
			var uri = $('#i4aivb-redirect-uri').text().trim();
			if (!uri) {
				return;
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(uri).then(function () {
					$('#i4aivb-copy-redirect').text(i4wareAivbAdmin.copiedText || 'Kopioitu!');
				});
			}
		});
	});
})(jQuery);
