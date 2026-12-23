<?php
/**
 * Tests for the download date filter.
 *
 * Runs the real class against small stand-ins for WordPress and WooCommerce. Usage: php tests/run.php
 */

error_reporting( E_ALL );
set_error_handler( function ( $no, $message, $file, $line ) { throw new ErrorException( $message, 0, $no, $file, $line ); } );
date_default_timezone_set( 'UTC' );
define( 'ABSPATH', __DIR__ );

class WC_DateTime extends DateTime {}
class WC_Subscriptions {}
class File {
	public function __construct( public $name ) {}
	public function get_name() { return $this->name; }
}
class Product {
	public function __construct( public $id, public $type, public $files ) {}
	public function get_id() { return $this->id; }
	public function is_downloadable() { return true; }
	public function is_type( $types ) { return in_array( $this->type, (array) $types, true ); }
	public function get_downloads() { return array_map( fn( $name ) => new File( $name ), $this->files ); }
}
class WC_Order_Item_Product {
	public function __construct( public $product, public $parent = 0 ) {}
	public function get_product() { return $this->product; }
	public function get_variation_id() { return $this->parent ? $this->product->id : 0; }
	public function get_product_id() { return $this->parent ? $this->parent : $this->product->id; }
}
class Subscription {
	public function __construct( public $id, public $items, public $start, public $end ) {}
	public function get_id() { return $this->id; }
	public function get_type() { return 'shop_subscription'; }
	public function get_billing_period() { return 'year'; }
	public function get_billing_interval() { return 1; }
	public function get_items() { return $this->items; }
	public function get_date( $type ) { return 'end' === $type ? $this->end : $this->start; }
}

function add_filter() {}
function apply_filters( $hook, $value ) { return $value; }
function get_post_meta( $id, $key ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; }
function wp_get_post_parent_id( $id ) { return 31 === $id ? 30 : 0; }
$user_id = 1;
function get_current_user_id() { return $GLOBALS['user_id']; }
function WC() { return (object) array( 'customer' => null ); }
function wcs_get_subscription( $id ) { return $GLOBALS['subscriptions'][ $id ] ?? false; }
function wcs_get_subscriptions() { return $GLOBALS['subscriptions']; }

require dirname( __DIR__ ) . '/classes/class-product-downloads-frontend.php';

$failed = 0;
function check( $label, $expected, $actual ) {
	global $failed;
	$ok = $expected === $actual;
	echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $label . ( $ok ? '' : ' ' . json_encode( $actual ) ) . "\n";
	$failed += $ok ? 0 : 1;
}
function day( $change ) { return gmdate( 'Y-m-d', strtotime( $change ) ); }
function account( $files ) {
	$downloads = array();
	foreach ( $files as list( $product, $name ) ) {
		$downloads[] = array( 'product_id' => $product, 'download_name' => $name, 'file' => array( 'name' => $name ) );
	}
	return array_column( ( new woocommerce\Product_Downloads_Frontend() )->get_downloadable_products( $downloads ), 'download_name' );
}

$files = array( 'old', 'first', 'recent', 'future', 'undated' );
$dates = implode( ',', array( '2016-05-01', day( '-20 months' ), day( '-1 month' ), day( '+1 month' ) ) );
$ends  = implode( ',', array( '2016-10-01', day( '-14 months' ), day( '+5 months' ), day( '+7 months' ) ) );
$meta  = array(
	20 => array( '_enable_subscription_download_filtering' => 'yes', '_wc_file_dates' => $dates, '_wc_file_dates_end' => $ends ),
	30 => array( '_enable_subscription_download_filtering' => 'yes' ),
	31 => array( '_wc_variation_file_dates' => $dates, '_wc_variation_file_dates_end' => $ends ),
);
$plan      = new WC_Order_Item_Product( new Product( 20, 'subscription', $files ) );
$variation = new WC_Order_Item_Product( new Product( 31, 'subscription_variation', $files ), 30 );
$all       = array_map( fn( $name ) => array( 20, $name ), $files );

$subscriptions = array( 1 => new Subscription( 1, array( $plan ), day( '-24 months' ), day( '-12 months' ) ) );
check( 'an ended subscription gets the files of its period, never a future file', array( 'first', 'undated' ), account( $all ) );

$subscriptions = array( 1 => new Subscription( 1, array( $plan ), day( '-24 months' ), 0 ) );
check( 'a subscription without an end date runs until today', array( 'first', 'recent', 'undated' ), account( $all ) );

check( 'products without filtering are left alone, also with the same file name', array( 'map', 'map' ), account( array( array( 40, 'map' ), array( 41, 'map' ) ) ) );
$subscriptions = array();
check( 'also without a subscription', array( 'map' ), account( array( array( 40, 'map' ) ) ) );
check( 'a filtered product without a subscription shows nothing', array(), account( array( array( 20, 'recent' ) ) ) );

$subscriptions = array( 1 => new Subscription( 1, array( $plan ), day( '-24 months' ), day( '-12 months' ) ) );
$user_id       = 0;
check( 'without a customer the subscriptions of others do not count', array(), account( $all ) );
$user_id       = 1;

$subscriptions = array( 1 => new Subscription( 1, array( $variation ), day( '-24 months' ), day( '-12 months' ) ) );
check( 'a variation uses its own dates', array( 'first', 'undated' ), account( array_map( fn( $name ) => array( 31, $name ), $files ) ) );

$broken        = new WC_Order_Item_Product( false, 20 );
$subscriptions = array( 1 => new Subscription( 1, array( $broken, $plan ), day( '-24 months' ), day( '-12 months' ) ) );
check( 'a deleted product is skipped', array( 'first', 'undated' ), account( $all ) );

$subscriptions = array(
	1 => new Subscription( 1, array( $plan ), day( '-2 months' ), day( '+10 months' ) ),
	2 => new Subscription( 2, array( $plan ), day( '-24 months' ), day( '-12 months' ) ),
);
$frontend = new woocommerce\Product_Downloads_Frontend();
$items    = array_map( fn( $name ) => array( 'name' => $name, 'file' => $name ), $files );
$frontend->get_item_downloadable_products( $items, $plan, $subscriptions[1] );
check( 'the dates of an earlier subscription do not count', array( 'first', 'undated' ), array_column( $frontend->get_item_downloadable_products( $items, $plan, $subscriptions[2] ), 'name' ) );

$subscriptions[2] = new Subscription( 2, array( $variation ), day( '-24 months' ), day( '-12 months' ) );
$meta[30] = array( '_enable_subscription_download_filtering' => 'no' );
$meta[31]['_enable_subscription_download_filtering'] = 'yes';
check( 'a variation with its own switch is filtered in orders and emails', array( 'first', 'undated' ), array_column( $frontend->get_item_downloadable_products( $items, $variation, $subscriptions[2] ), 'name' ) );

$meta[20]['_wc_file_dates']     = day( 'now' );
$meta[20]['_wc_file_dates_end'] = '';
$subscriptions = array( 1 => new Subscription( 1, array( $plan ), day( '-24 months' ), 0 ) );
check( 'a file released today is shown today', array( 'old' ), account( array( array( 20, 'old' ) ) ) );
$plan->product->files = array( '40|map' );
check( 'names that look alike stay apart', array( 'map', '40|map' ), account( array( array( 40, 'map' ), array( 20, '40|map' ) ) ) );

function add_action() {}
function sanitize_key( $value ) { return $value; }
function wc_clean( $value ) { return $value; }
function wp_verify_nonce( $nonce, $action ) { return $nonce === $action; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][ $id ][ $key ] = $value; }
require dirname( __DIR__ ) . '/classes/class-product-downloads-edit.php';
$edit = ( new ReflectionClass( 'woocommerce\Product_Downloads_Edit' ) )->newInstanceWithoutConstructor();
foreach ( array( 'wrong' => null, 'save-variations' => '2026-05-01' ) as $nonce => $expected ) {
	$meta[60] = array();
	$_POST    = array( 'security' => $nonce, '_wc_variation_file_dates' => array( 60 => array( '2026-05-01' ) ) );
	$edit->save_variation_meta( 60, 0 );
	check( 'variation dates with nonce ' . $nonce, $expected, $meta[60]['_wc_variation_file_dates'] ?? null );
}

echo $failed ? "\n$failed failed\n" : "\nAll passed\n";
exit( $failed ? 1 : 0 );
