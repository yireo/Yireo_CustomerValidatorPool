import {test, expect, Locator, Page} from '@playwright/test';

export {test, expect};

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const MINIMUM_LENGTH = 4;
export const ERROR_MESSAGE = `First name should be ${MINIMUM_LENGTH} or more characters`;
/**
 * Luma renders messages with KnockoutJS, which can take a while on the first request after a deployment
 */
export const MESSAGE_TIMEOUT = 20000;
export const CUSTOMER_PASSWORD = 'Playwright123!';

const token = () => process.env.TEST_TOKEN;

export const uniqueEmail = (): string =>
    `customer-validator-pool-${Date.now()}-${Math.floor(Math.random() * 10000)}@example.com`;

/**
 * Configure the store via the Loki_FunctionalTests endpoint
 *
 * The endpoint falls back to Magento/luma whenever `theme` is missing, so the theme is passed with every call
 */
export async function configureStore(page: Page, theme: string, payload: Record<string, any> = {}) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {config: JSON.stringify({...payload, theme})},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    const errors: string[] = [...(data.error ? [String(data.error)] : []), ...(data.result?.theme?.errors ?? [])];
    test.skip(errors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);

    if (errors.length > 0) {
        throw new Error('Configure error: ' + errors.join(', '));
    }
}

export async function loginNewCustomer(page: Page, theme: string, firstname: string = 'Playwright'): Promise<string> {
    const email = uniqueEmail();
    await configureStore(page, theme, {
        customer: {
            email,
            password: CUSTOMER_PASSWORD,
            firstname,
            lastname: 'Tester',
            login: true,
        },
    });

    return email;
}

export const registrationForm = (page: Page): Locator =>
    page.locator('form', {has: page.locator('input[name="password_confirmation"]')});

export const accountEditForm = (page: Page): Locator =>
    page.locator('form', {has: page.locator('input[name="firstname"]')});

export const errorMessage = (page: Page): Locator => page.getByText(ERROR_MESSAGE).first();

export async function register(page: Page, firstname: string): Promise<string> {
    const email = uniqueEmail();
    await page.goto('/customer/account/create/', {waitUntil: 'networkidle'});

    const form = registrationForm(page);
    await form.locator('input[name="firstname"]').fill(firstname);
    await form.locator('input[name="lastname"]').fill('Tester');
    await form.locator('input[name="email"]').fill(email);
    await form.locator('input[name="password"]').fill(CUSTOMER_PASSWORD);
    await form.locator('input[name="password_confirmation"]').fill(CUSTOMER_PASSWORD);
    await submit(page, form, '/customer/account/createpost');

    return email;
}

export async function changeFirstName(page: Page, firstname: string) {
    await page.goto('/customer/account/edit/', {waitUntil: 'networkidle'});

    const form = accountEditForm(page);
    await form.locator('input[name="firstname"]').fill(firstname);
    await submit(page, form, '/customer/account/editpost');
}

/**
 * Wait for the POST request, so that a click swallowed by JavaScript that is still initializing fails clearly
 */
async function submit(page: Page, form: Locator, path: string) {
    const postResponse = page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().toLowerCase().includes(path)
    );
    await form.locator('button[type="submit"]').first().click();
    await postResponse;
    await page.waitForLoadState('load');
}
