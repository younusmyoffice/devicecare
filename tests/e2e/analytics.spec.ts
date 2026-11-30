import { expect, test } from '@playwright/test';
import { loginStaff } from './helpers';

test('reports show inventory profit, age and customer cohorts', async ({ page }) => {
    await loginStaff(page, 'admin', 'admin');
    await page.goto('/admin/reports');
    await expect(page.getByRole('heading', { name: 'Inventory gross profit — selected month' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Inventory age — current stock' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Shop customer cohorts' })).toBeVisible();
    await expect(page.locator('body')).not.toContainText(/SQLSTATE|Server Error|Undefined/);
});
