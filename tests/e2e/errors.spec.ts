import { expect, test } from '@playwright/test';

const codes = [404, 419, 429, 500, 503];

for (const code of codes) {
    test(`${code} page shows the brand, a way back and no mobile overflow`, async ({ page }) => {
        const response = await page.goto(`/_errors/${code}`);

        expect(response?.status()).toBe(code);
        await expect(page.getByRole('link', { name: 'Mydeviceservice.com', exact: true })).toBeVisible();
        await expect(page.getByRole('link', { name: 'Go to the home page' })).toBeVisible();
        await expect(page.getByRole('link', { name: 'Contact support' })).toBeVisible();
        const email = page.getByRole('link', { name: 'contact@mydeviceservice.com', exact: true });
        await expect(email).toBeVisible();
        await expect(email).toHaveAttribute('href', 'mailto:contact@mydeviceservice.com');
        await expect(page.locator('body')).not.toContainText('support@mydeviceservice.com');

        const overflow = await page.evaluate(
            () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
        );
        expect(overflow).toBeLessThanOrEqual(1);
    });
}
