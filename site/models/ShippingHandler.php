<?php

use Cart\Cart;
use Logger\Logger;
use Mailbun\Mailbun;

/**
 * Sends a shipping confirmation email to the customer when an order status changes to "shipped".
 */
class ShippingHandler
{
	/** @var \Monolog\Logger */
	protected $logger;

	/**
	 * @return void
	 */
	function __construct()
	{
		$this->logger = ( new Logger( 'shipping' ) )->getLogger();
	}

	/**
	 * Sends a shipping confirmation email if the order status transitions to "shipped".
	 *
	 * @param \Kirby\Cms\Page $page    The updated order page
	 * @param \Kirby\Cms\Page $oldPage The order page state before the update
	 * @return void
	 */
	public function notify( $page, $oldPage )
	{
		$status = (string)$page->content()->get( 'orderstatus' );
		$oldStatus = (string)$oldPage->content()->get( 'orderstatus' );

		if( $status == 'shipped' && $oldStatus != $status ) {
			$customer = $page->customer()->yaml();

			$items = $page->products()->toStructure();
			$shipping = (float) $page->shipping()->value;
			$total = Cart::subtotal( $items ) + $shipping;

			try {
				$mailbun = new Mailbun();
				$mailbun->send( $customer['email'], 'Your order from The Invisible Cities has been shipped', 'confirm', [
					'order' => $page->suuid(),
					'items' => $items,
					'fullName' => $customer['name'],
					'street1' => $customer['address']['address_line_1'],
					'street2' => $customer['address']['address_line_2'],
					'city' => $customer['address']['city'],
					'province' => $customer['address']['state'],
					'country' => $customer['address']['country'],
					'postcode' => $customer['address']['postal_code'],
					'email' => $customer['email'],
					'shipping' => $shipping,
					'total' => $total,
					'title' => 'Your order from The Invisible Cities has been shipped',
					'subtitle' => 'Shipping confirmation',
					'preview' => 'Order shipping confirmation. Your order has been shipped.',
					'headline' => 'Your order is on the way! Delivery is normally 5-10 business days to the US and Europe, but shipping times may vary.',
					'type' => 'order',
				] );

				$this->logger->info( "shipping confirmation email sent", ['order' => $page->suuid()->value(), 'email' => maskEmail( $customer['email'] )] );
			} catch( \Throwable $t ) {
				$this->logger->error( "shipping confirmation email failed", ['order' => $page->suuid()->value(), 'reason' => $t->getMessage()] );
				sendAlert( null, $page->suuid()->value(), 'The shipping email was not sent. Set the order back to paid, then to shipped, to send it again. ' . $t->getMessage() );
				return; // no shipping date: the customer hasn't been told
			}

			$page->update( [
				'shipping_date' => date( 'm/d/Y H:i:s', time() ),
			] );

			$this->logger->info( "order marked as shipped", ['order' => $page->suuid()->value()] );
		} else {
			$this->logger->debug( "order status update did not trigger shipping notification", ['order' => $page->suuid()->value(), 'status' => $status, 'previous_status' => $oldStatus] );
		}
	}
}