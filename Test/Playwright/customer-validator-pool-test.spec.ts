import {test, LUMA_THEME} from '@yireo-customer-validator-pool/customer-validator-pool';
import {defineCustomerValidatorPoolTests} from '@yireo-customer-validator-pool/customer-validator-pool-tests';

/**
 * Checks the first name validation of the customer validator pool in the Luma theme
 *
 * See customer-validator-pool-hyva-test.spec.ts for Hyva
 */
test.describe('Customer validator pool (Luma)', function () {
    defineCustomerValidatorPoolTests(LUMA_THEME);
});
