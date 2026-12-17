<?php
/**
 * @package The_SEO_Framework\Classes\Helper\Redirect\Random
 * @subpackage The_SEO_Framework\Redirect
 */

namespace The_SEO_Framework\Helper\Redirect;

\defined( 'THE_SEO_FRAMEWORK_PRESENT' ) or die;

use The_SEO_Framework\Data;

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

/**
 * Controls WordPress's random content redirects and their rewrite rules.
 *
 * @since 5.2.4
 * @access private
 */
final class Random {

	/**
	 * Checks whether the site allows WordPress's random content redirects.
	 *
	 * @hook wp_enable_random_content_redirect 10
	 * @since 5.2.4
	 *
	 * @param bool $enabled Whether WordPress allows random redirects.
	 * @return bool Whether random redirects remain enabled.
	 */
	public static function filter_allow_random( $enabled ) {
		return $enabled && Data\Plugin::get_option( 'allow_random_redirects' );
	}

	/**
	 * Checks whether the query qualifies for random content selection.
	 *
	 * @since 5.2.4
	 *
	 * @param \WP_Query $wp_query The WP_Query instance.
	 * @return bool Whether this is a random content query.
	 */
	public static function is_random_query( $wp_query ) {
		return \function_exists( 'wp_is_random_content_query' ) // TODO remove this test when we support WP 7.2+
			&& \wp_is_random_content_query( $wp_query );
	}

	/**
	 * Gets the site-relative path to the random content endpoint.
	 * The stored rule includes changes made through the random_rewrite_rules filter.
	 *
	 * @since 5.2.4
	 * @global \WP_Rewrite $wp_rewrite
	 *
	 * @return string The pretty path or the query form when no literal route is available.
	 */
	public static function get_random_path() {

		global $wp_rewrite;

		$rule = array_search(
			"$wp_rewrite->index?random=1",
			(array) \get_option( 'rewrite_rules' ),
			true,
		);

		// Disabling redirects removes the rule. Keep showing the configured base.
		if (
			   $wp_rewrite->using_permalinks()
			&& ! \wp_is_random_content_redirect_enabled()
		) {
			$path = $wp_rewrite->root . $wp_rewrite->get_random_base();
		} elseif ( preg_match(
			'/^([\w.\/%-]+)\/\?\$$/D', // Capture the path before WordPress's optional trailing slash.
			(string) $rule,
			$matches,
		) ) {
			$path = $matches[1];
		} else {
			return \home_url( '?random', 'relative' );
		}

		return \home_url( \user_trailingslashit( $path ), 'relative' );
	}

	/**
	 * Schedules a rewrite flush only when the saved random redirect setting changes.
	 *
	 * @hook "update_option_ . THE_SEO_FRAMEWORK_SITE_OPTIONS" 10
	 * @since 5.2.4
	 *
	 * @param array $old Previous settings.
	 * @param array $new Updated settings.
	 */
	public static function schedule_flush_rewrite_rules( $old, $new ) {
		if ( empty( $old['allow_random_redirects'] ) !== empty( $new['allow_random_redirects'] ) )
			\add_action( 'shutdown', [ self::class, 'flush_rewrite_rules' ] );
	}

	/**
	 * Refreshes the stored rules without rewriting server configuration.
	 *
	 * @hook shutdown 10
	 * @since 5.2.4
	 */
	public static function flush_rewrite_rules() {
		\flush_rewrite_rules( false );
	}

	/**
	 * Lets WordPress rebuild the rules with the new set of active plugins on the next request.
	 *
	 * @hook shutdown 10
	 * @since 5.2.4
	 */
	public static function clear_rewrite_rules() {
		if ( ! Data\Plugin::get_option( 'allow_random_redirects' ) )
			\delete_option( 'rewrite_rules' );
	}
}
