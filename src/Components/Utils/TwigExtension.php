<?php

declare(strict_types=1);

namespace Dtgs\GoogleTagManager\Components\Utils;

use Composer\InstalledVersions;
use Dtgs\GoogleTagManager\Services\Interfaces\Ga4ServiceInterface;
use OutOfBoundsException;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\Plugin\KernelPluginCollection;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class TwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly ?KernelPluginCollection $pluginCollection = null,
        private readonly ?Ga4ServiceInterface $ga4Service = null
    ) {
    }

    /**
     * @return TwigFunction[]
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('gtmIsActive', [$this, 'isActive']),
            new TwigFunction('gtmGetContainerIds', [$this, 'getContainerIds']),
            new TwigFunction('gtmGetJsUrl', [$this, 'getJsUrl']),
            new TwigFunction('gtmGetNoScriptUrl', [$this, 'getNoScriptUrl']),
            new TwigFunction('gtmGetVariantName', [$this, 'getVariantName']),
            new TwigFunction('gtmGetCalculatedProductPrice', [$this, 'getCalculatedProductPrice']),
            new TwigFunction('gtmResolveItemId', [$this, 'resolveItemId']),
            new TwigFunction('gtmResolveItemIdForProduct', [$this, 'resolveItemIdForProduct']),
            new TwigFunction('gtmGetParentAndVariantId', [$this, 'getParentAndVariantId']),
            new TwigFunction('gtmGetBrandAndCategories', [$this, 'getBrandAndCategories']),
            new TwigFunction('gtmGetShopwareVersion', [$this, 'getShopwareVersion']),
            new TwigFunction('gtmIsPluginInstalled', [$this, 'isPluginInstalled']),
        ];
    }

    /**
     * @param string|null $containerIds
     * @return bool
     */
    public function isActive(?string $containerIds): bool
    {
        if(empty($this->getContainerIds($containerIds))) return false;

        return true;
    }

    /**
     * @param string|null $containerIds
     * @return array
     */
    public function getContainerIds(?string $containerIds): array
    {
        if(empty($containerIds) || $containerIds == '') return [];

        return array_map('trim', explode(',', $containerIds));
    }

    /**
     * @param $config
     * @return string
     */
    public function getJsUrl($customGtmJsUrl): string
    {
        // Remove all illegal characters from url
        $customUrl = filter_var($customGtmJsUrl, FILTER_SANITIZE_URL);

        if (filter_var($customUrl, FILTER_VALIDATE_URL) !== FALSE) {
            $hasFilename = preg_match_all('/(\/)+([a-zA-Z0-9\s_\\.\-\(\):])+(.js)$/', $customUrl);
            if ($hasFilename === 0) {
                return rtrim($customUrl, "/") . '/gtm.js';
            } elseif ($hasFilename === 1) {
                return $customUrl;
            }
        }

        return 'https://www.googletagmanager.com/gtm.js';
    }

    /**
     * since 6.2.7: returns Noscript URL for server-side-tagging
     * if necessary
     * @param $customGtmJsUrl
     * @return string
     */
    public function getNoScriptUrl($customGtmJsUrl): string
    {
        // Remove all illegal characters from url
        $customUrl = filter_var($customGtmJsUrl, FILTER_SANITIZE_URL);

        if (filter_var($customUrl, FILTER_VALIDATE_URL) !== FALSE) {
            $hasFilename = preg_match_all('/(\/)+([a-zA-Z0-9\s_\\.\-\(\):])+(.js)$/', $customUrl, $matches);
            if ($hasFilename === 0) {
                return rtrim($customUrl, "/") . '/ns.html';
            } elseif ($hasFilename === 1) {
                $customUrl = str_replace($matches[0][0], '', $customUrl);
                return rtrim($customUrl, "/") . '/ns.html';
            }
        }

        return 'https://www.googletagmanager.com/ns.html';
    }

    /**
     * since 6.3.7: returns variant name from option array
     * if necessary
     * @param array $options
     * @return string
     */
    public function getVariantName(array $options)
    {
        if (empty($options)) return null;

        $variantName = '';
        foreach ($options as $option) {

            //$variantName .= $option['group'].': '.$option['option'];
            $variantName .= $option['option'].' ';

        }

        return trim($variantName);
    }

    /**
     * since 6.3.12: Get Calculated Price for listing pages
     * search for calculated price in GA4 Tags given to template
     * use SKU to identify the product
     *
     * @param $lineItem
     * @param $ga4tags
     * @param $cmsGa4tags
     * @return mixed
     */
    public function getCalculatedProductPrice($lineItem, $ga4tags, $cmsGa4tags = null): mixed
    {
        if ($ga4tags === null && $cmsGa4tags === null) return '';
        if ($ga4tags === null && $cmsGa4tags) $ga4tags = $cmsGa4tags;

        $ga4tagsAsObject = json_decode($ga4tags);

        $sku = $this->getSkuFromLineItem($lineItem);
        if(false === $sku) return '';

        try {
            if(!is_object($ga4tagsAsObject)) return '';
            if(!property_exists($ga4tagsAsObject, "ecommerce") || !is_object($ga4tagsAsObject->ecommerce)) return '';
            if(!property_exists($ga4tagsAsObject->ecommerce, "items") || !is_array($ga4tagsAsObject->ecommerce->items)) return '';
            $items = $ga4tagsAsObject->ecommerce->items;

            foreach ($items as $item) {
                if(!is_object($item)) return '';
                if($item->item_id == $sku) return $item->price;
            }
        }
        catch (\Exception $exception) {

        }

        return '';
    }

    /**
     * since 6.4.13: resolves the configured item_id source (SKU, parent SKU, EAN,
     * manufacturer number) for a storefront line item. Used for the hidden line items
     * (data-dtgs-sku) which are read by the storefront JS. Falls back to the product
     * number of the line item if resolution is not possible.
     *
     * @param mixed $lineItem
     * @param SalesChannelContext|null $context
     * @return mixed
     */
    public function resolveItemId($lineItem, $context = null): mixed
    {
        $fallback = null;
        if(is_object($lineItem) && method_exists($lineItem, 'getPayload')) {
            $payload = $lineItem->getPayload();
            if(is_array($payload) && isset($payload['productNumber'])) {
                $fallback = $payload['productNumber'];
            }
        }

        if($this->ga4Service === null || !$context instanceof SalesChannelContext) {
            return $fallback;
        }

        try {
            $resolved = $this->ga4Service->resolveItemIdForLineItem($lineItem, $context);
            return ($resolved !== null && $resolved !== '') ? $resolved : $fallback;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /**
     * since 6.4.13: resolves the configured item_id source (SKU, parent SKU, EAN,
     * manufacturer number) for a product entity (e.g. product listing cards).
     * Falls back to the product number if resolution is not possible.
     *
     * @param mixed $product
     * @param SalesChannelContext|null $context
     * @return mixed
     */
    public function resolveItemIdForProduct($product, $context = null): mixed
    {
        $fallback = (is_object($product) && method_exists($product, 'getProductNumber')) ? $product->getProductNumber() : null;

        if($this->ga4Service === null || !$context instanceof SalesChannelContext || !$product instanceof ProductEntity) {
            return $fallback;
        }

        try {
            $resolved = $this->ga4Service->resolveItemIdForProduct($product, $context);
            return ($resolved !== null && $resolved !== '') ? $resolved : $fallback;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /**
     * since 6.4.13: returns the configured parent_id / variant_id for a product entity
     * (if enabled and the product is a variant). Used by the product card template to
     * expose the values as hidden inputs read by the storefront JS.
     *
     * @param mixed $product
     * @param SalesChannelContext|null $context
     * @return array
     */
    public function getParentAndVariantId($product, $context = null): array
    {
        if($this->ga4Service === null || !$context instanceof SalesChannelContext) {
            return [];
        }

        try {
            if($product instanceof ProductEntity) {
                return $this->ga4Service->getParentAndVariantId($product, $context);
            }

            // Storefront line items (cart / order line items) are resolved via the referenced product.
            if(is_object($product) && method_exists($product, 'getReferencedId')) {
                return $this->ga4Service->getParentAndVariantIdForLineItem($product, $context);
            }

            return [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Returns item_brand and item_category* for a storefront line item. Used by the hidden
     * line items, so the JS events (begin_checkout, off-canvas view_cart) carry the same
     * values as the server-side checkout events.
     *
     * @param mixed $lineItem
     * @param SalesChannelContext|null $context
     * @return array
     */
    public function getBrandAndCategories($lineItem, $context = null): array
    {
        if($this->ga4Service === null || !$context instanceof SalesChannelContext || !is_object($lineItem)) {
            return [];
        }

        try {
            return $this->ga4Service->getBrandAndCategoriesForLineItem($lineItem, $context);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @param $item
     * @return false|mixed|string
     */
    private function getSkuFromLineItem($item): mixed
    {
        if(is_array($item)) {
            if(isset($item['productNumber'])) return $item['productNumber'];
            //Coupon?
            if(isset($item['promotionId'])) return 'voucher';
        }
        if(!is_array($item) && get_class($item) == SalesChannelProductEntity::class) {
            return $item->getProductNumber();
        }

        return false;
    }

    /**
     * @return string|array|null
     */
    public function getShopwareVersion(): string|array|null
    {
        try {
            return InstalledVersions::getVersion('shopware/core');
        } catch (OutOfBoundsException $e) {
            // Entwicklungsversion! shopware/core ist nicht installiert!
            return '0.0.0.0';
        }
    }

    /**
     * Checks if a plugin is installed/active by plugin name, bundle class, or composer package name
     */
    public function isPluginInstalled(string $pluginName): bool
    {
        if ($this->pluginCollection !== null) {
            if ($this->pluginCollection->has($pluginName)) {
                return true;
            }
            foreach ($this->pluginCollection->all() as $plugin) {
                if ($plugin->getName() === $pluginName || $plugin::class === $pluginName) {
                    return true;
                }
            }
        }

        try {
            if (InstalledVersions::isInstalled($pluginName)) {
                return true;
            }
        } catch (\OutOfBoundsException|\Throwable $e) {
        }

        if (class_exists($pluginName)) {
            return true;
        }

        // Try common package / class conventions if a short name was provided
        if (!str_contains($pluginName, '\\') && !str_contains($pluginName, '/')) {
            $kebabName = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $pluginName));
            $cleanKebab = (string) preg_replace('/^swag-/', '', $kebabName);
            $cleanStudly = (string) preg_replace('/^Swag/', '', $pluginName);

            $candidates = [
                $pluginName . '\\' . $pluginName,
                'Swag\\' . $pluginName . '\\' . $pluginName,
                'Shopware\\' . $cleanStudly . '\\' . $pluginName,
                'shopware/' . $kebabName,
                'swag/' . $kebabName,
                'shopware/' . $cleanKebab,
                'swag/' . $cleanKebab,
            ];
            foreach ($candidates as $candidate) {
                if (class_exists($candidate)) {
                    return true;
                }
                try {
                    if (InstalledVersions::isInstalled($candidate)) {
                        return true;
                    }
                } catch (\OutOfBoundsException|\Throwable $e) {
                }
            }
        }

        return false;
    }
}
