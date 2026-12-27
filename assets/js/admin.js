/**
 * Rico Mobile App Exporter for Android and iOS - Admin Media Uploader & Live Simulator Preview JS.
 */
jQuery(function ($) {
	'use strict';

	var mediaFrame = null;

	$('#rmae-upload-icon-btn').on('click', function (e) {
		e.preventDefault();

		if (mediaFrame) {
			mediaFrame.open();
			return;
		}

		mediaFrame = wp.media({
			title: 'Select or Upload Master App Icon (1024x1024 PNG)',
			button: { text: 'Use as App Icon' },
			multiple: false
		});

		mediaFrame.on('select', function () {
			var attachment = mediaFrame.state().get('selection').first().toJSON();
			$('#rmae_icon_attachment_id').val(attachment.id);
			$('#rmae_icon_url').val(attachment.url);
			$('#rmae-sim-icon').attr('src', attachment.url).show();
		});

		mediaFrame.open();
	});

	$('#rmae_app_name').on('input', function () {
		$('#rmae-sim-title').text($(this).val());
	});

	$('#rmae_theme_color').on('input change', function () {
		$('#rmae-sim-header').css('background-color', $(this).val());
	});
});
