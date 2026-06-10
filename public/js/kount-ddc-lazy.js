(function () {
	'use strict';

	/**
	 * Kount DDC Lazy Loader
	 *
	 * Performs Device Data Collection on pages where express payment buttons
	 * may appear (e.g. product pages) without requiring a server-side Set-Cookie
	 * header, preserving CDN/edge cacheability.
	 *
	 * Expects kountDdcParams to be localized via wp_localize_script:
	 *   - ddcUrl:      The DDC SDK base URL
	 *   - merchantId:  The Kount merchant ID
	 */

	if (typeof kountDdcParams === 'undefined') {
		return;
	}

	var COOKIE_NAME = 'KFPWOO_SESSION_ID';

	function getCookie(name) {
		var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
		return match ? decodeURIComponent(match[1]) : null;
	}

	function setCookie(name, value) {
		var secure = location.protocol === 'https:' ? '; Secure' : '';
		document.cookie = name + '=' + encodeURIComponent(value) + '; path=/' + secure + '; SameSite=Lax';
	}

	function generateSessionId() {
		var chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ-_';
		var id = '';
		for (var i = 0; i < 22; i++) {
			id += chars.charAt(Math.floor(Math.random() * chars.length));
		}
		return id + Math.floor(Date.now() / 1000);
	}

	function loadDdcScript(sessionId) {
		var src = kountDdcParams.ddcUrl + '?m=' + kountDdcParams.merchantId + '&s=' + sessionId;
		var script = document.createElement('script');
		script.src = src;
		script.async = true;
		document.head.appendChild(script);
	}

	// Main logic
	var sessionId = getCookie(COOKIE_NAME);
	if (!sessionId) {
		sessionId = generateSessionId();
		setCookie(COOKIE_NAME, sessionId);
	}

	loadDdcScript(sessionId);
})();
