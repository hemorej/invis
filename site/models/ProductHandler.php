<?php

use Logger\Logger;
use Kirby\Cms\Page;
use Payments\StripeConnector;

/**
 * Handles Stripe product sync when a print page is updated in the CMS.
 */
class ProductHandler
{
	/** @var \Monolog\Logger */
	protected $logger;

	/**
	 * @return void
	 */
	function __construct()
	{
		$this->logger = ( new Logger( 'product' ) )->getLogger();
	}

	/**
	 * Creates or updates the corresponding Stripe product when a listed print page changes.
	 *
	 * Only `print` products are sold; books are display-only and never synced.
	 * Stripe doesn't know about stock, so a stock-only change (every paid order) is skipped.
	 *
	 * @param Page $page    The updated page
	 * @param Page $oldPage The page state before the update
	 * @return void
	 * @throws \Stripe\Exception\ApiErrorException
	 */
	public function createOrUpdate( Page $page, Page $oldPage )
	{
		if( $this->onlyStockChanged( $page, $oldPage ) ) {
			$this->logger->debug( "stripe sync skipped, only stock changed", ['page' => $page->id()] );
		} elseif( $page->content()->type()->value === 'print' && $page->isListed() )
		{
			$this->logger->info( "syncing print page to Stripe", ['page' => $page->id(), 'type' => $page->content()->type()->value] );
			$stripe = new StripeConnector();
			$stripe->createOrUpdateProduct($page);
		} else {
			$this->logger->debug( "print page update skipped, not a listed product", ['page' => $page->id()] );
		}
	}

	/**
	 * Compares only the fields sent to Stripe: saving can also reformat or add unrelated ones.
	 *
	 * @param Page $page    The updated page
	 * @param Page $oldPage The page state before the update
	 * @return bool True when variant stock differs and nothing Stripe knows about does
	 */
	private function onlyStockChanged( Page $page, Page $oldPage ): bool
	{
		$synced = fn( Page $p ) => [
			array_map( fn( $field ) => $p->content()->get( $field )->value(), ['title', 'meta', 'images', 'type', 'external_id'] ),
			array_map( fn( $variant ) => array_diff_key( $variant, ['stock' => true] ), $p->variants()->yaml() ),
		];

		return $page->variants()->yaml() != $oldPage->variants()->yaml()
			&& $synced( $page ) == $synced( $oldPage );
	}
}
