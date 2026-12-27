/**
 * Rico Mobile App Exporter for Android and iOS - Frontend PWA Install Prompt Handler.
 */
(function () {
	'use strict';

	var config = window.RMAE_Config || {};
	var deferredPrompt = null;

	function isStandaloneApp() {
		var isStandaloneMedia = window.matchMedia && window.matchMedia('(display-mode: standalone)').matches;
		var isIosStandalone = window.navigator.standalone === true;
		var hasAppQuery = /[?&](rmae_app|rmae_native_app)=1/.test(window.location.search);
		var isCustomUA = /RicoMobileApp\/1\.0/.test(navigator.userAgent);
		return Boolean(isStandaloneMedia || isIosStandalone || hasAppQuery || isCustomUA || config.isAppRequest);
	}

	if (isStandaloneApp()) {
		var tabBar = document.getElementById('rmae-bottom-tab-bar');
		if (tabBar && config.enableBottomTabs) {
			tabBar.style.display = 'flex';
		}
	}

	var promptEl = document.getElementById('rmae-install-prompt');
	var installBtn = document.getElementById('rmae-install-btn');
	var dismissBtn = document.getElementById('rmae-install-dismiss');

	window.addEventListener('beforeinstallprompt', function (e) {
		e.preventDefault();
		deferredPrompt = e;
		if (promptEl && !isStandaloneApp() && !sessionStorage.getItem('rmae_install_dismissed')) {
			promptEl.style.display = 'flex';
		}
	});

	if (installBtn) {
		installBtn.addEventListener('click', function () {
			if (!deferredPrompt) {
				return;
			}
			deferredPrompt.prompt();
			deferredPrompt.userChoice.then(function () {
				deferredPrompt = null;
				if (promptEl) {
					promptEl.style.display = 'none';
				}
			});
		});
	}

	if (dismissBtn) {
		dismissBtn.addEventListener('click', function () {
			sessionStorage.setItem('rmae_install_dismissed', '1');
			if (promptEl) {
				promptEl.style.display = 'none';
			}
		});
	}
})();
