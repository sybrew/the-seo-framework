<?php
/**
 * @package The_SEO_Framework\Views\Sitemap\XSL\Site_Icon
 * @subpackage The_SEO_Framework\Sitemap\XSL
 */

namespace The_SEO_Framework;

( \defined( 'THE_SEO_FRAMEWORK_PRESENT' ) and Helper\Template::verify_secret( $secret ) ) or die;

/**
 * The SEO Framework plugin
 * Copyright (C) 2026 Sybre Waaijer, CyberWire B.V. (https://cyberwire.nl/)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License version 3 as published
 * by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

$icon_32 = \get_site_icon_url( 32 );

if ( $icon_32 )
	printf(
		'<link rel="icon" href="%s" sizes="32x32" />' . "\n",
		\esc_url( $icon_32 ),
	);

$icon_192 = \get_site_icon_url( 192 );

if ( $icon_192 )
	printf(
		'<link rel="icon" href="%s" sizes="192x192" />' . "\n",
		\esc_url( $icon_192 ),
	);

$icon_180 = \get_site_icon_url( 180 );

if ( $icon_180 )
	printf(
		'<link rel="apple-touch-icon" href="%s" />' . "\n",
		\esc_url( $icon_180 ),
	);

$icon_270 = \get_site_icon_url( 270 );

if ( $icon_270 )
	printf(
		'<meta name="msapplication-TileImage" content="%s" />' . "\n",
		\esc_url( $icon_270 ),
	);
