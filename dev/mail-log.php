<?php
/**
 * Dev only (new store, symlinked into mu-plugins, so __DIR__ is dev/): logs every email to dev/sites/new-mail.log.
 * "attempt" = wp_mail() was called; "SENT" = no filter stopped it (it would go out on a real server).
 * Relaunch must keep the SENT count at 0 while a migration runs.
 */
$relaunch_mail_log = function ( $line ) {
	file_put_contents( __DIR__ . '/sites/new-mail.log', gmdate( 'c' ) . ' ' . $line . "\n", FILE_APPEND );
};
add_filter(
	'wp_mail',
	function ( $args ) use ( $relaunch_mail_log ) {
		$relaunch_mail_log( 'attempt to=' . implode( ',', (array) $args['to'] ) . ' subject=' . $args['subject'] );
		return $args;
	},
	1
);
// Last in line, after Relaunch's block (priority 999): null here means nothing stopped the email.
// (PHPMailer itself fails locally on the wordpress@localhost sender, so this is the honest point to count.)
add_filter(
	'pre_wp_mail',
	function ( $short, $atts ) use ( $relaunch_mail_log ) {
		if ( null === $short ) {
			$relaunch_mail_log( 'SENT to=' . implode( ',', (array) $atts['to'] ) . ' subject=' . $atts['subject'] );
		}
		return $short;
	},
	PHP_INT_MAX,
	2
);
