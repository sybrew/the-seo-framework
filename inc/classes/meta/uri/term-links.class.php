<?php
/**
 * @package The_SEO_Framework\Classes\Meta\URI\Term_Links
 * @subpackage The_SEO_Framework\Meta\URI
 */

namespace The_SEO_Framework\Meta\URI;

\defined( 'THE_SEO_FRAMEWORK_PRESENT' ) or die;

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
 * Shares WordPress term links while the term list is rendered.
 *
 * @since 5.2.4
 * @access private
 */
final class Term_Links {

	/**
	 * @since 5.2.4
	 * @example $links `[ 'category' => [ 42 => 'https://theseoframework.com/release-notes/' ] ]`
	 * @var array<string,array<int,string>> Term links indexed by taxonomy, then term ID.
	 */
	private static $links = [];

	/**
	 * Primes the links for the displayed terms.
	 *
	 * @since 5.2.4
	 *
	 * @param \WP_Term[] $terms The displayed terms.
	 */
	public static function prime( $terms ) {

		// Store in a local variable to avoid static object fetching in the loop.
		$links = [];

		// Core can display the same ancestor more than once.
		foreach ( $terms as $term )
			$links[ $term->taxonomy ][ $term->term_id ] ??= \get_term_link( $term );

		self::$links = $links;
	}

	/**
	 * Gets a primed term link or asks WordPress without caching the result.
	 *
	 * @since 5.2.4
	 *
	 * @param \WP_Term|int $term     The term or its ID.
	 * @param ?string      $taxonomy The taxonomy name.
	 * @return string|\WP_Error The term link or an error if the term does not exist.
	 */
	public static function get( $term, $taxonomy = null ) {

		$taxonomy ??= $term->taxonomy ?? '';

		return self::$links[ $taxonomy ][ $term->term_id ?? $term ]
			?? \get_term_link( $term, $taxonomy );
	}

	/**
	 * Clears the displayed terms' links.
	 *
	 * @since 5.2.4
	 */
	public static function clear() {
		self::$links = [];
	}
}
