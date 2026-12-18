<?php
/**
 * Optional, one-time website submission by a site administrator.
 *
 * @package HIB_Essentials
 */

namespace HIB\Essentials\HibReadingTime;

defined( 'ABSPATH' ) || exit;

const SHARE_OPTION   = OPTION . '_site_share';
const SHARE_ENDPOINT = 'https://plugins.hansivar.no/wp-json/hib-store/v1/site-sharing';

/**
 * Only a hostname is eligible. Never send paths, ports, addresses or local aliases.
 *
 * @return string
 */
function share_hostname(): string {
	$host = strtolower( rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ), '.' ) );
	if ( ! filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME )
		|| ! preg_match( '/\.[a-z][a-z0-9-]+$/D', $host )
		|| preg_match( '/\.(?:localhost|local|internal|test|invalid|example|home|lan|onion|arpa)$/D', $host ) ) {
		return '';
	}
	return $host;
}

/**
 * Expired grants need no network call.
 *
 * @return array
 */
function share_state(): array {
	$state = get_option( SHARE_OPTION, array() );
	if ( empty( $state['token'] ) || empty( $state['host'] ) || empty( $state['expires'] ) ) {
		return array();
	}
	if ( time() >= $state['expires'] ) {
		delete_option( SHARE_OPTION );
		return array();
	}
	return $state;
}

/**
 * Finish an explicit share or withdrawal without retaining credentials in URLs.
 *
 * @param string $result Local message key.
 */
function share_redirect( string $result ): void {
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'    => SLUG,
				'sharing' => $result,
				'notice'  => wp_create_nonce( SLUG . '_share_' . $result ),
			),
			admin_url( 'admin.php' )
		) . '#hibe-share'
	);
	exit;
}

/**
 * Scope each form to the displayed domain, current grant and intended action.
 *
 * @param array $state Local grant, if any.
 * @return string
 */
function share_action( array $state ): string {
	return SLUG . '_share_' . ( $state ? hash( 'sha256', $state['token'] ) : share_hostname() );
}

/**
 * No callbacks from previews, other settings, cron, updates or page views.
 */
function change_share(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html( __( 'Access denied.', 'hib-reading-time' ) ), '', array( 'response' => 403 ) );
	}
	$state = share_state();
	check_admin_referer( share_action( $state ) );
	$remove = ! empty( $state );
	if ( $remove ) {
		if ( ! isset( $_POST['withdraw'] ) ) {
			share_redirect( 'invalid' );
		}
	} else {
		$host = share_hostname();
		if ( ! $host || ! isset( $_POST['consent'] ) || 'yes' !== $_POST['consent'] ) {
			share_redirect( 'invalid' );
		}
		// Persist the withdrawal credential first, even if the response is lost.
		$state = array(
			'host'    => $host,
			'token'   => wp_generate_password( 64, false, false ),
			'expires' => time() + 91 * DAY_IN_SECONDS,
			'pending' => true,
		);
		if ( ! add_option( SHARE_OPTION, $state, '', false ) ) {
			share_redirect( 'invalid' );
		}
	}
	$response = wp_safe_remote_post(
		SHARE_ENDPOINT,
		array(
			'timeout'             => 8,
			'redirection'         => 0,
			'limit_response_size' => 1024,
			'user-agent'          => 'HIB Essentials',
			'headers'             => array( 'Content-Type' => 'application/json' ),
			'body'                => wp_json_encode(
				array(
					'operation' => $remove ? 'remove' : 'share',
					'product'   => SLUG,
					'domain'    => $state['host'],
					'token'     => $state['token'],
				)
			),
		)
	);
	$data     = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== wp_remote_retrieve_response_code( $response ) || true !== ( $data['ok'] ?? false ) ) {
		share_redirect( $remove ? 'retry' : 'unknown' );
	}
	if ( $remove ) {
		if ( true !== ( $data['removed'] ?? false ) ) {
			share_redirect( 'retry' );
		}
		delete_option( SHARE_OPTION );
		share_redirect( 'removed' );
	}
	if ( empty( $data['expires'] ) || ! is_int( $data['expires'] ) || $data['expires'] <= time()
		|| $data['expires'] > $state['expires'] ) {
		share_redirect( 'unknown' );
	}
	$state['expires'] = $data['expires'];
	$state['pending'] = false;
	update_option( SHARE_OPTION, $state, false );
	share_redirect( 'sent' );
}
add_action( 'admin_post_' . SLUG . '_site_share', __NAMESPACE__ . '\change_share' );

/**
 * Render independently of the plugin's main form and its AJAX preview.
 */
function share_panel(): void {
	$state    = share_state();
	$host     = $state['host'] ?? share_hostname();
	$result   = isset( $_GET['sharing'] ) ? sanitize_key( wp_unslash( $_GET['sharing'] ) ) : '';
	$notice   = isset( $_GET['notice'] ) ? sanitize_text_field( wp_unslash( $_GET['notice'] ) ) : '';
	$messages = array(
		'invalid' => __( 'Nothing was sent. Check the domain and your consent.', 'hib-reading-time' ),
		'removed' => __( 'Sharing stopped. Your submission has been removed.', 'hib-reading-time' ),
		'sent'    => __( 'Your website was shared privately with HIB Tools.', 'hib-reading-time' ),
		'unknown' => __( 'Sharing could not be confirmed.', 'hib-reading-time' ),
		'retry'   => __( 'Removal could not be confirmed. Please try again.', 'hib-reading-time' ),
	);
	$message  = isset( $messages[ $result ] ) && wp_verify_nonce( $notice, SLUG . '_share_' . $result ) ? $messages[ $result ] : '';
	?>
	<details id="hibe-share" class="hibe-card hibe-share" <?php echo $message || $state ? 'open' : ''; ?>>
		<summary><?php echo esc_html( __( 'Share your website with HIB Tools (optional)', 'hib-reading-time' ) ); ?></summary>
		<?php
		if ( $message ) :
			?>
			<p role="status" class="hibe-message"><?php echo esc_html( $message ); ?></p><?php endif; ?>
		<?php if ( ! $host ) : ?>
			<p><?php echo esc_html( __( 'Sharing requires a public domain name.', 'hib-reading-time' ) ); ?></p>
		<?php else : ?>
			<p><strong><?php echo esc_html( $host . ' · ' . TITLE ); ?></strong></p>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="<?php echo esc_attr( SLUG . '_site_share' ); ?>">
				<?php wp_nonce_field( share_action( $state ) ); ?>
				<?php if ( $state ) : ?>
					<?php if ( ! empty( $state['pending'] ) ) : ?>
						<p><?php echo esc_html( __( 'Status unknown. Use the removal button to cancel any submission before trying again.', 'hib-reading-time' ) ); ?></p>
					<?php else : ?>
						<p><?php echo esc_html( __( 'Shared once. No ongoing tracking. Expires on', 'hib-reading-time' ) . ' ' . wp_date( 'Y-m-d', $state['expires'] ) . '.' ); ?></p>
					<?php endif; ?>
					<button class="hibe-choose" type="submit" name="withdraw" value="1"><?php echo esc_html( __( 'Withdraw and delete submission', 'hib-reading-time' ) ); ?></button>
				<?php else : ?>
					<p><?php echo esc_html( __( 'Show the developer where this plugin is used. Send the domain above, plugin ID and a random removal key once to plugins.hansivar.no. Only HIB administrators can see the submission. No publication or visitor tracking.', 'hib-reading-time' ) ); ?></p>
					<p><?php echo esc_html( __( 'The submission expires after 90 days. You can delete it here sooner. Uninstalling does not withdraw it. All features work without sharing.', 'hib-reading-time' ) ); ?></p>
					<div class="hibe-field hibe-checkbox"><label><input type="checkbox" name="consent" value="yes" required autocomplete="off"><?php echo esc_html( __( 'I am authorized and agree to share this domain for this plugin.', 'hib-reading-time' ) ); ?></label></div>
					<button class="hibe-choose" type="submit"><?php echo esc_html( __( 'Share once', 'hib-reading-time' ) ); ?></button>
				<?php endif; ?>
			</form>
			<a href="https://www.hansivar.no/shop/privacy/" target="_blank" rel="noopener noreferrer"><?php echo esc_html( __( 'Privacy policy', 'hib-reading-time' ) ); ?></a>
		<?php endif; ?>
	</details>
	<?php
}
