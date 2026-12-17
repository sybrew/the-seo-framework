<?php
/**
 * @package The_SEO_Framework\Bootstrap\Install
 */

namespace The_SEO_Framework\Bootstrap;

\defined( 'THE_SEO_FRAMEWORK_PRESENT' ) or die;

use function The_SEO_Framework\is_headless;

use The_SEO_Framework\Helper\{
	Compatibility,
	Redirect\Random,
};

/**
 * The SEO Framework plugin
 * Copyright (C) 2015 - 2026 Sybre Waaijer, CyberWire B.V. (https://cyberwire.nl/)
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

Compatibility::try_plugin_conflict_notification();

turn_on_autoloading: if ( ! is_headless( 'settings' ) ) {
	$options = [];

	if ( false !== \get_option( \THE_SEO_FRAMEWORK_SITE_OPTIONS ) )
		$options[] = \THE_SEO_FRAMEWORK_SITE_OPTIONS;

	if ( false !== \get_option( \THE_SEO_FRAMEWORK_SITE_CACHE ) )
		$options[] = \THE_SEO_FRAMEWORK_SITE_CACHE;

	\wp_set_options_autoload( $options, true );
}

\add_action( 'shutdown', [ Random::class, 'clear_rewrite_rules' ] );
