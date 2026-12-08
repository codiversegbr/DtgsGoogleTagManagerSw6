import AnalyticsEvent from 'src/plugin/google-analytics/analytics-event';
import DomAccessHelper from 'src/helper/dom-access.helper';

export default class GtmSignUpEvent extends AnalyticsEvent
{
    supports() {
        return true;
    }

    execute() {
        const signUpButton = DomAccessHelper.querySelector(document, '.register-submit button', false);
        if (!signUpButton) {
            return;
        }

        const signUpForm = signUpButton.closest('form');
        if (!signUpForm) {
            return;
        }

        signUpForm.addEventListener('submit', this._onSubmit.bind(this));
    }

    _onSubmit(event) {
        const form = event.currentTarget;

        // Only fire when the browser's form validation passes.
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }

        // Only push the event when an actual customer account is created.
        if (!this._createsCustomerAccount(form)) {
            return;
        }

        this._fireSignUpEvent();
    }

    _createsCustomerAccount(form) {
        const accountField = DomAccessHelper.querySelector(form, '[name="createCustomerAccount"]', false);

        // No field present (e.g. plain /account/register) means an account is always created.
        if (!accountField) {
            return true;
        }

        // Checkbox on /checkout/register: unchecked means guest order.
        if (accountField.type === 'checkbox' || accountField.type === 'radio') {
            return accountField.checked;
        }

        // Hidden field on /account/register: value "1" means account creation.
        return accountField.value === '1';
    }

    _fireSignUpEvent() {
        if (!this.active) {
            return;
        }

        window.dataLayer.push({
            'event': 'sign_up'
        });
    }
}
