(function (wp) {
	'use strict';

	var createElement = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var addFilter = wp.hooks.addFilter;
	var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var ColorPalette = wp.components.ColorPalette;
	var BaseControl = wp.components.BaseControl;
	var __ = wp.i18n.__;
	var useSelect = wp.data.useSelect;

	var menus = (window.fsmEditorData && window.fsmEditorData.menus) || [];

	// Extend Navigation block with Slide Menu controls
	var withSlideMenuControls = createHigherOrderComponent(function (BlockEdit) {
		return function (props) {
			if (props.name !== 'core/navigation') {
				return createElement(BlockEdit, props);
			}

			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			var fsmEnabled = attributes.fsmEnabled !== undefined ? attributes.fsmEnabled : true;
			var fsmOpenSpeed = attributes.fsmOpenSpeed || 300;
			var fsmCloseSpeed = attributes.fsmCloseSpeed || 200;
			var fsmOverlayOpacity = attributes.fsmOverlayOpacity !== undefined ? attributes.fsmOverlayOpacity : 40;
			var fsmBreakpoint = attributes.fsmBreakpoint || 768;
			var fsmTopOffset = attributes.fsmTopOffset !== undefined ? attributes.fsmTopOffset : 0;
			var fsmAlwaysShowBurger = attributes.fsmAlwaysShowBurger || false;
			var fsmMenuSlug = attributes.fsmMenuSlug || '';
			var fsmMenuSlugDesktop = attributes.fsmMenuSlugDesktop || '';
			var fsmBackgroundColor = attributes.fsmBackgroundColor || '';
			var fsmTextColor = attributes.fsmTextColor || '';

			var themeColors = useSelect(function (select) {
				var settings = select('core/block-editor').getSettings();
				return settings.colors || [];
			}, []);

			return createElement(
				Fragment,
				null,
				createElement(BlockEdit, props),
				createElement(
					InspectorControls,
					null,
					createElement(
						PanelBody,
						{
							title: __('Slide Menu', 'flavor-slide-menu'),
							initialOpen: false,
						},
						createElement(ToggleControl, {
							label: __('Enable Slide Menu', 'flavor-slide-menu'),
							help: fsmEnabled
								? __('Mobile menu slides down from under the header.', 'flavor-slide-menu')
								: __('Default theme mobile menu is used.', 'flavor-slide-menu'),
							checked: fsmEnabled,
							onChange: function (value) {
								setAttributes({ fsmEnabled: value });
							},
						}),
						fsmEnabled &&
							createElement(
								Fragment,
								null,
								createElement(RangeControl, {
									label: __('Open Duration (ms)', 'flavor-slide-menu'),
									value: fsmOpenSpeed,
									onChange: function (value) {
										setAttributes({ fsmOpenSpeed: value });
									},
									min: 50,
									max: 2000,
									step: 50,
								}),
								createElement(RangeControl, {
									label: __('Close Duration (ms)', 'flavor-slide-menu'),
									value: fsmCloseSpeed,
									onChange: function (value) {
										setAttributes({ fsmCloseSpeed: value });
									},
									min: 50,
									max: 2000,
									step: 50,
								}),
								createElement(RangeControl, {
									label: __('Overlay Opacity (%)', 'flavor-slide-menu'),
									value: fsmOverlayOpacity,
									onChange: function (value) {
										setAttributes({ fsmOverlayOpacity: value });
									},
									min: 0,
									max: 100,
									step: 5,
								}),
								createElement(RangeControl, {
									label: __('Mobile Breakpoint (px)', 'flavor-slide-menu'),
									value: fsmBreakpoint,
									onChange: function (value) {
										setAttributes({ fsmBreakpoint: value });
									},
									min: 320,
									max: 1920,
									step: 1,
								}),
								createElement(RangeControl, {
									label: __('Top Offset (px)', 'flavor-slide-menu'),
									value: fsmTopOffset,
									onChange: function (value) {
										setAttributes({ fsmTopOffset: value });
									},
									min: -500,
									max: 500,
									step: 1,
									help: __(
										'Extra offset below the header where the slide menu starts.',
										'flavor-slide-menu'
									),
								}),
								createElement(ToggleControl, {
									label: __('Always Show Burger', 'flavor-slide-menu'),
									help: fsmAlwaysShowBurger
										? __('Burger icon is visible at all screen sizes. Desktop nav stays visible above breakpoint.', 'flavor-slide-menu')
										: __('Burger icon only appears below the breakpoint.', 'flavor-slide-menu'),
									checked: fsmAlwaysShowBurger,
									onChange: function (value) {
										setAttributes({ fsmAlwaysShowBurger: value });
									},
								}),
								createElement(SelectControl, {
									label: __('Menu Source (Mobile)', 'flavor-slide-menu'),
									value: fsmMenuSlug,
									options: menus,
									onChange: function (value) {
										setAttributes({ fsmMenuSlug: value });
									},
									help: __(
										'Used below the breakpoint. Leave empty to use the navigation block menu.',
										'flavor-slide-menu'
									),
								}),
								createElement(SelectControl, {
									label: __('Menu Source (Desktop)', 'flavor-slide-menu'),
									value: fsmMenuSlugDesktop,
									options: menus,
									onChange: function (value) {
										setAttributes({ fsmMenuSlugDesktop: value });
									},
									help: __(
										'Used above the breakpoint when "Always Show Burger" is on. Leave empty to use the same menu as mobile.',
										'flavor-slide-menu'
									),
								}),
								createElement(
									BaseControl,
									{ label: __('Background Color', 'flavor-slide-menu') },
									createElement(ColorPalette, {
										colors: themeColors,
										value: fsmBackgroundColor,
										onChange: function (value) {
											setAttributes({ fsmBackgroundColor: value || '' });
										},
									})
								),
								createElement(
									BaseControl,
									{ label: __('Text Color', 'flavor-slide-menu') },
									createElement(ColorPalette, {
										colors: themeColors,
										value: fsmTextColor,
										onChange: function (value) {
											setAttributes({ fsmTextColor: value || '' });
										},
									})
								)
							)
					)
				)
			);
		};
	}, 'withSlideMenuControls');

	addFilter(
		'editor.BlockEdit',
		'flavor-slide-menu/navigation-controls',
		withSlideMenuControls
	);
})(window.wp);
