<?php
// Tests only: answers the plugin's status check, so no test calls the real
// service. The chatbot's id decides the answer, and the last request is kept.
add_filter(
	'pre_http_request',
	function ( $reply, $args, $url ) {
		if ( false === strpos( $url, '/api/widget/' ) ) {
			return $reply;
		}
		update_option(
			'fake_service_request',
			wp_json_encode(
				array(
					'url'        => $url,
					'user_agent' => $args['user-agent'],
					'ssl'        => $args['sslverify'],
				)
			)
		);
		$id = basename( $url );
		if ( 'cannot-check' === $id ) {
			return new WP_Error( 'http_request_failed', 'Timed out' );
		}
		return array(
			'headers'  => array(),
			'cookies'  => array(),
			'filename' => null,
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'body'     => wp_json_encode( array( 'data' => array( 'available' => 'shear-bliss' === $id ) ) ),
		);
	},
	10,
	3
);
