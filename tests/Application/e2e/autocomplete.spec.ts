import { test, expect } from '@playwright/test';

// The autocomplete widget (#autocomplete) is rendered in the shop header on every page and
// queries Meilisearch DIRECTLY from the browser using the searchKey embedded in the page.

test.describe('autocomplete widget', () => {
    test('embeds a usable configuration', async ({ page }) => {
        await page.goto('/en_US/');

        const raw = await page.locator('#ssm-autocomplete-configuration').textContent();
        const config = JSON.parse(raw ?? '{}');

        // Fails fast (instead of the suggestions silently never loading) when the server was
        // started without a resolved MEILISEARCH_SEARCH_KEY, i.e. not through e2e/serve.sh
        expect(config.searchKey, 'MEILISEARCH_SEARCH_KEY is empty — start the server via e2e/serve.sh').not.toBe('');
        expect(config.host).toMatch(/^https?:\/\//);
        await expect(page.locator('#autocomplete .aa-Input')).toBeVisible();
    });

    test('suggests products while typing', async ({ page }) => {
        await page.goto('/en_US/');

        const input = page.locator('#autocomplete .aa-Input');
        await input.click();
        await input.pressSequentially('jeans', { delay: 50 });

        // The panel is portalled onto the body, so it is not scoped to #autocomplete
        await expect(page.locator('.aa-Panel')).toBeVisible();
        await expect(page.locator('.aa-ItemContentTitle').filter({ hasText: /jeans/i }).first()).toBeVisible();
    });

    test('shows the price and a see-all link in the suggestions', async ({ page }) => {
        await page.goto('/en_US/');

        const input = page.locator('#autocomplete .aa-Input');
        await input.click();
        await input.pressSequentially('jeans', { delay: 50 });

        // Each product suggestion shows a formatted price
        await expect(page.locator('.aa-ItemContentDescription').first()).toHaveText(/\d/);

        // A "see all results" footer links to the full search page for the current query
        const seeAll = page.locator('.aa-SeeAllLink').first();
        await expect(seeAll).toBeVisible();
        await expect(seeAll).toHaveAttribute('href', /\/en_US\/search\?q=jeans/);
    });

    test('debounces Meilisearch requests while typing', async ({ page }) => {
        await page.goto('/en_US/');

        let meilisearchRequests = 0;
        page.on('request', (req) => {
            // The browser queries Meilisearch directly via its multi-search endpoint
            if (/\/multi-search/.test(req.url())) {
                meilisearchRequests++;
            }
        });

        const input = page.locator('#autocomplete .aa-Input');
        await input.click();
        await input.pressSequentially('jeanstrous', { delay: 20 }); // 10 characters typed quickly

        // Let the debounce settle, then assert we didn't fire one request per character
        await page.waitForTimeout(500);
        expect(meilisearchRequests).toBeLessThanOrEqual(3);
    });

    test('navigates to the product on selection', async ({ page }) => {
        await page.goto('/en_US/');

        const input = page.locator('#autocomplete .aa-Input');
        await input.click();
        await input.pressSequentially('jeans', { delay: 50 });
        await expect(page.locator('.aa-ItemWrapper').first()).toBeVisible();

        // onSelect sets location.href = item.url
        await page.locator('.aa-ItemWrapper').first().click();
        await expect(page).toHaveURL(/\/en_US\/products\//);
        await expect(page.locator('h1')).toBeVisible();
    });

    test('encodes special characters when submitting the search', async ({ page }) => {
        await page.goto('/en_US/');

        const input = page.locator('#autocomplete .aa-Input');
        await input.click();
        await input.fill('jeans & co #1');
        await input.press('Enter');

        // onSubmit builds the URL with URLSearchParams: space -> +, & -> %26, # -> %23
        await expect(page).toHaveURL(/\/en_US\/search\?q=jeans\+%26\+co\+%231/);
    });

    test('names its search field and buttons in the shop\'s language', async ({ page }) => {
        await page.goto('/en_US/');

        // autocomplete-js' own defaults would be "Submit" and "Clear"
        const submit = page.locator('#autocomplete .aa-SubmitButton');
        await expect(submit).toHaveAccessibleName('Search');
        await expect(submit).toHaveAttribute('title', 'Search');
        await expect(page.locator('#autocomplete .aa-Input')).toHaveAccessibleName('Search');

        await page.locator('#autocomplete .aa-Input').fill('jeans');
        const clear = page.locator('#autocomplete .aa-ClearButton');
        await expect(clear).toBeVisible();
        await expect(clear).toHaveAccessibleName('Clear search');
        await expect(clear).toHaveAttribute('title', 'Clear search');
    });

    test('names the detached mode\'s buttons in the shop\'s language', async ({ page }) => {
        // autocomplete-js switches to its detached mode at 680 px and below
        await page.setViewportSize({ width: 400, height: 800 });
        await page.goto('/en_US/');

        const open = page.locator('#autocomplete .aa-DetachedSearchButton');
        await expect(open).toHaveAttribute('title', 'Search');
        await open.click();

        await expect(page.locator('.aa-DetachedCancelButton')).toHaveText('Cancel');
        await expect(page.locator('.aa-DetachedContainer .aa-SubmitButton')).toHaveAccessibleName('Search');
    });

    test('lets window.ssmAutocomplete override one text and keeps the plugin\'s translation of the others', async ({ page }) => {
        await page.addInitScript(() => {
            (window as unknown as { ssmAutocomplete: Record<string, unknown> }).ssmAutocomplete = {
                translations: { clearButtonTitle: 'OVERRIDDEN' },
            };
        });
        await page.goto('/en_US/');

        await page.locator('#autocomplete .aa-Input').fill('jeans');
        await expect(page.locator('#autocomplete .aa-ClearButton')).toHaveAttribute('title', 'OVERRIDDEN');
        await expect(page.locator('#autocomplete .aa-SubmitButton')).toHaveAttribute('title', 'Search');
    });

    test('lets window.ssmAutocomplete override the configuration', async ({ page }) => {
        // Injected before any page script runs, so it exists when autocomplete.js reads it.
        await page.addInitScript(() => {
            (window as unknown as { ssmAutocomplete: Record<string, unknown> }).ssmAutocomplete = {
                placeholder: 'OVERRIDDEN',
            };
        });
        await page.goto('/en_US/');

        // User options must win over the plugin's config (previously the config clobbered them).
        await expect(page.locator('#autocomplete .aa-Input')).toHaveAttribute('placeholder', 'OVERRIDDEN');
    });
});
