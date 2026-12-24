<?php

namespace Payments;

use Exception;
use Stripe\Price;
use Stripe\Stripe;
use Logger\Logger;
use Stripe\Product;
use Stripe\StripeClient;
use Stripe\PaymentIntent;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;

/**
 * Wraps the Stripe SDK for session creation, product/price sync, and payment-intent retrieval.
 */
class StripeConnector
{
	/** @var StripeClient */
	protected $stripe;

	/** @var \Monolog\Logger */
	protected $logger;

	/**
	 * Initialises the Stripe SDK with the private key from Kirby config.
	 *
	 * @return void
	 */
	function __construct()
	{
		$instance = new Logger( 'stripe' );
		$this->logger = $instance->getLogger();
		Stripe::setApiKey( kirby()->option( 'stripe_key_prv' ) );
		$this->stripe = new StripeClient( kirby()->option( 'stripe_key_prv' ) );

		return $this->stripe;
	}

	/**
	 * Creates a Stripe Checkout session for the given line items.
	 *
	 * Each line item either references an existing Stripe Price
	 * (`price_external_id`) or carries inline `price_data` (name, description,
	 * amount in cents). On success/cancel Stripe redirects back to the
	 * /order/success/stripe and /prints/cart routes.
	 *
	 * @param array               $lineItems     Output of Cart::getLineItems()
	 * @param string|null         $customerEmail Prefills the checkout email field
	 * @return Session
	 * @throws Exception  Wrapped Stripe error (details are logged, not exposed)
	 */
	public function createSession( array $lineItems, ?string $customerEmail = null )
	{
		try {
			$sessionLineItems = [];

			foreach( $lineItems as $lineItem ) {
				if( !empty( $lineItem['price_external_id'] ) ) {
					$sessionLineItems[] = ['price' => $lineItem['price_external_id'], 'quantity' => $lineItem['quantity']];
				} else {
					$sessionLineItems[] = [
						'price_data' => [
							'currency' => 'CAD',
							'unit_amount' => $lineItem['amount'],
							'product_data' => [
								'name' => $lineItem['name'],
								'description' => $lineItem['description'],
						  	],
						],
						'quantity' => $lineItem['quantity']
					];
				}
			}

			$sessionObject = [
				'mode' => 'payment',
				'line_items' => $sessionLineItems,
				'success_url' => kirby()->site()->url() . '/order/success/stripe?sid={CHECKOUT_SESSION_ID}',
				'cancel_url' => kirby()->site()->url() . '/prints/cart',
			];

			if( !empty( $customerEmail ) )
				$sessionObject['customer_email'] = $customerEmail;

			$session = $this->stripe->checkout->sessions->create( $sessionObject );
			$this->logger->info( 'stripe checkout session created', ['session_id' => $session->id, 'line_items' => count( $sessionLineItems ), 'customer_email' => empty( $customerEmail ) ? null : maskEmail( $customerEmail )] );

			return $session;
		} catch( InvalidRequestException $se ) {
			$this->logger->error( 'stripe error creating session', ['reason' => $se->getMessage()] );
			throw new Exception( 'Stripe error creating session' );
		} catch( Exception $e ) {
			$this->logger->error( 'stripe general error creating session', ['reason' => $e->getMessage()] );
			throw new Exception( 'Stripe general error' );
		}
	}

	/**
	 * Fetches a Checkout session by id (used on the Stripe return redirect).
	 *
	 * @param string $sid Stripe Checkout session id
	 * @return Session
	 * @throws Exception  Wrapped Stripe error
	 */
	public function retrieveSession( string $sid )
	{
		try {
			return $this->stripe->checkout->sessions->retrieve( $sid, [] );
		} catch( InvalidRequestException $se ) {
			$this->logger->error( 'stripe error getting session', ['session_id' => $sid, 'reason' => $se->getMessage()] );
			throw new Exception( 'Stripe error getting session' );
		} catch( Exception $e ) {
			$this->logger->error( 'stripe general error getting session', ['session_id' => $sid, 'reason' => $e->getMessage()] );
			throw new Exception( 'Stripe general error' );
		}
	}

	/**
	 * Expires an open Checkout session so it can no longer be paid
	 * (used when the cart changes after the session was created).
	 *
	 * @param string $sid Stripe Checkout session id
	 * @return bool True if the session was expired; false if Stripe refused
	 *              (e.g. it was already completed or expired) or errored
	 */
	public function expireSession( string $sid ): bool
	{
		try {
			$this->stripe->checkout->sessions->expire( $sid );
			$this->logger->info( 'stripe checkout session expired', ['session_id' => $sid] );
			return true;
		} catch( \Throwable $e ) {
			$this->logger->warning( 'stripe checkout session not expired', ['session_id' => $sid, 'reason' => $e->getMessage()] );
			return false;
		}
	}

	/**
	 * Fetches a PaymentIntent with its latest charge expanded, so the caller
	 * can check both `status` and `latest_charge->paid`.
	 *
	 * @param string $pid Stripe PaymentIntent id
	 * @return PaymentIntent
	 * @throws Exception  Wrapped Stripe error
	 */
	public function retrievePaymentIntent( string $pid )
	{
		try {
			return $this->stripe->paymentIntents->retrieve( $pid, ['expand' => ['latest_charge']] );

		} catch( InvalidRequestException $se ) {
			$this->logger->error( 'stripe error getting payment intent', ['payment_intent_id' => $pid, 'reason' => $se->getMessage()] );
			throw new Exception( "Stripe error getting payment intent" );
		} catch( Exception $e ) {
			$this->logger->error( 'stripe general error getting payment intent', ['payment_intent_id' => $pid, 'reason' => $e->getMessage()] );
			throw new Exception( "Stripe general error" );
		}
	}

	/**
	 * Creates or updates a Stripe Product and its Prices to match the given Kirby page.
	 * Replaces a price when the unit amount changes (Stripe prices are immutable). Each new
	 * id is saved as soon as it exists, so a failure halfway leaves every variant buyable.
	 *
	 * @param \Kirby\Cms\Page $page The print page whose variants drive Stripe product/price data
	 * @return void
	 * @throws ApiErrorException
	 * @throws \Throwable
	 */
	public function createOrUpdateProduct( $page )
	{
		try {
			$product = $page->content();

			$productAttributes = [
				'name' => $product->title()->value,
				'description' => $product->meta()->value,
				'images' => empty( $product->images()->value ) ? null : $product->images()->value,
				'metadata' => ['uuid' => $product->uuid()->value],
			];

			if( empty( $product->external_id()->value ) ) {
				$stripeProduct = Product::create( $productAttributes );
				$productStripeId = $stripeProduct->id;
				$page = $page->clone()->update( ['external_id' => $productStripeId] );
			} else {
				Product::update(
					$product->external_id()->value,
					$productAttributes
				);
				$productStripeId = $product->external_id()->value;
			}

			$variants = $page->variants()->toStructure();
			foreach( $variants as $variant ) {
				$suuid = $variant->suuid()->value();
				$oldPriceId = $variant->external_id()->value();
				$unitAmount = (int) round( (float) $variant->price()->value() * 100 );

				if( !empty( $oldPriceId ) && Price::retrieve( $oldPriceId )->unit_amount === $unitAmount )
					continue;

				$price = Price::create( [
					'product' => $productStripeId,
					'unit_amount' => $unitAmount,
					'currency' => 'CAD',
					'lookup_key' => $suuid,
					'transfer_lookup_key' => true,
				] );

				// Re-read the page first: an order may have changed the stock during the Stripe calls.
				$page = $page->clone();
				$stored = $page->variants()->toStructure()->findBy( 'suuid', $suuid )->content()->toArray();
				$page = addToStructure( $page, 'variants', ['external_id' => $price->id] + $stored );

				if( !empty( $oldPriceId ) )
					Price::update( $oldPriceId, ['active' => false] );
			}

			$this->logger->info( "stripe product synced", ['page' => $page->id(), 'product_id' => $productStripeId, 'variants' => count( $variants )] );
		} catch( Exception $e ) {
			$this->logger->error( "could not sync stripe product or prices", ['page' => $page->id(), 'reason' => $e->getMessage()] );
		}
	}
}