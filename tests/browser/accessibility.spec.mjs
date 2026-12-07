import AxeBuilder from '@axe-core/playwright';
import { expect, login, test } from './fixture.mjs';

const tags = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'];

async function scan(page, label) {
    const result = await new AxeBuilder({ page }).withTags(tags).analyze();
    expect.soft(result.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(({ target }) => target) })), label).toEqual([]);
}

async function reflows(page, label) {
    const fits = await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
    expect.soft(fits, label + ' document fits viewport').toBe(true);
}

test('public landing page reflows and passes selected axe rules in both themes', async ({ page, site }) => {
    await page.setViewportSize({ width: 320, height: 630 });
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
        await page.goto(site.url);
        await expect(page.getByRole('main')).toBeVisible();
        await scan(page, 'Public landing page in ' + colorScheme);
        await reflows(page, 'Public landing page in ' + colorScheme);
    }
});

test('row actions identify their monitor in accessible names', async ({ page, site }) => {
    await login(page, site);
    await page.goto(site.url + '/monitors');
    const row = page.getByRole('row', { name: /Empty monitor/ });
    await expect(row.getByRole('rowheader')).toContainText('Empty monitor');
    await expect(row.getByRole('link', { name: 'View Empty monitor' })).toBeVisible();
    await expect(row.getByRole('link', { name: 'Edit Empty monitor' })).toBeVisible();
    await expect(row.getByRole('button', { name: 'Pause Empty monitor' })).toBeVisible();
});

test('password visibility exposes one clear keyboard action', async ({ page, site }) => {
    await page.goto(site.url + '/login');
    const toggle = page.getByRole('button', { name: 'Show password' });
    await toggle.press('Space');
    await expect(page.getByRole('button', { name: 'Hide password' })).toBeFocused();
    await expect(page.locator('#password')).toHaveAttribute('type', 'text');
    await expect(page.getByRole('button', { name: 'Hide password' })).not.toHaveAttribute('aria-pressed', /./);
    await page.keyboard.press('Enter');
    await expect(toggle).toBeFocused();
    await expect(page.locator('#password')).toHaveAttribute('type', 'password');
});

async function tabTo(page, control) {
    for (let count = 0; count < 35; count++) {
        if (await control.evaluate(element => element === document.activeElement)) {
            await expect(control).toHaveCSS('outline-style', 'solid');
            return;
        }
        await page.keyboard.press('Tab');
    }
    throw new Error('Control was not reached in the keyboard sequence.');
}

test('owner can complete monitor creation, editing and sign-out using only the keyboard', async ({ page, site }) => {
    await page.goto(site.url + '/login');
    await tabTo(page, page.getByLabel('Email address'));
    await page.keyboard.insertText('owner@example.test');
    await tabTo(page, page.locator('#password'));
    await page.keyboard.insertText(site.password);
    await tabTo(page, page.getByRole('button', { name: 'Sign In', exact: true }));
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/dashboard$/);
    await tabTo(page, page.getByRole('link', { name: 'Add Monitor' }));
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/monitors\/create$/);
    const name = page.getByLabel('Monitor Name');
    await tabTo(page, name);
    await page.keyboard.insertText('Keyboard fixture');
    await tabTo(page, page.getByLabel('Target URL'));
    await page.keyboard.insertText('https://keyboard.example.test/');
    await tabTo(page, page.getByRole('button', { name: 'Save Monitor' }));
    await page.keyboard.press('Enter');
    await expect(page.getByRole('heading', { name: 'Keyboard fixture' })).toBeVisible();
    await tabTo(page, page.getByRole('link', { name: 'Edit', exact: true }));
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/edit$/);
    await tabTo(page, name);
    await page.keyboard.press('Control+a');
    await page.keyboard.insertText('Keyboard edit');
    await tabTo(page, page.getByRole('button', { name: /save|update/i }));
    await page.keyboard.press('Enter');
    await expect(page.getByRole('heading', { name: 'Keyboard edit' })).toBeVisible();
    await tabTo(page, page.getByRole('button', { name: 'Sign out' }));
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/login$/);
});

test('history stays usable with WCAG text spacing and forced colors in both orientations', async ({ page, site }) => {
    await login(page, site);
    await page.emulateMedia({ forcedColors: 'active' });
    for (const viewport of [{ width: 320, height: 640 }, { width: 640, height: 320 }]) {
        await page.setViewportSize(viewport);
        await page.goto(site.url + '/monitors/1');
        await page.addStyleTag({ content: '* { line-height:1.5 !important; letter-spacing:.12em !important; word-spacing:.16em !important } p { margin-bottom:2em !important }' });
        const summary = page.locator('summary').filter({ hasText: /latency/i });
        await tabTo(page, summary);
        await page.keyboard.press('Enter');
        const table = page.getByRole('table', { name: /latency samples/i });
        await expect(table.getByRole('cell', { name: 'No data', exact: true })).toBeVisible();
        await expect(table.getByRole('cell', { name: '0 ms', exact: true })).toBeVisible();
        await expect(table.getByRole('cell', { name: '1,000,000 ms', exact: true })).toBeVisible();
        await reflows(page, 'Spaced history in forced colors at ' + viewport.width);
    }
});

async function fieldBoundary(control, surface) {
    const ratio = await control.evaluate((field, selector) => {
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', { willReadFrequently: true });
        const luminance = color => {
            context.fillStyle = color;
            context.fillRect(0, 0, 1, 1);
            const [red, green, blue] = [...context.getImageData(0, 0, 1, 1).data].slice(0, 3).map(value => {
                const channel = value / 255;
                return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
            });
            return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
        };
        const boundary = luminance(getComputedStyle(field).borderTopColor);
        const background = luminance(getComputedStyle(field.closest(selector)).backgroundColor);
        return (Math.max(boundary, background) + 0.05) / (Math.min(boundary, background) + 0.05);
    }, surface);
    expect.soft(ratio, 'Field boundary contrast against adjacent surface').toBeGreaterThanOrEqual(3);
}

for (const colorScheme of ['light', 'dark']) {
    for (const width of [1440, 768, 375, 320]) {
        test(colorScheme + ' theme at ' + width + ' CSS pixels', async ({ page, site }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.emulateMedia({ colorScheme });
            await page.goto(site.url + '/login');
            await scan(page, 'Owner sign-in');
            await reflows(page, 'Owner sign-in');
            await fieldBoundary(page.getByRole('textbox', { name: /^Email address/ }), 'main');
            await login(page, site);
            await page.goto(site.url + '/dashboard');
            await expect(page.getByRole('link', { name: /^Payments/ })).toBeVisible();
            await scan(page, 'Dashboard and status badges');
            await reflows(page, 'Dashboard and status badges');

            await page.goto(site.url + '/monitors');
            if (width >= 768) {
                await expect(page.getByRole('table', { name: /configured/i })).toBeVisible();
                await expect(page.getByRole('list', { name: /configured monitors/i })).toHaveCount(0);
            } else {
                await expect(page.getByRole('list', { name: /configured monitors/i })).toBeVisible();
                await expect(page.getByRole('table', { name: /configured/i })).toHaveCount(0);
            }
            await scan(page, 'Monitor management list');
            await reflows(page, 'Monitor management list');

            await page.goto(site.url + '/monitors/create');
            await scan(page, 'Create form');
            await reflows(page, 'Create form');
            await fieldBoundary(page.getByRole('textbox', { name: /^Monitor Name/ }), 'section');
            await page.goto(site.url + '/monitors/1/edit');
            await scan(page, 'Edit form');
            await reflows(page, 'Edit form');

            await page.goto(site.url + '/monitors/1');
            await page.locator('summary').filter({ hasText: /latency/i }).press('Enter');
            await page.locator('summary').filter({ hasText: 'Delete Monitor' }).press('Enter');
            await expect(page.getByRole('button', { name: 'Permanently delete monitor' })).toBeVisible();
            await expect(page.getByRole('table', { name: /latency/i })).toBeVisible();
            const incidents = page.getByRole('table', { name: 'Incident history' });
            await expect(incidents.getByRole('columnheader')).toHaveText(['Status', 'Cause', 'Started (UTC)', 'Resolved (UTC)', 'Duration']);
            await scan(page, 'Detail, expanded latency table and deletion confirmation');
            await reflows(page, 'Detail, expanded latency table and deletion confirmation');
            await fieldBoundary(page.getByRole('combobox', { name: /^Status/ }), 'section');
            if (process.env.SITEPULSE_BROWSER_SCREENSHOTS === '1' && !process.env.CI) {
                await page.screenshot({ path: 'storage/app/private/browser-evidence/detail-' + colorScheme + '-' + width + '.png' });
            }
        });
    }
}

test('keyboard reaches the skip target and server validation is associated with its fields', async ({ page, site }) => {
    await page.goto(site.url + '/login');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: /skip to/i })).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.getByRole('heading', { level: 1 })).toBeFocused();
    await login(page, site);
    await page.goto(site.url + '/monitors/create');
    await page.getByLabel('Monitor Name').fill('Browser validation fixture');
    const url = page.getByLabel('Target URL');
    await url.fill('ftp://example.test/');
    await page.getByRole('button', { name: 'Save Monitor' }).press('Enter');
    await expect(page.getByRole('alert')).toBeFocused();
    await expect(url).toHaveAttribute('aria-invalid', 'true');
    await expect(url).toHaveAccessibleDescription(/http/i);
    await scan(page, 'Validation errors');
});

test('keyboard tab order reaches detail actions and the first table can scroll locally', async ({ page, site }) => {
    await page.setViewportSize({ width: 320, height: 900 });
    await login(page, site);
    await page.goto(site.url + '/monitors/1');
    const controls = [
        page.getByRole('link', { name: /skip to/i }),
        page.getByRole('navigation', { name: 'Primary' }).getByRole('link', { name: 'SitePulse' }),
        page.getByRole('navigation', { name: 'Primary' }).getByRole('button', { name: 'Menu' }),
        page.getByRole('link', { name: 'All monitors' }),
        page.getByRole('link', { name: 'Edit', exact: true }),
        page.getByRole('button', { name: 'Pause Monitor' }),
        page.locator('summary').filter({ hasText: 'Delete Monitor' }),
        page.getByRole('button', { name: 'Refresh history' }),
        page.locator('summary').filter({ hasText: /latency/i }),
        page.getByRole('region', { name: 'Scrollable check results' }),
    ];
    for (const control of controls) {
        await page.keyboard.press('Tab');
        await expect(control).toBeFocused();
        await expect(control).toHaveCSS('outline-style', 'solid');
    }
    const checkRegion = controls.at(-1);
    await page.keyboard.press('ArrowRight');
    await expect.poll(() => checkRegion.evaluate(region => region.scrollLeft)).toBeGreaterThan(0);
    await page.keyboard.press('Shift+Tab');
    await expect(controls.at(-2)).toBeFocused();
    await page.keyboard.press('Tab');
    await page.keyboard.press('Tab');
    await page.keyboard.press('Tab');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('combobox', { name: /^Status/ })).toBeFocused();
    await page.keyboard.press('Tab');
    const incidentRegion = page.getByRole('region', { name: 'Scrollable incident history' });
    await expect(incidentRegion).toBeFocused();
    await page.keyboard.press('ArrowRight');
    await expect.poll(() => incidentRegion.evaluate(region => region.scrollLeft)).toBeGreaterThan(0);
});

test('detail remains readable with 200% root text sizing at 320 CSS pixels', async ({ page, site }) => {
    await page.setViewportSize({ width: 320, height: 900 });
    await login(page, site);
    await page.goto(site.url + '/monitors/1');
    await page.addStyleTag({ content: 'html { font-size: 200% }' });
    await expect(page.locator('html')).toHaveCSS('font-size', '32px');
    await page.locator('summary').filter({ hasText: /latency/i }).press('Enter');
    await reflows(page, 'Enlarged detail');
    const clipped = await page.getByRole('table').evaluateAll(tables => tables.flatMap(table =>
        [...table.querySelectorAll('th, td')].filter(cell => cell.scrollWidth > cell.clientWidth).map(cell => cell.tagName)));
    expect(clipped).toEqual([]);
});

test('batch 1 brand logo, self-hosted fonts, favicons and neutral status badges meet light, dark and forced-colors checks', async ({ page, site }) => {
    const externalRequests = [];
    page.on('request', request => {
        const url = new URL(request.url());
        if (url.origin !== site.url && url.protocol !== 'data:') {
            externalRequests.push(request.url());
        }
    });

    await login(page, site);

    for (const faviconPath of ['/favicon.ico', '/favicon.svg', '/apple-touch-icon.png']) {
        const res = await page.request.get(site.url + faviconPath);
        expect(res.status(), faviconPath).toBe(200);
    }

    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, forcedColors: 'none', reducedMotion: 'reduce' });

        for (const path of ['/dashboard', '/monitors']) {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto(site.url + path);
            await page.evaluate(() => document.fonts.ready);

            const loadedFonts = await page.evaluate(() =>
                [...document.fonts].filter(font => font.status === 'loaded').map(font => `${font.family}:${font.weight}`)
            );
            expect(loadedFonts).toContain('Inter:400');
            expect(loadedFonts).toContain('Inter:500');
            expect(loadedFonts).toContain('Inter:700');
            if (path === '/monitors') {
                expect(loadedFonts).toContain('Roboto Mono:400');
            }

            const logoBox = await page.getByRole('navigation', { name: 'Primary' }).getByRole('link', { name: 'SitePulse' }).locator('svg').boundingBox();
            expect(logoBox?.width ?? 0).toBeGreaterThan(15);
            expect(logoBox?.height ?? 0).toBeGreaterThan(15);

            const badgeAudit = await page.locator('[data-status-badge]:visible').evaluateAll(badges => {
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                const luminance = color => {
                    ctx.fillStyle = color;
                    ctx.fillRect(0, 0, 1, 1);
                    const [r, g, b] = [...ctx.getImageData(0, 0, 1, 1).data].slice(0, 3).map(v => {
                        const c = v / 255;
                        return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
                    });
                    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
                };
                const contrast = (fg, bg) => {
                    const l1 = luminance(fg);
                    const l2 = luminance(bg);
                    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
                };

                return badges.map(badge => {
                    const style = getComputedStyle(badge);
                    const rect = badge.getBoundingClientRect();
                    const svg = badge.querySelector('svg');
                    const shape = svg?.querySelector('circle, rect');
                    const shapeStyle = shape ? getComputedStyle(shape) : null;
                    const indicatorColor = shapeStyle
                        ? (shape.hasAttribute('stroke') ? shapeStyle.stroke : shapeStyle.fill)
                        : null;
                    return {
                        status: badge.dataset.statusBadge,
                        text: badge.textContent.trim(),
                        height: Math.round(rect.height),
                        borderWidth: parseFloat(style.borderTopWidth),
                        hasSvg: Boolean(svg && svg.getAttribute('aria-hidden') === 'true'),
                        textContrast: contrast(style.color, style.backgroundColor),
                        indicatorContrast: indicatorColor ? contrast(indicatorColor, style.backgroundColor) : null,
                    };
                });
            });

            expect(badgeAudit.length).toBeGreaterThanOrEqual(6);
            for (const item of badgeAudit) {
                expect(item.height).toBeGreaterThanOrEqual(24);
                expect(item.borderWidth).toBeGreaterThanOrEqual(1);
                expect(item.hasSvg).toBe(true);
                expect(item.textContrast, `${path} ${colorScheme} ${item.status} text contrast`).toBeGreaterThanOrEqual(4.5);
                expect(item.indicatorContrast, `${path} ${colorScheme} ${item.status} indicator contrast`).toBeGreaterThanOrEqual(3);
            }

            await scan(page, `Batch 1 ${path} (${colorScheme})`);
            await reflows(page, `Batch 1 ${path} (${colorScheme})`);
        }
    }

    await page.setViewportSize({ width: 320, height: 640 });
    await page.emulateMedia({ forcedColors: 'active', reducedMotion: 'reduce' });
    await page.goto(site.url + '/monitors');
    const forcedBadges = await page.locator('[data-status-badge]:visible').count();
    expect(forcedBadges).toBeGreaterThanOrEqual(6);
    await reflows(page, 'Batch 1 /monitors forced-colors 320px');

    expect(externalRequests).toEqual([]);
});

test('batch 2 public landing and responsive owner shell meet layout, keyboard, escape, and theme checks', async ({ page, site }) => {
    const externalRequests = [];
    page.on('request', req => {
        const url = req.url();
        if (!url.startsWith(site.url) && !url.startsWith('data:') && !url.startsWith('blob:')) {
            externalRequests.push(url);
        }
    });

    // Public landing page across breakpoints and themes
    for (const width of [1440, 768, 390, 320]) {
        await page.setViewportSize({ width, height: 844 });
        for (const colorScheme of ['light', 'dark']) {
            await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });
            await page.goto(site.url);
            await expect(page.getByRole('heading', { level: 1, name: /know when your/i })).toBeVisible();
            await expect(page.getByRole('link', { name: 'View on GitHub' })).toBeVisible();
            if (width >= 768) {
                await expect(page.getByText('Owner (owner@example.test)')).toBeVisible();
            } else {
                await expect(page.getByText('Owner (owner@example.test)')).toBeHidden();
            }

            // Showcase cards stay strictly non-focusable and ornamental
            const fakeFocusables = await page.locator('[aria-hidden="true"] a, [aria-hidden="true"] button, [aria-hidden="true"] [tabindex]').count();
            expect(fakeFocusables).toBe(0);

            await scan(page, `Batch 2 landing ${width}px (${colorScheme})`);
            await reflows(page, `Batch 2 landing ${width}px (${colorScheme})`);
        }
    }

    // Public mobile drawer open, Escape dismissal & focus restoration
    await page.setViewportSize({ width: 320, height: 740 });
    await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce' });
    await page.goto(site.url);
    const publicToggle = page.locator('[data-mobile-nav-toggle]');
    await expect(publicToggle).toHaveAccessibleName('Open menu');
    await expect(publicToggle).toHaveAttribute('aria-expanded', 'false');
    await publicToggle.press('Enter');
    await expect(publicToggle).toHaveAttribute('aria-expanded', 'true');
    await expect(publicToggle).toHaveAccessibleName('Close menu');
    await expect(publicToggle).toBeFocused();
    await expect(page.locator('#public-mobile-nav').getByRole('link', { name: 'Features' })).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(publicToggle).toHaveAttribute('aria-expanded', 'false');
    await expect(publicToggle).toHaveAccessibleName('Open menu');
    await expect(publicToggle).toBeFocused();

    // Authenticated owner shell responsive navigation across breakpoints & forced colors
    await login(page, site);

    for (const width of [1440, 768]) {
        await page.setViewportSize({ width, height: 844 });
        await page.goto(site.url + '/dashboard');
        const primaryNav = page.getByRole('navigation', { name: 'Primary' });
        await expect(primaryNav.getByRole('link', { name: 'Dashboard' })).toHaveAttribute('aria-current', 'page');
        await expect(primaryNav.getByRole('link', { name: 'Monitors' })).not.toHaveAttribute('aria-current', 'page');
        await expect(page.getByRole('button', { name: 'Sign out' })).toBeVisible();
        await scan(page, `Batch 2 owner shell ${width}px /dashboard`);
        await reflows(page, `Batch 2 owner shell ${width}px /dashboard`);
    }

    for (const width of [390, 320]) {
        await page.setViewportSize({ width, height: 760 });
        for (const colorScheme of ['light', 'dark']) {
            await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });
            await page.goto(site.url + '/monitors');
            const toggle = page.locator('[data-mobile-nav-toggle]');
            await expect(toggle).toHaveAccessibleName('Menu');
            await expect(toggle).toHaveAttribute('aria-expanded', 'false');
            await expect(page.getByRole('button', { name: 'Sign out' })).toBeHidden();
            await toggle.press('Space');
            await expect(toggle).toHaveAttribute('aria-expanded', 'true');
            await expect(toggle).toHaveAccessibleName('Close menu');
            await expect(toggle).toBeFocused();
            await expect(page.getByRole('navigation', { name: 'Primary' }).getByRole('link', { name: 'Monitors' })).toHaveAttribute('aria-current', 'page');
            await expect(page.getByRole('button', { name: 'Sign out' })).toBeVisible();
            await scan(page, `Batch 2 owner shell expanded ${width}px (${colorScheme})`);
            await reflows(page, `Batch 2 owner shell expanded ${width}px (${colorScheme})`);
            await page.keyboard.press('Escape');
            await expect(toggle).toHaveAttribute('aria-expanded', 'false');
            await expect(toggle).toHaveAccessibleName('Menu');
            await expect(toggle).toBeFocused();
        }
    }

    // Forced colors + WCAG text spacing verification on mobile owner shell & public landing
    await page.setViewportSize({ width: 320, height: 740 });
    await page.emulateMedia({ forcedColors: 'active', reducedMotion: 'reduce' });
    await page.goto(site.url);
    await page.addStyleTag({ content: '* { line-height:1.5 !important; letter-spacing:.12em !important; word-spacing:.16em !important } p { margin-bottom:2em !important }' });
    await reflows(page, 'Batch 2 landing forced-colors + text spacing');

    await page.goto(site.url + '/dashboard');
    await page.getByRole('button', { name: 'Menu' }).press('Enter');
    await page.addStyleTag({ content: '* { line-height:1.5 !important; letter-spacing:.12em !important; word-spacing:.16em !important } p { margin-bottom:2em !important }' });
    await expect(page.getByRole('button', { name: 'Sign out' })).toBeVisible();
    await reflows(page, 'Batch 2 owner shell expanded forced-colors + text spacing');

    expect(externalRequests).toEqual([]);
});

test('batch 3 dashboard summary metrics, monitor urls, and responsive states meet layout and accessibility checks', async ({ page, site }) => {
    const externalRequests = [];
    page.on('request', req => {
        const url = req.url();
        if (!url.startsWith(site.url) && !url.startsWith('data:') && !url.startsWith('blob:')) {
            externalRequests.push(url);
        }
    });

    await login(page, site);

    for (const width of [1440, 768, 390, 375, 320]) {
        await page.setViewportSize({ width, height: 900 });
        for (const colorScheme of ['light', 'dark']) {
            await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });
            await page.goto(site.url + '/dashboard');

            const summary = page.getByRole('region', { name: 'Monitor summary metrics' });
            await expect(summary).toBeVisible();
            await expect(summary).toContainText('18');
            await expect(summary).toContainText('4 checked · 14 never checked · 13 awaiting check');
            await expect(summary).toContainText('1 degraded · 1 down · 1 recovering');
            await expect(summary).toContainText('Monitoring stopped · never checked');

            const statusRegion = page.getByRole('region', { name: 'Monitor status' });
            await expect(statusRegion).toContainText('https://payments.example.test/');
            await expect(statusRegion.locator('a[href^="https://"]')).toHaveCount(0);

            await scan(page, `Batch 3 dashboard ${width}px (${colorScheme})`);
            await reflows(page, `Batch 3 dashboard ${width}px (${colorScheme})`);
        }
    }

    // Forced-colors and WCAG text spacing at 320 CSS px
    await page.setViewportSize({ width: 320, height: 900 });
    await page.emulateMedia({ forcedColors: 'active', reducedMotion: 'reduce' });
    await page.goto(site.url + '/dashboard');
    await page.addStyleTag({ content: '* { line-height:1.5 !important; letter-spacing:.12em !important; word-spacing:.16em !important } p { margin-bottom:2em !important }' });
    await expect(page.getByRole('region', { name: 'Monitor summary metrics' })).toBeVisible();
    await reflows(page, 'Batch 3 dashboard 320px forced-colors + text spacing');

    expect(externalRequests).toEqual([]);
});

test('batch 4 sign-in, monitor management, inline deletion, validation errors, and forms meet layout and accessibility checks', async ({ page, site }) => {
    const externalRequests = [];
    page.on('request', req => {
        const url = req.url();
        if (!url.startsWith(site.url) && !url.startsWith('data:') && !url.startsWith('blob:')) {
            externalRequests.push(url);
        }
    });

    // Sign-in invalid credentials + Light/Dark responsive checks
    await page.setViewportSize({ width: 320, height: 844 });
    await page.goto(site.url + '/login');
    await page.getByLabel('Email address').fill('owner@example.test');
    await page.locator('#password').fill('wrong-synthetic-password');
    await page.getByRole('button', { name: 'Sign In', exact: true }).click();
    await expect(page.getByRole('alert')).toBeFocused();
    await expect(page.getByLabel('Email address')).toHaveAttribute('aria-invalid', 'true');
    await scan(page, 'Batch 4 login error 320px');
    await reflows(page, 'Batch 4 login error 320px');

    await login(page, site);

    for (const width of [1440, 768, 390, 375, 320]) {
        await page.setViewportSize({ width, height: 900 });
        for (const colorScheme of ['light', 'dark']) {
            await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });
            await page.goto(site.url + '/monitors');
            if (width >= 768) {
                await expect(page.getByRole('table', { name: /configured/i })).toBeVisible();
            } else {
                const mobileList = page.getByRole('list', { name: /configured monitors/i });
                await expect(mobileList).toBeVisible();
                await expect(mobileList.locator('li')).toHaveCount(18);
                await expect(mobileList.getByRole('link', { name: /^Payments/ })).toBeVisible();
            }
            const duplicateIds = await page.evaluate(() => {
                const ids = [...document.querySelectorAll('[id]')].map(el => el.id);
                return ids.length - new Set(ids).size;
            });
            expect(duplicateIds).toBe(0);
            await scan(page, `Batch 4 /monitors ${width}px (${colorScheme})`);
            await reflows(page, `Batch 4 /monitors ${width}px (${colorScheme})`);

            await page.goto(site.url + '/monitors/create');
            await expect(page.getByRole('heading', { name: 'Add Monitor' })).toBeVisible();
            await scan(page, `Batch 4 /monitors/create ${width}px (${colorScheme})`);
            await reflows(page, `Batch 4 /monitors/create ${width}px (${colorScheme})`);
        }
    }

    // Mobile card inline deletion disclosure on /monitors at 320px without horizontal scrolling
    await page.setViewportSize({ width: 320, height: 844 });
    await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce', forcedColors: 'none' });
    await page.goto(site.url + '/monitors');
    const card12 = page.getByRole('list', { name: /configured monitors/i }).getByRole('listitem').filter({ hasText: 'Additional monitor 12' });
    await expect(card12.getByRole('link', { name: 'View Additional monitor 12' })).toBeVisible();
    await expect(card12.getByRole('link', { name: 'Edit Additional monitor 12' })).toBeVisible();
    await expect(card12.getByRole('button', { name: 'Pause Additional monitor 12' })).toBeVisible();
    await card12.locator('summary[aria-label="Delete Additional monitor 12"]').press('Enter');
    await expect(card12.getByText('Delete this monitor?')).toBeVisible();
    await card12.getByRole('button', { name: 'Confirm delete' }).click();
    await expect(page).toHaveURL(/\/monitors$/);
    await expect(page.getByRole('status').filter({ hasText: 'Monitor deleted.' })).toBeVisible();
    await expect(page.locator('summary[aria-label="Delete Additional monitor 12"]')).toHaveCount(0);

    // Forced colors + WCAG text spacing on validation errors at 320px
    await page.emulateMedia({ forcedColors: 'active', reducedMotion: 'reduce' });
    await page.goto(site.url + '/monitors/1/edit');
    await page.getByLabel('Target URL').fill('http://127.0.0.1/blocked');
    await page.getByRole('button', { name: 'Update Monitor' }).click();
    await expect(page.getByRole('alert')).toBeFocused();
    await page.addStyleTag({ content: '* { line-height:1.5 !important; letter-spacing:.12em !important; word-spacing:.16em !important } p { margin-bottom:2em !important }' });
    await reflows(page, 'Batch 4 validation edit 320px forced-colors + text spacing');

    expect(externalRequests).toEqual([]);
});

test('batch 5 monitor detail, named tables, latency plot/table switching, and mobile monitors cards pass layout and accessibility checks', async ({ page, site }) => {
    const externalRequests = [];
    page.on('request', req => {
        const url = req.url();
        if (!url.startsWith(site.url) && !url.startsWith('data:') && !url.startsWith('blob:')) {
            externalRequests.push(url);
        }
    });

    await login(page, site);

    for (const width of [1440, 1024, 768, 390, 375, 320]) {
        await page.setViewportSize({ width, height: 900 });
        for (const colorScheme of ['light', 'dark']) {
            await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });
            await page.goto(site.url + '/monitors/1');

            if (width >= 768) {
                await expect(page.getByRole('navigation', { name: 'Breadcrumb' })).toBeVisible();
            } else {
                await expect(page.getByRole('link', { name: 'All monitors' })).toBeVisible();
            }

            await expect(page.getByRole('heading', { name: 'Observed-check uptime' })).toBeVisible();
            await expect(page.locator('[data-latency-plot]')).toBeVisible();
            await expect(page.getByRole('table', { name: 'Check history' })).toBeVisible();
            await expect(page.getByRole('table', { name: 'Incident history' })).toBeVisible();

            const summary = page.locator('summary').filter({ hasText: 'Latency data table' });
            await summary.press('Enter');
            await expect(summary).toBeFocused();
            await expect(page.getByRole('table', { name: 'Latency samples in chronological order' })).toBeVisible();

            const duplicateIds = await page.evaluate(() => {
                const ids = [...document.querySelectorAll('[id]')].map(el => el.id);
                return ids.length - new Set(ids).size;
            });
            expect(duplicateIds).toBe(0);

            await scan(page, `Batch 5 /monitors/1 ${width}px (${colorScheme})`);
            await reflows(page, `Batch 5 /monitors/1 ${width}px (${colorScheme})`);
        }
    }

    // Empty / missing history & telemetry state at 320px
    await page.setViewportSize({ width: 320, height: 844 });
    await page.emulateMedia({ colorScheme: 'dark', reducedMotion: 'reduce', forcedColors: 'none' });
    await page.goto(site.url + '/monitors/2');
    await expect(page.getByText('No check samples yet.')).toBeVisible();
    await expect(page.getByText('No recorded checks yet.')).toBeVisible();
    await expect(page.getByText('No incidents match this filter.')).toBeVisible();
    await expect(page.getByText('Not verified yet')).toBeVisible();
    await scan(page, 'Batch 5 empty history 320px dark');
    await reflows(page, 'Batch 5 empty history 320px dark');

    expect(externalRequests).toEqual([]);
});

test('monitor action states preserve >=4.5:1 opaque contrast across themes and forced-colors delete borders', async ({ page, site }) => {
    await login(page, site);

    const measureContrast = async (locator) => locator.evaluate(button => {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        const luminance = color => {
            ctx.fillStyle = color;
            ctx.fillRect(0, 0, 1, 1);
            const [r, g, b] = [...ctx.getImageData(0, 0, 1, 1).data].slice(0, 3).map(v => {
                const c = v / 255;
                return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
            });
            return 0.2126 * r + 0.7152 * g + 0.0722 * b;
        };
        const style = getComputedStyle(button);
        const l1 = luminance(style.color);
        const l2 = luminance(style.backgroundColor);
        return {
            ratio: (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05),
            opacity: style.opacity,
            color: style.color,
            backgroundColor: style.backgroundColor,
            outlineStyle: style.outlineStyle,
            outlineWidth: parseFloat(style.outlineWidth),
            borderTopWidth: parseFloat(style.borderTopWidth),
            borderTopStyle: style.borderTopStyle,
        };
    });

    for (const colorScheme of ['light', 'dark']) {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.emulateMedia({ colorScheme, forcedColors: 'none', reducedMotion: 'reduce' });
        await page.goto(site.url + '/monitors');

        const resumeButton = page.getByRole('button', { name: 'Resume paused' });
        await expect(resumeButton).toBeVisible();

        // Normal state
        const normal = await measureContrast(resumeButton);
        expect(normal.opacity).toBe('1');
        expect(normal.ratio, `Resume normal ${colorScheme}`).toBeGreaterThanOrEqual(4.5);

        // Hover state
        await resumeButton.hover();
        await expect.poll(async () => (await measureContrast(resumeButton)).backgroundColor).not.toBe(normal.backgroundColor);
        const hovered = await measureContrast(resumeButton);
        expect(hovered.opacity).toBe('1');
        expect(hovered.ratio, `Resume hover ${colorScheme}`).toBeGreaterThanOrEqual(4.5);

        // Active state (press on button, drag away before releasing so form does not submit)
        const box = await resumeButton.boundingBox();
        await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
        await page.mouse.down();
        try {
            await expect.poll(async () => (await measureContrast(resumeButton)).backgroundColor).not.toBe(hovered.backgroundColor);
            const active = await measureContrast(resumeButton);
            expect(active.opacity).toBe('1');
            expect(active.ratio, `Resume active ${colorScheme}`).toBeGreaterThanOrEqual(4.5);
        } finally {
            await page.mouse.move(1, 1);
            await page.mouse.up();
        }

        // Keyboard focus-visible state (focus preceding Edit link, then Tab to Resume)
        await page.getByRole('link', { name: 'Edit paused' }).focus();
        await page.keyboard.press('Tab');
        await expect(resumeButton).toBeFocused();
        const focused = await measureContrast(resumeButton);
        expect(focused.opacity).toBe('1');
        expect(focused.outlineStyle).toBe('solid');
        expect(focused.outlineWidth).toBeGreaterThanOrEqual(3);
        expect(focused.ratio, `Resume focus ${colorScheme}`).toBeGreaterThanOrEqual(4.5);

        // Pause normal + hover state
        const pauseButton = page.getByRole('button', { name: /^Pause Payments/ });
        const pauseNormal = await measureContrast(pauseButton);
        expect(pauseNormal.ratio, `Pause normal ${colorScheme}`).toBeGreaterThanOrEqual(4.5);
        await pauseButton.hover();
        const pauseHover = await measureContrast(pauseButton);
        expect(pauseHover.opacity).toBe('1');
        expect(pauseHover.ratio, `Pause hover ${colorScheme}`).toBeGreaterThanOrEqual(4.5);

        // Index inline delete confirmation normal + hover contrast
        const desktopRow = page.getByRole('row', { name: /paused/i });
        await desktopRow.locator('summary[aria-label="Delete paused"]').press('Enter');
        const confirmDelete = desktopRow.getByRole('button', { name: 'Confirm delete' });
        await expect(confirmDelete).toBeVisible();
        const dangerNormal = await measureContrast(confirmDelete);
        expect(dangerNormal.ratio, `Confirm delete normal ${colorScheme}`).toBeGreaterThanOrEqual(4.5);
        expect(dangerNormal.borderTopWidth).toBeGreaterThanOrEqual(1);
        await confirmDelete.hover();
        const dangerHover = await measureContrast(confirmDelete);
        expect(dangerHover.ratio, `Confirm delete hover ${colorScheme}`).toBeGreaterThanOrEqual(4.5);
    }

    // Forced-colors confirmation button border + cancel preservation on index and detail
    await page.setViewportSize({ width: 390, height: 844 });
    await page.emulateMedia({ forcedColors: 'active', reducedMotion: 'reduce' });
    await page.goto(site.url + '/monitors');
    const mobileCard = page.getByRole('list', { name: /configured monitors/i }).getByRole('listitem').filter({ hasText: 'paused' });
    const mobileDeleteSummary = mobileCard.locator('summary[aria-label="Delete paused"]');
    await mobileDeleteSummary.press('Enter');
    const mobileConfirm = mobileCard.getByRole('button', { name: 'Confirm delete' });
    await expect(mobileConfirm).toBeVisible();
    const forcedIndex = await measureContrast(mobileConfirm);
    expect(forcedIndex.borderTopWidth).toBeGreaterThanOrEqual(1);
    expect(forcedIndex.borderTopStyle).toBe('solid');
    await mobileDeleteSummary.press('Space');
    await expect(mobileConfirm).toBeHidden();
    expect(site.state().some(item => item.name === 'paused')).toBe(true);

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto(site.url + '/monitors/1');
    await page.locator('summary').filter({ hasText: 'Delete Monitor' }).press('Enter');
    const detailConfirm = page.getByRole('button', { name: 'Permanently delete monitor' });
    await expect(detailConfirm).toBeVisible();
    const forcedDetail = await measureContrast(detailConfirm);
    expect(forcedDetail.borderTopWidth).toBeGreaterThanOrEqual(1);
    expect(forcedDetail.borderTopStyle).toBe('solid');
    await page.locator('summary').filter({ hasText: 'Cancel deletion' }).press('Space');
    await expect(detailConfirm).toBeHidden();
    expect(site.state().some(item => item.id === 1)).toBe(true);
});

test('F05a zero-span latency chart centers complete UTC label within 2px across viewports and themes while preserving multi-sample, empty and missing states', async ({ page, site }) => {
    await login(page, site);

    const viewports = [
        { width: 1365, height: 900 },
        { width: 390, height: 844 },
        { width: 320, height: 900 },
    ];

    // 1. Empty state (/monitors/2 before seeding)
    await page.goto(site.url + '/monitors/2');
    await expect(page.getByText('No check samples yet.')).toBeVisible();
    await expect(page.locator('[data-latency-plot]')).toHaveCount(0);

    // 2. Single-sample zero-span chart (past UTC timestamp so <= MonitorDetail $asOf cutoff in any year)
    const sampleDate = new Date(Date.now() - 10 * 60 * 1000);
    const sampleIso = sampleDate.toISOString().replace(/\.\d{3}Z$/, 'Z');
    const expectedTimeUtc = `${sampleIso.slice(11, 19)} UTC`;
    site.seedSample(2, 120, sampleIso);

    const measureCenteredAlignment = async () => page.evaluate(() => {
        const svg = document.querySelector('svg[data-latency-plot]');
        const dot = [...svg.querySelectorAll('path')].at(-1);
        const footer = document.querySelector('[data-latency-axis]');
        const spans = [...footer.querySelectorAll('span')];
        const svgRect = svg.getBoundingClientRect();
        const dotRect = dot.getBoundingClientRect();
        const spanRect = spans[0].getBoundingClientRect();
        const ctm = svg.getScreenCTM();
        const dotCenterX = dotRect.x + dotRect.width / 2;
        const labelCenterX = spanRect.x + spanRect.width / 2;
        return {
            spanCount: spans.length,
            labelText: spans[0].textContent.trim(),
            dotPathD: dot.getAttribute('d'),
            ctmX360: ctm.a * 360 + ctm.e,
            svgCenterX: svgRect.x + svgRect.width / 2,
            dotCenterX,
            labelCenterX,
            deltaPx: Math.abs(dotCenterX - labelCenterX),
        };
    });

    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });
        for (const vp of viewports) {
            await page.setViewportSize(vp);
            await page.goto(site.url + '/monitors/2');
            await expect(page.getByText('1 of 1 recorded checks reported latency.')).toBeVisible();
            const m = await measureCenteredAlignment();
            expect(m.spanCount).toBe(1);
            expect(m.labelText).toBe(expectedTimeUtc);
            expect(m.dotPathD).toBe('M 360 8 h 0');
            expect(m.deltaPx, `single sample ${colorScheme} ${vp.width}px`).toBeLessThanOrEqual(2);
            await scan(page, `F05a single-sample ${vp.width}px (${colorScheme})`);
        }
    }

    // 3. Multiple samples sharing identical timestamp + missing latency
    site.seedSample(2, 240, sampleIso);
    site.seedSample(2, null, sampleIso);
    await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce', forcedColors: 'none' });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(site.url + '/monitors/2');
    await expect(page.getByText('2 of 3 recorded checks reported latency. Measured range 120–240 ms.')).toBeVisible();
    await expect(page.getByText('1 check missing latency')).toBeVisible();
    const shared = await measureCenteredAlignment();
    expect(shared.spanCount).toBe(1);
    expect(shared.labelText).toBe(expectedTimeUtc);
    expect(shared.deltaPx).toBeLessThanOrEqual(2);

    // 4. Multi-sample temporal span + missing latency (/monitors/1) preserves two endpoint labels
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });
        for (const vp of viewports) {
            await page.setViewportSize(vp);
            await page.goto(site.url + '/monitors/1');
            await expect(page.getByText('1 check missing latency')).toBeVisible();
            const multi = await page.evaluate(() => {
                const footer = document.querySelector('[data-latency-axis]');
                const spans = [...footer.querySelectorAll('span')].map(s => s.textContent.trim());
                return { spans, justifyClass: footer.className.includes('justify-between') };
            });
            expect(multi.justifyClass).toBe(true);
            expect(multi.spans).toHaveLength(2);
            expect(multi.spans[0]).toMatch(/^\d{2}:\d{2}:\d{2}$/);
            expect(multi.spans[1]).toMatch(/^\d{2}:\d{2}:\d{2} UTC$/);
        }
    }
});

async function assertScaledTextGeometry(page, label) {
    await page.addStyleTag({ content: 'html { font-size: 200% !important; }' });
    await expect(page.locator('html')).toHaveCSS('font-size', '32px');

    const audit = await page.evaluate(() => {
        const vw = window.innerWidth;
        const docEl = document.documentElement;
        const pageOverflowPx = Math.max(0, docEl.scrollWidth - vw);

        function isVisible(el) {
            if (!el || !el.isConnected) return false;
            if (el.closest('[hidden], [aria-hidden="true"]')) return false;
            const details = el.closest('details');
            if (details && !details.open && !el.closest('summary')) return false;
            const style = getComputedStyle(el);
            if (style.display === 'none' || style.visibility === 'hidden' || Number(style.opacity) === 0) return false;
            const rect = el.getBoundingClientRect();
            return rect.width > 2 && rect.height > 2;
        }

        function insideScrollRegion(el) {
            let parent = el.parentElement;
            while (parent && parent !== document.body && parent !== docEl) {
                const st = getComputedStyle(parent);
                if ((st.overflowX === 'auto' || st.overflowX === 'scroll') && parent.scrollWidth > parent.clientWidth + 1) {
                    return true;
                }
                parent = parent.parentElement;
            }
            return false;
        }

        function describe(el) {
            const txt = (el.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 32);
            return `${el.tagName.toLowerCase()}${el.id ? '#' + el.id : ''}(${txt})`;
        }

        const lineHeightIssues = [];
        const clippedOrOutside = [];
        for (const el of document.querySelectorAll('h1, h2, h3, p, a, button, summary, label, input, select, th, td, [role="alert"], [data-status-badge]')) {
            if (!isVisible(el)) continue;
            const st = getComputedStyle(el);
            const fs = parseFloat(st.fontSize);
            const lh = parseFloat(st.lineHeight);
            if (Number.isFinite(fs) && Number.isFinite(lh) && lh + 0.5 < fs) {
                lineHeightIssues.push({ el: describe(el), fontSize: fs, lineHeight: lh });
            }

            const clipsX = el.tagName !== 'INPUT'
                && (st.overflowX === 'hidden' || st.overflowX === 'clip' || st.textOverflow === 'ellipsis' || st.whiteSpace === 'nowrap');
            if (clipsX && el.scrollWidth > el.clientWidth + 2) {
                clippedOrOutside.push({ kind: 'clipped-x', el: describe(el), scrollWidth: el.scrollWidth, clientWidth: el.clientWidth });
            }

            if (!insideScrollRegion(el)) {
                const rect = el.getBoundingClientRect();
                if (rect.right > vw + 1.5 || rect.left < -1.5) {
                    clippedOrOutside.push({ kind: 'past-viewport-x', el: describe(el), left: Math.round(rect.left), right: Math.round(rect.right), vw });
                }
            }
        }

        const lineRects = [];
        for (const el of document.querySelectorAll('h1, h2, h3, p, a, button, summary, label, input, select, [role="alert"], [data-status-badge], time')) {
            if (!isVisible(el)) continue;
            for (const r of el.getClientRects()) {
                if (r.width > 2 && r.height > 2) {
                    lineRects.push({ el, r });
                }
            }
        }

        const overlaps = [];
        for (let i = 0; i < lineRects.length; i++) {
            for (let j = i + 1; j < lineRects.length; j++) {
                const a = lineRects[i];
                const b = lineRects[j];
                if (a.el === b.el || a.el.contains(b.el) || b.el.contains(a.el)) continue;
                const ow = Math.min(a.r.right, b.r.right) - Math.max(a.r.left, b.r.left);
                const oh = Math.min(a.r.bottom, b.r.bottom) - Math.max(a.r.top, b.r.top);
                if (ow > 2 && oh > 2) {
                    overlaps.push({ a: describe(a.el), b: describe(b.el), ow: Math.round(ow), oh: Math.round(oh) });
                }
            }
        }

        return { pageOverflowPx, lineHeightIssues, clippedOrOutside, overlaps };
    });

    expect.soft(audit.pageOverflowPx, `${label} whole-page overflow`).toBe(0);
    expect.soft(audit.lineHeightIssues, `${label} proportional line-height`).toEqual([]);
    expect.soft(audit.clippedOrOutside, `${label} no clipped/past-viewport content`).toEqual([]);
    expect.soft(audit.overlaps, `${label} no sibling line-box overlaps`).toEqual([]);
}

test('F06 200% root text sizing preserves landing and auth validation at 1280px, 768px and 320px in both themes', async ({ page, site }) => {
    const viewports = [
        { width: 1280, height: 720 },
        { width: 768, height: 900 },
        { width: 320, height: 640 },
    ];

    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });

        for (const vp of viewports) {
            await page.setViewportSize(vp);

            await page.goto(site.url + '/', { waitUntil: 'networkidle' });
            await assertScaledTextGeometry(page, `Landing 200% (${colorScheme}, ${vp.width}px)`);
            for (const linkName of ['Features', 'Self-hosted', 'Documentation', 'GitHub']) {
                if (vp.width >= 768) {
                    await expect(page.getByRole('banner').getByRole('link', { name: linkName })).toBeVisible();
                }
            }

            await page.goto(site.url + '/login', { waitUntil: 'networkidle' });
            await page.fill('input[name="email"]', 'wrong@example.test');
            await page.fill('input[name="password"]', 'wrong-password');
            await Promise.all([page.waitForSelector('#login-error'), page.click('main button[type="submit"]')]);
            await assertScaledTextGeometry(page, `Login error 200% (${colorScheme}, ${vp.width}px)`);
        }
    }
});

test('F06 200% root text sizing preserves dashboard, monitors and form workflows at 1280px, 768px and 320px in both themes', async ({ page, site }) => {
    const viewports = [
        { width: 1280, height: 720 },
        { width: 768, height: 900 },
        { width: 320, height: 640 },
    ];

    await login(page, site);

    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });

        for (const vp of viewports) {
            await page.setViewportSize(vp);

            // F06-03: Dashboard rows including long monitor name and Down · recovering badge
            await page.goto(site.url + '/dashboard', { waitUntil: 'networkidle' });
            await assertScaledTextGeometry(page, `Dashboard 200% (${colorScheme}, ${vp.width}px)`);
            const recoveringRow = page.locator('ul[aria-label="Monitors"] > li', { hasText: 'pendingRecovery' });
            await expect(recoveringRow.locator('[data-status-badge="pending_recovery"]')).toBeVisible();

            // Monitors list + expanded inline Delete confirmation
            await page.goto(site.url + '/monitors', { waitUntil: 'networkidle' });
            const inlineDeletes = page.locator('details summary', { hasText: 'Delete' });
            for (let i = 0; i < await inlineDeletes.count(); i++) {
                if (await inlineDeletes.nth(i).isVisible()) {
                    await inlineDeletes.nth(i).click();
                    break;
                }
            }
            await assertScaledTextGeometry(page, `Monitors + delete 200% (${colorScheme}, ${vp.width}px)`);

            // Create form validation errors + edit form
            await page.goto(site.url + '/monitors/create', { waitUntil: 'networkidle' });
            await page.fill('input[name="name"]', 'Validation Check');
            await page.fill('input[name="url"]', 'ftp://example.com');
            await Promise.all([page.waitForSelector('#monitor-form-errors'), page.click('main button[type="submit"]')]);
            await assertScaledTextGeometry(page, `Create validation error 200% (${colorScheme}, ${vp.width}px)`);

            await page.goto(site.url + '/monitors/1/edit', { waitUntil: 'networkidle' });
            await assertScaledTextGeometry(page, `Edit form 200% (${colorScheme}, ${vp.width}px)`);
        }
    }
});

test('F06 200% root text sizing preserves monitor details, charts and delete disclosures at 1280px, 768px and 320px in both themes', async ({ page, site }) => {
    const sampleIso = new Date(Date.now() - 10 * 60 * 1000).toISOString().replace(/\.\d{3}Z$/, 'Z');
    site.seedSample(19, 120, sampleIso);

    const viewports = [
        { width: 1280, height: 720 },
        { width: 768, height: 900 },
        { width: 320, height: 640 },
    ];

    await login(page, site);

    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce', forcedColors: 'none' });

        for (const vp of viewports) {
            await page.setViewportSize(vp);

            // F06-02: Monitor detail with long name/URL, multi-sample chart, latency table & expanded Delete Monitor
            await page.goto(site.url + '/monitors/1', { waitUntil: 'networkidle' });
            await page.locator('details summary', { hasText: 'Latency data table' }).click();
            await page.locator('details summary', { hasText: 'Delete Monitor' }).click();
            await assertScaledTextGeometry(page, `Monitor 1 detail 200% (${colorScheme}, ${vp.width}px)`);

            const detailBounds = await page.evaluate(() => {
                const h1 = document.querySelector('#main-content').getBoundingClientRect();
                const panelEl = document.querySelector('#monitor-delete-warning').parentElement;
                const panel = panelEl.getBoundingClientRect();
                const btn = panelEl.querySelector('button[type="submit"]').getBoundingClientRect();
                return {
                    h1Width: Math.round(h1.width),
                    confirmInsidePanel: btn.left >= panel.left - 1 && btn.right <= panel.right + 1,
                };
            });
            expect(detailBounds.h1Width, `Detail heading width at ${vp.width}px (${colorScheme})`).toBeGreaterThanOrEqual(vp.width >= 768 ? 280 : 180);
            expect(detailBounds.confirmInsidePanel, `Delete confirm bounded at ${vp.width}px (${colorScheme})`).toBe(true);

            // Empty chart state (/monitors/2) and F05a single-sample chart state (/monitors/19)
            await page.goto(site.url + '/monitors/2', { waitUntil: 'networkidle' });
            await expect(page.getByText('No check samples yet.')).toBeVisible();
            await assertScaledTextGeometry(page, `Empty chart detail 200% (${colorScheme}, ${vp.width}px)`);

            await page.goto(site.url + '/monitors/19', { waitUntil: 'networkidle' });
            await assertScaledTextGeometry(page, `Single-sample chart detail 200% (${colorScheme}, ${vp.width}px)`);
            const f05aDelta = await page.evaluate(() => {
                const svg = document.querySelector('svg[data-latency-plot]');
                const dot = [...svg.querySelectorAll('path')].at(-1).getBoundingClientRect();
                const span = document.querySelector('[data-latency-axis] span').getBoundingClientRect();
                return Math.abs((dot.x + dot.width / 2) - (span.x + span.width / 2));
            });
            expect(f05aDelta, `F05a centered at ${vp.width}px (${colorScheme}) 200%`).toBeLessThanOrEqual(2);
        }
    }
});
