<?php
/**
 * Functions used in the child plugin
 *
 * @package ProjectHuddle Child
 */

/**
 * Is the current user allowed to comment?
 *
 * @return bool
 */
function ph_child_is_current_user_allowed_to_comment() {
	// if guests are allowed, yes, they are.
	if ( get_option( 'ph_child_allow_guests', false ) ) {
		return true;
	}

	// otherwise, they must be logged in.
	if ( ! is_user_logged_in() ) {
		return false;
	}

	// get enabled roles.
	$enabled_roles = get_option( 'ph_child_enabled_comment_roles', false );

	// enable all if it hasn't been saved yet (installs from before the activation default existed).
	// On a network, that is the users of this site and network admins.
	if ( false === $enabled_roles && is_bool( $enabled_roles ) ) {
		return is_user_member_of_blog() || is_super_admin();
	}

	// saving with every role unticked stores a non-array value: nobody is allowed.
	if ( ! is_array( $enabled_roles ) ) {
		return false;
	}

	// otherwise filter by user.
	$user  = wp_get_current_user();
	$roles = $user->roles;

	// if they have one of the enabled roles, they can comment.
	foreach ( $roles as $role ) {
		if ( in_array( $role, $enabled_roles ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Dismiss notice action handler
 *
 * @return void
 */
function ph_child_dismiss_js() {
	$nonce = wp_create_nonce( 'ph_child_dismiss_nonce' );
	?>
	<script>
		jQuery(function($) {
			$(document).on('click', '.ph-notice .notice-dismiss', function() {
				// Read the "data-notice" information to track which notice.
				var type = $(this).closest('.ph-notice').data('notice');
				var nonce = '<?php echo esc_js( $nonce ); ?>'; // Include the nonce from PHP.
				// Since WP 2.8 ajax url is always defined in the admin header and points to admin-ajax.php.
				$.ajax(ajaxurl, {
					type: 'POST',
					data: {
						action: 'ph_child_dismissed_notice_handler',
						type: type,
						nonce: nonce // Include the nonce in the request.
					}
				});
			});
		});

	</script>
	<?php
}

/**
 * Stores notice dismissing in options table
 *
 * @return void
 */
function ph_child_ajax_notice_handler() {
	$type = isset( $_POST['type'] ) ? sanitize_text_field( $_POST['type'] ) : false;

	if ( current_user_can( 'manage_options' ) && check_ajax_referer( 'ph_child_dismiss_nonce', 'nonce' ) && $type ) {
		update_option( "dismissed-$type", true );
		update_site_option( "dismissed-$type", true );
	}

	wp_die(); // Always terminate AJAX requests with wp_die().
}

add_action( 'wp_ajax_ph_child_dismissed_notice_handler', 'ph_child_ajax_notice_handler' );

/**
 * Ask administrators to review Comments Visibility Access when it has never been saved.
 *
 * Until the roles are saved, every logged-in user can comment and gets the project
 * access token on the page. Fresh installs save an Administrator-only default on
 * activation, so this only shows on sites that were set up before that default existed.
 *
 * @return void
 */
function ph_child_comment_roles_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// roles have been saved (including with none ticked).
	if ( false !== get_option( 'ph_child_enabled_comment_roles', false ) ) {
		return;
	}

	// dismissed notice, checked per site because each site of a network has its own roles.
	if ( get_option( 'dismissed-ph-review-comment-roles', false ) ) {
		return;
	}

	$plugin_name  = get_option( 'ph_child_plugin_name', false );
	$plugin_name  = $plugin_name ? $plugin_name : 'SureFeedback';
	$settings_url = admin_url( 'options-general.php?page=feedback-connection-options&tab=general' );
	?>
	<div class="notice notice-warning is-dismissible ph-notice" data-notice="ph-review-comment-roles">
		<p>
			<strong><?php echo esc_html( $plugin_name ); ?>:</strong>
			<?php esc_html_e( 'Every logged-in user can currently view and add comments on your site, and the project access token is added to the page for them. Please review Comments Visibility Access and save the roles you want to allow.', 'ph-child' ); ?>
		</p>
		<p><a class="button button-secondary" href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Review Comments Visibility Access', 'ph-child' ); ?></a></p>
	</div>
	<?php
	ph_child_dismiss_js();
}


/**
 * Flywheel exclusions notice
 *
 * @return void
 */
function ph_child_flywheel_exclusions_notice() {
	// on wp flywheel.
	if ( ! defined( 'FLYWHEEL_CONFIG_DIR' ) ) {
		return;
	}

	// dismissed notice.
	if ( get_site_option( 'dismissed-ph-flywheel-child', false ) ) {
		return;
	}

	echo '<div class="notice notice-info is-dismissible ph-notice" data-notice="ph-flywheel-child">
			<p><strong>SureFeedback:</strong> ' . esc_html( sprintf( __( 'Flywheel hosting detected!  You\'ll need to request a cache exclusion in order for project access links to work correctly.', 'ph-child' ) ) ) . '</p>
			<p><a href="https://surefeedback.com/docs/flywheel-client-site-cache-exclusions" target="_blank">Learn More</a></p>
		</div>';
	ph_child_dismiss_js();
}
// phpcs:disable Squiz.Commenting.InlineComment.InvalidEndChar
// add_action('admin_notices', 'ph_child_flywheel_exclusions_notice');
// phpcs:enable

/**
 * WPEngine exclusion notice
 *
 * @return void
 */
function ph_child_wpengine_exclusions_notice() {
	// on wp engine.
	if ( ! defined( 'WPE_APIKEY' ) ) {
		return;
	}

	// dismissed notice.
	if ( get_site_option( 'dismissed-ph-wp-engine-child', false ) ) {
		return;
	}

	echo '<div class="notice notice-info is-dismissible ph-notice" data-notice="ph-wp-engine-child">
			<p><strong>SureFeedback:</strong> ' . esc_html( sprintf( __( 'WPEngine hosting detected!  You\'ll need to request a cache exclusion in order for SureFeedback access links to work properly.', 'ph-child' ) ) ) . '</p>
			<p><a href="https://surefeedback.com/docs/wpengine-client-site-plugin-exclusions" target="_blank">Learn More</a></p>
		</div>';
	ph_child_dismiss_js();
}
// phpcs:disable Squiz.Commenting.InlineComment.InvalidEndChar
// add_action('admin_notices', 'ph_child_wpengine_exclusions_notice');
// phpcs:enable
