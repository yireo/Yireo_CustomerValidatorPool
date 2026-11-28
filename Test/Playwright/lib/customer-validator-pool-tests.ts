import {
    test,
    expect,
    configureStore,
    loginNewCustomer,
    register,
    changeFirstName,
    errorMessage,
    MESSAGE_TIMEOUT,
} from './customer-validator-pool';

/**
 * Scenarios shared by the Luma and Hyva spec files
 *
 * The fixture module Yireo_CustomerValidatorPoolTestFixture sets the minimum length of the first name to 4
 */
export function defineCustomerValidatorPoolTests(theme: string) {
    test.describe('registration', function () {
        test.beforeEach(async function ({page}) {
            await configureStore(page, theme);
        });

        test('rejects a first name that is too short', async function ({page}) {
            await register(page, 'Jan');

            await expect(page).toHaveURL(/\/customer\/account\/create\//);
            await expect(errorMessage(page)).toBeVisible({timeout: MESSAGE_TIMEOUT});
        });

        test('counts multibyte characters as single characters', async function ({page}) {
            await register(page, 'Åsa');

            await expect(page).toHaveURL(/\/customer\/account\/create\//);
            await expect(errorMessage(page)).toBeVisible({timeout: MESSAGE_TIMEOUT});
        });

        test('accepts a first name of exactly the minimum length', async function ({page}) {
            await register(page, 'Jane');

            await expect(page).toHaveURL(/\/customer\/account\/(index\/)?$/);
            await expect(errorMessage(page)).toHaveCount(0);
        });
    });

    test.describe('account edit', function () {
        test('rejects a first name that is too short and keeps the old name', async function ({page}) {
            await loginNewCustomer(page, theme, 'Playwright');
            await changeFirstName(page, 'Jan');

            await expect(page).toHaveURL(/\/customer\/account\/edit\//);
            await expect(errorMessage(page)).toBeVisible({timeout: MESSAGE_TIMEOUT});

            await page.goto('/customer/account/edit/');
            await expect(page.locator('input[name="firstname"]')).toHaveValue('Playwright');
        });

        test('saves a valid first name', async function ({page}) {
            await loginNewCustomer(page, theme, 'Playwright');
            await changeFirstName(page, 'Janine');

            await expect(page).toHaveURL(/\/customer\/account\/(index\/)?$/);
            await expect(page.getByText('You saved the account information.').first()).toBeVisible({timeout: MESSAGE_TIMEOUT});
            await expect(errorMessage(page)).toHaveCount(0);

            await page.goto('/customer/account/edit/');
            await expect(page.locator('input[name="firstname"]')).toHaveValue('Janine');
        });
    });
}
