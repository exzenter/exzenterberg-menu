(function () {
	'use strict';

	var isOpen = false;
	var scrollStart = 0;
	var panel, overlay, clip, navBlock, settings;

	function init() {
		panel = document.getElementById('fsm-panel');
		overlay = document.querySelector('.fsm-overlay');
		clip = document.getElementById('fsm-clip');

		if (!panel || !overlay || !clip) return;

		// Handle custom block anchor content
		var contentShared  = document.getElementById('fsm-slide-content');
		var contentMobile  = document.getElementById('fsm-slide-content-mobile');
		var contentDesktop = document.getElementById('fsm-slide-content-desktop');

		if (contentMobile || contentDesktop) {
			// Split mode via block anchors — build split structure
			panel.classList.add('fsm-panel--split');
			panel.innerHTML =
				'<div class="fsm-viewport-content" data-viewport="mobile">' +
				(contentMobile ? contentMobile.innerHTML : (contentShared ? contentShared.innerHTML : '')) +
				'</div>' +
				'<div class="fsm-viewport-content" data-viewport="desktop">' +
				(contentDesktop ? contentDesktop.innerHTML : (contentShared ? contentShared.innerHTML : '')) +
				'</div>';
			if (contentMobile)  contentMobile.style.display  = 'none';
			if (contentDesktop) contentDesktop.style.display = 'none';
			if (contentShared)  contentShared.style.display  = 'none';
		} else if (contentShared) {
			panel.innerHTML = contentShared.innerHTML;
			contentShared.style.display = 'none';
		}

		// Find the navigation block with our data attributes
		navBlock = document.querySelector('nav.wp-block-navigation[data-fsm-open-speed]');
		settings = {
			openSpeed: navBlock ? parseInt(navBlock.dataset.fsmOpenSpeed, 10) || 300 : 300,
			closeSpeed: navBlock ? parseInt(navBlock.dataset.fsmCloseSpeed, 10) || 200 : 200,
			breakpoint: navBlock ? parseInt(navBlock.dataset.fsmBreakpoint, 10) || 768 : 768,
			topOffset: navBlock ? parseInt(navBlock.dataset.fsmTopOffset, 10) || 0 : 0,
			alwaysBurger: navBlock ? navBlock.dataset.fsmAlwaysBurger === '1' : false,
		};

		// Set initial active viewport for split panels
		if (panel.classList.contains('fsm-panel--split')) {
			setActiveViewport();
		}

		// Find the TT5 mobile menu toggle button
		var toggleBtn = document.querySelector(
			'.wp-block-navigation__responsive-container-open'
		);

		if (!toggleBtn) return;

		// Intercept the toggle button
		toggleBtn.addEventListener('click', function (e) {
			if (!settings.alwaysBurger && window.innerWidth > settings.breakpoint) return;

			e.preventDefault();
			e.stopPropagation();
			e.stopImmediatePropagation();

			if (isOpen) {
				closeMenu();
			} else {
				openMenu();
			}
		}, true);

		// Close on overlay click
		overlay.addEventListener('click', closeMenu);

		// Close on any link click inside the panel
		panel.addEventListener('click', function (e) {
			if (e.target.closest('a')) {
				closeMenu();
			}
		});

		// Close on scroll > 50px
		window.addEventListener('scroll', onScroll, { passive: true });

		// Close on Escape key
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && isOpen) {
				closeMenu();
			}
		});

		// Handle resize: close menu if viewport exceeds breakpoint (unless always visible)
		window.addEventListener('resize', function () {
			if (!settings.alwaysBurger && window.innerWidth > settings.breakpoint && isOpen) {
				closeMenu();
			}
			if (panel.classList.contains('fsm-panel--split')) {
				setActiveViewport();
			}
		});

		// Prevent TT5 from opening its full-screen menu on mobile
		preventThemeMenu();
	}

	function setActiveViewport() {
		var viewport = window.innerWidth > settings.breakpoint ? 'desktop' : 'mobile';
		panel.setAttribute('data-active', viewport);
	}

	function preventThemeMenu() {
		var observer = new MutationObserver(function (mutations) {
			if (!settings.alwaysBurger && window.innerWidth > settings.breakpoint) return;

			mutations.forEach(function (mutation) {
				if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
					var target = mutation.target;
					if (
						target.classList.contains('wp-block-navigation__responsive-container') &&
						target.classList.contains('is-menu-open')
					) {
						target.classList.remove('is-menu-open', 'has-modal-open');
						document.documentElement.classList.remove('has-modal-open');
						document.body.classList.remove('has-modal-open');
						target.removeAttribute('aria-modal');
						target.removeAttribute('role');
						document.body.style.overflow = '';
						document.documentElement.style.overflow = '';
					}
				}
			});
		});

		var navContainers = document.querySelectorAll(
			'.wp-block-navigation__responsive-container'
		);
		navContainers.forEach(function (container) {
			observer.observe(container, { attributes: true, attributeFilter: ['class'] });
		});
	}

	function getHeaderBottom() {
		var header = document.querySelector('header, .wp-block-template-part');
		if (header) {
			var rect = header.getBoundingClientRect();
			return rect.bottom;
		}
		return 0;
	}

	function openMenu() {
		var topOffset = getHeaderBottom() + settings.topOffset;
		clip.style.top = topOffset + 'px';
		overlay.style.top = topOffset + 'px';

		// Force reflow
		panel.offsetHeight;

		isOpen = true;
		panel.classList.add('fsm-open');
		overlay.classList.add('fsm-open');
		panel.setAttribute('aria-hidden', 'false');
		overlay.setAttribute('aria-hidden', 'false');
		scrollStart = window.scrollY;

		var firstLink = panel.querySelector('.fsm-menu-link');
		if (firstLink) {
			setTimeout(function () {
				firstLink.focus();
			}, settings.openSpeed);
		}
	}

	function closeMenu() {
		if (!isOpen) return;

		isOpen = false;
		panel.classList.remove('fsm-open');
		overlay.classList.remove('fsm-open');
		panel.setAttribute('aria-hidden', 'true');
		overlay.setAttribute('aria-hidden', 'true');
	}

	function onScroll() {
		if (!isOpen) return;
		if (Math.abs(window.scrollY - scrollStart) > 50) {
			closeMenu();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
