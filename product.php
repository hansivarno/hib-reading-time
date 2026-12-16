<?php
/**
 * HIB Reading Time settings and behavior.
 *
 * @package HIB_Essentials
 */

namespace HIB\Essentials\HibReadingTime;

defined( 'ABSPATH' ) || exit;

/**
 * Describe settings, validation rules, and translated defaults.
 *
 * @return array Field definitions keyed by setting name.
 */
function fields(): array {
	$display = __( 'Automatic placement', 'hib-reading-time' );
	$reading = __( 'Reading estimate', 'hib-reading-time' );
	$bar     = __( 'Progress bar', 'hib-reading-time' );
	return array(
		'position'        => array(
			'type'       => 'select',
			'group'      => $display,
			'admin_only' => true,
			'default'    => 'before',
			'label'      => __( 'Placement', 'hib-reading-time' ),
			'options'    => array(
				'before' => __( 'Before content', 'hib-reading-time' ),
				'after'  => __( 'After content', 'hib-reading-time' ),
				'manual' => __( 'Block or shortcode only', 'hib-reading-time' ),
			),
		),
		'post_types'      => array(
			'type'       => 'post_types',
			'group'      => $display,
			'admin_only' => true,
			'default'    => array( 'post' ),
			'label'      => __( 'Display automatically on', 'hib-reading-time' ),
		),
		'exclude'         => array(
			'type'       => 'ids',
			'group'      => $display,
			'admin_only' => true,
			'default'    => '',
			'label'      => __( 'Exclude post and page IDs', 'hib-reading-time' ),
		),
		'wpm'             => array(
			'type'    => 'number',
			'group'   => $reading,
			'min'     => 40,
			'max'     => 1200,
			'step'    => 1,
			'default' => 225,
			'label'   => __( 'Words per minute', 'hib-reading-time' ),
		),
		'image_seconds'   => array(
			'type'    => 'number',
			'group'   => $reading,
			'min'     => 0,
			'max'     => 120,
			'step'    => 1,
			'default' => 0,
			'label'   => __( 'Seconds per image', 'hib-reading-time' ),
			'help'    => __( 'Use 0 to count only words.', 'hib-reading-time' ),
		),
		'words'           => array(
			'type'    => 'checkbox',
			'group'   => $reading,
			'default' => false,
			'label'   => __( 'Include word count', 'hib-reading-time' ),
		),
		'remaining'       => array(
			'type'    => 'checkbox',
			'group'   => $reading,
			'default' => false,
			'label'   => __( 'Show remaining reading time', 'hib-reading-time' ),
		),
		'label'           => array(
			'type'    => 'text',
			'group'   => $reading,
			'default' => '',
			'label'   => __( 'Reading time label', 'hib-reading-time' ),
			'help'    => __( 'Leave blank for “5 min read” or write “About {minutes}” for a localized number and unit. Use {n} for the number alone.', 'hib-reading-time' ),
		),
		'remaining_label' => array(
			'type'    => 'text',
			'group'   => $reading,
			'default' => '',
			'label'   => __( 'Remaining time label', 'hib-reading-time' ),
			'help'    => __( 'The default is “{minutes} remaining”.', 'hib-reading-time' ),
		),
		'progress'        => array(
			'type'    => 'select',
			'group'   => $bar,
			'label'   => __( 'Bar position', 'hib-reading-time' ),
			'default' => 'top',
			'options' => array(
				'top'    => __( 'Top', 'hib-reading-time' ),
				'bottom' => __( 'Bottom', 'hib-reading-time' ),
				'none'   => __( 'No bar', 'hib-reading-time' ),
			),
			'help'    => __( 'The bar follows the article. Only the first bar on each edge is displayed.', 'hib-reading-time' ),
		),
		'thickness'       => array(
			'type'    => 'number',
			'group'   => $bar,
			'min'     => 1,
			'max'     => 24,
			'step'    => 1,
			'default' => 4,
			'label'   => __( 'Thickness (px)', 'hib-reading-time' ),
		),
		'color'           => array(
			'type'    => 'color',
			'group'   => $bar,
			'default' => '#16685f',
			'label'   => __( 'Progress color', 'hib-reading-time' ),
		),
		'gradient'        => array(
			'type'    => 'checkbox',
			'group'   => $bar,
			'default' => false,
			'label'   => __( 'Use a gradient', 'hib-reading-time' ),
		),
		'end_color'       => array(
			'type'    => 'color',
			'group'   => $bar,
			'default' => '#e9c46a',
			'label'   => __( 'Gradient end', 'hib-reading-time' ),
		),
	);
}

/**
 * Insert the estimate after blocks, shortcodes, and modification dates are rendered.
 */
function boot(): void {
	add_filter( 'the_content', __NAMESPACE__ . '\insert_estimate', 19 );
}

/**
 * Skip automatic insertion when a manual estimate is already present.
 *
 * @param string $content Rendered article content.
 *
 * @return string Filtered content with an optional reading estimate.
 */
function insert_estimate( string $content ): string {
	if ( is_admin() || is_feed() || ! is_singular() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ||
		post_password_required() || str_contains( $content, 'class="hibrt' ) || has_block( 'hib/reading-time' ) ||
		has_shortcode( (string) get_post_field( 'post_content', get_the_ID() ), 'hib_reading_time' ) ) {
		return $content;
	}
	$s = settings();
	if ( 'manual' === $s['position'] || ! in_array( get_post_type(), $s['post_types'], true ) ) {
		return $content;
	}
	$html = render( $s, false, $content );
	if ( '' === $html ) {
		return $content;
	}
	enqueue_assets();
	return 'before' === $s['position'] ? $html . $content : $content . $html;
}

/**
 * Estimate visible content before browser refinement using the active theme.
 *
 * @param string $content Article markup.
 *
 * @return array Counts of words and images, in that order.
 */
function count_content( string $content ): array {
	$content = strip_shortcodes( $content );
	$images  = 0;
	if ( class_exists( '\DOMDocument' ) && '' !== trim( $content ) ) {
		$document = new \DOMDocument();
		$document->loadHTML( '<!doctype html><html><head><meta charset="utf-8"></head><body>' . $content . '</body></html>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET );
		$xpath = new \DOMXPath( $document );
		// Avoid visiting every paragraph in PHP. Discard structural exclusions first.
		$ignored = '//body//*[self::script or self::style or self::noscript or self::template or self::svg or self::nav or self::aside or self::footer or self::form or self::button or @hidden or @aria-hidden="true" or @role="navigation"]';
		foreach ( $xpath->query( $ignored ) as $node ) {
			$node->remove();
		}
		foreach ( $xpath->query( '//body//*[@class or @style]' ) as $node ) {
			$style = strtolower( preg_replace( '/\s+/', '', $node->getAttribute( 'style' ) ) );
			if ( str_contains( $style, 'display:none' ) || str_contains( $style, 'visibility:hidden' ) ||
				preg_match( '/\b(?:hiblu|hibct|hibrt|screen-reader-text|wp-block-navigation|comments-area)\b/', $node->getAttribute( 'class' ) ) ) {
				$node->remove();
			}
		}
		$images  = $xpath->query( '//body//img' )->length;
		$content = (string) $document->saveHTML();
	} else {
		$images = preg_match_all( '/<img\b/i', $content );
	}
	$content = preg_replace( '#</?(?:p|h[1-6]|div|ul|ol|li|br|tr|td|th|section|figure|figcaption|blockquote|pre)\b[^>]*>#i', ' ', $content );
	$text    = html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$words   = preg_match_all( '/[\p{L}\p{N}]+(?:[’\'-][\p{L}\p{N}]+)*/u', $text );
	return array( (int) $words, (int) $images );
}

/**
 * Substitute the number and localized minute unit in a reading label.
 *
 * @param string $template User-defined label format.
 * @param int    $minutes  Estimated number of minutes.
 * @param array  $labels   Translated unit names.
 *
 * @return string Plain text label.
 */
function time_label( string $template, int $minutes, array $labels ): string {
	$unit = 1 === $minutes ? $labels['minute'] : $labels['minutes'];
	$text = str_replace( '{n}', (string) $minutes, $unit );
	return strtr(
		$template,
		array(
			'{n}'       => (string) $minutes,
			'{minutes}' => $text,
		)
	);
}

/**
 * Prepare initial estimates and localized labels for progress updates.
 *
 * @param array  $s       Normalized settings.
 * @param bool   $preview Whether this is an editor or settings preview.
 * @param string $content Rendered inner blocks or article content.
 *
 * @return string HTML for the current context.
 */
function render( array $s, bool $preview = false, string $content = '' ): string {
	if ( ! $preview && ( ! get_the_ID() || post_password_required() || in_array( get_the_ID(), wp_parse_id_list( $s['exclude'] ), true ) ) ) {
		return '';
	}
	[ $words, $images ] = $preview ? array( 870, 3 ) : count_content( '' !== $content ? $content : (string) get_post_field( 'post_content', get_the_ID(), 'raw' ) );
	$mins               = max( 1, (int) ceil( $words / $s['wpm'] + $images * $s['image_seconds'] / 60 ) );
	$labels             = array(
		'minute'  => __( '{n} minute', 'hib-reading-time' ),
		'minutes' => __( '{n} minutes', 'hib-reading-time' ),
		'word'    => __( '{n} word', 'hib-reading-time' ),
		'words'   => __( '{n} words', 'hib-reading-time' ),
		'full'    => '' !== $s['label'] ? $s['label'] : __( '{n} min read', 'hib-reading-time' ),
		'left'    => '' !== $s['remaining_label'] ? $s['remaining_label'] : __( '{minutes} remaining', 'hib-reading-time' ),
	);
	$style              = '--hibrt-color:' . sanitize_hex_color( $s['color'] ) . ';--hibrt-end:' . sanitize_hex_color( $s['gradient'] ? $s['end_color'] : $s['color'] ) . ';--hibrt-height:' . (int) $s['thickness'] . 'px;';
	$remaining          = $preview ? (int) ceil( $mins * .4 ) : $mins;
	ob_start();
	?>
	<span class="hibrt<?php echo $preview ? ' hibrt-preview' : ''; ?>" data-labels="<?php echo esc_attr( wp_json_encode( $labels ) ); ?>" data-wpm="<?php echo (int) $s['wpm']; ?>" data-seconds="<?php echo (int) $s['image_seconds']; ?>">
		<svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.5"/><path d="M12 6v6l4 2"/></svg>
		<span class="hibrt-total"><?php echo esc_html( time_label( $labels['full'], $mins, $labels ) ); ?></span>
		<?php
		if ( $s['words'] ) :
			?>
			<span class="hibrt-count"><?php echo esc_html( str_replace( '{n}', (string) $words, 1 === $words ? $labels['word'] : $labels['words'] ) ); ?></span><?php endif; ?>
		<?php
		if ( $s['remaining'] ) :
			?>
			<span class="hibrt-left"><?php echo esc_html( time_label( $labels['left'], $remaining, $labels ) ); ?></span><?php endif; ?>
		<?php
		if ( 'none' !== $s['progress'] ) :
			?>
			<span class="hibrt-bar" data-edge="<?php echo esc_attr( $s['progress'] ); ?>" style="<?php echo esc_attr( $style ); ?>" aria-hidden="true"></span><?php endif; ?>
	</span>
	<?php
	return ob_get_clean();
}
