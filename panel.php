<?php
/**
 * Settings, live preview, and administrator preferences.
 *
 * @package HIB_Essentials
 */

namespace HIB\Essentials\HibReadingTime;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/sharing.php';

add_action(
	'admin_menu',
	static function () {
		global $menu;
		if ( ! in_array( 'hib-tools', array_column( (array) $menu, 2 ), true ) ) {
			add_menu_page( 'HIB Tools', 'HIB Tools', 'manage_options', 'hib-tools', __NAMESPACE__ . '\panel', 'dashicons-admin-tools', 25 );
			add_action( 'load-toplevel_page_hib-tools', __NAMESPACE__ . '\panel_assets' );
		}
		$hook = add_submenu_page( 'hib-tools', TITLE, substr( TITLE, 4 ), 'manage_options', SLUG, __NAMESPACE__ . '\panel' );
		if ( $hook ) {
			add_action( 'load-' . $hook, __NAMESPACE__ . '\panel_assets' );
		}
	},
	30
);

/**
 * Attach resources only to this plugin’s settings screen.
 */
function panel_assets(): void {
	add_action(
		'admin_enqueue_scripts',
		static function () {
			if ( in_array( 'media', array_column( fields(), 'type' ), true ) ) {
				wp_enqueue_media();
			}
			enqueue_assets();
			wp_enqueue_style( SLUG . '-panel', URL . 'panel.css', array(), VERSION );
			wp_enqueue_script( SLUG . '-panel', URL . 'panel.js', array(), VERSION, true );
			$data = array(
				'action'  => SLUG . '_preview',
				'initial' => render( settings(), true ),
				'presets' => function_exists( __NAMESPACE__ . '\presets' ) ? presets() : array(),
				'error'   => __( 'Preview unavailable. Check your values and try again.', 'hib-reading-time' ),
				'reset'   => __( 'Restore the original settings?', 'hib-reading-time' ),
			);
			wp_add_inline_script( SLUG . '-panel', 'window.hibePanel=' . wp_json_encode( $data, JSON_HEX_TAG ) . ';', 'before' );
			if ( is_file( DIR . 'admin.css' ) ) {
				wp_enqueue_style( SLUG . '-admin', URL . 'admin.css', array(), VERSION );
			}
			if ( is_file( DIR . 'admin.js' ) ) {
				wp_enqueue_script( SLUG . '-admin', URL . 'admin.js', array( SLUG . '-panel' ), VERSION, true );
			}
		}
	);
}

/**
 * Validate the request and either return a preview or persist settings.
 *
 * @param bool $preview Return preview markup without writing to the database.
 */
function handle_panel( bool $preview ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html( __( 'Access denied.', 'hib-reading-time' ) ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( SLUG . '_settings' );
	// Apply the same type-specific sanitizer to AJAX previews and form saves.
	$sanitize = static fn( $input ) => normalized( (array) $input, true );
	add_filter( 'sanitize_option_' . OPTION, $sanitize );
	$values   = isset( $_POST['settings'] ) && is_array( $_POST['settings'] )
		? sanitize_option( OPTION, wp_unslash( $_POST['settings'] ) )
		: normalized( array(), true );
	remove_filter( 'sanitize_option_' . OPTION, $sanitize );
	if ( $preview ) {
		wp_send_json_success( render( $values, true ) );
		return;
	}
	$reset = isset( $_POST['reset_settings'] );
	if ( $reset ) {
		delete_option( OPTION );
	} else {
		update_option( OPTION, $values, false );
	}
	$prefs = (array) get_option( OPTION . '_preferences', array() );
	$keys  = array( 'dark', 'purge' );
	foreach ( $keys as $key ) {
		$prefs[ $key ] = isset( $_POST['preferences'][ $key ] );
	}
	update_option( OPTION . '_preferences', $prefs, false );
	$result = $reset ? 'reset' : 'saved';
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'   => SLUG,
				'result' => $result,
				'notice' => wp_create_nonce( SLUG . '_' . $result ),
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

add_action(
	'admin_post_' . SLUG . '_save',
	static function () {
		handle_panel( false );
	}
);

add_action(
	'wp_ajax_' . SLUG . '_preview',
	static function () {
		handle_panel( true );
	}
);

/**
 * Print a labeled control for a declared field.
 *
 * @param string $key Setting identifier.
 * @param array  $field Field definition.
 * @param mixed  $value Current value.
 * @param string $prefix Form field group.
 */
function control( string $key, array $field, $value, string $prefix = 'settings' ): void {
	$type       = $field['type'];
	$id         = SLUG . '-' . $key;
	$name       = $prefix . '[' . $key . ']';
	$label      = $field['label'];
	$help       = $field['help'] ?? '';
	$attributes = static function () use ( $id, $name, $help, $field ) {
		echo ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"';
		if ( $help ) {
			echo ' aria-describedby="' . esc_attr( $id ) . '-help"';
		}
		foreach ( array( 'min', 'max', 'step', 'placeholder' ) as $attribute ) {
			if ( isset( $field[ $attribute ] ) ) {
				echo ' ' . esc_attr( $attribute ) . '="' . esc_attr( $field[ $attribute ] ) . '"';
			}
		}
	};
	echo '<div class="hibe-field hibe-' . esc_attr( $type ) . '" data-field="' . esc_attr( $key ) . '">';
	if ( 'post_types' === $type ) {
		echo '<fieldset><legend>' . esc_html( $label ) . '</legend>';
		$options = $field['options'] ?? wp_list_pluck(
			get_post_types(
				array(
					'public'  => true,
					'show_ui' => true,
				),
				'objects'
			),
			'label'
		);
		unset( $options['attachment'] );
		foreach ( $options as $slug => $title ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $slug ) . '" ' . checked( in_array( $slug, (array) $value, true ), true, false ) . '> ' . esc_html( $title ) . '</label> ';
		}
		echo '</fieldset>';
	} elseif ( 'checkbox' === $type ) {
		echo '<label><input type="checkbox"';
		$attributes();
		echo ' value="1" ' . checked( $value, true, false ) . '> ' . esc_html( $label ) . '</label>';
	} else {
		echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		if ( 'select' === $type ) {
			echo '<select';
			$attributes();
			echo '>';
			foreach ( $field['options'] as $v => $title ) {
				echo '<option value="' . esc_attr( $v ) . '" ' . selected( $value, $v, false ) . '>' . esc_html( $title ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $type ) {
			echo '<textarea rows="4"';
			$attributes();
			echo '>' . esc_textarea( $value ) . '</textarea>';
		} elseif ( 'media' === $type ) {
			echo '<input type="number" min="0"';
			$attributes();
			echo ' value="' . absint( $value ) . '"><button class="hibe-choose" type="button">' . esc_html( __( 'Choose image', 'hib-reading-time' ) ) . '</button>';
			echo '<span class="hibe-thumbnail">' . wp_get_attachment_image( absint( $value ), 'thumbnail' ) . '</span>';
		} else {
			echo '<input type="' . esc_attr( 'ids' === $type ? 'text' : $type ) . '"';
			$attributes();
			echo ' value="' . esc_attr( $value ) . '">';
		}
	}
	if ( $help ) {
		echo '<small id="' . esc_attr( $id ) . '-help">' . esc_html( $help ) . '</small>';
	}
	echo '</div>';
}

/**
 * Render the plugin’s settings and live preview form.
 */
function panel(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s      = settings();
	$prefs  = (array) get_option( OPTION . '_preferences', array() );
	$groups = array();
	foreach ( fields() as $key => $field ) {
		if ( empty( $field['block_only'] ) ) {
			$groups[ $field['group'] ?? __( 'Settings', 'hib-reading-time' ) ][ $key ] = $field;
		}
	}
	$language = 'nb_NO' === get_user_locale() ? 'no/' : '';
	$result   = isset( $_GET['result'] ) && is_string( $_GET['result'] ) ? sanitize_key( wp_unslash( $_GET['result'] ) ) : '';
	$notice   = isset( $_GET['notice'] ) && is_string( $_GET['notice'] ) ? sanitize_text_field( wp_unslash( $_GET['notice'] ) ) : '';
	?>
	<div class="wrap hibe-panel" data-theme="<?php echo empty( $prefs['dark'] ) ? 'light' : 'dark'; ?>">
		<h1 class="hibe-brand"><img src="<?php echo esc_url( URL . 'icon.svg' ); ?>" width="64" height="64" alt="">
			<span><?php echo esc_html( TITLE ); ?></span><small>v<?php echo esc_html( VERSION ); ?></small></h1>
		<?php if ( in_array( $result, array( 'saved', 'reset' ), true ) && wp_verify_nonce( $notice, SLUG . '_' . $result ) ) : ?>
			<p class="hibe-message" role="status"><?php echo esc_html( 'reset' === $result ? __( 'Original settings restored.', 'hib-reading-time' ) : __( 'Settings saved.', 'hib-reading-time' ) ); ?></p>
		<?php endif; ?>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="hibe-form">
			<input type="hidden" name="action" value="<?php echo esc_attr( SLUG . '_save' ); ?>">
			<?php wp_nonce_field( SLUG . '_settings' ); ?>
			<div class="hibe-intro">
				<div><strong>HIB Essentials</strong> · <a href="<?php echo esc_url( 'https://www.hansivar.no/' . $language . SLUG . '.html#how' ); ?>"><?php echo esc_html( __( 'User guide', 'hib-reading-time' ) ); ?></a>
				<?php
				if ( TAG ) :
					?>
					<code>[<?php echo esc_html( TAG ); ?>]</code><?php endif; ?></div>
				<?php
				control(
					'dark',
					array(
						'type'  => 'checkbox',
						'label' => __( 'Dark mode', 'hib-reading-time' ),
					),
					! empty( $prefs['dark'] ),
					'preferences'
				);
				?>
			</div>
			<div class="hibe-layout">
				<div class="hibe-config">
					<?php foreach ( $groups as $title => $items ) : ?>
						<section class="hibe-card"><h2><?php echo esc_html( $title ); ?></h2><div class="hibe-grid">
						<?php
						foreach ( $items as $key => $field ) {
							control( $key, $field, $s[ $key ] ); }
						?>
						</div></section>
					<?php endforeach; ?>
					<?php
					if ( function_exists( __NAMESPACE__ . '\admin_extra' ) ) {
						admin_extra(); }
					?>
					<details class="hibe-card"><summary><?php echo esc_html( __( 'Plugin preferences', 'hib-reading-time' ) ); ?></summary>
					<?php
					foreach ( array(
						'purge' => __( 'Erase settings when this plugin is deleted', 'hib-reading-time' ),
					) as $key => $label ) {
						control(
							$key,
							array(
								'type'  => 'checkbox',
								'label' => $label,
							),
							! empty( $prefs[ $key ] ),
							'preferences'
						);
					}
					?>
					</details>
				</div>
				<section class="hibe-card hibe-sample"><h2><?php echo esc_html( __( 'Live preview', 'hib-reading-time' ) ); ?></h2>
					<div class="hibe-preview"></div>
					<p class="hibe-feedback" role="status"></p>
				</section>
			</div>
			<div class="hibe-actions">
				<button type="submit" class="hibe-save"><?php echo esc_html( __( 'Save changes', 'hib-reading-time' ) ); ?></button>
				<button type="submit" name="reset_settings" value="1" formnovalidate><?php echo esc_html( __( 'Restore defaults', 'hib-reading-time' ) ); ?></button>
			</div>
		</form>
		<?php share_panel(); ?>
	</div>
	<?php
}
