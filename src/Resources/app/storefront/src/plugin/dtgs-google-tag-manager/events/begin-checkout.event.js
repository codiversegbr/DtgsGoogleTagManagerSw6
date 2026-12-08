import AnalyticsEvent from 'src/plugin/google-analytics/analytics-event';
import DomAccessHelper from 'src/helper/dom-access.helper';
import LineItemHelper from 'src/plugin/google-analytics/line-item.helper';
import { addBrandAndCategories } from '../helper/line-item-attributes.helper';

export default class GtmBeginCheckoutEvent extends AnalyticsEvent
{
    supports() {
        return true;
    }

    execute() {
        this._boundOnBeginCheckout = this._onBeginCheckout.bind(this);

        document.addEventListener('click', this._boundOnBeginCheckout);
    }

    _onBeginCheckout(event) {
        if (!this.active) {
            return;
        }

        const checkoutButton = event.target.closest('.begin-checkout-btn');
        if (!checkoutButton) {
            return;
        }

        const lineItemsContainer = DomAccessHelper.querySelector(document, '.hidden-line-items-information', false);
        if (!lineItemsContainer) {
            return;
        }

        let additionalProperties = LineItemHelper.getAdditionalProperties();
        let lineItems = this.getLineItems();

        // Clear the previous ecommerce object
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ ecommerce: null });
        window.dataLayer.push({
            'event': 'begin_checkout',
            'ecommerce': {
                'currency': additionalProperties.currency,
                'value': Number(additionalProperties.value),
                'items': lineItems
            }
        });

        document.removeEventListener('click', this._boundOnBeginCheckout);
    }

    getLineItems() {
        const lineItemsContainer = DomAccessHelper.querySelector(document, '.hidden-line-items-information', false);
        const lineItemDataElements = DomAccessHelper.querySelectorAll(lineItemsContainer, '.hidden-line-item', false);
        const lineItems = [];

        if (lineItemDataElements === false) return [];

        lineItemDataElements.forEach(itemEl => {
            let item = {
                item_id: DomAccessHelper.getDataAttribute(itemEl, 'data-dtgs-sku'),
                item_name: DomAccessHelper.getDataAttribute(itemEl, 'name'),
                quantity: DomAccessHelper.getDataAttribute(itemEl, 'quantity'),
                price: DomAccessHelper.getDataAttribute(itemEl, 'data-dtgs-price'),
            };
            if (DomAccessHelper.getDataAttribute(itemEl, 'data-dtgs-db-id', false) !== undefined) {
                item['item_db_id'] = DomAccessHelper.getDataAttribute(itemEl, 'id');
            }
            if (DomAccessHelper.getDataAttribute(itemEl, 'data-dtgs-parent-id', false) !== undefined) {
                item['parent_id'] = DomAccessHelper.getDataAttribute(itemEl, 'data-dtgs-parent-id');
            }
            if (DomAccessHelper.getDataAttribute(itemEl, 'data-dtgs-variant-id', false) !== undefined) {
                item['variant_id'] = DomAccessHelper.getDataAttribute(itemEl, 'data-dtgs-variant-id');
            }
            addBrandAndCategories(item, itemEl);
            lineItems.push(item);
        });

        return lineItems;
    }
}
