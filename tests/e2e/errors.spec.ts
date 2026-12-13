import { expect, test } from '@playwright/test';

const codes = [404, 419, 429, 500, 503];

for (const code of codes) {
    test(`${code} page shows the brand, a way back and no mobile overflow`, async ({ page }) => {
        const response = await page.goto(`/_errors/${code}`);

        expect(response?.status()).toBe(code);
        await expect(page.getByRole('link', { name: 'Mydeviceservice.com', exact: true })).toBeVisible();
        await expect(page.getByRole('link', { name: 'Go to the home page' })).toBeVisible();
        await expect(page.getByRole('link', { name: 'Contact support' })).toBeVisible();
        await expect(page.getByText('support@mydeviceservice.com')).toBeVisible();

        const overflow = await page.evaluate(
            () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
        );
        expect(overflow).toBeLessThanOrEqual(1);
    });
}
