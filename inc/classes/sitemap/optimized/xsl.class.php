<?php
/**
 * @package The_SEO_Framework\Classes\Sitemap\Optimized\XSL
 * @subpackage The_SEO_Framework\Sitemap
 */

namespace The_SEO_Framework\Sitemap\Optimized;

\defined( 'THE_SEO_FRAMEWORK_PRESENT' ) or die;

use The_SEO_Framework\Helper\Template;

/**
 * The SEO Framework plugin
 * Copyright (C) 2021 - 2026 Sybre Waaijer, CyberWire B.V. (https://cyberwire.nl/)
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
 * Interprets the Sitemap Stylesheet of the optimized Sitemap.
 *
 * Since WordPress 7.2, the default `wp_kses()` parser strips the self-closing
 * slash from HTML void elements. This leaves `<link>`, `<meta>`, and `<img>`
 * unclosed in XML. `wp_kses()` has no XML output mode, so escape the attribute
 * values individually and write the self-closing elements directly.
 *
 * @since 4.2.0
 * @since 5.0.0 1. Moved to `\The_SEO_Framework\Interpreters`.
 *              2. Renamed from `Sitemap_XSL`.
 * @access private
 */
final class XSL {

	/**
	 * Loads all hooks for the stylesheet.
	 *
	 * @since 5.0.0
	 * @since 5.2.4 Now prints the site icons without filtering their markup.
	 */
	public static function register_hooks() {

		\add_action( 'the_seo_framework_xsl_head', [ self::class, '_print_xsl_global_variables' ], 0 );
		\add_action( 'the_seo_framework_xsl_head', [ self::class, '_print_xsl_title' ] );
		\add_action( 'the_seo_framework_xsl_head', [ self::class, '_print_xsl_styles' ] );
		\add_action( 'the_seo_framework_xsl_head', [ self::class, '_print_xsl_site_icon' ] );

		\add_action( 'the_seo_framework_xsl_description', [ self::class, '_print_xsl_description' ] );

		\add_action( 'the_seo_framework_xsl_content', [ self::class, '_print_xsl_content' ] );

		\add_action( 'the_seo_framework_xsl_footer', [ self::class, '_print_xsl_footer' ] );
	}

	/**
	 * Prints global XSL variables.
	 *
	 * @hook the_seo_framework_xsl_head 0
	 * @since 3.1.0
	 * @since 4.2.0 1. $tableMinWidth no longer adds 'px'.
	 *              2. Moved to class.
	 */
	public static function _print_xsl_global_variables() {
		Template::output_view( 'sitemap/xsl/vars' );
	}

	/**
	 * Prints XSL title.
	 *
	 * @hook the_seo_framework_xsl_head 10
	 * @since 3.1.0
	 * @since 4.0.0 Now uses a consistent titling scheme.
	 * @since 4.2.0 Moved to class
	 */
	public static function _print_xsl_title() {
		Template::output_view( 'sitemap/xsl/title' );
	}

	/**
	 * Prints XSL styles.
	 *
	 * @hook the_seo_framework_xsl_head 10
	 * @since 3.1.0
	 * @since 4.2.0 1. Centered sitemap.
	 *              2. Moved to class.
	 */
	public static function _print_xsl_styles() {
		Template::output_view( 'sitemap/xsl/styles' );
	}

	/**
	 * Prints the site icons as self-closing XML elements.
	 *
	 * Adapted from `wp_site_icon()` without the `site_icon_meta_tags` filter,
	 * which can return HTML that isn't well-formed XML.
	 *
	 * @hook the_seo_framework_xsl_head 10
	 * @since 5.2.4
	 */
	public static function _print_xsl_site_icon() {
		if ( \has_site_icon() )
			Template::output_view( 'sitemap/xsl/site-icon' );
	}

	/**
	 * Prints XSL description.
	 *
	 * @hook the_seo_framework_xsl_description 10
	 * @since 3.1.0
	 * @since 4.2.0 Moved to class.
	 */
	public static function _print_xsl_description() {
		Template::output_view( 'sitemap/xsl/description' );
	}

	/**
	 * Prints XSL content.
	 *
	 * @hook the_seo_framework_xsl_content 10
	 * @since 3.1.0
	 * @since 4.2.0 Moved to class.
	 */
	public static function _print_xsl_content() {
		Template::output_view( 'sitemap/xsl/table' );
	}

	/**
	 * Prints XSL footer.
	 *
	 * @hook the_seo_framework_xsl_footer 10
	 * @since 3.1.0
	 * @since 4.2.0 Moved to class.
	 */
	public static function _print_xsl_footer() {
		/**
		 * @since 2.8.0
		 * @param bool $indicator
		 */
		\apply_filters( 'the_seo_framework_indicator_sitemap', true )
			and Template::output_view( 'sitemap/xsl/footer' );
	}
}
