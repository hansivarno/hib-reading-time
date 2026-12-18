<?php
/**
 * Plugin Name: HIB Reading Time
 * Plugin URI: https://www.hansivar.no/hib-reading-time.html
 * Description: Show estimated reading time, word count, and a reading progress bar. Adjust reading speed and allow extra time for images.
 * Version: 1.0.2
 * Author: Hans Ivar Bendiksen
 * Author URI: https://www.hansivar.no/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hib-reading-time
 * Domain Path: /languages
 * Requires PHP: 8.1
 * Requires at least: 6.6
 *
 * @package HIB_Essentials
 */

namespace HIB\Essentials\HibReadingTime;

defined( 'ABSPATH' ) || exit;

const SLUG        = 'hib-reading-time';
const TITLE       = 'HIB Reading Time';
const VERSION     = '1.0.2';
const DIR         = __DIR__ . '/';
const OPTION      = 'hib_reading_time_options';
const BLOCK       = 'hib/reading-time';
const TAG         = 'hib_reading_time';
const PRODUCT_URL = 'https://www.hansivar.no/hib-reading-time.html';
define( __NAMESPACE__ . '\URL', plugin_dir_url( __FILE__ ) );

require_once DIR . 'product.php';


/**
 * Validate a field against its declared type and limits.
 *
 * @param array $f Field definition.
 * @param mixed $raw Submitted value.
 * @return mixed Clean value or field default.
 */
function field_value( array $f, mixed $raw ): mixed {
	$def = $f['default'];
	$v   = is_scalar( $raw ) ? (string) $raw : '';
	switch ( $f['type'] ) {
		case 'checkbox':
			return filter_var( $v, FILTER_VALIDATE_BOOLEAN );
		case 'number':
			return is_numeric( $v ) && is_finite( (float) $v )
				? max( $f['min'] ?? -10000000, min( $f['max'] ?? 10000000, $v + 0 ) ) : $def;
		case 'color':
			$color = sanitize_hex_color( $v );
			return $color ? $color : $def;
		case 'media':
			return absint( $v );
		case 'ids':
			return implode( ',', array_filter( wp_parse_id_list( $v ) ) );
		case 'post_types':
			return array_values(
				array_intersect(
					(array) get_post_types( array( 'show_ui' => true ) ),
					is_array( $raw ) ? array_filter( $raw, 'is_string' ) : explode( ',', $v )
				)
			);
		case 'url':
			return esc_url_raw( $v, array( 'https', 'http' ) );
		case 'select':
			return array_key_exists( $v, $f['options'] ) ? $v : $def;
		case 'textarea':
			return ! empty( $f['literal'] ) ? wp_check_invalid_utf8( substr( str_replace( "\0", '', $v ), 0, 100000 ), true ) : sanitize_textarea_field( $v );
		case 'time':
		case 'date':
		case 'datetime-local':
			$fmt = array(
				'date'           => 'Y-m-d',
				'time'           => 'H:i',
				'datetime-local' => 'Y-m-d\TH:i',
			)[ $f['type'] ];
			if ( '' === $v || str_contains( $v, "\0" ) ) {
				return '';
			}
			$dt = \DateTimeImmutable::createFromFormat( '!' . $fmt, $v, wp_timezone() );
			return $dt && $dt->format( $fmt ) === $v ? $v : $def;
		default:
			return sanitize_text_field( $v );
	}
}

/**
 * Project input onto known fields and apply product-specific validation.
 *
 * @param array $input Candidate settings.
 * @param bool  $submitted Whether omitted checkboxes should be cleared.
 * @return array Validated settings.
 */
function normalized( array $input, bool $submitted = false ): array {
	$result = array();
	foreach ( fields() as $key => $field ) {
		$fallback = $field['default'];
		if ( $submitted && empty( $field['block_only'] ) ) {
			if ( 'checkbox' === $field['type'] ) {
				$fallback = false;
			} elseif ( 'post_types' === $field['type'] ) {
				$fallback = array();
			}
		}
		$result[ $key ] = array_key_exists( $key, $input ) ? field_value( $field, $input[ $key ] ) : $fallback;
	}
	return function_exists( __NAMESPACE__ . '\sanitize_settings' ) ? sanitize_settings( $result ) : $result;
}

/**
 * Load stored values with defaults for newly introduced fields.
 *
 * @return array Current settings.
 */
function settings(): array {
	return normalized( (array) get_option( OPTION, array() ) );
}

/**
 * Exclude administrative settings from block and shortcode overrides.
 *
 * @return array Public field definitions.
 */
function public_fields(): array {
	return array_filter( fields(), static fn( $f ) => empty( $f['admin_only'] ) );
}

/**
 * Apply a selected design and validate per-instance overrides.
 *
 * @param array $attrs Block or shortcode attributes.
 * @return array Effective settings.
 */
function config( array $attrs = array() ): array {
	$attrs = array_intersect_key( $attrs, public_fields() );
	$base  = settings();
	if ( isset( $attrs['design'] ) && is_string( $attrs['design'] ) && function_exists( __NAMESPACE__ . '\presets' ) && ( $base['design'] ?? null ) !== $attrs['design'] ) {
		$base = array_replace( $base, presets()[ $attrs['design'] ] ?? array() );
	}
	return normalized( array_replace( $base, $attrs ) );
}

/**
 * Load the resources needed to display the component.
 */
function enqueue_assets(): void {
	if ( function_exists( __NAMESPACE__ . '\extra_assets' ) ) {
		extra_assets();
	}
	if ( is_file( DIR . 'front.css' ) ) {
		wp_enqueue_style( SLUG, URL . 'front.css', array(), VERSION );
	}
	if ( is_file( DIR . 'front.js' ) ) {
		$placement = is_admin() ? true : array(
			'in_footer' => true,
			'strategy'  => 'defer',
		);
		wp_enqueue_script( SLUG, URL . 'front.js', array(), VERSION, $placement );
	}
}

/**
 * Render a dynamic block or shortcode.
 *
 * @param array|string $attrs Block or shortcode attributes.
 * @param string|null  $content Nested content when provided.
 * @return string Rendered markup.
 */
function show_item( $attrs, $content = '' ): string {
	$html = render( config( (array) $attrs ), defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' ), (string) $content );
	if ( '' !== $html ) {
		enqueue_assets();
	}
	return $html;
}

/**
 * Register translation fallback and optional placement controls.
 */
function register_features(): void {
	// Prefer core language packs and keep the bundled Bokmål catalog available offline.
	global $wp_textdomain_registry;
	$wp_textdomain_registry->set_custom_path( SLUG, DIR . 'languages' );
	if ( ! BLOCK ) {
		return;
	}
	add_shortcode( TAG, __NAMESPACE__ . '\show_item' );
	$types  = array(
		'media'      => 'number',
		'number'     => 'number',
		'checkbox'   => 'boolean',
		'post_types' => 'array',
	);
	$schema = array();
	foreach ( public_fields() as $key => $field ) {
		$schema[ $key ] = array( 'type' => $types[ $field['type'] ] ?? 'string' );
	}
	$editor = SLUG . '-editor';
	wp_register_script( $editor, URL . 'editor.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-i18n', 'wp-server-side-render', 'wp-dom-ready' ), VERSION, true );
	register_block_type(
		BLOCK,
		array(
			'api_version'           => 3,
			'title'                 => TITLE,
			'category'              => 'widgets',
			'attributes'            => $schema,
			'editor_script_handles' => array( $editor ),
			'render_callback'       => __NAMESPACE__ . '\show_item',
			'supports'              => array( 'html' => false ),
		)
	);
	add_action(
		'enqueue_block_editor_assets',
		static function () use ( $editor ) {
			$data = array(
				'name'     => BLOCK,
				'title'    => TITLE,
				'fields'   => public_fields(),
				'icon'     => URL . 'icon.svg',
				'defaults' => array_intersect_key( settings(), public_fields() ),
				'presets'  => function_exists( __NAMESPACE__ . '\presets' ) ? presets() : array(),
				'choose'   => __( 'Choose image', 'hib-reading-time' ),
				'remove'   => __( 'Remove', 'hib-reading-time' ),
				'hint'     => __( 'Adjust the block in the settings sidebar.', 'hib-reading-time' ),
			);
			wp_add_inline_script( $editor, 'window.hibeBlocks=window.hibeBlocks||{};window.hibeBlocks["hib-reading-time"]=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		}
	);
	// The block canvas can be a separate document from the editor interface.
	add_action(
		'enqueue_block_assets',
		static function () {
			if ( ! is_admin() ) {
				return;
			}
			if ( is_file( DIR . 'front.css' ) ) {
				wp_enqueue_style( SLUG, URL . 'front.css', array(), VERSION );
			}
			if ( in_array( SLUG, array( 'hib-before-after', 'hib-countdown', 'hib-open-hours', 'hib-last-updated' ), true ) ) {
				wp_enqueue_script( SLUG, URL . 'front.js', array(), VERSION, true );
			}
		}
	);
	add_action(
		'wp_enqueue_scripts',
		static function () {
			$post = get_post();
			if ( is_singular() && $post && ( has_block( BLOCK, $post ) || has_shortcode( $post->post_content, TAG ) ) ) {
				enqueue_assets();
			}
		}
	);
}
add_action( 'init', __NAMESPACE__ . '\register_features', 5 );
if ( function_exists( __NAMESPACE__ . '\boot' ) ) {
	add_action( 'plugins_loaded', __NAMESPACE__ . '\boot' );
}
if ( is_admin() ) {
	require_once DIR . 'panel.php';
}
