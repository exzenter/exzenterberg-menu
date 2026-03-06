<?php
/**
 * Plugin Name: Flavor Slide Menu
 * Description: Replaces the Twenty Twenty-Five full-screen mobile menu with a sleek slide-down overlay panel. Settings live in the Navigation block sidebar.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Flavor
 * Text Domain: flavor-slide-menu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * KURZANLEITUNG
 * =============
 *
 * 1. Navigation-Block im Editor auswaehlen → rechte Sidebar → Panel "Slide Menu" oeffnen.
 *
 * 2. Einstellungen:
 *    - Enable Slide Menu      → Plugin pro Navigation-Block ein-/ausschalten
 *    - Open/Close Duration    → Animationsgeschwindigkeit in Millisekunden
 *    - Overlay Opacity        → Deckkraft des Hintergrunds (0–100%)
 *    - Mobile Breakpoint      → Ab welcher Breite (px) greift das Mobile-Menu
 *    - Top Offset             → Versatz unter dem Header (noetig bei Sticky-Header)
 *    - Always Show Burger     → Burger-Icon auch auf Desktop anzeigen
 *    - Menu Source            → Klassisches WP-Menu als Quelle waehlen (optional)
 *    - Background/Text Color  → Farben aus der Theme-Palette
 *
 * 3. Custom Slide-Content (beliebige Blocks im Panel):
 *    - Einen Group-Block im Header-Template UNTERHALB des Navigation-Blocks einfuegen
 *    - Im Group-Block: Erweitert → HTML-Anker eintragen:
 *        "fsm-slide-content"         → gilt fuer beide Breakpoints
 *        "fsm-slide-content-mobile"  → nur unterhalb des Breakpoints
 *        "fsm-slide-content-desktop" → nur oberhalb des Breakpoints
 *    - Beliebige Blocks in den Group-Block packen
 *    → Das Plugin erkennt diese Anker automatisch und verwendet den Inhalt als Panel-Inhalt.
 *      Die Original-Bloecke werden auf der Seite ausgeblendet.
 *    → Wenn mobile- UND desktop-Anker vorhanden: JS wechselt den Inhalt beim Resize automatisch.
 */

define( 'FSM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FSM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'FSM_VERSION', '1.0.0' );

/**
 * Register custom attributes on the core/navigation block.
 */
function fsm_register_block_attributes() {
	$block_type = WP_Block_Type_Registry::get_instance()->get_registered( 'core/navigation' );
	if ( $block_type ) {
		$block_type->attributes['fsmOpenSpeed'] = array(
			'type'    => 'number',
			'default' => 300,
		);
		$block_type->attributes['fsmCloseSpeed'] = array(
			'type'    => 'number',
			'default' => 200,
		);
		$block_type->attributes['fsmOverlayOpacity'] = array(
			'type'    => 'number',
			'default' => 40,
		);
		$block_type->attributes['fsmBreakpoint'] = array(
			'type'    => 'number',
			'default' => 768,
		);
		$block_type->attributes['fsmMenuSlug'] = array(
			'type'    => 'string',
			'default' => '',
		);
		$block_type->attributes['fsmMenuSlugDesktop'] = array(
			'type'    => 'string',
			'default' => '',
		);
		$block_type->attributes['fsmTopOffset'] = array(
			'type'    => 'number',
			'default' => 0,
		);
		$block_type->attributes['fsmAlwaysShowBurger'] = array(
			'type'    => 'boolean',
			'default' => false,
		);
		$block_type->attributes['fsmEnabled'] = array(
			'type'    => 'boolean',
			'default' => true,
		);
		$block_type->attributes['fsmBackgroundColor'] = array(
			'type'    => 'string',
			'default' => '',
		);
		$block_type->attributes['fsmTextColor'] = array(
			'type'    => 'string',
			'default' => '',
		);
	}
}
add_action( 'init', 'fsm_register_block_attributes', 20 );

/**
 * Enqueue editor script for the Navigation block extension.
 */
function fsm_enqueue_editor_assets() {
	$asset_file = FSM_PLUGIN_DIR . 'assets/js/editor.asset.php';
	$deps       = array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-hooks', 'wp-element', 'wp-i18n', 'wp-data' );
	$version    = FSM_VERSION;

	if ( file_exists( $asset_file ) ) {
		$asset   = require $asset_file;
		$deps    = $asset['dependencies'];
		$version = $asset['version'];
	}

	wp_enqueue_script(
		'flavor-slide-menu-editor',
		FSM_PLUGIN_URL . 'assets/js/editor.js',
		$deps,
		$version,
		true
	);

	// Pass available menus to the editor
	$menus     = wp_get_nav_menus();
	$menu_list = array(
		array( 'value' => '', 'label' => __( 'Same as navigation block', 'flavor-slide-menu' ) ),
	);
	foreach ( $menus as $menu ) {
		$menu_list[] = array(
			'value' => (string) $menu->term_id,
			'label' => $menu->name,
		);
	}
	wp_localize_script( 'flavor-slide-menu-editor', 'fsmEditorData', array(
		'menus' => $menu_list,
	) );
}
add_action( 'enqueue_block_editor_assets', 'fsm_enqueue_editor_assets' );

/**
 * Enqueue frontend assets.
 */
function fsm_enqueue_frontend_assets() {
	wp_enqueue_style(
		'flavor-slide-menu',
		FSM_PLUGIN_URL . 'assets/css/mobile-menu.css',
		array(),
		FSM_VERSION
	);

	wp_enqueue_script(
		'flavor-slide-menu',
		FSM_PLUGIN_URL . 'assets/js/mobile-menu.js',
		array(),
		FSM_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'fsm_enqueue_frontend_assets' );

/**
 * Filter the Navigation block output to inject slide menu data and panel.
 */
function fsm_render_navigation_block( $block_content, $block ) {
	if ( 'core/navigation' !== $block['blockName'] ) {
		return $block_content;
	}

	$attrs = $block['attrs'] ?? array();
	$enabled = $attrs['fsmEnabled'] ?? true;

	if ( ! $enabled ) {
		return $block_content;
	}

	$open_speed        = max( 50, min( 2000, intval( $attrs['fsmOpenSpeed'] ?? 300 ) ) );
	$close_speed       = max( 50, min( 2000, intval( $attrs['fsmCloseSpeed'] ?? 200 ) ) );
	$overlay_opacity   = max( 0, min( 100, intval( $attrs['fsmOverlayOpacity'] ?? 40 ) ) );
	$breakpoint        = max( 320, min( 1920, intval( $attrs['fsmBreakpoint'] ?? 768 ) ) );
	$top_offset        = max( -500, min( 500, intval( $attrs['fsmTopOffset'] ?? 0 ) ) );
	$always_show_burger = ! empty( $attrs['fsmAlwaysShowBurger'] );
	$menu_slug         = sanitize_text_field( $attrs['fsmMenuSlug'] ?? '' );
	$menu_slug_desktop = sanitize_text_field( $attrs['fsmMenuSlugDesktop'] ?? '' );
	$bg_color          = sanitize_hex_color( $attrs['fsmBackgroundColor'] ?? '' );
	$text_color        = sanitize_hex_color( $attrs['fsmTextColor'] ?? '' );

	// Inject data attributes onto the navigation wrapper
	$data_attrs = sprintf(
		'data-fsm-open-speed="%d" data-fsm-close-speed="%d" data-fsm-breakpoint="%d" data-fsm-top-offset="%d" data-fsm-always-burger="%s"',
		$open_speed,
		$close_speed,
		$breakpoint,
		$top_offset,
		$always_show_burger ? '1' : '0'
	);
	if ( $menu_slug ) {
		$data_attrs .= sprintf( ' data-fsm-menu="%s"', esc_attr( $menu_slug ) );
	}

	// Add data attributes to the nav element
	$block_content = preg_replace(
		'/(<nav\b[^>]*class="[^"]*wp-block-navigation[^"]*")/i',
		'$1 ' . $data_attrs,
		$block_content,
		1
	);

	// Build the menu panel HTML
	// If a separate desktop menu is set, render both wrapped separately
	$has_split = $menu_slug_desktop !== '' && $menu_slug_desktop !== $menu_slug;
	if ( $has_split ) {
		$mobile_inner  = fsm_build_menu_inner( $menu_slug, $block );
		$desktop_inner = fsm_build_menu_inner( $menu_slug_desktop, $block );
		$menu_html     = fsm_wrap_split_panel( $mobile_inner, $desktop_inner );
	} else {
		$menu_html = fsm_build_menu_panel( $menu_slug, $block );
	}

	// Build inline color overrides
	$color_css = '';
	if ( $bg_color ) {
		$color_css .= ".fsm-panel { background-color: {$bg_color}; }\n";
	}
	if ( $text_color ) {
		$color_css .= ".fsm-panel, .fsm-panel .fsm-menu-link { color: {$text_color}; }\n";
	}

	// Inject inline CSS for this specific breakpoint/speed
	$bp_plus = $breakpoint + 1;
	$overlay_alpha = round( $overlay_opacity / 100, 2 );

	// Above-breakpoint CSS depends on alwaysShowBurger
	if ( $always_show_burger ) {
		$above_bp_css = "
		@media (min-width: {$bp_plus}px) {
			.wp-block-navigation {
				display: flex !important;
				align-items: center !important;
				flex-wrap: nowrap !important;
			}
			.wp-block-navigation__responsive-container {
				display: flex !important;
				flex: 1 1 auto;
			}
			.wp-block-navigation__responsive-container-open {
				display: flex !important;
				flex: 0 0 auto;
				margin-left: auto;
				order: 99;
			}
		}";
	} else {
		$above_bp_css = "
		@media (min-width: {$bp_plus}px) {
			.wp-block-navigation__responsive-container {
				display: flex !important;
			}
			.wp-block-navigation__responsive-container-open {
				display: none !important;
			}
			.fsm-clip, .fsm-panel, .fsm-overlay {
				display: none !important;
			}
		}";
	}

	$inline_css = "<style>
		/* Force burger visible below our breakpoint, hide inline nav */
		@media (max-width: {$breakpoint}px) {
			.wp-block-navigation__responsive-container-open {
				display: flex !important;
			}
			.wp-block-navigation__responsive-container:not(.is-menu-open) {
				display: none !important;
			}
			.wp-block-navigation__responsive-container.is-menu-open {
				display: none !important;
			}
		}
		{$above_bp_css}
		.fsm-overlay { background: rgba(0, 0, 0, {$overlay_alpha}); transition: opacity {$close_speed}ms ease; }
		.fsm-overlay.fsm-open { transition: opacity {$open_speed}ms ease; }
		.fsm-panel { transition: transform {$close_speed}ms ease, visibility 0s linear {$close_speed}ms; }
		.fsm-panel.fsm-open { transition: transform {$open_speed}ms ease, visibility 0s linear 0s; }
		{$color_css}
	</style>";

	return $block_content . $inline_css . $menu_html;
}
add_filter( 'render_block', 'fsm_render_navigation_block', 10, 2 );

/**
 * Build the slide-down menu panel HTML (single content for all viewports).
 */
function fsm_build_menu_panel( $menu_slug, $block ) {
	$inner = fsm_build_menu_inner( $menu_slug, $block );

	$html  = '<div class="fsm-overlay" aria-hidden="true"></div>';
	$html .= '<div class="fsm-clip" id="fsm-clip">';
	$html .= '<nav class="fsm-panel" id="fsm-panel" aria-label="' . esc_attr__( 'Mobile Menu', 'flavor-slide-menu' ) . '" aria-hidden="true">';
	$html .= $inner;
	$html .= '</nav></div>';

	return $html;
}

/**
 * Build split panel with separate mobile and desktop content.
 */
function fsm_wrap_split_panel( $mobile_inner, $desktop_inner ) {
	$html  = '<div class="fsm-overlay" aria-hidden="true"></div>';
	$html .= '<div class="fsm-clip" id="fsm-clip">';
	$html .= '<nav class="fsm-panel fsm-panel--split" id="fsm-panel" aria-label="' . esc_attr__( 'Mobile Menu', 'flavor-slide-menu' ) . '" aria-hidden="true">';
	$html .= '<div class="fsm-viewport-content" data-viewport="mobile">' . $mobile_inner . '</div>';
	$html .= '<div class="fsm-viewport-content" data-viewport="desktop">' . $desktop_inner . '</div>';
	$html .= '</nav></div>';

	return $html;
}

/**
 * Get just the inner menu HTML (ul list) for a given menu slug.
 */
function fsm_build_menu_inner( $menu_slug, $block ) {
	$menu_id = 0;

	if ( ! empty( $menu_slug ) ) {
		$menu_id = intval( $menu_slug );
	}

	if ( ! $menu_id && ! empty( $block['attrs']['ref'] ) ) {
		$nav_post = get_post( intval( $block['attrs']['ref'] ) );
		if ( $nav_post ) {
			$blocks = parse_blocks( $nav_post->post_content );
			return '<ul class="fsm-menu-list">' . fsm_render_nav_blocks( $blocks ) . '</ul>';
		}
	}

	if ( ! $menu_id ) {
		$menus = wp_get_nav_menus();
		if ( ! empty( $menus ) ) {
			$menu_id = $menus[0]->term_id;
		}
	}

	if ( ! $menu_id ) {
		return '';
	}

	$menu_items = wp_get_nav_menu_items( $menu_id );
	if ( empty( $menu_items ) ) {
		return '';
	}

	return fsm_build_items_inner( $menu_items );
}

/**
 * Build panel from a wp_navigation post (block-based nav) - legacy wrapper.
 */
function fsm_build_panel_from_nav_post( $nav_post ) {
	$blocks = parse_blocks( $nav_post->post_content );
	$inner  = '<ul class="fsm-menu-list">' . fsm_render_nav_blocks( $blocks ) . '</ul>';

	$html  = '<div class="fsm-overlay" aria-hidden="true"></div>';
	$html .= '<div class="fsm-clip" id="fsm-clip">';
	$html .= '<nav class="fsm-panel" id="fsm-panel" aria-label="' . esc_attr__( 'Mobile Menu', 'flavor-slide-menu' ) . '" aria-hidden="true">';
	$html .= $inner;
	$html .= '</nav></div>';

	return $html;
}

/**
 * Recursively render navigation link blocks into menu HTML.
 */
function fsm_render_nav_blocks( $blocks ) {
	$html = '';
	foreach ( $blocks as $block ) {
		$name = $block['blockName'] ?? '';

		if ( 'core/navigation-link' === $name || 'core/home-link' === $name ) {
			$attrs = $block['attrs'] ?? array();
			$label = esc_html( $attrs['label'] ?? '' );
			$url   = esc_url( $attrs['url'] ?? '#' );

			if ( 'core/home-link' === $name ) {
				$label = $label ?: esc_html__( 'Home', 'flavor-slide-menu' );
				$url   = esc_url( home_url( '/' ) );
			}

			$has_children = ! empty( $block['innerBlocks'] );
			$html .= '<li class="fsm-menu-item' . ( $has_children ? ' fsm-has-children' : '' ) . '">';
			$html .= '<a href="' . $url . '" class="fsm-menu-link">' . $label . '</a>';

			if ( $has_children ) {
				$html .= '<ul class="fsm-submenu">';
				$html .= fsm_render_nav_blocks( $block['innerBlocks'] );
				$html .= '</ul>';
			}

			$html .= '</li>';
		} elseif ( 'core/navigation-submenu' === $name ) {
			$attrs = $block['attrs'] ?? array();
			$label = esc_html( $attrs['label'] ?? '' );
			$url   = esc_url( $attrs['url'] ?? '#' );

			$html .= '<li class="fsm-menu-item fsm-has-children">';
			$html .= '<a href="' . $url . '" class="fsm-menu-link">' . $label . '</a>';

			if ( ! empty( $block['innerBlocks'] ) ) {
				$html .= '<ul class="fsm-submenu">';
				$html .= fsm_render_nav_blocks( $block['innerBlocks'] );
				$html .= '</ul>';
			}

			$html .= '</li>';
		} elseif ( ! empty( $block['innerBlocks'] ) ) {
			// Recurse into wrapper blocks
			$html .= fsm_render_nav_blocks( $block['innerBlocks'] );
		}
	}
	return $html;
}

/**
 * Build inner menu list HTML from classic menu items (no wrapper).
 */
function fsm_build_items_inner( $menu_items ) {
	$sorted   = array();
	$children = array();
	foreach ( $menu_items as $item ) {
		if ( (int) $item->menu_item_parent === 0 ) {
			$sorted[] = $item;
		} else {
			$children[ $item->menu_item_parent ][] = $item;
		}
	}

	$html = '<ul class="fsm-menu-list">';

	foreach ( $sorted as $item ) {
		$has_children = isset( $children[ $item->ID ] );
		$html .= '<li class="fsm-menu-item' . ( $has_children ? ' fsm-has-children' : '' ) . '">';
		$html .= '<a href="' . esc_url( $item->url ) . '" class="fsm-menu-link">' . esc_html( $item->title ) . '</a>';

		if ( $has_children ) {
			$html .= '<ul class="fsm-submenu">';
			foreach ( $children[ $item->ID ] as $child ) {
				$html .= '<li class="fsm-submenu-item">';
				$html .= '<a href="' . esc_url( $child->url ) . '" class="fsm-menu-link fsm-submenu-link">' . esc_html( $child->title ) . '</a>';

				if ( isset( $children[ $child->ID ] ) ) {
					$html .= '<ul class="fsm-submenu fsm-submenu-deep">';
					foreach ( $children[ $child->ID ] as $grandchild ) {
						$html .= '<li class="fsm-submenu-item">';
						$html .= '<a href="' . esc_url( $grandchild->url ) . '" class="fsm-menu-link fsm-submenu-link fsm-submenu-deep-link">' . esc_html( $grandchild->title ) . '</a>';
						$html .= '</li>';
					}
					$html .= '</ul>';
				}

				$html .= '</li>';
			}
			$html .= '</ul>';
		}

		$html .= '</li>';
	}

	$html .= '</ul>';
	return $html;
}

/**
 * Legacy: build full panel from classic menu items.
 */
function fsm_build_panel_from_items( $menu_items ) {
	$inner = fsm_build_items_inner( $menu_items );

	$html  = '<div class="fsm-overlay" aria-hidden="true"></div>';
	$html .= '<div class="fsm-clip" id="fsm-clip">';
	$html .= '<nav class="fsm-panel" id="fsm-panel" aria-label="' . esc_attr__( 'Mobile Menu', 'flavor-slide-menu' ) . '" aria-hidden="true">';
	$html .= $inner;
	$html .= '</nav></div>';

	return $html;
}
