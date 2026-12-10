import AxeBuilder from '@axe-core/playwright';
import { expect, login, test } from './fixture.mjs';

test.use({ sessionLifetime: 1, cacheConfig: true });

async function loadEdit(page, site) {
    const status = page.waitForResponse('**/session/status');
    await page.goto(site.url + '/monitors/2/edit');
    const response = await status;
    expect(response.status()).toBe(200);
    return response.json();
}

async function synchronize(page) {
    const status = page.waitForResponse('**/session/status');
    await page.evaluate(() => window.dispatchEvent(new Event('focus')));
    return status;
}

async function expectSingleMainAndAxe(page, label) {
    const result = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    expect(result.violations.map(({ id }) => id), label + ' wcag violations').toEqual([]);
    const landmarks = await new AxeBuilder({ page })
        .withRules(['landmark-one-main', 'landmark-no-duplicate-main', 'landmark-main-is-top-level', 'page-has-heading-one'])
        .analyze();
    expect(landmarks.violations.map(({ id }) => id), label + ' landmark/heading violations').toEqual([]);
}

test('keyboard renewal keeps the edit, restores focus and allows the original form to save', async ({ page, site }) => {
    await page.clock.install();
    await login(page, site);
    const timing = await loadEdit(page, site);
    expect(timing.remaining_seconds).toBeGreaterThan(55);
    expect(timing.warning_seconds).toBe(30);
    const field = page.getByLabel('Monitor Name');
    await field.fill('Renewed keyboard edit');
    expect(site.ageOwnerSession(31)).toBe(1);
    await page.clock.fastForward(31_000);

    const warning = page.getByRole('dialog', { name: 'Your session is about to expire' });
    await expect(warning).toHaveAccessibleDescription(/Extending your session keeps your current page and unsaved changes/);
    await expect(warning).toBeFocused();
    const text = await warning.getByText(/seconds remaining/).innerText();
    expect(Number.parseInt(text, 10)).toBeGreaterThanOrEqual(20);
    await page.keyboard.press('Tab');
    const action = warning.getByRole('button', { name: 'Stay signed in' });
    await expect(action).toBeFocused();
    await expect(action).toHaveCSS('outline-style', 'solid');
    const extension = page.waitForResponse('**/session/extend');
    await page.keyboard.press('Space');
    expect((await extension).status()).toBe(200);
    await expect(warning).toBeHidden();
    await expect(page.getByText('Session extended. You can continue working.')).toBeAttached();
    await expect(field).toBeFocused();
    await expect(field).toHaveValue('Renewed keyboard edit');
    expect(site.state().find(row => row.id === 2).name).toBe('Empty monitor');
    await page.getByRole('button', { name: /save|update/i }).press('Enter');
    await expect(page.getByRole('heading', { name: 'Renewed keyboard edit' })).toBeVisible();
});

test('idle input and timing reads do not renew and an expired edit is removed', async ({ page, site }) => {
    await login(page, site);
    const original = await loadEdit(page, site);
    const field = page.getByLabel('Monitor Name');
    await field.fill('Unsubmitted fixture change');
    expect(site.ageOwnerSession(32)).toBe(1);
    const headers = { 'X-CSRF-TOKEN': await page.locator('[data-owner-session]').getAttribute('data-page-token'), Accept: 'application/json' };
    const snapshot = await (await synchronize(page)).json();
    expect(snapshot.expires_at).toBe(original.expires_at - 32);
    await expect(page.getByRole('dialog')).toBeVisible();
    expect(site.ageOwnerSession(30)).toBe(1);
    const rejected = await page.request.post(site.url + '/session/extend', { headers });
    expect([401, 419]).toContain(rejected.status());
    expect(rejected.headers()['cache-control']).toContain('no-store');
    await expect(page.getByRole('main')).toHaveCount(1);
    const skip = page.getByRole('link', { name: 'Skip to main content' });
    await expect(skip).toHaveAttribute('href', '#main-content');
    await expect(page.locator('#main-content')).toBeVisible();
    await synchronize(page);
    const expired = page.getByRole('main', { name: 'Sign in again' });
    await expect(expired).toBeVisible();
    await expect(expired).toBeFocused();
    await expect(page.getByRole('main')).toHaveCount(1);
    await expect(page.getByRole('heading', { level: 1, name: 'Sign in again' })).toBeVisible();
    await expect(page).toHaveTitle('Sign in again | SitePulse');
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await expect(page.getByText('Your session ended. Sign in again to continue.')).toBeAttached();
    await expect(page.getByRole('link', { name: 'Skip to main content' })).toHaveCount(0);
    await expect(field).toHaveCount(0);
    await expectSingleMainAndAxe(page, 'Expired session view');
    await page.keyboard.press('Tab');
    await expect(expired.getByRole('link', { name: 'Go to sign in' })).toBeFocused();
    expect(site.state().find(row => row.id === 2).name).toBe('Empty monitor');
    await page.getByRole('link', { name: 'Go to sign in' }).click();
    await expect(page.getByRole('heading', { name: 'Owner Sign In' })).toBeVisible();
    await login(page, site);
    await loadEdit(page, site);
    await expect(field).toHaveValue('Empty monitor');
});

test('tabs can extend together and a completed sign out revokes both views', async ({ page, site }) => {
    await login(page, site);
    await loadEdit(page, site);
    const other = await page.context().newPage();
    await loadEdit(other, site);
    const field = page.getByLabel('Monitor Name');
    const otherField = other.getByLabel('Monitor Name');
    await field.fill('Draft across tabs');
    await otherField.fill('Second tab draft');
    expect(site.ageOwnerSession(32)).toBe(1);
    await Promise.all([synchronize(page), synchronize(other)]);

    const pageAction = page.getByRole('button', { name: 'Stay signed in' });
    const otherAction = other.getByRole('button', { name: 'Stay signed in' });
    await expect(pageAction).toBeVisible();
    await expect(otherAction).toBeVisible();

    // Sequential extension: one tab extending before the second activates dismisses the idle warning cleanly.
    const pageFirstExtend = page.waitForResponse('**/session/extend');
    const otherAutoSync = other.waitForResponse('**/session/status');
    await pageAction.press('Enter');
    expect((await pageFirstExtend).status()).toBe(200);
    expect((await otherAutoSync).status()).toBe(200);
    await expect(pageAction).toBeHidden();
    await expect(otherAction).toBeHidden();
    await expect(field).toHaveValue('Draft across tabs');
    await expect(otherField).toHaveValue('Second tab draft');

    // Concurrent extension: while page has an extension in flight, activity from other must not abort it.
    expect(site.ageOwnerSession(32)).toBe(1);
    await Promise.all([synchronize(page), synchronize(other)]);
    await expect(pageAction).toBeVisible();
    await expect(otherAction).toBeVisible();

    let deliver;
    const hold = new Promise(resolve => { deliver = resolve; });
    let firstInFlight;
    const firstReached = new Promise(resolve => { firstInFlight = resolve; });
    await page.route('**/session/extend', async route => {
        const response = await route.fetch();
        firstInFlight();
        await hold;
        await route.fulfill({ response }).catch(() => {});
    }, { times: 1 });

    const pageConcurrent = page.waitForResponse('**/session/extend');
    try {
        await pageAction.press('Enter');
        await firstReached;
        const otherConcurrent = other.waitForResponse('**/session/extend');
        await otherAction.press('Enter');
        expect((await otherConcurrent).status()).toBe(200);
    } finally {
        deliver?.();
    }
    expect((await pageConcurrent).status()).toBe(200);
    await expect(pageAction).toBeHidden();
    await expect(otherAction).toBeHidden();
    await expect(field).toHaveValue('Draft across tabs');
    await expect(otherField).toHaveValue('Second tab draft');

    await other.getByRole('button', { name: 'Sign out', exact: true }).click();
    await expect(other.getByRole('heading', { name: 'Owner Sign In' })).toBeVisible();
    await expect(page.getByRole('main', { name: 'Sign in again' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Sign in again' })).toBeVisible();
    await expect(field).toHaveCount(0);
});

test('failed or delayed renewal cannot report success after sign out', async ({ page, site }) => {
    await login(page, site);
    await loadEdit(page, site);
    expect(site.ageOwnerSession(32)).toBe(1);
    await synchronize(page);
    const action = page.getByRole('button', { name: 'Stay signed in' });
    const field = page.getByLabel('Monitor Name');
    await field.fill('Pending draft');
    await page.route('**/session/extend', route => route.abort(), { times: 1 });
    await action.press('Enter');
    await expect(page.getByRole('alert')).toContainText('Could not confirm the extension');
    await expect(field).toHaveValue('Pending draft');

    let deliver;
    const hold = new Promise(resolve => { deliver = resolve; });
    let accepted;
    const renewalAccepted = new Promise(resolve => { accepted = resolve; });
    await page.route('**/session/extend', async route => {
        const response = await route.fetch();
        accepted(response.status());
        await hold;
        await route.fulfill({ response }).catch(() => {});
    }, { times: 1 });
    await action.press('Enter');
    expect(await renewalAccepted).toBe(200);
    await expect(action).toHaveAttribute('aria-disabled', 'true');
    const other = await page.context().newPage();
    try {
        await loadEdit(other, site);
        await other.getByRole('button', { name: 'Sign out', exact: true }).click();
        await expect(page.getByRole('heading', { name: 'Sign in again' })).toBeVisible();
    } finally {
        deliver();
    }
    await expect(page.getByText('Session extended. You can continue working.')).toHaveCount(0);
});

test('warning fits with forced colors and text spacing and passes axe in both themes', async ({ page, site }) => {
    await login(page, site);
    await page.setViewportSize({ width: 320, height: 630 });
    await loadEdit(page, site);
    expect(site.ageOwnerSession(32)).toBe(1);
    await synchronize(page);
    await page.addStyleTag({ content: '* { line-height:1.5 !important; letter-spacing:.12em !important; word-spacing:.16em !important } p { margin-bottom:2em !important }' });
    const action = page.getByRole('button', { name: 'Stay signed in' });
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
        await expect(action).toBeVisible();
        await expect(page.getByRole('main')).toHaveCount(1);
        await expectSingleMainAndAxe(page, 'Warning view in ' + colorScheme);
    }
    await page.emulateMedia({ forcedColors: 'active' });
    await expect(action).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await action.focus();
    await page.keyboard.press('Tab');
    await expect(page.getByRole('dialog').getByRole('button', { name: 'Sign out' })).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Skip to main content' })).toBeFocused();
});

test('failed resume checks conceal the owner view until a verified retry restores the draft', async ({ page, site }) => {
    await login(page, site);
    await loadEdit(page, site);
    const originalTitle = await page.title();
    await expect(page.getByRole('main')).toHaveCount(1);
    const field = page.getByLabel('Monitor Name');
    await field.fill('Draft held during recovery');
    await page.route('**/session/status', route => route.abort(), { times: 1 });
    await page.evaluate(() => {
        window.dispatchEvent(new PageTransitionEvent('pagehide', { persisted: true }));
        window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }));
    });
    const recovery = page.getByRole('main', { name: 'Check your session' });
    await expect(recovery).toBeVisible();
    await expect(recovery).toBeFocused();
    await expect(page.getByRole('main')).toHaveCount(1);
    await expect(page.getByRole('heading', { level: 1, name: 'Check your session' })).toBeVisible();
    await expect(page).toHaveTitle('Check your session | SitePulse');
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await expect(page.getByText('Your session could not be verified.')).toBeAttached();
    await expect(page.locator('#owner-session-content')).toBeHidden();
    await expect(field).toBeHidden();
    await expect(page.getByRole('textbox', { name: /Monitor Name/i })).toHaveCount(0);
    await expect(page.getByRole('button', { name: /save|update/i })).toHaveCount(0);
    await expect(page.getByRole('navigation')).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Skip to main content' })).toHaveCount(0);
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
        await expectSingleMainAndAxe(page, 'Unconfirmed session view in ' + colorScheme);
    }
    await page.keyboard.press('Tab');
    await expect(recovery.getByRole('button', { name: 'Check session again' })).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(recovery.getByRole('button', { name: 'Sign out' })).toBeFocused();
    await page.keyboard.press('Shift+Tab');
    await expect(recovery.getByRole('button', { name: 'Check session again' })).toBeFocused();
    const response = page.waitForResponse('**/session/status');
    await page.keyboard.press('Enter');
    expect((await response).status()).toBe(200);
    await expect(recovery).toBeHidden();
    await expect(page).toHaveTitle(originalTitle);
    await expect(page.getByRole('main')).toHaveCount(1);
    await expect(page.locator('#main-content')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Skip to main content' })).toHaveAttribute('href', '#main-content');
    await expect(field).toHaveValue('Draft held during recovery');
    await expect(field).toBeFocused();
});
