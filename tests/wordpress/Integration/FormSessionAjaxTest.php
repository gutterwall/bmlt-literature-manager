<?php
/**
 * The admin-ajax.php action that gives each copy of the order form its own tokens.
 */

namespace BmltLitTest;

class FormSessionAjaxTest extends \WP_Ajax_UnitTestCase {

	private function call() {
		try {
			$this->_handleAjax( \BMLT_Lit\Front\Front::SESSION_ACTION );
		} catch ( \WPAjaxDieContinueException $e ) {
			unset( $e );
		}
		$res                 = json_decode( $this->_last_response, true );
		$this->_last_response = '';
		return $res;
	}

	public function test_visitors_and_logged_in_users_get_fresh_values() {
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$one                       = $this->call();
		$two                       = $this->call();
		$this->assertTrue( $one['success'] );
		$this->assertNotSame( $one['data']['token'], $two['data']['token'] );
		$this->assertMatchesRegularExpression( '/^\d+\.[0-9a-f]{64}$/', $one['data']['ts'] );
		$this->assertSame( 1, wp_verify_nonce( $one['data']['nonce'], 'bmlt_lit_submit_order' ) );

		// Logged in: the security token is the user's own, as the order form checks it for them.
		wp_set_current_user( self::factory()->user->create() );
		$mine = $this->call();
		$this->assertSame( 1, wp_verify_nonce( $mine['data']['nonce'], 'bmlt_lit_submit_order' ) );
		$this->assertNotSame( $one['data']['nonce'], $mine['data']['nonce'] );
	}

	public function test_only_post() {
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$res                       = $this->call();
		$this->assertFalse( $res['success'] );
		$_SERVER['REQUEST_METHOD'] = 'POST';
	}
}
