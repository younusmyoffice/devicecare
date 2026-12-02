import { test, expect } from '@playwright/test';
import { CUSTOMER_PHONE, loginCustomer, loginStaff } from './helpers';

test('support agent replies to a contact ticket and the customer receives it', async ({ page, browser }, testInfo) => {
    const subject = 'Support flow ' + Date.now();
    await loginCustomer(page);
    await page.goto('/contact');
    await page.locator('#c-name').fill('Customer');
    await page.locator('#c-phone').fill(CUSTOMER_PHONE);
    await page.locator('#c-subject').fill(subject);
    await page.locator('#c-message').fill('Please review the repair.');
    await page.getByRole('button', { name: 'Send message' }).click();
    await expect(page.getByText('Thanks for reaching out.')).toBeVisible();
    const staff = await browser.newContext({baseURL: testInfo.project.use.baseURL});
    try {
        const desk = await staff.newPage();
        await loginStaff(desk, 'support', 'admin');
        await desk.goto('/admin/tickets');
        await desk.getByRole('row').filter({hasText: subject}).getByRole('link', {name: 'View'}).click();
        await desk.getByRole('button', {name: 'Reply', exact: true}).click();
        const modal = desk.getByRole('dialog');
        await modal.getByRole('textbox').fill('Your repair has been reviewed.');
        await modal.getByRole('button', {name: /submit/i}).click();
        await expect(desk.getByText('Your repair has been reviewed.')).toBeVisible();
    } finally {
        await staff.close();
    }
    await page.goto('/account/tickets');
    await page.getByRole('link').filter({hasText: subject}).click();
    await expect(page.getByText('Your repair has been reviewed.')).toBeVisible();
});
