<?php
/**
 * The settings page: Settings > Business Chatbot.
 *
 * @package Australian_Business_Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AUBIZCHAT_PAGE = 'australian-business-chatbot-by-hoopak';

/**
 * Adds the page to the Settings menu.
 */
function aubizchat_menu() {
	add_options_page(
		__( 'Business Chatbot', 'australian-business-chatbot-by-hoopak' ),
		__( 'Business Chatbot', 'australian-business-chatbot-by-hoopak' ),
		'manage_options',
		AUBIZCHAT_PAGE,
		'aubizchat_render_page'
	);
}
add_action( 'admin_menu', 'aubizchat_menu' );

/**
 * Adds a Settings link beside the plugin in the plugins list.
 *
 * @param string[] $links The plugin's links.
 * @return string[]
 */
function aubizchat_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=' . AUBIZCHAT_PAGE );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'australian-business-chatbot-by-hoopak' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( AUBIZCHAT_FILE ), 'aubizchat_action_links' );

/**
 * Registers the option, and suggests wording for the site's privacy policy.
 */
function aubizchat_admin_init() {
	register_setting(
		AUBIZCHAT_PAGE,
		AUBIZCHAT_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'aubizchat_sanitise',
		)
	);
	wp_add_privacy_policy_content(
		__( 'Business Chatbot', 'australian-business-chatbot-by-hoopak' ),
		wp_kses_post(
			sprintf(
				/* translators: 1: the service's name, 2: its privacy policy's address. */
				__( 'This website has a chatbot provided by %1$s. Your browser loads it from %1$s, which receives your IP address and the address of this website. If you use the chatbot, what you type goes to %1$s so it can answer you and pass questions on to us, and it keeps a random id in a cookie to show your conversation again. See the <a href="%2$s">%1$s privacy policy</a>.', 'australian-business-chatbot-by-hoopak' ),
				AUBIZCHAT_PRODUCT_NAME,
				esc_url( AUBIZCHAT_PRIVACY_URL )
			)
		)
	);
}
add_action( 'admin_init', 'aubizchat_admin_init' );

/**
 * Checks what the owner saved. WordPress can run this twice on one save, so
 * its own result must come through unchanged.
 *
 * @param mixed $input The submitted settings.
 * @return array{link: string, show: bool, hide: string[]}
 */
function aubizchat_sanitise( $input ) {
	$input = is_array( $input ) ? $input : array();

	// The id is read out of the pasted text before anything strips its tags. Only the id is kept.
	$typed = isset( $input['link'] ) && is_string( $input['link'] ) ? trim( $input['link'] ) : '';
	$id    = aubizchat_id_from( $typed );
	if ( '' === $id && '' !== $typed ) {
		$id = aubizchat_settings()['link'];
		add_settings_error(
			AUBIZCHAT_OPTION,
			'link',
			sprintf(
				/* translators: 1: the service's name, 2: an example link. */
				__( "That isn't a %1\$s chat link, so it wasn't saved. It looks like %2\$s.", 'australian-business-chatbot-by-hoopak' ),
				AUBIZCHAT_PRODUCT_NAME,
				AUBIZCHAT_APP_ORIGIN . '/c/your-business'
			)
		);
	}

	$lines = isset( $input['hide'] ) ? $input['hide'] : array();
	$lines = is_string( $lines ) ? preg_split( '/\R/', $lines ) : $lines;
	$hide  = array();
	$bad   = array();
	foreach ( is_array( $lines ) ? $lines : array() as $line ) {
		if ( ! is_string( $line ) || '' === trim( $line ) ) {
			continue;
		}
		$path = aubizchat_page_path( $line );
		if ( null === $path ) {
			$bad[] = substr( sanitize_text_field( $line ), 0, 60 );
		} else {
			$hide[ $path ] = $path;
		}
	}
	if ( $bad ) {
		add_settings_error(
			AUBIZCHAT_OPTION,
			'hide',
			sprintf(
				/* translators: %s: the lines that aren't page addresses. */
				__( "These aren't page addresses, so they weren't saved: %s", 'australian-business-chatbot-by-hoopak' ),
				implode( ', ', array_slice( $bad, 0, 5 ) )
			)
		);
	}
	if ( count( $hide ) > AUBIZCHAT_PAGES_MAX ) {
		add_settings_error(
			AUBIZCHAT_OPTION,
			'hide-max',
			sprintf(
				/* translators: %d: the most pages that can be listed. */
				__( 'You can list up to %d pages. The rest were not saved.', 'australian-business-chatbot-by-hoopak' ),
				AUBIZCHAT_PAGES_MAX
			)
		);
	}

	return array(
		'link' => $id,
		'show' => ! empty( $input['show'] ),
		'hide' => array_slice( array_values( $hide ), 0, AUBIZCHAT_PAGES_MAX ),
	);
}

/**
 * Asks the service whether the chatbot is live. An unknown chatbot and one
 * that is offline get the same answer.
 *
 * @param string $id The chatbot id.
 * @return bool|null Null when it couldn't be checked.
 */
function aubizchat_is_live( $id ) {
	$reply = wp_safe_remote_get(
		AUBIZCHAT_APP_ORIGIN . '/api/widget/' . rawurlencode( $id ),
		array(
			'timeout'             => 5,
			'redirection'         => 0,
			'limit_response_size' => 10000,
			// WordPress's own user agent would include this site's address.
			'user-agent'          => 'WordPress plugin',
		)
	);
	if ( is_wp_error( $reply ) || 200 !== wp_remote_retrieve_response_code( $reply ) ) {
		return null;
	}
	$body = json_decode( wp_remote_retrieve_body( $reply ), true );
	if ( ! isset( $body['data']['available'] ) || ! is_bool( $body['data']['available'] ) ) {
		return null;
	}
	return $body['data']['available'];
}

/**
 * Says whether the chatbot is working, after a save.
 *
 * @param array{link: string, show: bool, hide: string[]} $settings The saved settings.
 */
function aubizchat_render_status( $settings ) {
	if ( '' === $settings['link'] ) {
		return;
	}
	$live = aubizchat_is_live( $settings['link'] );
	if ( true === $live && $settings['show'] ) {
		$type = 'success';
		$text = __( 'Your chatbot is live. Open your website to see it. If it isn\'t there, clear the cache of any caching plugin.', 'australian-business-chatbot-by-hoopak' );
	} elseif ( true === $live ) {
		$type = 'info';
		$text = __( 'Your chatbot is live, but it\'s turned off on this website.', 'australian-business-chatbot-by-hoopak' );
	} elseif ( false === $live ) {
		$type = 'warning';
		$text = __( 'We couldn\'t find a live chatbot for that link. Check the link, and that your chatbot is published.', 'australian-business-chatbot-by-hoopak' );
	} else {
		$type = 'info';
		$text = __( 'We couldn\'t check your chatbot just now. Your settings are saved. Open your website to see if it\'s there.', 'australian-business-chatbot-by-hoopak' );
	}
	wp_admin_notice(
		esc_html( $text ),
		array(
			'type' => $type,
			'id'   => 'aubizchat-status',
		)
	);
}

/**
 * The settings page.
 */
function aubizchat_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = aubizchat_settings();
	$name     = AUBIZCHAT_OPTION;
	$link     = '' === $settings['link'] ? '' : AUBIZCHAT_APP_ORIGIN . '/c/' . $settings['link'];
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Business Chatbot', 'australian-business-chatbot-by-hoopak' ); ?></h1>
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only says a save has just finished; options.php checked its nonce.
		if ( isset( $_GET['settings-updated'] ) ) {
			aubizchat_render_status( $settings );
		}
		?>
		<form action="options.php" method="post">
			<?php settings_fields( AUBIZCHAT_PAGE ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="aubizchat-link"><?php esc_html_e( 'Your chat link', 'australian-business-chatbot-by-hoopak' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" id="aubizchat-link" name="<?php echo esc_attr( $name ); ?>[link]" value="<?php echo esc_attr( $link ); ?>" maxlength="2000" aria-describedby="aubizchat-link-hint" autocomplete="off" spellcheck="false">
						<p class="description" id="aubizchat-link-hint">
							<?php
							printf(
								/* translators: 1: the service's name, 2: the page's name, 3: the button's name. */
								esc_html__( 'In %1$s, open %2$s and press %3$s. Paste it here.', 'australian-business-chatbot-by-hoopak' ),
								esc_html( AUBIZCHAT_PRODUCT_NAME ),
								'<a href="' . esc_url( AUBIZCHAT_SHARE_URL ) . '" target="_blank" rel="noopener">' . esc_html( AUBIZCHAT_SHARE_SCREEN ) . '</a>',
								'<strong>' . esc_html( AUBIZCHAT_COPY_LINK_LABEL ) . '</strong>'
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Show it', 'australian-business-chatbot-by-hoopak' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show]" value="1" <?php checked( $settings['show'] ); ?>>
							<?php esc_html_e( 'Show the chatbot on this website', 'australian-business-chatbot-by-hoopak' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="aubizchat-hide"><?php esc_html_e( 'Pages to hide it on', 'australian-business-chatbot-by-hoopak' ); ?></label></th>
					<td>
						<textarea class="large-text code" rows="4" id="aubizchat-hide" name="<?php echo esc_attr( $name ); ?>[hide]" aria-describedby="aubizchat-hide-hint" spellcheck="false"><?php echo esc_textarea( implode( "\n", $settings['hide'] ) ); ?></textarea>
						<p class="description" id="aubizchat-hide-hint">
							<?php
							printf(
								/* translators: %d: the most pages that can be listed. */
								esc_html__( 'Optional. One page per line, such as /checkout, up to %d. Pages under it are hidden too. Use / for the home page only. If you use your own button to open the chat, it won\'t work on these pages.', 'australian-business-chatbot-by-hoopak' ),
								absint( AUBIZCHAT_PAGES_MAX )
							);
							?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<p>
			<?php
			/* translators: %s: the service's name. */
			printf( esc_html__( 'Change its colour, position and answers in %s. Changes show on your website without saving here again.', 'australian-business-chatbot-by-hoopak' ), esc_html( AUBIZCHAT_PRODUCT_NAME ) );
			?>
		</p>
		<p>
			<?php esc_html_e( 'Don\'t have a chatbot yet?', 'australian-business-chatbot-by-hoopak' ); ?>
			<a href="<?php echo esc_url( AUBIZCHAT_MARKETING_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See how it works', 'australian-business-chatbot-by-hoopak' ); ?></a>
			<?php esc_html_e( 'or', 'australian-business-chatbot-by-hoopak' ); ?>
			<a href="<?php echo esc_url( AUBIZCHAT_SIGNUP_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'sign up', 'australian-business-chatbot-by-hoopak' ); ?></a>.
		</p>
		<p>
			<a href="<?php echo esc_url( 'mailto:' . AUBIZCHAT_SUPPORT_EMAIL ); ?>"><?php esc_html_e( 'Get help', 'australian-business-chatbot-by-hoopak' ); ?></a> |
			<a href="<?php echo esc_url( AUBIZCHAT_TERMS_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Terms of service', 'australian-business-chatbot-by-hoopak' ); ?></a> |
			<a href="<?php echo esc_url( AUBIZCHAT_PRIVACY_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy policy', 'australian-business-chatbot-by-hoopak' ); ?></a>
		</p>
	</div>
	<?php
}
