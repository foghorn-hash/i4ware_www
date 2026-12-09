/* i4ware Software — /media Editorial Layout Interactions */
(function () {
	'use strict';

	function init() {
		var rail = document.getElementById('i4m-left-rail');
		var floatingCta = document.getElementById('i4m-floating-cta');
		var heroSection = document.getElementById('i4m-hero');
		var footerSection = document.getElementById('i4m-footer');
		var drawer = document.getElementById('i4m-drawer-overlay');
		var menuBtn = document.getElementById('i4m-rail-menu-btn');
		var closeBtn = document.getElementById('i4m-drawer-close');
		var stoneCard = document.getElementById('i4m-stone-card');

		// 1. Adaptive Left Rail contrast + Floating Cyan/White CTA based on scroll position
		function updateScrollTheme() {
			var scrollY = window.scrollY || window.pageYOffset || 0;
			var heroBottom = heroSection ? (heroSection.offsetTop + heroSection.offsetHeight - 80) : 600;
			var footerTop = footerSection ? (footerSection.offsetTop - 120) : 999999;

			var inLightCanvas = (scrollY >= heroBottom && scrollY < footerTop);
			var inFooter = (scrollY >= footerTop);

			if (rail) {
				rail.classList.toggle('is-on-light', inLightCanvas);
			}

			if (floatingCta) {
				if (inLightCanvas) {
					floatingCta.classList.add('is-visible');
					floatingCta.classList.remove('is-dark-footer');
				} else if (inFooter) {
					floatingCta.classList.remove('is-visible');
					floatingCta.classList.add('is-dark-footer');
				} else {
					floatingCta.classList.remove('is-visible', 'is-dark-footer');
				}
			}
		}

		window.addEventListener('scroll', updateScrollTheme, { passive: true });
		window.addEventListener('resize', updateScrollTheme);
		updateScrollTheme();

		// 2. Full-Screen Editorial Drawer Navigation
		function openDrawer() {
			if (!drawer) return;
			drawer.classList.add('is-open');
			drawer.setAttribute('aria-hidden', 'false');
			document.body.style.overflow = 'hidden';
		}

		function closeDrawer() {
			if (!drawer) return;
			drawer.classList.remove('is-open');
			drawer.setAttribute('aria-hidden', 'true');
			document.body.style.overflow = '';
		}

		if (menuBtn) menuBtn.addEventListener('click', openDrawer);
		if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
		if (drawer) {
			drawer.querySelectorAll('a').forEach(function (link) {
				link.addEventListener('click', closeDrawer);
			});
		}
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && drawer && drawer.classList.contains('is-open')) {
				closeDrawer();
			}
		});

		// 3. Expandable Stone Vision Card (+ "Visiosta käytännön teoiksi.")
		if (stoneCard) {
			stoneCard.addEventListener('click', function () {
				var expanded = stoneCard.classList.toggle('is-expanded');
				stoneCard.setAttribute('aria-expanded', expanded ? 'true' : 'false');
			});
			stoneCard.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					stoneCard.click();
				}
			});
		}

		// 4. Minimalist Services Accordion (+ rows)
		document.querySelectorAll('.i4m-service-trigger').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var row = btn.closest('.i4m-service-row');
				if (!row) return;
				var wasOpen = row.classList.contains('is-open');
				document.querySelectorAll('.i4m-service-row.is-open').forEach(function (openRow) {
					openRow.classList.remove('is-open');
					var t = openRow.querySelector('.i4m-service-trigger');
					if (t) t.setAttribute('aria-expanded', 'false');
				});
				if (!wasOpen) {
					row.classList.add('is-open');
					btn.setAttribute('aria-expanded', 'true');
				}
			});
		});

		// 5. Language Switcher (supports FI / EN / AR from server + Left Rail / Footer quick toggle)
		var currentLang = document.documentElement.getAttribute('data-i4m-lang') || 'fi';

		function applyLanguage(lang) {
			if (lang !== 'en' && lang !== 'ar') {
				lang = 'fi';
			}
			currentLang = lang;
			document.documentElement.setAttribute('data-i4m-lang', currentLang);
			document.documentElement.lang = currentLang;

			var textAttr = (currentLang === 'fi') ? 'data-fi' : 'data-en';
			document.querySelectorAll('[data-fi][data-en]').forEach(function (el) {
				var text = el.getAttribute('data-' + currentLang) || el.getAttribute(textAttr);
				if (text !== null) {
					el.textContent = text;
				}
			});

			try {
				sessionStorage.setItem('i4m_media_lang', currentLang);
			} catch (e) { }
		}

		document.querySelectorAll('.i4m-lang-toggle-trigger').forEach(function (btn) {
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				applyLanguage(currentLang === 'fi' ? 'en' : 'fi');
			});
		});

		document.querySelectorAll('.i4m-lang-link, .i4m-rail-lang-btn').forEach(function (link) {
			link.addEventListener('click', function () {
				var code = link.getAttribute('data-lang-code');
				if (code) {
					try {
						sessionStorage.setItem('i4m_media_lang', code);
					} catch (e) { }
				}
			});
		});

		if (currentLang === 'en' || currentLang === 'ar') {
			applyLanguage(currentLang);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
