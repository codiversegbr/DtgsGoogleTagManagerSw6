<?php

namespace Dtgs\GoogleTagManager\Services\Interfaces;

use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

interface Ga4ServiceInterface
{
    /**
     * Helper to get plugin-specific config
     *
     * @param string|null $salesChannelId
     * @return array|mixed|null
     */
    public function getGtmConfig($salesChannelId);

    /**
     * Get Google Ads ID
     *
     * @param string|null $salesChannelId
     * @return string|false
     */
    public function getAdwordsId($salesChannelId);

    /**
     * Check if remarketing is enabled
     *
     * @param string|null $salesChannelId
     * @return bool
     */
    public function remarketingEnabled($salesChannelId);

    /**
     * Check if database product ID should be added
     *
     * @param string|null $salesChannelId
     * @return bool
     */
    public function addDatabaseProductId($salesChannelId);

    /**
     * Prepare tags for view
     *
     * @param array $ga4Tags
     * @return false|string
     */
    public function prepareTagsForView($ga4Tags);

    /**
     * Get detail tags for product view
     *
     * @param SalesChannelProductEntity $product
     * @param SalesChannelContext $context
     * @return array
     */
    public function getDetailTags(SalesChannelProductEntity $product, SalesChannelContext $context);

    /**
     * Get navigation tags for the category / listing view
     *
     * @param string|null $navigationId
     * @param mixed $listing
     * @param SalesChannelContext $context
     * @param string $listName
     * @return array
     */
    public function getNavigationTags($navigationId, $listing, SalesChannelContext $context, string $listName = 'Category');

    /**
     * Get checkout tags
     *
     * @param Cart|OrderEntity $cartOrOrder
     * @param mixed $event
     * @return array
     */
    public function getCheckoutTags($cartOrOrder, $event);

    /**
     * Get purchase confirmation tags
     *
     * @param OrderEntity $order
     * @param SalesChannelContext $context
     * @return array
     */
    public function getPurchaseConfirmationTags(OrderEntity $order, SalesChannelContext $context): array;

    /**
     * Get add payment info tags
     *
     * @param Cart $cart
     * @param SalesChannelContext $context
     * @return array
     */
    public function getAddPaymentInfoTags($cart, SalesChannelContext $context): array;

    /**
     * Get to add shipping info tags
     *
     * @param Cart $cart
     * @param SalesChannelContext $context
     * @return array
     */
    public function getAddShippingInfoTags($cart, SalesChannelContext $context): array;

    /**
     * Resolves the configured item_id for a storefront line item (cart or order line item).
     *
     * @param mixed $lineItem
     * @param SalesChannelContext $context
     * @return string|null
     */
    public function resolveItemIdForLineItem($lineItem, SalesChannelContext $context): ?string;

    /**
     * Resolves the configured item_id for a product entity (e.g. product listing cards).
     *
     * @param \Shopware\Core\Content\Product\ProductEntity $product
     * @param SalesChannelContext $context
     * @return string|null
     */
    public function resolveItemIdForProduct(\Shopware\Core\Content\Product\ProductEntity $product, SalesChannelContext $context): ?string;

    /**
     * Returns the configured parent_id / variant_id for a product entity (if enabled and
     * the product is a variant).
     *
     * @param \Shopware\Core\Content\Product\ProductEntity $product
     * @param SalesChannelContext $context
     * @return array
     */
    public function getParentAndVariantId(\Shopware\Core\Content\Product\ProductEntity $product, SalesChannelContext $context): array;

    /**
     * Returns the configured parent_id / variant_id for a storefront line item (cart or order
     * line item), if enabled and the referenced product is a variant.
     *
     * @param mixed $lineItem
     * @param SalesChannelContext $context
     * @return array
     */
    public function getParentAndVariantIdForLineItem($lineItem, SalesChannelContext $context): array;

    /**
     * Returns item_brand and item_category* for a storefront line item, resolved like the
     * server-side checkout events.
     *
     * @param mixed $lineItem
     * @param SalesChannelContext $context
     * @return array
     */
    public function getBrandAndCategoriesForLineItem($lineItem, SalesChannelContext $context): array;
}
