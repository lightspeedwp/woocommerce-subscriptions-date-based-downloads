<?php
/**
 * Frontend Filters
 *
 * @package   WooCommerce Subscription Date Based Downloads
 * @author    LightSpeed
 * @license   GPL-3.0+
 * @link
 * @copyright 2017 LightSpeedDevelopment
 */
namespace woocommerce;

defined( 'ABSPATH' ) || exit;


/*
 * TODO
 *
 * Run through the available downloads
 * find out if the product is a subscription
 * if it is check what the renewal interval is
 * look for a completed order in that interval with the product_id attached to the order
 */

/**
 * Product Retailers Admin Edit Screen
 *
 * @since 1.0.0
 */
class Product_Downloads_Frontend {

	/*
	 * Holds the downloadable files from the actual product.
	 */
	protected $downloadable_files = array();

	/*
	 * Holds the downloadable files dates.
	 */
	protected $file_dates = array();

	/*
	 * Holds the downloadable files dates.
	 */
	protected $file_end_dates = array();

	/*
	 * Holds the array of the customers orders
	 */
	protected $orders = false;

	/*
	 * Holds the array of the customers ordersby product ID
	 */
	protected $orders_by_product = false;

	/*
	 * Holds the array of subscription intervals by product ID
	 */
	protected $subscription_intervals = array();

	/*
	 * Holds the keys for the downloads we need to unset
	 */
	protected $unset_array = false;

	/*
	 * Holds the ID of the product that is being sorted
	 */
	protected $current_product_id = false;

	/**
	 * Initialize and setup the retailer add/edit screen.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {

		add_filter( 'woocommerce_customer_get_downloadable_products', array(
			$this,
			'get_downloadable_products',
		), 20, 1 );

		add_filter( 'woocommerce_get_item_downloads', array(
			$this,
			'get_item_downloadable_products',
		), 20, 3 );

		add_filter( 'woocommerce_subscription_item_download_statuses', array(
			$this,
			'subscription_item_download_statuses',
		), 20, 1 );

		add_filter( 'woocommerce_order_is_download_permitted', array(
			$this,
			'order_is_download_permitted',
		), 20, 2 );
	}

	/**
	 * Allows on-hold, cancelled or expired subscriptions to view their items.
	 * @param $statuses
	 *
	 * @return array
	 */
	public function subscription_item_download_statuses( $statuses ) {
		$statuses[] = 'on-hold';
		$statuses[] = 'cancelled';
		$statuses[] = 'expired';
		return $statuses;
	}

	/**
	 * Aloow all subscriptions to download is they have a payment date.
	 * @param $allow string
	 * @param $order object \WC_Order()
	 *
	 * @return mixed
	 */
	public function order_is_download_permitted( $allow, $order ) {
		if ( 'shop_subscription' === $order->get_type() ) {
			$items = $order->get_items();
			if ( ! empty( $items ) ) {
				/**
				 * @var $item \WC_Order_Item_Product()
				 */
				foreach ( $items as $item ) {
					$product       = $item->get_product();
					$enable_filter = get_post_meta( $item->get_product_id(), '_enable_subscription_download_filtering', true );
					if ( 'yes' === $enable_filter ) {
						$allow = true;
					}
				}
			}
		}
		return $allow;
	}

	/**
	 * Filters the Downloadable Files by the dates you have orders
	 *
	 * @param $downloads array
	 * @return array
	 */

	public function get_downloadable_products( $downloads ) {

		// Run through each download
		// Check if the file date fits in between the "order" ranges you qualify for.
		// Run through each of the products.
		if ( class_exists( 'WC_Subscriptions' ) && ! empty( $downloads ) ) {

			$this->index_valid_subscription_dates();
			$unset_array = array();

			foreach ( $downloads as $download_key => $download ) {

				// Check if the download has a completed order or not for the date of the current file.
				if ( ! $this->has_valid_date( $download ) ) {
					$unset_array[] = $download_key;
				}
			}

			// Remove the files that you dont have access to.
			if ( false !== $unset_array && is_array( $unset_array ) && ! empty( $unset_array ) ) {
				foreach ( $unset_array as $unset ) {
					unset( $downloads[ $unset ] );
				}
			}
		}
		$downloads = $this->remove_duplicate_downloads( $downloads );
		$downloads = $this->sort_downloadable_products( $downloads );
		return $downloads;
	}

	function sort_downloads($a, $b)
	{

		$a_index = array_search( $a, $this->downloadable_files[ $this->current_product_id ] ?? array(), true );
		if ( '' === $a_index || false === $a_index ) {
			$a_index = 0;
		}
		$b_index = array_search( $b, $this->downloadable_files[ $this->current_product_id ] ?? array(), true );
		if ( '' === $b_index || false === $b_index ) {
			$b_index = 0;
		}

		if ( $a_index == $b_index ) {
			return 0;
		}
		return ( $a_index < $b_index ) ? -1 : 1;
	}

	/**
	 * Remove Duplicate Downloads
	 * @param $downloads
	 * @return array
	 */
	private function sort_downloadable_products( $downloads, $product_id = false ) {

		if ( ! empty( $downloads ) ) {
			//first, sort them into their products

			$sorting_hat = array();

			foreach( $downloads as $download_key => $download ) {

				if ( false !== $product_id ) {
					$sorting_hat[ $product_id ][ $download_key ] = $download['name'];
				} else {
					$sorting_hat[ $download['product_id'] ][ $download_key ] = $download['download_name'];
				}
			}

			$new_hat = array();

			//the sort each product by the original file index.
			foreach( $sorting_hat as $hat_product => $hat ) {
				$this->current_product_id = $hat_product;
				uasort( $hat, array( $this, 'sort_downloads' ) );
				$new_hat[ $hat_product ] = $hat;
				$this->current_product_id = false;
			}


			if ( ! empty( $new_hat ) ) {
				$new_downloads = array();

				foreach( $new_hat as $hat_key => $hat_values ) {
					if ( ! empty( $hat_values ) ) {
						foreach( $hat_values as $hat_value_key => $hat_value ) {
							$new_downloads[] = $downloads[ $hat_value_key ];
						}
					}
				}

				if ( ! empty( $new_downloads ) ) {
					$downloads = $new_downloads;
				}
			}

		}

		return $downloads;
	}


	/**
	 * Filters the Downloadable Files by the dates you have orders
	 *
	 * @param   $downloads array
	 * @param   $item \WC_Order_Item_Product()
	 * @param   $order \WC_Order()
	 *
	 * @return array
	 */
	public function get_item_downloadable_products( $downloads, $item, $order ) {

		// Only restrict subscription products
		if ( 'shop_subscription' !== $order->get_type() ) {
			return $downloads;
		}
		//if ( class_exists( 'WC_Subscriptions' ) && ! empty( $downloads ) ) {

			$this->index_valid_subscription_dates( $order->get_id() );
			$product_id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();

			$unset_array = array();

			foreach ( $downloads as $download_key => $download ) {

				if ( ! isset( $download['product_id'] ) ) {
					$download['product_id'] = $product_id;
				}

				// Check if the download has a completed order or not for the date of the current file.
				if ( ! $this->has_valid_date( $download ) ) {
					$unset_array[] = $download_key;
				}
			}

			// Remove the files that you dont have access to.
			if ( false !== $unset_array && is_array( $unset_array ) && ! empty( $unset_array ) ) {
				foreach ( $unset_array as $unset ) {
					unset( $downloads[ $unset ] );
				}
			}
		//}
		$downloads = $this->remove_duplicate_downloads( $downloads );
		$downloads = $this->sort_downloadable_products( $downloads, $product_id );
		return $downloads;
	}


	/**
	 * Sorts the file dates out into an array by Product ID and download index
	 *
	 * @param $item_id bool | string
	 */

	private function index_valid_subscription_dates( $item_id = false ) {

		// Start clean. The dates of an earlier subscription, maybe of another customer, must not count.
		$this->subscription_intervals = array();
		$my_subscriptions             = array();

		if ( false !== $item_id ) {
			$subscription = wcs_get_subscription( $item_id );
			if ( false !== $subscription && '' !== $subscription ) {
				$my_subscriptions[ $item_id ] = $subscription;
			}
		} else {
			$customer_id = WC()->customer ? WC()->customer->get_id() : get_current_user_id();

			// Without a customer the query would return the subscriptions of everybody.
			if ( $customer_id ) {
				$subscription_args = array(
					'subscriptions_per_page' => 100,
					'paged'                  => 1,
					'customer_id'            => $customer_id,
				);
				$my_subscriptions = wcs_get_subscriptions( $subscription_args );
			}
		}

		if ( ! empty( $my_subscriptions ) ) {

			/**
			 * Run through each subscription and gather the orders
			 * @var $subscription \WC_Subscription
			 */
			foreach ( $my_subscriptions as $sub_id => $subscription ) {

				$period   = $subscription->get_billing_period();
				$interval = $subscription->get_billing_interval();

				$items = $subscription->get_items();
				if ( ! empty( $items ) ) {
					$product_ids = array();

					/**
					 * Run through each item looking for a downloadable subscription
					 * @var $item \WC_Order_Item_Product
					 */
					foreach ( $items as $item ) {

						if ( $item instanceof \WC_Order_Item_Product ) {

							$product = $item->get_product();

							// Only check the download if the filter is enabled, and the product is a Downloadable Subscription.
							if ( $product && $this->is_filter_enabled( $product->get_id() ) && $product->is_downloadable() && $product->is_type( array(
									'subscription_variation',
									'subscription',
							) ) ) {
								$product_ids[] = $product->get_id();
								$this->index_downloads( $product );
								$this->index_dates( $product );
							}
						}
					}

					if ( ! empty( $product_ids ) ) {
						$date_start_obj = new \WC_DateTime( $subscription->get_date( 'date_created' ) );

						// This is 0 for a subscription without an end date.
						$date_end = $subscription->get_date( 'end' );

						foreach ( $product_ids as $pid ) {
							if ( empty( $date_end ) ) {
								$this->subscription_intervals[ $pid ][] = $this->generate_range_from_date( $date_start_obj, $interval, $period );
							} else {
								$date_end_obj = new \WC_DateTime( $date_end );

								$this->subscription_intervals[ $pid ][] = array( 'start' => $date_start_obj, 'end' => $date_end_obj );
							}
						}
					}
				}
			}
		}
		$this->subscription_intervals = apply_filters( 'wc_pdd_subscription_intervals', $this->subscription_intervals );
	}

	/**
	 * Returns a start and end date for a subscription without an end date. It is still running, so
	 * the range ends today, or a year after the start when that is later.
	 * @param $start_date object \WC_DateTime
	 * @param $interval string
	 * @param $period string
	 *
	 * @return array
	 */
	public function generate_range_from_date( $start_date, $interval, $period ) {
		$return = array();
		$return['start'] = $start_date;
		$end_date = clone $start_date;
		$end_date->modify( '+1 year' );
		// The whole day, because a file date counts until the end of its day.
		$today = new \WC_DateTime();
		$today->modify( '23:59:59' );
		$end_date = max( $end_date, $today );
		$return['end'] = $end_date;
		return $return;
	}

	/**
	 * Filters the Downloadable Files by the dates you have orders
	 *
	 * @param $product bool | object \WC_Product()
	 */

	private function index_downloads( $product = false ) {

		if ( ! isset( $this->downloadable_files[ $product->get_id() ] ) ) {
			$downloads = $product->get_downloads();
			$counter = 0;
			foreach ( $downloads as $download ) {
				$this->downloadable_files[ $product->get_id() ][ $counter ] = $download->get_name();
				$counter++;
			}
		}
	}

	/**
	 * Sorts the file dates out into an array by Product ID and download index
	 *
	 * @param $product bool | object
	 */

	private function index_dates( $product = false ) {
		$file_dates = false;

		//Check if we have set this info already
		if ( ! isset( $this->file_dates[ $product->get_id() ] ) ) {

			//Check what type of subscription to grab.
			$meta_key = '_wc_file_dates';
			if ( $product->is_type( 'subscription_variation' ) ) {
				$meta_key = '_wc_variation_file_dates';
			}
			$file_dates = get_post_meta( $product->get_id(), $meta_key , true );

			if ( false !== $file_dates ) {
				$file_dates = explode( ',', $file_dates );
				$this->file_dates[ $product->get_id() ] = $file_dates;
			}
		}

		//Get the end dates
		if ( ! isset( $this->file_end_dates[ $product->get_id() ] ) ) {

			//Check what type of subscription to grab.
			$meta_key = '_wc_file_dates_end';
			if ( $product->is_type( 'subscription_variation' ) ) {
				$meta_key = '_wc_variation_file_dates_end';
			}
			$file_dates = get_post_meta( $product->get_id(), $meta_key , true );

			if ( false !== $file_dates ) {
				$file_dates = explode( ',', $file_dates );
				$this->file_end_dates[ $product->get_id() ] = $file_dates;
			}
		}
	}

	/**
	 * Filters the Downloadable Files by the dates you have orders
	 *
	 * @param $download boolean | object
	 * @param $filename boolean | string
	 * @return boolean
	 */

	private function has_valid_date( $download = false, $filename = false ) {
		$return = false;

		// Leave the downloads of products without date filtering alone.
		if ( ! $this->is_filter_enabled( $download['product_id'] ) ) {
			return true;
		}

		if ( false === $filename ) {
			if ( is_array( $download['file'] ) ) {
				$filename = $download['file']['name'];
			} else {
				$filename = $download['name'];
			}
		}

		$file_date_formatted = $this->get_file_date_by_name( $download['product_id'], $filename );
		//Allow files with no dates to be shown
		if ( '' === $file_date_formatted ) {
			return true;
		}
		$file_date = new \WC_DateTime();
		$file_date->setTimestamp( strtotime( $file_date_formatted ) );
		$file_date->modify( '23:59:59' );

		//Set the end dates
		$file_end_date_formatted = $this->get_file_end_date_by_name( $download['product_id'], $filename );
		$file_end_date = new \WC_DateTime();

		//Allow files with no dates to be shown
		if ( '' === $file_end_date_formatted ) {
			$file_end_date_formatted = $file_date_formatted;
			$file_end_date->setTimestamp( strtotime( $file_end_date_formatted ) );
			$file_end_date->modify( '+6 Months' );
		} else {
			$file_end_date->setTimestamp( strtotime( $file_end_date_formatted ) );
		}
		$file_end_date->modify( '23:59:59' );

		// Never expose a file before its release date has passed.
		$now = new \WC_DateTime();
		if ( strtotime( $file_date_formatted ) > $now->getTimestamp() ) {
			return false;
		}

		if ( false !== $file_date &&
			is_array( $this->subscription_intervals ) &&
			isset( $this->subscription_intervals[ $download['product_id'] ] ) &&
			! empty( $this->subscription_intervals[ $download['product_id'] ] ) ) {

			foreach ( $this->subscription_intervals[ $download['product_id'] ] as $dates ) {
				if ( ( $dates['start']->getTimestamp() <= $file_date->getTimestamp() && $file_date->getTimestamp() <= $dates['end']->getTimestamp() ) ||
				     ( $dates['start']->getTimestamp() <= $file_end_date->getTimestamp() && $file_end_date->getTimestamp() <= $dates['end']->getTimestamp() )) {
					$return = true;
				}
			}
		}
		return $return;
	}

	/**
	 * Is the download date filter switched on for a product, or for the product of a variation?
	 *
	 * @param $product_id int
	 * @return boolean
	 */
	private function is_filter_enabled( $product_id ) {
		if ( 'yes' === get_post_meta( $product_id, '_enable_subscription_download_filtering', true ) ) {
			return true;
		}
		$parent_id = wp_get_post_parent_id( $product_id );
		return $parent_id && 'yes' === get_post_meta( $parent_id, '_enable_subscription_download_filtering', true );
	}

	/**
	 * Remove Duplicate Downloads
	 * @param $downloads
	 * @return array
	 */
	private function remove_duplicate_downloads( $downloads ) {
		$new_downloads = $downloads;
		if ( ! empty( $downloads ) ) {
			$download_sorter = array();
			foreach ( $downloads as $download_index => $download ) {
				if ( isset( $download['download_name'] ) ) {
					$did = $download['download_name'];
				} else {
					$did = $download['name'];
				}
				// Two products without date filtering can have files with the same name.
				if ( isset( $download['product_id'] ) && ! $this->is_filter_enabled( $download['product_id'] ) ) {
					$did = 'product-' . $download['product_id'] . '|' . $did;
				} else {
					$did = 'filtered|' . $did;
				}
				$download_sorter[ $did ] = $download_index;
			}

			$new_downloads = array();
			foreach ( $download_sorter as $download_id => $download_index ) {
				$new_downloads[] = $downloads[ $download_index ];
			}
		}

		return $new_downloads;
	}

	/**
	 * Runs through the file names array and select the date
	 *
	 * @param $key string | boolean
	 * @param $file_name string | boolean
	 * @return string | false
	 */
	private function get_file_date_by_name( $key = false, $file_name = false ) {
		$return = false;
		if ( false !== $key &&
			false !== $file_name &&
			false !== $this->file_dates &&
			false !== $this->downloadable_files &&
			isset( $this->downloadable_files[ $key ] ) &&
			is_array( $this->downloadable_files[ $key ] ) ) {

			$index = array_search( $file_name, $this->downloadable_files[ $key ] );

			if ( false !== $index &&
				isset( $this->file_dates[ $key ] ) &&
				is_array( $this->file_dates[ $key ] ) ) {

				$return = $this->file_dates[ $key ][ $index ] ?? '';
			}
		}
		return $return;
	}

	/**
	 * Runs through the file names array and select the date
	 *
	 * @param $key string | boolean
	 * @param $file_name string | boolean
	 * @return string | false
	 */
	private function get_file_end_date_by_name( $key = false, $file_name = false ) {
		$return = false;
		if ( false !== $key &&
		     false !== $file_name &&
		     false !== $this->file_end_dates &&
		     false !== $this->downloadable_files &&
		     isset( $this->downloadable_files[ $key ] ) &&
		     is_array( $this->downloadable_files[ $key ] ) ) {

			$index = array_search( $file_name, $this->downloadable_files[ $key ] );

			if ( false !== $index &&
			     isset( $this->file_end_dates[ $key ] ) &&
			     is_array( $this->file_end_dates[ $key ] ) ) {

				$return = $this->file_end_dates[ $key ][ $index ] ?? '';
			}
		}
		return $return;
	}
}
