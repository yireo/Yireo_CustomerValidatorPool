import {test, HYVA_THEME} from '@yireo-customer-validator-pool/customer-validator-pool';
import {defineCustomerValidatorPoolTests} from '@yireo-customer-validator-pool/customer-validator-pool-tests';

/**
 * Checks the first name validation of the customer validator pool in the Hyva theme
 *
 * See customer-validator-pool-test.spec.ts for Luma
 */
test.describe('Customer validator pool (Hyva)', function () {
    defineCustomerValidatorPoolTests(HYVA_THEME);
});
