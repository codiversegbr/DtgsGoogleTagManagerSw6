import EventAwareAnalyticsEvent from 'src/plugin/google-analytics/event-aware-analytics-event';

export default class GtmAddToCartEvent extends EventAwareAnalyticsEvent
{
    supports() {
        return true;
    }

    getPluginName() {
        return 'AddToCart';
    }

    getEvents() {
        return {
            'beforeFormSubmit':  this._beforeFormSubmit.bind(this)
        };
    }

    _beforeFormSubmit(event) {
        if (!this.active) {
            return;
        }

        const formData = event.detail;
        let productId = null;

        formData.forEach((value, key) => {
            if (key.endsWith('[id]')) {
                productId = value;
            }
        });

        if (!productId) {
            console.warn('[codiverse GTM] Product ID could not be fetched. Skipping.');
            return;
        }

        let products = this.getProductsObjectFromFormData(formData, productId);

        let event_name = 'add_to_cart';
        //added in 6.2.1
        const body = document.querySelector("body");
        if(body.classList.contains("is-ctl-navigation")) event_name = 'add_to_cart_list';

        // Clear the previous ecommerce object
        dataLayer.push({ ecommerce: null });
        dataLayer.push({
            'event': event_name,
            'ecommerce': {
                'currency': formData.get('dtgs-gtm-currency-code'),
                'value': products.price * products.quantity,
                'items': [products]
            }
        });
    }

    getProductsObjectFromFormData(formData, productId) {

        //Product Array
        let products = {
            'item_name': formData.get('product-name'),
            'item_id': formData.get('dtgs-gtm-product-sku'),
            'quantity': Number(formData.get('lineItems[' + productId + '][quantity]') ?? 0)
        };

        //Price, Brand Name & Kategorie optional
        if(formData.get('dtgs-gtm-product-variantname') !== null) Object.assign(products, {'item_variant': formData.get('dtgs-gtm-product-variantname')});
        if(formData.get('dtgs-gtm-product-category') !== null) Object.assign(products, {'item_category': formData.get('dtgs-gtm-product-category')});
        //optional parent_id / variant_id for variant products
        if(formData.get('dtgs-gtm-product-parent-id') !== null) Object.assign(products, {'parent_id': formData.get('dtgs-gtm-product-parent-id')});
        if(formData.get('dtgs-gtm-product-variant-id') !== null) Object.assign(products, {'variant_id': formData.get('dtgs-gtm-product-variant-id')});
        //Category / Breadcrumb - read all category levels (category, category2, category3, ...)
        formData.forEach((value, key) => {
            const categoryMatch = key.match(/^dtgs-gtm-product-category(\d*)$/);
            if(categoryMatch && value !== null && value !== '') {
                Object.assign(products, {['item_category' + categoryMatch[1]]: value});
            }
        });
        if(formData.get('dtgs-gtm-product-price') !== null) Object.assign(products, {'price': Number(formData.get('dtgs-gtm-product-price'))});
        if(formData.get('brand-name') !== null) Object.assign(products, {'item_brand': formData.get('brand-name')});
        //Database ID - GH-7 / added in 6.3.19
        if(formData.get('dtgs-gtm-product-db-id') !== null) Object.assign(products, {'item_db_id': formData.get('dtgs-gtm-product-db-id')});
        //Original price for discounted items
        if(formData.get('dtgs-gtm-product-discount') !== null) {
            Object.assign(products, {'discount': Number(formData.get('dtgs-gtm-product-discount'))});
            Object.assign(products, {'item_original_price': Number(formData.get('dtgs-gtm-product-original-price'))});
        }

        //Remarketing
        if(typeof dtgsRemarketingEnabled !== 'undefined' && dtgsRemarketingEnabled === true) {
            Object.assign(products, {'id': formData.get('dtgs-gtm-product-sku')});
            Object.assign(products, {'google_business_vertical': 'retail'});
        }

        return products;

    }
}
