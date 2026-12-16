<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit();
}

$options = get_option( 'rtec_options', array() );
global $wpdb;

if ( ! class_exists( 'Registrations_For_The_Events_Calendar_Pro' ) ) {
	// If the user is preserving the settings then don't delete them
	if ( ! ( isset( $options['preserve_db'] ) && $options['preserve_db'] == true ) && ! ( isset( $options['preserve_settings'] ) && $options['preserve_settings'] == true ) ) {
		// clean up options from the database
		delete_option( 'rtec_options' );
		delete_option( 'rtec_db_version' );
		delete_transient( 'rtec_new_registrations' );

		// Onboarding wizard and settings checklist (single option + transients)
		delete_option( 'rtec_onboarding_state' );
		delete_transient( 'rtec_onboarding_success_event_id' );
		delete_transient( 'rtec_onboarding_success_event_url' );

		// Only RTEC's own keys (all start with _RTEC or _rtec). "_" is a LIKE wildcard, so it is escaped.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
				$wpdb->esc_like( '_RTEC' ) . '%',
				$wpdb->esc_like( '_rtec' ) . '%'
			)
		);
	}

	if ( ! ( isset( $options['preserve_db'] ) && $options['preserve_db'] == true ) && ! ( isset( $options['preserve_registrations'] ) && $options['preserve_registrations'] == true ) ) {
		// delete the registrations table
		$wpdb->query( 'DROP TABLE IF EXISTS ' . esc_sql( $wpdb->prefix ) . 'rtec_registrations' );

		delete_transient( 'rtec_new_registrations' );
	}

	// Migration state is operational plugin data, not preserved settings or registrations.
	delete_option( 'rtec_migration_status' );
	delete_option( 'rtec_migration_missed' );
	delete_option( 'rtec_migration_date' );
	delete_option( 'rtec_migration_wizard_state' );
	$evge_migration_state = get_option( 'evge_migration_wizard_state', array() );
	if ( is_array( $evge_migration_state ) && ! empty( $evge_migration_state['started_from_rtec'] ) ) {
		delete_option( 'evge_migration_wizard_state' );
	}
	delete_metadata( 'user', 0, 'rtec_migration_wizard_dashboard_notice_dismissed', '', true );

	// reset WP_Query
	wp_reset_postdata();
}
