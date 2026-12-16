<?php
// Don't load directly
if ( ! defined( 'ABSPATH' ) ) {
	die( '-1' );
}

/**
 * global function for hooks to generate the form
 *
 * @since 1.0
 */
function rtec_the_registration_form( $atts = array() ) {

	$rtec = RTEC();
	global $rtec_options;
	$form = $rtec->form->instance();

	$doing_shortcode = isset( $atts['doing_shortcode'] ) ? $atts['doing_shortcode'] : false;

	$return_html = '';

	if ( $doing_shortcode ) {
		$event_id    = isset( $atts['event'] ) ? (int) $atts['event'] : '';
		$return_html = '';
	} else {
		$event_id = get_the_ID();
	}

	if ( post_password_required( $event_id ) ) {
		return '';
	}

	$form->build_form( $event_id );
	$fields_atts = $form->get_field_attributes();
	$event_meta  = $form->get_event_meta();

	if ( $rtec->submission != null
		&& isset( $_POST['rtec_event_id'] )
		&& $event_meta['post_id'] === (int) $_POST['rtec_event_id']
		&& $form->is_accepting_registrations() ) {

		$submission = $rtec->submission->instance();
		$submission->set_field_attributes( $fields_atts );
		$submission->custom_columns = $form->get_custom_column_keys();

		$raw_data = $submission->validate_input( $_POST );

		if ( $submission->has_errors() || ! $form->current_user_can_register() ) {
			$form->set_errors( $submission->get_errors() );
			$form->set_submission_data( $raw_data );
			$form->set_max_registrations();

			$return_html .= $form->get_form_html( $fields_atts, $atts );
			return $return_html;

		} else {
			$submission->custom_fields_label_name_pairs = $form->get_custom_fields_label_name_pairs();
			$submission->process_valid_submission( $raw_data );

			$message      = $form->get_success_message_html();
			$return_html .= $message;
			return $return_html;
		}
	} elseif ( ! $form->registrations_are_disabled() ) {

		if ( $form->registrations_available()
			&& ! $form->registration_deadline_has_passed()
            && $form->registration_is_open() ) {

			if ( $form->current_user_can_register() ) {
				$form->set_max_registrations();

				$return_html .= $form->get_form_html( $fields_atts, $atts );

				return $return_html;
			} else {
				// header
				$show_header       = ( isset( $atts['showheader'] ) && $atts['showheader'] === 'true' );
				$event_header_html = $show_header ? $form->get_event_header_html() : '';

				$attendee_list_html         = '';
				$shortcode_attendee_disable = isset( $atts['attendeelist'] ) ? ( $atts['attendeelist'] !== 'true' ) : true;
				if ( $event_meta['show_registrants_data'] && ( ! $doing_shortcode || ! $shortcode_attendee_disable ) ) {

					$attendee_list_fields = array();
					$attendee_list_fields = apply_filters( 'rtec_attendee_list_fields', $attendee_list_fields );

					$registrants_data   = $rtec->db_frontend->get_registrants_data( $event_meta, $attendee_list_fields );
					$attendee_list_html = rtec_attendee_list( $registrants_data );
				}

				// attendance counts
				$include_message       = isset( $rtec_options['include_attendance_count_message'] ) ? $rtec_options['include_attendance_count_message'] : false;
				$locations             = isset( $rtec_options['attendance_count_message_location'] ) ? $rtec_options['attendance_count_message_location'] : array( 'above_button', 'above_description_list' );
				$attendance_count_html = '';
				if ( $include_message && in_array( 'above_button', $locations, true ) ) {
					$template              = isset( $rtec_options['attendance_count_message_template'] ) ? $rtec_options['attendance_count_message_template'] : __( 'Attendance: {num} / {max}', 'registrations-for-the-events-calendar' );
					$template              = rtec_get_text( $template, __( 'Attendance: {num} / {max}', 'registrations-for-the-events-calendar' ) );
					$attendance_count_html = rtec_attendance_count_display( $event_meta['post_id'], $template );
				}

				$outer_wrap_classes = '';
				$location           = isset( $rtec_options['template_location'] ) ? $rtec_options['template_location'] : 'tribe_events_single_event_before_the_content';
				if ( $location !== 'shortcode' && class_exists( 'Tribe__Editor__Blocks__Abstract' ) && tribe_is_event() && is_single() ) {
					$outer_wrap_classes .= ' rtec-js-placement';
				}

				$return_html .= '<div class="rtec-outer-wrap' . $outer_wrap_classes . '">';

				$return_html .= $event_header_html;

				$return_html .= $attendee_list_html;

				$return_html .= $attendance_count_html;

				$return_html .= '<div id="rtec" class="rtec" data-event="' . esc_attr( $event_meta['post_id'] ) . '">';

				$return_html .= $form->please_log_in_html();

				$return_html .= '</div>';

				$return_html .= '</div>';

				return $return_html;

			}
		} else {
			// header
			$show_header       = ( isset( $atts['showheader'] ) && $atts['showheader'] === 'true' );
			$event_header_html = $show_header ? $form->get_event_header_html() : '';

			$attendee_list_html         = '';
			$shortcode_attendee_disable = isset( $atts['attendeelist'] ) ? ( $atts['attendeelist'] !== 'true' ) : true;
			if ( $event_meta['show_registrants_data'] && ( ! $doing_shortcode || ! $shortcode_attendee_disable ) ) {

				$attendee_list_fields = array();
				$attendee_list_fields = apply_filters( 'rtec_attendee_list_fields', $attendee_list_fields );

				$registrants_data   = $rtec->db_frontend->get_registrants_data( $event_meta, $attendee_list_fields );
				$attendee_list_html = rtec_attendee_list( $registrants_data );
			}

			// attendance counts
			$include_message       = isset( $rtec_options['include_attendance_count_message'] ) ? $rtec_options['include_attendance_count_message'] : false;
			$locations             = isset( $rtec_options['attendance_count_message_location'] ) ? $rtec_options['attendance_count_message_location'] : array( 'above_button', 'above_description_list' );
			$attendance_count_html = '';
			if ( $include_message && in_array( 'above_button', $locations, true ) ) {
				$template              = isset( $rtec_options['attendance_count_message_template'] ) ? $rtec_options['attendance_count_message_template'] : __( 'Attendance: {num} / {max}', 'registrations-for-the-events-calendar' );
				$template              = rtec_get_text( $template, __( 'Attendance: {num} / {max}', 'registrations-for-the-events-calendar' ) );
				$attendance_count_html = rtec_attendance_count_display( $event_meta['post_id'], $template );
			}

			$outer_wrap_classes = '';
			$location           = isset( $rtec_options['template_location'] ) ? $rtec_options['template_location'] : 'tribe_events_single_event_before_the_content';
			if ( $location !== 'shortcode' && class_exists( 'Tribe__Editor__Blocks__Abstract' ) && tribe_is_event() && is_single() ) {
				$outer_wrap_classes .= ' rtec-js-placement';
			}

			$return_html .= '<div class="rtec-outer-wrap' . $outer_wrap_classes . '">';

			$return_html .= $event_header_html;

			$return_html .= $attendee_list_html;

			$return_html .= $attendance_count_html;

			$return_html .= '<div id="rtec" class="rtec" data-event="' . esc_attr( $event_meta['post_id'] ) . '">';

			if ( $form->registration_deadline_has_passed() ) {
				$return_html .= $form->registrations_closed_message();
			} elseif ( ! $form->registrations_available() ) {
				$return_html .= $form->registrations_closed_message();
			} else {
				$return_html .= $form->registrations_open_on_message();
			}

			if ( ! $form->registration_deadline_has_passed() && $form->registration_is_open() ) {
				$event_goer = is_user_logged_in() ? new RTEC_Logged_In_Event_Goer( get_current_user_id() ) : new RTEC_Visitor_Event_Goer( 0 );
				$event_goer->init( new RTEC_Event( $event_meta['post_id'] ) );
				ob_start();
				$can_register_more_than_once = isset( $rtec_options['allow_users_reregister'] ) ? $rtec_options['allow_users_reregister'] : false;
				if ( $event_goer->get_event_status() && $event_goer->get_entry_id() ) {
					$form->already_registered_logged_in_html( $event_goer );
				} elseif ( ! is_user_logged_in() || $can_register_more_than_once ) {
					$form->already_registered_visitor_html();
				}

				$return_html .= ob_get_contents();
				ob_get_clean();
			}

			$return_html .= '</div>';

			$return_html .= '</div>';

			return $return_html;

		}
	}
	return '';
}

/**
 * add element to the page to set a flag that form needs to be moved with JavaScript
 *
 * @since 2.4
 */
function rtec_the_move_flag() {
	global $rtec_options;
	$location              = isset( $rtec_options['template_location'] ) ? $rtec_options['template_location'] : 'tribe_events_single_event_before_the_content';
	$using_custom_template = isset( $rtec_options['using_custom_template'] ) ? $rtec_options['using_custom_template'] : false;

	if ( $location !== 'shortcode' && class_exists( 'Tribe__Editor__Blocks__Abstract' ) && tribe_is_event() && is_single() && ! $using_custom_template ) {
		echo '<span style="display:none;" id="rtec-js-move-flag" data-location="' . esc_attr( $location ) . '"></span>';
	}
}
add_action( 'tribe_events_single_event_meta_primary_section_end', 'rtec_the_move_flag' );

/**
 * To separate concerns and avoid potential problems with redirects, this function performs
 * a check to see if the registrationsTEC form was submitted and initiates form
 * before the template is loaded.
 *
 * @since 1.0
 */
function rtec_process_form_submission() {
require_once rtec_plugin_path( 'includes/class-rtec-submission.php' );
			require_once rtec_plugin_path( 'includes/form/class-rtec-form.php' );

	if ( isset( $_POST['lang'] ) && ! empty( $GLOBALS['sitepress'] ) && $GLOBALS['sitepress'] instanceof SitePress ) {
		$lang = sanitize_text_field( $_POST['lang'] );
		global $sitepress;
		$sitepress->switch_lang( $lang, true );
	}

	$submission = new RTEC_Submission();
	$form       = new RTEC_Form();

	$event_id = isset( $_POST['rtec_event_id'] ) ? (int) $_POST['rtec_event_id'] : 0;

	if ( ! is_post_publicly_viewable( $event_id ) && ! current_user_can( 'edit_post', $event_id ) ) {
        die( 'You cannot register for this event' );
    }

	$form->build_form( $event_id );
	$fields_atts = $form->get_field_attributes();

	$event_meta = $form->get_event_meta();

	$submission->set_field_attributes( $fields_atts );
	$raw_data = $submission->validate_input( $_POST );

	if ( ! $form->registrations_available() || ! $submission->attendance_limit_not_reached() ) {
		$status = 'filled';
	} elseif ( ! $form->is_accepting_registrations() ) {
		$status = 'closed';
	} elseif ( $submission->has_errors() ) {
		$status = 'form';
	} elseif ( ! $form->current_user_can_register() ) {
		$status = 'login';
	} else {
		$status = $submission->process_valid_submission( $raw_data );
	}

	$status = apply_filters( 'rtec_the_submission_status', $status, $submission );

	rtec_output_message_after_submit( $status, $submission, $form );

	die();
}
add_action( 'wp_ajax_nopriv_rtec_process_form_submission', 'rtec_process_form_submission' );
add_action( 'wp_ajax_rtec_process_form_submission', 'rtec_process_form_submission' );

function rtec_output_message_after_submit( $status, $submission, $form = null ) {
	global $rtec_options;

	$message_html = '';

	if ( $status === 'form' ) {
		$message_text  = isset( $rtec_options['ajax_submission_error'] ) ? $rtec_options['ajax_submission_error'] : __( 'There was a problem with one or more of the entries you submitted. Please try again.', 'registrations-for-the-events-calendar' );
		$message_html .= '<p class="rtec-success-message tribe-events-notices rtec-scrollto">' . esc_html( $message_text ) . '</p>';

		$message_html .= '<pre id="rtec_sub_errors" style="display: none;">';
		$errors        = $submission->get_errors();

		foreach ( $errors as $error ) {
			$message_html .= esc_html( $error ) . '</br>';
		}

		$message_html .= '</pre>';
	} elseif ( $status === 'filled' ) {
		$filled_text   = isset( $rtec_options['event_has_filled_during_submit'] ) ? $rtec_options['event_has_filled_during_submit'] : __( 'Sorry! Registrations just filled up for this event. You are not registered.', 'registrations-for-the-events-calendar' );
		$message_text  = rtec_get_text( $filled_text, __( 'Sorry! Registrations just filled up for this event. You are not registered.', 'registrations-for-the-events-calendar' ) );
		$message_html .= '<p class="rtec-success-message tribe-events-notices rtec-scrollto">' . $message_text . '</p>';

	} elseif ( $status === 'success' ) {
		$success_text = isset( $rtec_options['success_message'] ) ? $rtec_options['success_message'] : __( 'Success! Please check your email inbox for a confirmation message.', 'registrations-for-the-events-calendar' );
		$message_text = rtec_get_text( $success_text, __( 'Success! Please check your email inbox for a confirmation message.', 'registrations-for-the-events-calendar' ) );

		$message_html .= '<p class="rtec-success-message tribe-events-notices rtec-scrollto">' . $message_text . '</p>';

		if ( is_user_logged_in() && current_user_can( 'manage_options' ) && function_exists( 'rtec_get_attendees_dashboard_url' ) ) {
			$data     = $submission->get_data();
			$event_id = isset( $data['event_id'] ) ? absint( $data['event_id'] ) : 0;
			if ( $event_id ) {
				$dashboard_url = rtec_get_attendees_dashboard_url( $event_id );
				if ( $dashboard_url ) {
					$message_html .= '<p class="rtec-success-message rtec-admin-dashboard-link tribe-events-notices">';
					$message_html .= esc_html__( 'This message is only visible to administrators. You can view and manage this registration in your dashboard.', 'registrations-for-the-events-calendar' );
					$message_html .= ' <a href="' . esc_url( $dashboard_url ) . '" target="_blank" rel="noopener noreferrer" class="rtec-button rtec-button-dashboard">' . esc_html__( 'View in dashboard', 'registrations-for-the-events-calendar' ) . '</a>';
					$message_html .= '</p>';
				}
			}
		}

		$message_html = apply_filters( 'rtec_successful_submission_message', $message_html, $submission, $status );
	} elseif ( $status === 'closed' && $form ) {
		$message_html = $form->registrations_closed_message();
	} elseif ( $status === 'login' && $form ) {
		$message_html = $form->please_log_in_html();
	} else {
		$message_html = apply_filters( 'rtec_submission_' . $status, $message_html, $submission, $status );
	}

	echo $message_html;
}

/**
 * Checks for duplicate emails if the option is enabled
 *
 * @since 1.6
 */
function rtec_registrant_check_for_duplicate_email() {
	require_once rtec_plugin_path( 'includes/class-rtec-db.php' );

	$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$email    = is_email( $email ) ? $email : false;
	$event_id = isset( $_POST['event_id'] ) ? (int) $_POST['event_id'] : 0;

	$is_duplicate = false;

	if ( is_email( $email ) ) {
		$db           = new RTEC_Db();
		$is_duplicate = $db->is_duplicate_email( $email, $event_id );
	}

	$approved = ! $is_duplicate;
	$approved = apply_filters( 'rtec_email_approved_for_registration', $approved, $email, $event_id );

	$response = array(
		'approved' => true,
		'message'  => '',
	);

	if ( ! $approved ) {
		$options = get_option( 'rtec_options' );

		$message              = isset( $options['error_duplicate_message'] ) ? $options['error_duplicate_message'] : 'You have already registered for this event';
		$message_text         = rtec_get_text( $message, __( 'You have already registered for this event', 'registrations-for-the-events-calendar' ) );
		$response['approved'] = false;
		$response['message']  = '<p class="rtec-error-message" id="rtec-error-duplicate" role="alert">' . esc_html( $message_text ) . '</p>';
	}

	echo json_encode( $response );

	die();
}
add_action( 'wp_ajax_nopriv_rtec_registrant_check_for_duplicate_email', 'rtec_registrant_check_for_duplicate_email' );
add_action( 'wp_ajax_rtec_registrant_check_for_duplicate_email', 'rtec_registrant_check_for_duplicate_email' );

function rtec_refresh_event_info() {

	$rtec     = RTEC();
	$event_id = isset( $_POST['event_id'] ) ? (int) $_POST['event_id'] : 0;

	if ( ! $event_id
		|| ( ! is_post_publicly_viewable( $event_id ) && ! current_user_can( 'edit_post', $event_id ) )
		|| post_password_required( $event_id ) ) {
		wp_send_json_error();
	}

	$event_meta = rtec_get_event_meta( $event_id );

	// Get the attendance count template from options
	global $rtec_options;
	$template = isset( $rtec_options['attendance_count_message_template'] ) ? $rtec_options['attendance_count_message_template'] : __( 'Attendance: {num} / {max}', 'registrations-for-the-events-calendar' );
	$template = rtec_get_text( $template, __( 'Attendance: {num} / {max}', 'registrations-for-the-events-calendar' ) );
	
	$attendance_count_html = rtec_attendance_count_display( $event_id, $template );

	// Only include attendee list if it's enabled for this event
	$attendee_list_html = '';
	if ( $event_meta['show_registrants_data'] ) {
		$to_include           = array(
			'first',
			'last',
			'user_id',
		);
		$attendee_list_fields = apply_filters( 'rtec_attendee_list_fields', $to_include );
		$registrants_data     = $rtec->db_frontend->get_registrants_data( $event_meta, $attendee_list_fields );

		ob_start();
		do_action( 'rtec_the_attendee_list', $registrants_data );
		$attendee_list_html = ob_get_contents();
		ob_get_clean();
	}

	$return = array(
		'attendee_list' => $attendee_list_html,
		'attendance_count' => $attendance_count_html,
	);

	wp_send_json_success( $return );
}
add_action( 'wp_ajax_nopriv_rtec_refresh_event_info', 'rtec_refresh_event_info' );
add_action( 'wp_ajax_rtec_refresh_event_info', 'rtec_refresh_event_info' );

/**
 * Set the form location right away
 *
 * @since 1.0
 *
 * @since 2.4   logic added for The Events Calendar 4.7
 */
function rtec_form_location_init() {
	$options               = get_option( 'rtec_options' );
	$location              = isset( $options['template_location'] ) ? $options['template_location'] : 'tribe_events_single_event_before_the_content';
	$using_custom_template = isset( $options['using_custom_template'] ) ? $options['using_custom_template'] : false;

	if ( $using_custom_template ) {
		if ( $location !== 'shortcode' ) {
			add_action( $location, 'rtec_output_the_registration_form' );
		}
	} elseif ( ! class_exists( 'Tribe__Editor__Blocks__Abstract' ) ) {
		if ( $location !== 'shortcode' ) {
			add_action( $location, 'rtec_output_the_registration_form' );
		}
	}
}
add_action( 'init', 'rtec_form_location_init', 1 );

function rtec_output_the_registration_form() {
	echo rtec_the_registration_form();
}

/**
 *
 * @since 2.2
 */
function rtec_add_visitor_action_listener() {
	if ( isset( $_POST['rtec_visitor_submit'] ) ) {
		rtec_visitor_send_action_link();
	}
}
add_action( 'init', 'rtec_add_visitor_action_listener', 99 );

function rtec_check_action_before_post() {

	if ( ! is_admin() && isset( $_GET['action'] ) && $_GET['action'] === 'unregister' ) {
		global $rtec_options;
		$rtec   = RTEC();
		$action = sanitize_key( $_GET['action'] );

		$verification_data = array(
			'email'  => isset( $_GET['email'] ) ? sanitize_email( $_GET['email'] ) : '',
			'token'  => isset( $_GET['token'] ) ? sanitize_key( $_GET['token'] ) : '',
			'action' => $action,
		);

		$entry_exists = $rtec->db_frontend->maybe_verify_token( $verification_data );

		$args = array(
			'fields'   => array(
				'id',
				'event_id',
				'registration_date',
			),
			'where'    => array(
				array( 'action_key', $verification_data['token'], '=', 'string' ),
			),
			'order_by' => 'registration_date',
		);

		$entries = RTEC()->db_frontend->retrieve_entries( $args, false, 1, 'DESC' );

		$event_id = isset( $entries[0] ) ? $entries[0]['event_id'] : 0;

		$form = $rtec->form->instance();

		$form->build_form( $event_id );

		if ( $event_id !== 0 && $form->registration_deadline_has_passed() ) {
			if ( method_exists( 'Tribe__Notices', 'set_notice' ) ) {
				Tribe__Notices::set_notice( 'unregistered', __( 'You can no longer cancel your registration. The deadline has passed.', 'registrations-for-the-events-calendar' ) );
			}
		}
	}
}
add_action( 'init', 'rtec_check_action_before_post' );

/**
 * Set the form location right away
 *
 * @since 2.4.3
 */
function rtec_use_footer_to_add_form() {
	global $rtec_options;
	$location              = isset( $rtec_options['template_location'] ) ? $rtec_options['template_location'] : 'tribe_events_single_event_before_the_content';
	$using_custom_template = isset( $rtec_options['using_custom_template'] ) ? $rtec_options['using_custom_template'] : false;
	if ( $location !== 'shortcode' && class_exists( 'Tribe__Editor__Blocks__Abstract' ) && tribe_is_event() && is_single() && ! $using_custom_template ) {
		echo rtec_the_registration_form();
	}
	do_action( 'rtec_footer_listeners' );

	do_action( 'rtec_footer' );
}
add_action( 'wp_footer', 'rtec_use_footer_to_add_form', 1 );

/**
 * Generic success copy for cancel-by-email requests (no registrant-specific data).
 *
 * @since 3.2.3
 *
 * @return string
 */
function rtec_get_cancel_request_success_message() {
	global $rtec_options;

	$message = isset( $rtec_options['success_send_message'] ) ? $rtec_options['success_send_message'] : __( 'Check your email inbox for a cancel link.', 'registrations-for-the-events-calendar' );
	$message = rtec_get_text( $message, __( 'Check your email inbox for a cancel link.', 'registrations-for-the-events-calendar' ) );

	// Strip {placeholder} tokens so customized messages cannot leak PII via the response.
	$message = (string) preg_replace( '/\{[a-zA-Z0-9_.-]{2,}\}/u', '', (string) $message );

	return esc_html( trim( $message ) );
}

/**
 * Success HTML for cancel-by-email AJAX (identical for match and no-match).
 *
 * @since 3.2.3
 *
 * @return string
 */
function rtec_build_cancel_request_success_html() {
	return '<p class="rtec-success-message tribe-events-notices rtec-scrollto">' . rtec_get_cancel_request_success_message() . '</p>';
}

/**
 * Hash client IP with site salt so raw IPs are not stored in transient keys.
 *
 * @since 3.2.3
 *
 * @return string
 */
function rtec_cancel_request_client_hash() {
	$ip = '';
	if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}

	return md5( $ip . wp_salt( 'nonce' ) );
}

/**
 * @since 3.2.3
 *
 * @param int $event_id Event ID.
 * @return string
 */
function rtec_cancel_submit_rate_limit_key( $event_id ) {
	return 'rtec_cancel_sub_' . absint( $event_id ) . '_' . rtec_cancel_request_client_hash();
}

/**
 * @since 3.2.3
 *
 * @param int    $event_id     Event ID.
 * @param string $cancel_email Email address.
 * @return string
 */
function rtec_cancel_email_send_rate_limit_key( $event_id, $cancel_email ) {
	return 'rtec_cancel_mail_' . absint( $event_id ) . '_' . md5( strtolower( $cancel_email ) );
}

/**
 * IP × event rate limit for cancel-by-email probing.
 *
 * @since 3.2.3
 *
 * @param int $event_id Event ID.
 * @return bool
 */
function rtec_is_cancel_submit_rate_limited( $event_id ) {
	$count = (int) get_transient( rtec_cancel_submit_rate_limit_key( $event_id ) );
	$max   = (int) apply_filters( 'rtec_cancel_submit_rate_limit_max', 10, $event_id );

	return $count >= max( 1, $max );
}

/**
 * @since 3.2.3
 *
 * @param int $event_id Event ID.
 */
function rtec_record_cancel_submit_attempt( $event_id ) {
	$key    = rtec_cancel_submit_rate_limit_key( $event_id );
	$count  = (int) get_transient( $key );
	$window = (int) apply_filters( 'rtec_cancel_submit_rate_limit_window', 2 * MINUTE_IN_SECONDS, $event_id );
	set_transient( $key, $count + 1, max( MINUTE_IN_SECONDS, $window ) );
}

/**
 * Per-address cancel-email send rate limit.
 *
 * @since 3.2.3
 *
 * @param int    $event_id     Event ID.
 * @param string $cancel_email Email address.
 * @return bool
 */
function rtec_is_cancel_email_send_rate_limited( $event_id, $cancel_email ) {
	return (bool) get_transient( rtec_cancel_email_send_rate_limit_key( $event_id, $cancel_email ) );
}

/**
 * @since 3.2.3
 *
 * @param int    $event_id     Event ID.
 * @param string $cancel_email Email address.
 */
function rtec_record_cancel_email_send( $event_id, $cancel_email ) {
	$window = (int) apply_filters(
		'rtec_cancel_email_send_rate_limit_window',
		2 * MINUTE_IN_SECONDS,
		$event_id,
		$cancel_email
	);
	set_transient(
		rtec_cancel_email_send_rate_limit_key( $event_id, $cancel_email ),
		1,
		max( MINUTE_IN_SECONDS, $window )
	);
}

/**
 * Look up registrations for cancel-by-email and send a cancel link only on match.
 * Always returns the same success-shaped outcome to the caller; rate limits apply.
 *
 * @since 3.2.3
 *
 * @param int    $event_id     Event ID.
 * @param string $cancel_email Sanitized email address.
 * @return bool True when the caller should present the generic success message.
 */
function rtec_process_cancel_submission_for_event( $event_id, $cancel_email ) {
	$event_id     = absint( $event_id );
	$cancel_email = sanitize_email( $cancel_email );

	if ( ! $event_id || ! is_email( $cancel_email ) ) {
		return false;
	}

	// Still treat as success when rate limited — do not tip off scanners.
	if ( rtec_is_cancel_submit_rate_limited( $event_id ) ) {
		return true;
	}

	rtec_record_cancel_submit_attempt( $event_id );

	$rtec    = RTEC();
	$args    = array(
		'fields' => array(
			'id',
			'first',
			'last',
			'email',
			'venue',
			'phone',
			'other',
			'event_id',
			'custom',
			'action_key',
		),
		'where'  => array(
			array( 'email', $cancel_email, '=', 'string' ),
			array( 'event_id', $event_id, '=', 'int' ),
		),
	);
	$matches = $rtec->db_frontend->retrieve_entries( $args, false, 1 );

	if ( ! empty( $matches[0]['action_key'] ) && ! rtec_is_cancel_email_send_rate_limited( $event_id, $cancel_email ) ) {
		rtec_send_cancel_request_email( $event_id, $cancel_email, $matches[0] );
		rtec_record_cancel_email_send( $event_id, $cancel_email );
	}

	return true;
}

/**
 * Send the cancel-link email for a matched registration.
 *
 * @since 3.2.3
 *
 * @param int    $event_id     Event ID.
 * @param string $cancel_email Email address.
 * @param array  $registration Registration row.
 * @return bool
 */
function rtec_send_cancel_request_email( $event_id, $cancel_email, $registration ) {
	global $rtec_options;

	$form = new RTEC_Form();
	$form->build_form( $registration['event_id'] );
	$event_meta = $form->get_event_meta();

	if ( isset( $registration['custom'] ) ) {
		$registration['first'] = isset( $registration['first_name'] ) ? $registration['first_name'] : '';
		$registration['last']  = isset( $registration['last_name'] ) ? $registration['last_name'] : '';
	}

	$sanitized_data         = array_merge( $event_meta, $registration );
	$sanitized_data['date'] = $event_meta['start_date'];

	$unregister_link_text = isset( $rtec_options['unregister_link_text'] ) ? esc_html( $rtec_options['unregister_link_text'] ) : __( 'Cancel my registration', 'registrations-for-the-events-calendar' );
	$unregister_link_text = rtec_get_text( $unregister_link_text, __( 'Cancel my registration', 'registrations-for-the-events-calendar' ) );

	$unregister_message_template = isset( $rtec_options['unregister_message'] ) ? $rtec_options['unregister_message'] : rtec_generate_unregister_link( (int) $event_id, $registration['action_key'], $cancel_email, $unregister_link_text );
	$header_image                = isset( $rtec_options['html_email_header_img'] ) ? $rtec_options['html_email_header_img'] : false;

	$args = array(
		'template_type'         => 'confirmation',
		'content_type'          => 'html',
		'custom_template_pairs' => array(),
		'recipients'            => $cancel_email,
		'subject'               => array(
			'text' => get_the_title( $event_id ),
			'data' => $sanitized_data,
		),
		'body'                  => array(
			'message'      => $unregister_message_template,
			'data'         => $sanitized_data,
			'header_image' => $header_image,
		),
	);
	require_once rtec_plugin_path( 'includes/class-rtec-email.php' );
	$unregister_email = new RTEC_Email();
	$unregister_email->build_email( $args, true, $event_id );

	return (bool) $unregister_email->send_email();
}

/**
 * Non-AJAX fallback for cancel-by-email (same anti-enumeration contract as AJAX).
 *
 * @since 2.2
 */
function rtec_visitor_send_action_link() {
	global $rtec_options;

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public endpoint; rate limits mitigate abuse.
	if ( ! isset( $_POST['event_id'] ) || ! isset( $_POST['rtec-visitor_email'] ) ) {
		return '';
	}

	$email_error_message = isset( $rtec_options['email_error_message'] ) ? esc_html( $rtec_options['email_error_message'] ) : __( 'Please enter the email you registered with.', 'registrations-for-the-events-calendar' );
	$email_error_message = rtec_get_text( $email_error_message, __( 'Please enter the email you registered with.', 'registrations-for-the-events-calendar' ) );

	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$cancel_email = sanitize_email( wp_unslash( $_POST['rtec-visitor_email'] ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$event_id = absint( $_POST['event_id'] );

	// Format validation only — does NOT reveal whether an address is registered.
	if ( ! is_email( $cancel_email ) ) {
		if ( method_exists( 'Tribe__Notices', 'set_notice' ) ) {
			Tribe__Notices::set_notice( 'tool_status', $email_error_message );
		}
		return '';
	}

	if ( ! $event_id ) {
		return '';
	}

	if ( rtec_process_cancel_submission_for_event( $event_id, $cancel_email ) && method_exists( 'Tribe__Notices', 'set_notice' ) ) {
		Tribe__Notices::set_notice( 'tool_status', rtec_get_cancel_request_success_message() );
	}

	return '';
}

/**
 * Public cancel-by-email AJAX handler (anti-enumeration + rate limits).
 *
 * Always returns the same success-shaped response whether or not the email is registered.
 * Only a matching address receives email. IP and per-address sends are rate limited.
 *
 * @since 2.2
 */
function rtec_send_unregister_link() {
	global $rtec_options;

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public endpoint; rate limits mitigate abuse.
	if ( ! isset( $_POST['event_id'] ) || ! isset( $_POST['email'] ) ) {
		die();
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$event_id = absint( $_POST['event_id'] );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$cancel_email = sanitize_email( wp_unslash( $_POST['email'] ) );

	$email_error_message = isset( $rtec_options['email_error_message'] ) ? esc_html( $rtec_options['email_error_message'] ) : __( 'Please enter the email you registered with.', 'registrations-for-the-events-calendar' );
	$email_error_message = rtec_get_text( $email_error_message, __( 'Please enter the email you registered with.', 'registrations-for-the-events-calendar' ) );

	// Format validation only — does NOT reveal whether an address is registered.
	if ( ! is_email( $cancel_email ) ) {
		echo wp_json_encode(
			array(
				'error' => $email_error_message,
			)
		);
		die();
	}

	if ( ! $event_id ) {
		die();
	}

	rtec_process_cancel_submission_for_event( $event_id, $cancel_email );

	echo wp_json_encode(
		array(
			'success' => rtec_build_cancel_request_success_html(),
		)
	);
	die();
}
add_action( 'wp_ajax_rtec_send_unregister_link', 'rtec_send_unregister_link' );
add_action( 'wp_ajax_nopriv_rtec_send_unregister_link', 'rtec_send_unregister_link' );

function rtec_attendee_list( $registrants_data ) {
	ob_start();
	do_action( 'rtec_the_attendee_list', $registrants_data );
	$attendee_html = ob_get_contents();
	ob_get_clean();

	return $attendee_html;
}

function rtec_the_default_attendee_list( $registrants_data ) {
	$rtec = RTEC();
	$form = $rtec->form->instance();

	$form->get_registrants_data_html( $registrants_data );
}
add_action( 'rtec_the_attendee_list', 'rtec_the_default_attendee_list', 10, 1 );


function rtec_attendance_count_display_find_replace( $text, $search_replace ) {
	$working_text = $text;

	foreach ( $search_replace as $search => $replace ) {
		$working_text = str_replace( $search, $replace, $working_text );
	}

	return $working_text;
}

function rtec_attendance_count_display( $event_id, $template, $classes = '' ) {
	$event_id   = rtec_normalize_id( $event_id );
	$event_meta = rtec_get_event_meta( $event_id );

	if ( $event_meta['registrations_disabled'] ) {
		return;
	}

	$max       = $event_meta['limit_registrations'] ? $event_meta['max_registrations'] : '∞';
	$remaining = $event_meta['limit_registrations'] ? max( 0, (int) $max - (int) $event_meta['num_registered'] ) : '∞';

	$find_replace  = array(
		'{num}'       => $event_meta['num_registered'],
		'{max}'       => $max,
		'{remaining}' => $remaining,
	);
	$template_html = rtec_sanitize_outputted_html( rtec_attendance_count_display_find_replace( $template, $find_replace ) );

	$html = '';
	if ( ! empty( $event_id ) ) {
		$html .= '<div class="rtec-attendance-display' . $classes . '">';
		$html .= '<span>' . $template_html . '</span>';
		$html .= '</div>';
	}

	return $html;
}

add_action( 'tribe_events_after_the_meta', 'rtec_attendance_count_above_description_list' );
add_action( 'tribe_template_before_include:events/v2/list/event/description', 'rtec_attendance_count_above_description_list' );
function rtec_attendance_count_above_description_list() {
	global $rtec_options;

	$include_message = isset( $rtec_options['include_attendance_count_message'] ) ? $rtec_options['include_attendance_count_message'] : false;
	$locations       = isset( $rtec_options['attendance_count_message_location'] ) ? $rtec_options['attendance_count_message_location'] : array( 'above_button', 'above_description_list' );
	if ( $include_message && in_array( 'above_description_list', $locations, true ) ) {
		$template = isset( $rtec_options['attendance_count_message_template'] ) ? $rtec_options['attendance_count_message_template'] : __( 'Attendance: {num} / {max}', 'registrations-for-the-events-calendar' );
		$template = rtec_get_text( $template, __( 'Attendance: {num} / {max}', 'registrations-for-the-events-calendar' ) );
		echo rtec_attendance_count_display( get_the_id(), $template, ' tribe-common-b2' );
	}
}

/**
 * Load the critical notice for logged in users.
 */
function rtec_new_user_notice() {
	if ( ! function_exists( 'tribe_is_event' ) ) {
		return;
	}

	if ( ! tribe_is_event() || ! is_single() ) {
		return;
	}
	// Don't do anything for guests.
	if ( ! is_user_logged_in() ) {
		return;
	}

	// Only show this to users who are not tracked.
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Don't show if already dismissed.
	$new_status = get_transient( 'rtec_new_messages' );
	if ( $new_status !== 'yes' ) {
		return;
	}

	$rtec_statuses = get_option( 'rtec_statuses', array() );

	if ( isset( $rtec_statuses['new_user_dismiss'] ) ) {
		return;
	}

	?>
	<div class="rtec-new-user-notice rtec-new-user-notice-hide">
		<div class="rtec-new-user-notice-icon">
			<img src="<?php echo esc_url( rtec_plugin_url( 'assets/images/RU-Logo-150.png' ) ); ?>" width="45" height="45" alt="<?php esc_attr_e( 'Roundup WP', 'registrations-for-the-events-calendar' ); ?>" />
		</div>
		<div class="rtec-new-user-notice-text">
			<h3><?php esc_html_e( "You're viewing this event while logged in.", 'registrations-for-the-events-calendar' ); ?></h3>
			<p>
				<?php
				esc_html_e( "Your name and email are automatically filled in, and the system will detect if you've already registered for this event.", 'registrations-for-the-events-calendar' );
				?>
			</p>
		</div>
		<div class="rtec-new-user-notice-close">&times;</div>
	</div>
	<style type="text/css">
		.rtec-new-user-notice {
			position: fixed;
			bottom: 20px;
			right: 15px;
			background: #fff;
			box-shadow: 0 0 10px 0 #dedede;
			padding: 10px 10px;
			display: flex;
			align-items: center;
			justify-content: center;
			width: 425px;
			max-width: calc( 100% - 30px );
			border-radius: 6px;
			transition: bottom 700ms ease;
			z-index: 10000;
		}

		.rtec-new-user-notice h3 {
			font-size: 13px;
			color: #222;
			font-weight: 700;
			margin: 0 0 7px;
			padding: 0;
			line-height: 1;
			border: none;
		}

		.rtec-new-user-notice p {
			font-size: 12px;
			color: #7f7f7f;
			font-weight: 400;
			margin: 0 0 7px;
			padding: 0;
			line-height: 1.2;
			border: none;
		}

		.rtec-new-user-notice p a {
			color: #7f7f7f;
			font-size: 12px;
			line-height: 1.2;
			margin: 0;
			padding: 0;
			text-decoration: underline;
			font-weight: 400;
		}

		.rtec-new-user-notice p a:hover {
			color: #666;
		}

		.rtec-new-user-notice-icon img {
			height: auto;
			display: block;
			margin: 0;
		}

		.rtec-new-user-notice-icon {
			padding: 0;
			border-radius: 4px;
			flex-grow: 0;
			flex-shrink: 0;
			margin-right: 12px;
			overflow: hidden;
		}

		.rtec-new-user-notice-close {
			padding: 10px;
			margin: -12px -9px 0 0;
			border: none;
			box-shadow: none;
			border-radius: 0;
			color: #7f7f7f;
			background: transparent;
			line-height: 1;
			align-self: flex-start;
			cursor: pointer;
			font-weight: 400;
		}
		.rtec-new-user-notice-close:hover,
		.rtec-new-user-notice-close:focus{
			color: #111;
		}

		.rtec-new-user-notice.rtec-new-user-notice-hide {
			bottom: -200px;
		}
	</style>
	<?php

	if ( ! wp_script_is( 'jquery', 'queue' ) ) {
		wp_enqueue_script( 'jquery' );
	}
	?>
	<script>
		if ( 'undefined' !== typeof jQuery ) {
			jQuery( document ).ready( function ( $ ) {
				/* Don't show the notice if we don't have a way to hide it (no js, no jQuery). */
				$( document.querySelector( '.rtec-new-user-notice' ) ).removeClass( 'rtec-new-user-notice-hide' );
				$( document.querySelector( '.rtec-new-user-notice-close' ) ).on( 'click', function ( e ) {
					e.preventDefault();
					$( this ).closest( '.rtec-new-user-notice' ).addClass( 'rtec-new-user-notice-hide' );
					$.ajax( {
						url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
						method: 'POST',
						data: {
							action: 'rtec_dismiss_new_user_notice',
							nonce: '<?php echo esc_js( wp_create_nonce( 'rtec-new-user-notice' ) ); ?>',
						}
					} );
				} );
			} );
		}
	</script>
	<?php
}

add_action( 'wp_footer', 'rtec_new_user_notice', 300 );

function rtec_dismiss_new_user_notice() {

	check_ajax_referer( 'rtec-new-user-notice', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'registrations-for-the-events-calendar' ) ) );
	}

	$rtec_statuses = get_option( 'rtec_statuses', array() );

	if ( ! is_array( $rtec_statuses ) ) {
		$rtec_statuses = array();
	}

	$rtec_statuses['new_user_dismiss'] = true;

	update_option( 'rtec_statuses', $rtec_statuses, false );

	wp_die();
}

add_action( 'wp_ajax_rtec_dismiss_new_user_notice', 'rtec_dismiss_new_user_notice' );

/**
 * outputs the custom js from the "Customize" tab on the Settings page
 *
 * @since 1.0
 */
function rtec_custom_js() {
	$options        = get_option( 'rtec_options' );
	$rtec_custom_js = isset( $options['custom_js'] ) ? $options['custom_js'] : '';

		if ( ! empty( $rtec_custom_js ) ) {
		?>
<!-- Registrations For the Events Calendar JS -->
<script type="text/javascript">
	jQuery(document).ready(function($) {
		<?php echo wp_unslash( $rtec_custom_js ) . "\r\n"; ?>
	});
</script>
		<?php
	}
}
add_action( 'wp_footer', 'rtec_custom_js', 20 );

/**
 * outputs the custom css from the "Customize" tab on the Settings page
 *
 * @since 1.0
 */
function rtec_custom_css() {
	$options         = get_option( 'rtec_options' );
	$rtec_custom_css = isset( $options['custom_css'] ) ? $options['custom_css'] : '';

	if ( ! empty( $rtec_custom_css ) ) {
		echo '<!-- Registrations For the Events Calendar CSS -->' . "\r\n";
		echo "<style type='text/css'>" . "\r\n";
		if ( ! empty( $rtec_custom_css ) ) {
			echo wp_unslash( $rtec_custom_css ) . "\r\n";
		}
		echo '</style>' . "\r\n";
	}
}
add_action( 'wp_head', 'rtec_custom_css' );

/**
 * Register front-end styles (shared by wp_enqueue_scripts and blocks).
 *
 * @since 3.0
 */
function rtec_register_frontend_styles() {
	if ( ! wp_style_is( 'rtec_common', 'registered' ) ) {
		wp_register_style( 'rtec_common', rtec_frontend_asset_url( 'assets/frontend/css/rtec-common.css' ), array(), RTEC_VERSION );
	}
	if ( ! wp_style_is( 'rtec_styles', 'registered' ) ) {
		wp_register_style( 'rtec_styles', rtec_frontend_asset_url( 'assets/frontend/css/rtec-styles.css' ), array( 'rtec_common' ), RTEC_VERSION );
	}
}

/**
 * javascript and CSS files for the feed
 *
 * @since 1.0
 */
function rtec_scripts_and_styles() {
	rtec_register_frontend_styles();
	wp_enqueue_style( 'rtec_common' );
	wp_enqueue_style( 'rtec_styles' );

	// Backwards compatibility: enqueue legacy front-end CSS when requested (e.g. after upgrade or customizations).
	$enqueue_legacy_styles = apply_filters( 'rtec_enqueue_legacy_styles', false );
	if ( $enqueue_legacy_styles ) {
		wp_enqueue_style( 'rtec_styles_legacy', rtec_frontend_asset_url( 'assets/frontend/css/rtec-styles-legacy.css' ), array( 'rtec_styles' ), RTEC_VERSION );
	}

	wp_enqueue_script( 'rtec_scripts', rtec_frontend_asset_url( 'assets/frontend/js/rtec-scripts.js' ), array( 'jquery' ), RTEC_VERSION, true );

	wp_register_script( 'rtec_recaptcha', 'https://www.google.com/recaptcha/api.js?onload=rtecRecaptchaCallback&render=explicit' );

	$options              = get_option( 'rtec_options' );
	$check_for_duplicates = isset( $options['check_for_duplicates'] ) ? $options['check_for_duplicates'] : false;
	$rtec_localize        = array(
		'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
		'checkForDuplicates' => $check_for_duplicates,
		'translations'       => array(
			'honeypotClear' => __( 'I am not a robot', 'registrations-for-the-events-calendar' ),
		),
	);
	if ( is_user_logged_in() ) {
		$rtec_localize['loggedInUnregisterNonce'] = wp_create_nonce( 'rtec_logged_in_unregister' );
	}
	wp_localize_script(
		'rtec_scripts',
		'rtec',
		$rtec_localize
	);
}
add_action( 'wp_enqueue_scripts', 'rtec_scripts_and_styles' );
