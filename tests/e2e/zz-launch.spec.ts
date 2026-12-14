import { test, expect, type Page, type Locator } from '@playwright/test';
import { execFileSync, spawn, type ChildProcess } from 'node:child_process';
import { existsSync } from 'node:fs';
import { loginStaff } from './helpers';

const port = process.env.MDS_ISOLATED === '1' ? 8912 : 8909;
const url = 'http://127.0.0.1:' + port;
const database = process.env.MDS_ISOLATED === '1' ? 'mydeviceservice_launch_e2e' : 'devicecare_launch_e2e';
const mysql = existsSync('/Applications/XAMPP/xamppfiles/bin/mysql') ? '/Applications/XAMPP/xamppfiles/bin/mysql' : 'mysql';
const email = 'launch-repair@example.test';
let server: ChildProcess;
const env = {
    ...process.env, APP_ENV: 'local', APP_URL: url, APP_DEBUG: 'false', E2E_MODE: '1', API_ENABLED: 'false',
    DB_CONNECTION: 'mysql', DB_DATABASE: database, DB_HOST: '127.0.0.1', DB_URL: '', CACHE_PREFIX: 'launch_e2e_', CACHE_STORE: 'database',
    MAIL_MAILER: 'array', QUEUE_CONNECTION: 'sync', OTP_DRIVER: 'email', OTP_SEND_LIMIT: '10',
    SMS_DRIVER: 'disabled', WHATSAPP_DRIVER: 'disabled', PAYMENT_MODE: 'fake', ACTIVE_PAYMENT_GATEWAYS: 'cashfree',
    AI_DRIVER: 'fake', AI_ENABLED: 'false', BUSINESS_GST_REGISTERED: 'false', FEATURE_REPAIRS: 'true',
    FEATURE_SHOP: 'false', FEATURE_BUYBACK: 'false', FEATURE_AMC: 'false', FEATURE_SCRAP: 'false',
    FEATURE_MOBILE_REPAIR: 'false', FEATURE_DOORSTEP_REPAIR: 'false',
};

test.use({ baseURL: url, storageState: { cookies: [], origins: [] } });
test.beforeAll(async () => {
    test.setTimeout(180_000);
    execFileSync(process.execPath, ['scripts/e2e-prepare.mjs', '--launch'], { env, stdio: 'pipe' });
    server = spawn('../bin/php', ['-d', 'display_errors=0', '-S', '127.0.0.1:' + port, '-t', '.', '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'], { cwd: 'public', env, stdio: 'ignore' });
    await expect.poll(async () => fetch(url + '/up').then(r => r.status).catch(() => 0)).toBe(200);
    expect(server.exitCode).toBeNull();
});
test.afterAll(() => server?.kill());

// Only read the disposable fixture database. The app writes via the real web forms.
const sql = (query: string) => execFileSync(mysql, ['-u', 'root', '-N', '-B', database, '-e', query], { encoding: 'utf8' }).trim();
function message(key: string, code = '') {
    const body = sql("select body from notification_logs where channel='email' and status='sent' and template_key='"+key+"' and recipient='"+email+"' order by id desc limit 1");
    expect(body).toBeTruthy();
    expect(body).toContain(code);
    expect(body).not.toMatch(/doorstep|buyback|scrap|refurbished|AMC|DeviceCare/i);
    return body;
}
function otp(key = 'otp', code = '') {
    const match = message(key, code).match(/is (\d{6})\b/);
    expect(match).toBeTruthy();
    return match![1];
}

async function tabTo(page: Page, target: Locator, reverse = false) {
    await expect(target).toBeVisible();
    for (let i = 0; i < 160; i++) {
        if (await target.evaluate(el => el === document.activeElement)) {
            const visible = await target.evaluate(el => {
                const focus = el.classList.contains('sr-only') ? el.closest('label')! : el;
                const style = getComputedStyle(focus);
                return style.outlineStyle !== 'none' && parseInt(style.outlineWidth) > 0;
            });
            expect(visible, 'Visible keyboard focus on ' + target).toBe(true);
            return;
        }
        await page.keyboard.press(reverse ? 'Shift+Tab' : 'Tab');
    }
    throw new Error('Tab cannot reach ' + target);
}
async function press(page: Page, target: Locator, key = 'Enter', reverse = false) {
    await tabTo(page, target, reverse);
    await page.keyboard.press(key);
}
async function enter(page: Page, selector: string, value: string) {
    await tabTo(page, page.locator(selector));
    await page.keyboard.type(value);
}

test('repair-only email sign-in, three repairs, invoices, payments, handovers and claims', async ({ page, browser }) => {
    test.setTimeout(510_000);
    const button = (name: string | RegExp) => page.getByRole('button', { name, exact: typeof name === 'string' }).first();
    await page.goto('/login');
    await press(page, button('Essential only'), 'Enter', true);
    await expect(page.locator('#cookie-banner')).toBeHidden();
    await enter(page, '#email', email);
    await enter(page, '#phone', '9876500578');
    await press(page, button('Send OTP'));
    await expect(page.locator('#otp')).toBeVisible();
    await enter(page, '#otp', otp());
    await enter(page, '#name', 'Launch Customer');
    await press(page, button(/Verify & login/));
    await page.waitForURL(/\/account\/?$/);
    expect((await page.request.post('/contact', { data: {} })).status()).toBe(419);
    const staff = await browser.newPage({ baseURL: url, viewport: page.viewportSize(), isMobile: test.info().project.name === 'mobile', hasTouch: test.info().project.name === 'mobile' });
    await loginStaff(staff, 'admin', 'admin');
    const dialog = staff.locator('.fi-modal-open .fi-modal-window');
    for (const [category, brand, model, service, method] of [
        ['Laptop','Dell','Latitude 5000','Screen replacement','cash'],
        ['MacBook','Apple','MacBook Air M1','MacBook display replacement','upi'],
        ['Desktop','HP','Pavilion Desktop','All-in-one display replacement','cashfree'],
    ]) {
        await test.step(category + ' repair by ' + method, async () => {
            const keyboard = category === 'Laptop';
            const act = async (target: Locator) => keyboard ? press(page, target) : target.click();
            await page.goto('/repair/book');
            await act(button(new RegExp('^'+category)));
            await act(button(brand));
            await act(button(new RegExp(model)));
            await act(button(new RegExp(service)));
            await act(button('Continue'));
            if (category !== 'Laptop') await page.getByRole('radio', { name: /Pickup & Drop/ }).check();
            else await expect(page.getByRole('radio', { name: /Shop Visit/ })).toBeChecked();
            await act(page.locator('[wire\\:click="continueToAddress"]'));
            if (category !== 'Laptop') {
                await page.locator('#pincode').fill('560005');
                await button('Check').click();
                await expect(page.getByText(/We serve this pincode/)).toBeVisible();
                await page.locator('#address1').fill('12 Test Street');
                await expect(page.getByText(/Pickup and drop charge:/)).toContainText('Free');
            }
            await act(page.locator('[wire\\:click="continueToSlot"]'));
            const slot = page.locator('input[wire\\:model="timeSlotId"]').first();
            if (keyboard) await press(page, slot, 'Space');
            else await slot.locator('..').click();
            await expect(slot).toBeChecked();
            await act(button('Continue'));
            await expect(page.locator('#booking-email')).toHaveValue(email);
            await act(button('Send OTP'));
            await expect(page.locator('#otp')).toBeVisible();
            await enter(page, '#otp', otp());
            await act(button('Confirm booking'));
            await expect(page.getByRole('heading', { name: 'Booking confirmed' })).toBeVisible();
            const code = (await page.getByText(/^RPR-\d+$/).first().innerText()).trim();
            expect(code).toMatch(/^RPR-\d+$/);
            message('repair_booked', code);
            await staff.goto('/staff/devices/'+code+'/intake');
            await staff.locator('#conditionNotes').fill('Screen flicker at intake');
            await staff.locator('#visibleDamage').fill('Small scratch on the case');
            await staff.locator('#accessories').fill('Power cable, case');
            await staff.locator('#serialNumber').fill('TEST-'+code);
            await staff.locator('#estimatedValue').fill('31000');
            await staff.getByLabel('Device photos').setInputFiles(['public/icons/icon-192.png','public/icons/icon-512.png']);
            await expect(staff.getByText('2 new photo(s) selected.')).toBeVisible({timeout:30000});
            expect(await staff.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth)).toBe(true);
            await staff.getByRole('button',{name:'Save record'}).click();
            await expect(staff.getByText(/Intake recorded/)).toBeVisible({timeout:30000});
            const card=await page.request.get('/repair/job-card/'+code);
            expect(card.status()).toBe(200);
            expect((await card.body()).subarray(0,5).toString()).toBe('%PDF-');
            await staff.goto('/admin/repair-jobs');
            const row = staff.locator('table tbody tr', { hasText: code });
            const action = async (name: string) => {
                await row.getByRole('button', { name, exact: true }).click();
                await expect(dialog).toBeVisible();
            };
            const submit = async () => {
                await dialog.getByRole('button', { name: /^(Submit|Confirm)$/ }).click();
                await expect(dialog).toHaveCount(0);
            };
            const status = async (next: string) => {
                await action('Update status');
                await dialog.getByLabel('New status').selectOption(next);
                await submit();
                await expect(row).toContainText(next);
            };
            if (category !== 'Laptop') {
                await action('Assign');
                await dialog.getByRole('button', {name:'Technician'}).click();
                await staff.getByRole('option',{name:'Ravi Kumar',exact:true}).click();
                await submit();
                await expect(row).toContainText('technician_assigned');
                await status('picked_up');
                message('repair_picked_up',code);
            }
            await status('diagnosed');
            await action('Send quote');
            await dialog.getByLabel('Quote amount (₹)').fill('4200');
            if(category==='MacBook'){
                await dialog.getByLabel('Uncertain outcome').check();
                await dialog.getByLabel('Reason the fault may return').fill('Intermittent connector failure');
            }
            await dialog.getByLabel('Diagnosis').fill('Fault confirmed on bench.');
            await submit();
            await expect(row).toContainText('quote_sent');
            message('quote_sent', code);
            await page.goto('/account/repairs/'+code);
            await page.getByRole('link', { name: /Review & approve/ }).click();
            if(category==='MacBook'){
                await expect(page.getByText('Intermittent connector failure')).toBeVisible();
                expect(message('quote_sent',code)).toContain('The fault may return');
                const ack=page.locator('input[name=outcome_ack]');
                await expect(ack).toHaveAttribute('required','');
                await ack.check();
                expect(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth)).toBe(true);
            }
            await button(/Approve & start/).click();
            await expect(page.getByText(/This quote is approved/)).toBeVisible();
            await staff.reload();
            await status('in_progress');
            await status('ready');
            message('repair_ready', code);
            const delivery = otp('repair_delivery_otp', code);
            const invoice = await page.request.get('/track/'+code+'/invoice');
            expect(invoice.status()).toBe(200);
            expect((await invoice.body()).subarray(0,5).toString()).toBe('%PDF-');
            expect(sql("select concat(i.total,':',i.cgst+i.sgst+i.igst,':',ifnull(i.customer_gstin,'')) from invoices i join repair_jobs r on r.id=i.invoiceable_id where r.code='"+code+"'")).toBe('420000:0:');
            await action('Deliver');
            await dialog.getByLabel('Customer hand-over code').fill(delivery);
            await submit();
            await expect(row).toContainText('delivered');
            if (method === 'cashfree') {
                await page.goto('/account/repairs/'+code);
                await page.getByRole('link', { name: 'Pay online now' }).click();
                await expect(page.getByText('Secured by Cashfree. We never store card details.', { exact: true })).toBeVisible();
                await expect(page.locator('script[src*="cashfree.com"]')).toHaveCount(0);
                await page.locator('#pay-now').click();
                await page.waitForURL(/\/account\/?$/);
            } else {
                await action('Record payment');
                await dialog.getByLabel('Payment method').selectOption(method);
                await submit();
                await expect(row).toContainText('completed');
            }
            expect(sql("select concat(payment_method,':',payment_status,':',amount_paid) from repair_jobs where code='"+code+"'")).toBe(method+':paid:420000');
            await page.goto('/account/repairs/'+code);
            if (category==='MacBook') expect(sql("select outcome_ack_channel from repair_jobs where code='"+code+"'")).toBe('online');
            if (method!=='cashfree'){
                const receipt=page.getByRole('link',{name:/Payment receipt RCPT-/});
                await expect(receipt).toBeVisible();
                const response=await page.request.get((await receipt.getAttribute('href'))!);
                expect(response.status()).toBe(200);
                expect((await response.body()).subarray(0,5).toString()).toBe('%PDF-');
            }
            await page.locator('textarea[name="issue"]').fill('The same issue has returned after handover.');
            await button('Submit claim').click();
            await expect(page.getByText(/Warranty claim raised/i)).toBeVisible();
        });
    }
    await page.goto('/grievance');
    await page.locator('#g-subject').fill('Service follow-up');
    await page.locator('#g-message').fill('Please confirm the next visit date.');
    await button('Send grievance').click();
    await expect(page.getByText(/Your grievance is recorded/)).toBeVisible();
    await page.goto('/account/profile');
    const [download]=await Promise.all([page.waitForEvent('download'),page.getByRole('link',{name:'Download my data'}).click()]);
    expect(download.suggestedFilename()).toMatch(/\.json$/);
    page.once('dialog',popup=>popup.accept());
    await button('Request account deletion').click();
    await page.goto('/privacy-request');
    await expect(page.getByText(/PRV-.*Deletion/)).toBeVisible();
    await expect(page.getByText(/PRV-.*Data export/)).toBeVisible();
    await staff.close();
});

test('guest staff chat resumes, receives a canned reply and continues in a private ticket with AI off',async ({page,browser})=>{
    test.setTimeout(180_000);
    await page.goto('/');
    const consent=page.getByRole('button',{name:'Essential only'});
    if(await consent.isVisible())await consent.click();
    const open=async()=>page.getByRole('button',{name:'Support',exact:true}).click();
    await open();
    const chat=page.frameLocator('#support-dialog iframe');
    await chat.locator('#reply-email').fill('chat-guest@example.test');
    await chat.locator('#chat-message').fill('Screen flickers while charging');
    await chat.getByRole('button',{name:'Send',exact:true}).click();
    await expect(chat.getByRole('log')).toContainText('Screen flickers while charging');
    await page.getByRole('button',{name:'Close chat'}).click();
    const staff=await browser.newPage({baseURL:url,viewport:page.viewportSize()});
    await loginStaff(staff,'admin','admin');
    await staff.goto('/admin/live-chats');
    await staff.getByRole('button',{name:/Chat #\d+ · Waiting/}).first().click();
    await expect(staff.getByText('Screen flickers while charging',{exact:false})).toBeVisible();
    await staff.getByRole('button',{name:'Device question'}).click();
    await expect(staff.locator('#staff-reply')).toHaveValue(/Which device needs repair/);
    await staff.getByRole('button',{name:'Send reply'}).click();
    await expect(staff.getByRole('button',{name:/Chat #\d+ · Replied/})).toBeVisible();
    await open();
    await expect(chat.getByRole('log')).toContainText('Which device needs repair');
    await staff.getByRole('button',{name:'Hand off to ticket'}).click();
    await expect(staff.getByText(/Support ticket TKT-/)).toBeVisible();
    await expect(chat.getByText(/Support ticket TKT-/)).toBeVisible({timeout:30000});
    await staff.close();
});
