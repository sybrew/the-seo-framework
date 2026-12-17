<?php
/**
 * @package The_SEO_Framework\Classes\Data\Filter\Plugin
 * @subpackage The_SEO_Framework\Data\Plugin
 */

namespace The_SEO_Framework\Data\Filter;

\defined( 'THE_SEO_FRAMEWORK_PRESENT' ) or die;

use function The_SEO_Framework\has_run;

use The_SEO_Framework\{
	Data,
	Meta,
};
use The_SEO_Framework\Helper\{
	Post_Type,
	Taxonomy,
};

/**
 * The SEO Framework plugin
 * Copyright (C) 2023 - 2026 Sybre Waaijer, CyberWire B.V. (https://cyberwire.nl/)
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
 * Holds a collection of plugin option sanitization methods.
 *
 * @since 5.0.0
 * @access private
 */
final class Plugin {

	/**
	 * @since 5.0.0
	 * @var array<string,callable[]> The option filter sanitization callbacks.
	 */
	private static $sanitizers = [];

	/**
	 * Sanitizes the settings before they are saved.
	 *
	 * @since 2.2.2
	 * @since 5.0.0 1. Moved from `\The_SEO_Framework\Load`.
	 *              2. Renamed from `sanitize`.
	 * @since 5.2.0 Now passes each sanitizer the previous sanitizer's return.
	 * @since 5.2.2 1. Now preserves the stored option on empty or malformed input.
	 *              2. Removed the third parameter, `$original_value`.
	 *              3. Now sanitizes settings writes outside the admin.
	 *
	 * @param mixed  $value  The proposed settings.
	 * @param string $option The option name.
	 * @return mixed The settings value to persist.
	 */
	public static function filter_settings_update( $value, $option ) {

		if ( empty( $value ) || ! \is_array( $value ) )
			return \get_option(
				$option,
				Data\Plugin\Setup::get_default_options(),
			);

		// Use our filterable options as a fallback.
		$previous = array_merge(
			Data\Plugin\Setup::get_default_options(),
			Data\Plugin::get_options(),
		);

		self::register_sanitizers_jit();

		/**
		 * @since 5.0.0
		 * @since 5.2.0 Callbacks for one option now run in order. Each receives the previous return.
		 * @since 5.2.2 Now also runs for WordPress settings writes outside the admin.
		 * @example $sanitizers `[ 'title_separator' => [ 'sanitize_text_field' ] ]`
		 * @param array<string,callable[]> $sanitizers {
		 *     A map of option sanitizers and their callbacks.
		 *
		 *     @type callable[] {$option} The callback to sanitize the option indexed by option name.
		 * }
		 */
		$sanitizers = \apply_filters(
			'the_seo_framework_settings_update_sanitizers',
			self::$sanitizers,
		);

		$store = [];

		foreach ( $sanitizers as $sub_option => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$store[ $sub_option ] = \call_user_func_array(
					$callback,
					[
						$store[ $sub_option ] ?? $value[ $sub_option ] ?? '', // If no value is sent, the form field was empty.
						$previous[ $sub_option ], // If this fails, the option isn't registered properly. Error is good.
						$sub_option,
					],
				);
			}
		}

		return $store;
	}

	/**
	 * Add sanitization filters to sub-options.
	 * Sets only unregistered sanitizers. Register custom sanitizers before the
	 * first settings write, or adjust the map via
	 * `the_seo_framework_settings_update_sanitizers`.
	 *
	 * @since 5.0.0
	 * @example $filters `[ 'title_separator' => 'sanitize_text_field' ]`
	 *
	 * @param array $filters {
	 *     A map of option filters and their callbacks.
	 *
	 *     @type callable|callable[] {$option} The callback to sanitize the option, or an array of callbacks.
	 *                                         Indexed by option name.
	 * }
	 */
	public static function register_sanitizers( $filters ) {

		// Remit FETCH_STATIC_PROP_R opcode calls every time we'd otherwise use self::$sanitizers hereinafter.
		$_sanitizers = &self::$sanitizers;

		foreach ( $filters as $option => $callbacks ) {
			if ( \is_array( $callbacks[0] ) ) {
				$_sanitizers[ $option ] ??= $callbacks;
			} else {
				$_sanitizers[ $option ] ??= [ $callbacks ];
			}
		}
	}

	/**
	 * Registers each of the settings with a sanitization filter type.
	 *
	 * @since 2.8.0
	 * @since 3.1.0 Added caching, preventing duplicate registrations.
	 * @since 5.0.0 1. Moved from `\The_SEO_Framework\Load`.
	 *              2. Renamed from `init_sanitizer_filters`.
	 * @since 5.2.2 Added `remove_taxonomy_bases`.
	 * @since 5.2.4 Added `allow_random_redirects`.
	 */
	public static function register_sanitizers_jit() {

		if ( has_run( __METHOD__ ) ) return;

		$filters = [
			'advanced_query_protection'    => 'checkbox',
			'allow_random_redirects'       => 'checkbox',
			'alter_archive_query_type'     => 'alter_query_type',
			'alter_archive_query'          => 'checkbox',
			'alter_search_query_type'      => 'alter_query_type',
			'alter_search_query'           => 'checkbox',
			'author_noarchive'             => 'checkbox',
			'author_nofollow'              => 'checkbox',
			'author_noindex'               => 'checkbox',
			'auto_description_html_method' => 'auto_description_method',
			'auto_description'             => 'checkbox',
			'baidu_verification'           => 'verification_code',
			'bing_verification'            => 'verification_code',
			'breadcrumb_archive'           => 'checkbox_array',
			'breadcrumb_taxonomy'          => 'breadcrumb_taxonomy',
			'breadcrumb_use_meta_title'    => 'checkbox',
			'cache_sitemap'                => 'checkbox',
			'canonical_scheme'             => 'canonical_scheme',
			'date_noarchive'               => 'checkbox',
			'date_nofollow'                => 'checkbox',
			'date_noindex'                 => 'checkbox',
			'disabled_post_types'          => [ 'disabled_post_types', 'checkbox_array' ],
			'disabled_taxonomies'          => [ 'disabled_taxonomies', 'checkbox_array' ],
			'display_character_counter'    => 'checkbox',
			'display_list_edit_options'    => 'checkbox',
			'display_pixel_counter'        => 'checkbox',
			'display_seo_bar_metabox'      => 'checkbox',
			'display_seo_bar_tables'       => 'checkbox',
			'display_term_edit_options'    => 'checkbox',
			'display_user_edit_options'    => 'checkbox',
			'edit_proposed_values'         => 'checkbox',
			'excerpt_the_feed'             => 'checkbox',
			'facebook_author'              => 'facebook_profile_link',
			'facebook_publisher'           => 'facebook_profile_link',
			'facebook_tags'                => 'checkbox',
			'facebook_verification'        => 'verification_code',
			'fediverse_creator'            => 'fediverse_profile_handle',
			'fediverse_creator_url'        => 'fediverse_profile_url',
			'fediverse_site'               => 'fediverse_profile_handle',
			'fediverse_site_url'           => 'fediverse_profile_url',
			'google_verification'          => 'verification_code',
			'home_paged_noindex'           => 'checkbox',
			'home_title_location'          => 'title_location',
			'homepage_canonical'           => 'fully_qualified_url',
			'homepage_description'         => 'metadata_text',
			'homepage_noarchive'           => 'checkbox',
			'homepage_nofollow'            => 'checkbox',
			'homepage_noindex'             => 'checkbox',
			'homepage_og_description'      => 'metadata_text',
			'homepage_og_title'            => 'metadata_text',
			'homepage_redirect'            => 'fully_qualified_url',
			'homepage_social_image_id'     => 'absolute_integer',
			'homepage_social_image_url'    => 'fully_qualified_url',
			'homepage_tagline'             => 'checkbox',
			'homepage_title_tagline'       => 'metadata_text',
			'homepage_title'               => 'metadata_text',
			'homepage_twitter_card_type'   => 'homepage_twitter_card',
			'homepage_twitter_description' => 'metadata_text',
			'homepage_twitter_title'       => 'metadata_text',
			'index_the_feed'               => 'checkbox',
			'knowledge_facebook'           => 'fully_qualified_url',
			'knowledge_instagram'          => 'fully_qualified_url',
			'knowledge_linkedin'           => 'fully_qualified_url',
			'knowledge_logo_id'            => 'absolute_integer',
			'knowledge_logo_url'           => 'fully_qualified_url',
			'knowledge_logo'               => 'checkbox',
			'knowledge_name'               => 'metadata_text',
			'knowledge_output'             => 'checkbox',
			'knowledge_pinterest'          => 'fully_qualified_url',
			'knowledge_soundcloud'         => 'fully_qualified_url',
			'knowledge_tiktok'             => 'fully_qualified_url',
			'knowledge_tumblr'             => 'fully_qualified_url',
			'knowledge_twitter'            => 'fully_qualified_url',
			'knowledge_type'               => 'knowledge_type',
			'knowledge_youtube'            => 'fully_qualified_url',
			'ld_json_breadcrumbs'          => 'checkbox',
			'ld_json_enabled'              => 'checkbox',
			'ld_json_searchbox'            => 'checkbox',
			'max_image_preview'            => 'copyright_image_size',
			'max_snippet_length'           => 'copyright_content_length',
			'max_video_preview'            => 'copyright_content_length',
			'multi_og_image'               => 'checkbox',
			'oembed_remove_author'         => 'checkbox',
			'oembed_scripts'               => 'checkbox',
			'oembed_use_og_title'          => 'checkbox',
			'oembed_use_social_image'      => 'checkbox',
			'og_tags'                      => 'checkbox',
			'paged_noindex'                => 'checkbox',
			'pint_verification'            => 'verification_code',
			'post_modify_time'             => 'checkbox',
			'post_publish_time'            => 'checkbox',
			'prev_next_archives'           => 'checkbox',
			'prev_next_frontpage'          => 'checkbox',
			'prev_next_posts'              => 'checkbox',
			'pta'                          => 'pta_meta',
			'remove_taxonomy_bases'        => 'only_checked_array',
			'robotstxt_block_ai'           => 'checkbox',
			'robotstxt_block_seo'          => 'checkbox',
			'search_noarchive'             => 'checkbox',
			'search_nofollow'              => 'checkbox',
			'search_noindex'               => 'checkbox',
			'seo_bar_low_contrast'         => 'checkbox',
			'seo_bar_symbols'              => 'checkbox',
			'set_copyright_directives'     => 'checkbox',
			'shortlink_tag'                => 'checkbox',
			'site_noarchive'               => 'checkbox',
			'site_nofollow'                => 'checkbox',
			'site_noindex'                 => 'checkbox',
			'site_title'                   => 'metadata_text',
			'sitemap_color_accent'         => 'rgb_hex',
			'sitemap_color_main'           => 'rgb_hex',
			'sitemap_cron_prerender'       => 'checkbox',
			'sitemap_logo_id'              => 'absolute_integer',
			'sitemap_logo_url'             => 'fully_qualified_url',
			'sitemap_logo'                 => 'checkbox',
			'sitemap_query_limit'          => 'sitemap_query_limit',
			'sitemap_styles'               => 'checkbox',
			'sitemaps_modified'            => 'checkbox',
			'sitemaps_output'              => 'checkbox',
			'sitemaps_robots'              => 'checkbox',
			'social_image_fb_id'           => 'absolute_integer',
			'social_image_fb_url'          => 'fully_qualified_url',
			'social_title_rem_additions'   => 'checkbox',
			'source_the_feed'              => 'checkbox',
			'theme_color'                  => 'rgb_hex',
			'timestamps_format'            => 'checkbox',
			'title_location'               => 'title_location',
			'title_rem_additions'          => 'checkbox',
			'title_rem_prefixes'           => 'checkbox',
			'title_separator'              => 'title_separator',
			'title_strip_tags'             => 'checkbox',
			'twitter_card'                 => 'twitter_card',
			'twitter_creator'              => 'twitter_profile_handle',
			'twitter_site'                 => 'twitter_profile_handle',
			'twitter_tags'                 => 'checkbox',
			'yandex_verification'          => 'verification_code',

			// phpcs:disable WordPress.Arrays.MultipleStatementAlignment.LongIndexSpaceBeforeDoubleArrow -- it fine.
			Data\Plugin\Helper::get_robots_option_index( 'post_type', 'noarchive' ) => 'checkbox_array',
			Data\Plugin\Helper::get_robots_option_index( 'post_type', 'nofollow' )  => 'checkbox_array',
			Data\Plugin\Helper::get_robots_option_index( 'post_type', 'noindex' )   => 'checkbox_array',
			Data\Plugin\Helper::get_robots_option_index( 'taxonomy', 'noarchive' )  => 'checkbox_array',
			Data\Plugin\Helper::get_robots_option_index( 'taxonomy', 'nofollow' )   => 'checkbox_array',
			Data\Plugin\Helper::get_robots_option_index( 'taxonomy', 'noindex' )    => 'checkbox_array',
			// phpcs:enable WordPress.Arrays.MultipleStatementAlignment.LongIndexSpaceBeforeDoubleArrow
		];

		// Remit FETCH_CLASS_NAME opcode, which performs a function call to check if it's valid.
		$sanitizer_class = self::class;

		foreach ( $filters as &$callbacks ) {
			if ( \is_array( $callbacks ) ) {
				foreach ( $callbacks as &$cb )
					$cb = [ $sanitizer_class, $cb ];
			} else {
				$callbacks = [ $sanitizer_class, $callbacks ];
			}
		}

		self::register_sanitizers( $filters );
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return int A Boolean as a string (1 or 0) option value.
	 */
	public static function checkbox( $value ) {
		return Sanitize::boolean_integer( $value );
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value     An unsanitized value.
	 * @param mixed $old_value The last known value.
	 * @return string A valid query type alteration option value.
	 */
	public static function alter_query_type( $value, $old_value ) {

		switch ( $value ) {
			case 'in_query':
			case 'post_query':
				return $value;
		}

		return $old_value;
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value     An unsanitized value.
	 * @param mixed $old_value The last known value.
	 * @return string A valid description HTML method: `fast`, `accurate`, or `thorough`.
	 */
	public static function auto_description_method( $value, $old_value ) {

		switch ( $value ) {
			case 'fast':
			case 'accurate':
			case 'thorough':
				return $value;
		}

		return $old_value;
	}

	/**
	 * @since 5.0.0
	 * @since 5.2.0 Now actually extracts the content attribute from a pasted verification meta tag.
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string A sanitized verification code value.
	 */
	public static function verification_code( $value ) {

		// Extract the content if it hasn't already in JS.
		if ( str_contains( $value, '<' ) ) {
			preg_match(
				'/\bcontent=(?:([\'"])([^$]*?)\g{-2}|([^\s\/>]+))/i',
				$value,
				$matches,
			);

			// 3 = unquoted content, 2 = quoted content.
			$value = $matches[3] ?? $matches[2] ?? '';
		}

		return preg_replace( '/[^a-z\d_-]+/i', '', $value );
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value     An unsanitized value.
	 * @param mixed $old_value The last known value.
	 * @return string A valid canonical scheme option value.
	 */
	public static function canonical_scheme( $value, $old_value ) {

		switch ( $value ) {
			case 'automatic':
			case 'https':
			case 'http':
				return $value;
		}

		return $old_value;
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value     An unsanitized value.
	 * @return array A valid disabled post type setting.
	 */
	public static function disabled_post_types( $value ) {

		if ( empty( $value ) || ! \is_array( $value ) )
			return [];

		foreach ( Post_Type::get_all_forced_supported() as $forced )
			unset( $value[ $forced ] );

		return $value;
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return array A valid disabled post type setting.
	 */
	public static function disabled_taxonomies( $value ) {

		if ( empty( $value ) || ! \is_array( $value ) )
			return [];

		foreach ( Taxonomy::get_all_forced_supported() as $forced )
			unset( $value[ $forced ] );

		return $value;
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return int[] An array of Boolean as a string (1 or 0).
	 */
	public static function checkbox_array( $value ) {

		if ( empty( $value ) || ! \is_array( $value ) )
			return [];

		foreach ( $value as &$val )
			$val = Sanitize::boolean_integer( $val );

		return $value;
	}

	/**
	 * Normalizes checkbox values and keeps only checked entries.
	 *
	 * @since 5.2.2
	 *
	 * @param mixed $value An unsanitized checkbox map.
	 * @return int[] Selected entries, each set to 1.
	 */
	public static function only_checked_array( $value ) {
		return array_filter( self::checkbox_array( $value ) );
	}

	/**
	 * @since 5.2.0
	 * @example $value `[ 'post' => 'category', 'page' => '-1' ]`
	 *
	 * @param mixed $value An unsanitized value.
	 * @return array<string,string> {
	 *     The taxonomy crumb settings, keyed by post type name.
	 *
	 *     @type string {$post_type} A taxonomy name, or `-1` to exclude the taxonomy crumb.
	 *                               Empty uses the post type's first public hierarchical taxonomy.
	 * }
	 */
	public static function breadcrumb_taxonomy( $value ) {

		if ( empty( $value ) || ! \is_array( $value ) )
			return [];

		// Do NOT test for post type or taxonomy existence -- it might be registered too late (incorrectly).
		foreach ( $value as &$taxonomy )
			$taxonomy = \is_scalar( $taxonomy ) ? (string) $taxonomy : '';

		return $value;
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string The sanitized Facebook profile URL.
	 */
	public static function facebook_profile_link( $value ) {
		return Sanitize::facebook_profile_link( $value );
	}

	/**
	 * @since 5.2.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string A sanitized Fediverse profile handle.
	 */
	public static function fediverse_profile_handle( $value ) {
		return Sanitize::fediverse_profile_handle( $value );
	}

	/**
	 * @since 5.2.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string A sanitized Fediverse profile URL.
	 */
	public static function fediverse_profile_url( $value ) {
		return Sanitize::fediverse_profile_url( $value );
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value     An unsanitized value.
	 * @param mixed $old_value The last known value.
	 * @return string Either left or right.
	 */
	public static function title_location( $value, $old_value ) {

		switch ( $value ) {
			case 'left':
			case 'right':
				return $value;
		}

		return $old_value;
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string A sanitized single line of metadata text.
	 */
	public static function metadata_text( $value ) {
		return Sanitize::metadata_content( $value );
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return int An absolute integer.
	 */
	public static function absolute_integer( $value ) {
		return \absint( $value );
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string A fully qualified sanitized URL that matches the current scheme if current domain.
	 */
	public static function fully_qualified_url( $value ) {
		return Sanitize::fully_qualified_url( $value );
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value     An unsanitized value.
	 * @param mixed $old_value The last known value.
	 * @return string A valid knowledge type option value.
	 */
	public static function knowledge_type( $value, $old_value ) {

		switch ( $value ) {
			case 'person':
			case 'organization':
				return $value;
		}

		return $old_value;
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value     An unsanitized value.
	 * @param mixed $old_value The last known value.
	 * @return string A valid copyright image size option value.
	 */
	public static function copyright_image_size( $value, $old_value ) {

		switch ( $value ) {
			case 'none':
			case 'standard':
			case 'large':
				return $value;
		}

		return $old_value;
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return int A valid copyright content length option value.
	 */
	public static function copyright_content_length( $value ) {
		// At least -1, at most 600.
		return max( -1, min( 600, (int) $value ) );
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string A sanitized hexadecimal color.
	 */
	public static function rgb_hex( $value ) {
		return Sanitize::rgb_hex( $value );
	}

	/**
	 * @since 5.0.0
	 * @since 5.2.0 An empty value now falls back to the default option.
	 *
	 * @param mixed  $value      An unsanitized value.
	 * @param mixed  $old_value  The last known value.
	 * @param string $sub_option The option name.
	 * @return int A valid sitemap query limit.
	 */
	public static function sitemap_query_limit( $value, $old_value, $sub_option ) {
		// At least 1, at most 50000.
		return max(
			1,
			min(
				50000,
				\absint( $value ) ?: Data\Plugin\Setup::get_default_option( $sub_option ),
			),
		);
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string An integer as string.
	 */
	public static function numeric_string( $value ) {
		return Sanitize::numeric_string( $value );
	}

	/**
	 * @since 5.0.0
	 *
	 * @param mixed $value     An unsanitized value.
	 * @param mixed $old_value The last known value.
	 * @return string A valid title separator.
	 */
	public static function title_separator( $value, $old_value ) {

		if ( \array_key_exists( $value, Meta\Title\Utils::get_separator_list() ) )
			return $value;

		return $old_value;
	}

	/**
	 * @since 5.0.0
	 * @since 5.2.0 Now uses Sanitize::twitter_card(). An empty or unknown value selects the default.
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string A supported Twitter card type, or an empty string for the default.
	 */
	public static function homepage_twitter_card( $value ) {
		return Sanitize::twitter_card( $value );
	}

	/**
	 * @since 5.0.0
	 * @since 5.2.0 Now keeps the previous card when it is still supported, and otherwise uses the first supported card.
	 *
	 * @param mixed $value     An unsanitized value.
	 * @param mixed $old_value The last known value.
	 * @return string A supported Twitter card type.
	 */
	public static function twitter_card( $value, $old_value ) {
		return Sanitize::twitter_card( $value )
			?: Sanitize::twitter_card( $old_value )
			?: array_first( Meta\Twitter::get_supported_cards() );
	}

	/**
	 * @since 5.0.0
	 * @link <https://help.twitter.com/en/managing-your-account/change-x-handle>
	 *
	 * @param mixed $value An unsanitized value.
	 * @return string A sanitized Twitter/X profile handle.
	 */
	public static function twitter_profile_handle( $value ) {
		return Sanitize::twitter_profile_handle( $value );
	}

	/**
	 * @since 5.0.0
	 * @since 5.2.0 Now stores the canonical URL fully qualified.
	 *
	 * @param mixed $value An unsanitized value.
	 * @return array[] The sanitized post type archive meta.
	 */
	public static function pta_meta( $value ) {

		if ( empty( $value ) )
			return [];

		// Do NOT test for post type's existence -- it might be registered too late (incorrectly).
		// If the metadata yields empty -- do not unset key! It'll override "defaults" that way.
		foreach ( $value as &$meta ) {
			foreach ( $meta as $key => &$val ) {
				switch ( $key ) {
					case 'doctitle':
					case 'og_title':
					case 'tw_title':
					case 'description':
					case 'og_description':
					case 'tw_description':
						$val = Sanitize::metadata_content( $val );
						break;

					case 'title_no_blog_name':
						$val = Sanitize::boolean_integer( $val );
						break;

					case 'tw_card_type':
						$val = Sanitize::twitter_card( $val );
						break;

					case 'social_image_url':
						$val = \sanitize_url( $val, [ 'https', 'http' ] );
						break;

					case 'social_image_id':
						// Bound to social_image_url.
						$val = $meta['social_image_url'] ? \absint( $val ) : 0;
						break;

					case 'canonical':
						$val = self::fully_qualified_url( $val );
						break;

					case 'noindex':
					case 'nofollow':
					case 'noarchive':
						$val = Sanitize::qubit( $val );
						break;

					case 'redirect':
						$val = Sanitize::redirect_url( $val );
						break;

					default:
						unset( $meta[ $key ] );
				}
			}
		}

		return $value;
	}
}
