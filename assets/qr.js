/**
 * Renders the setup key of a pending TOTP enrolment as a QR code.
 *
 * The QR is generated in the browser from a data attribute (the same
 * otpauth:// URI that is shown as a link). Nothing is sent anywhere: no
 * QR image API, no canvas snapshot, no network request.
 *
 * Depends on qrcode-generator 1.4.4 (MIT) — assets/vendor/qrcode.js.
 */
(function () {
	'use strict';

	if (typeof qrcode !== 'function') {
		return;
	}

	// The bundled encoder maps chars to single bytes (latin1). Authenticator
	// URIs carry the site name, which may be Cyrillic — encode proper UTF-8.
	qrcode.stringToBytes = function (text) {
		var encoded = encodeURIComponent(text);
		var bytes = [];

		for (var i = 0; i < encoded.length; i += 1) {
			var ch = encoded.charAt(i);

			if (ch === '%') {
				bytes.push(parseInt(encoded.substr(i + 1, 2), 16));
				i += 2;
			} else {
				bytes.push(encoded.charCodeAt(i));
			}
		}

		return bytes;
	};

	function render(node) {
		var value = node.getAttribute('data-twofactor-qr');

		if (!value) {
			return;
		}

		try {
			var qr = qrcode(0, 'M');
			qr.addData(value);
			qr.make();

			node.innerHTML = qr.createSvgTag({
				cellSize: 4,
				margin: 8,
				scalable: true,
				alt: node.getAttribute('data-alt') || 'QR code'
			});

			node.removeAttribute('data-twofactor-qr');
		} catch (error) {
			node.textContent = node.getAttribute('data-fallback') || '';
			node.className += ' twofactor-qr-error';
		}
	}

	function init() {
		var nodes = document.querySelectorAll('[data-twofactor-qr]');

		for (var i = 0; i < nodes.length; i += 1) {
			render(nodes[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}());
