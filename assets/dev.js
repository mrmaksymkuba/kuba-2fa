/**
 * Copy-to-clipboard for the "For Developers" prompt box.
 *
 * Falls back to a hidden textarea because the clipboard API needs a secure
 * context, and local WordPress installs are plain http.
 */
(function () {
	'use strict';

	function fallback(text) {
		var area = document.createElement('textarea');

		area.value = text;
		area.setAttribute('readonly', 'readonly');
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild(area);
		area.select();

		try {
			document.execCommand('copy');
		} catch (error) {
			// The text stays selectable by hand.
		}

		document.body.removeChild(area);
	}

	function flash(button) {
		var original = button.textContent;

		button.textContent = button.getAttribute('data-copied') || 'Copied';
		button.disabled = true;

		window.setTimeout(function () {
			button.textContent = original;
			button.disabled = false;
		}, 1500);
	}

	function copy(text, button) {
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(function () {
				flash(button);
			}).catch(function () {
				fallback(text);
				flash(button);
			});

			return;
		}

		fallback(text);
		flash(button);
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-copy-target]');

		if (!button) {
			return;
		}

		var source = document.getElementById(button.getAttribute('data-copy-target'));

		if (!source) {
			return;
		}

		copy(source.value, button);
	});
}());
