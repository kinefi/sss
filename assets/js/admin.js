(function ($) {
	'use strict';

	$(function () {
		var $preview = $('#kinefi-sss-live-cat-preview');
		var $titleInput = $('#kinefi-cat-title');
		var $descInput = $('#kinefi-cat-desc');
		var $accentInput = $('#kinefi-cat-accent');
		var $bgInput = $('#kinefi-cat-bg');
		var $imgInput = $('#kinefi-cat-image');
		var $pickBtn = $('#kinefi-sss-pick-image');
		var $clearBtn = $('#kinefi-sss-clear-image');

		function refreshPreview() {
			if (!$preview.length) {
				return;
			}
			var titleVal = $.trim($titleInput.val()) || 'ÖRNEK BÖLÜM BAŞLIĞI';
			var descVal = $.trim($descInput.val());
			var accentVal = $.trim($accentInput.val()) || $accentInput.data('default-color') || '#e65100';
			var bgVal = $.trim($bgInput.val()) || $bgInput.data('default-color') || '#f7f5f0';
			var imgVal = $.trim($imgInput.val());

			$('#kinefi-sss-preview-title').text(titleVal);

			if (descVal) {
				$('#kinefi-sss-preview-desc').text(descVal).show();
			} else {
				$('#kinefi-sss-preview-desc').hide();
			}

			$preview.css({
				'--preview-accent': accentVal,
				'--preview-bg': bgVal
			});

			if (imgVal) {
				$('#kinefi-sss-preview-img').attr('src', imgVal);
				$('#kinefi-sss-preview-media').show();
				$clearBtn.show();
			} else {
				$('#kinefi-sss-preview-media').hide();
				$clearBtn.hide();
			}
		}

		$('.kinefi-color-field').wpColorPicker({
			change: function () {
				setTimeout(refreshPreview, 20);
			},
			clear: function () {
				setTimeout(refreshPreview, 20);
			}
		});

		$titleInput.on('input', refreshPreview);
		$descInput.on('input', refreshPreview);
		$imgInput.on('input', refreshPreview);

		var mediaFrame;
		$pickBtn.on('click', function (e) {
			e.preventDefault();
			if (mediaFrame) {
				mediaFrame.open();
				return;
			}
			mediaFrame = wp.media({
				title: 'Bölüm Görseli Seç',
				button: { text: 'Görseli Kullan' },
				multiple: false
			});
			mediaFrame.on('select', function () {
				var attachment = mediaFrame.state().get('selection').first().toJSON();
				$imgInput.val(attachment.url);
				refreshPreview();
			});
			mediaFrame.open();
		});

		$clearBtn.on('click', function (e) {
			e.preventDefault();
			$imgInput.val('');
			refreshPreview();
		});
	});
})(jQuery);
