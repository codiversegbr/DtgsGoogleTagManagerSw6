const BRAND_AND_CATEGORY_ATTRIBUTE = /^data-dtgs-(item-brand|item-category\d*)$/;

/**
 * Copies item_brand and item_category* from a hidden line item's data-dtgs-item-* attributes
 * (see hidden-line-items-information.html.twig) to the item, so the JS events carry the same
 * values as the server-side checkout events.
 */
export function addBrandAndCategories(item, itemEl) {
    Array.from(itemEl.attributes).forEach(attribute => {
        const match = attribute.name.match(BRAND_AND_CATEGORY_ATTRIBUTE);
        if (!match || attribute.value === '') return;

        item[match[1].replace('-', '_')] = attribute.value;
    });

    return item;
}
