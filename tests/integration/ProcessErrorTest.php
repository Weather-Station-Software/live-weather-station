<?php
/**
 * A background process which fails with an Error (not only an Exception) does not stay "running".
 */

use WeatherStation\Process\Process;

class LwsFailingProcess extends Process {
	public $saved = array();

	public function __construct() {
		$this->init( 'LwsFailingProcess' );
	}

	public function state() {
		return $this->state;
	}

	protected function load() {}

	protected function save() {
		$this->saved[] = $this->state;
	}

	protected function uuid() {
		return 'lws-test';
	}

	protected function execution_mode() {
		return $this->state_schedule;
	}

	protected function name( $translated = true ) {
		return 'Failing';
	}

	protected function description() {
		return 'Failing process';
	}

	protected function message() {
		return '';
	}

	protected function priority() {
		return 1;
	}

	protected function is_needed() {
		return true;
	}

	protected function is_terminated() {
		return false;
	}

	protected function is_in_error() {
		return false;
	}

	protected function init_core() {}

	protected function run_core() {
		intdiv( 1, 0 );
	}
}

class ProcessErrorTest extends WP_UnitTestCase {

	public function test_error_in_a_process_resets_its_state() {
		$process = new LwsFailingProcess();
		$process->run();
		$this->assertSame( 'schedule', $process->state() );
		$this->assertSame( array( 'running', 'schedule' ), $process->saved );
	}
}
