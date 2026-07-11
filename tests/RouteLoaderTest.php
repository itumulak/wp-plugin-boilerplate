<?php
use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;
use Itumulak\Includes\Routes\SampleNotes;
use Itumulak\Includes\Routes\NewsLetterSample;

class RouteLoaderTest extends TestCase {
	protected $wpdb_mock;

	public function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', dirname( __DIR__, 3 ) . '/' );
		}

		if ( ! defined( 'WPPB_PATH' ) ) {
			define( 'WPPB_PATH', dirname( __DIR__, 2 ) . '/' );
		}

		global $wpdb;
		$wpdb_mock         = Mockery::mock( 'alias:\wpdb' );
		$wpdb_mock->prefix = 'wp_';
		$wpdb_mock->shouldReceive( '__construct' )->byDefault();
		$wpdb_mock->shouldReceive( 'get_var' )->byDefault()->andReturn( false );
		$wpdb = $wpdb_mock;
	}

	public function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();

		global $wpdb;
		$wpdb = null;
	}

	/**
	 * @dataProvider routeClassProvider
	 */
	public function testRegisterRoutesMethodExists( string $fqcn ): void {
		$this->assertTrue(
			method_exists( $fqcn, 'register_routes' ),
			"Route class {$fqcn} is missing the register_routes() method."
		);
	}

	/**
	 * @dataProvider routeClassProvider
	 */
	public function testRegisterRoutesRegistersValidCallbacks( string $fqcn ): void {
		$instance = new $fqcn();

		Functions\when( 'register_rest_route' )->alias(
			function ( $namespace, $route, $args ) use ( $fqcn ) { // phpcs:ignore
				$this->assertIsString( $namespace, "{$fqcn} - First param (namespace) must be a string." );
				$this->assertIsString( $route, "{$fqcn} - Second param (route) must be a string." );
				$this->assertIsArray( $args, "{$fqcn} - Third param must be an array." );

				$this->assertArrayHasKey( 'callback', $args, "{$fqcn} - Missing 'callback' key." );

				$callback = $args['callback'];

				$this->assertIsArray( $callback, "{$fqcn} - 'callback' must be an [object, method] array." );
				$this->assertCount( 2, $callback, "{$fqcn} - 'callback' array must contain exactly an object and a method name." );

				list( $object, $method ) = $callback;

				$this->assertTrue(
					method_exists( $object, $method ),
					"{$fqcn} - callback method '{$method}' does not exist on " . get_class( $object ) . '.'
				);

				$this->assertTrue(
					is_callable( $callback ),
					"{$fqcn} - callback [" . get_class( $object ) . ", {$method}] is not callable."
				);
			}
		);

		$instance->register_routes();
	}

	public function routeClassProvider(): array {
		return array(
			SampleNotes::class      => array( SampleNotes::class ),
			NewsLetterSample::class => array( NewsLetterSample::class ),
		);
	}
}
