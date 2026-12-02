/*
 * Manager layout regression check.
 *
 * Logs in, opens a resource form, walks the tabs and writes the size of every
 * named field to JSON. Compare the output of two runs to catch layout changes
 * (for example box-sizing regressions on template variable fields).
 *
 * Requires playwright-core and a Chromium executable:
 *   PLAYWRIGHT_CORE=/path/to/node_modules/playwright-core \
 *   CHROMIUM=/path/to/chrome \
 *   BASE_URL=https://project.test \
 *   MGR_USER=... MGR_PASS=... RESOURCE_ID=30 \
 *   node tests/e2e/manager-layout.mjs /tmp/layout.json
 *
 * Use a test site only: the script logs into the manager.
 */

import { createRequire } from 'node:module';
import fs from 'node:fs';

const require = createRequire(import.meta.url);
const playwrightPath = process.env.PLAYWRIGHT_CORE;
if (!playwrightPath) {
    console.error('Set PLAYWRIGHT_CORE to the path of playwright-core');
    process.exit(2);
}
const { chromium } = require(playwrightPath);

const base = (process.env.BASE_URL || 'https://project.test').replace(/\/$/, '');
const user = process.env.MGR_USER;
const password = process.env.MGR_PASS;
const resourceId = process.env.RESOURCE_ID || '30';
const out = process.argv[2];

if (!user || !password || !out || !process.env.CHROMIUM) {
    console.error('Set MGR_USER, MGR_PASS, CHROMIUM and pass the output file');
    process.exit(2);
}

const browser = await chromium.launch({
    executablePath: process.env.CHROMIUM,
    args: ['--no-sandbox'],
});
try {
    const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
    const page = await context.newPage();

    await page.goto(`${base}/manager/`, { waitUntil: 'domcontentloaded' });
    await page.fill('#modx-login-username', user);
    await page.fill('#modx-login-password', password);
    await page.click('#modx-login-btn');
    await page.waitForTimeout(2000);

    await page.goto(`${base}/manager/?a=resource/update&id=${resourceId}`, { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(4000);

    // The manager can be Russian or English, so accept both tab names.
    const tabs = [
        ['Document', 'Документ'],
        ['Settings', 'Настройки'],
        ['Template Variables', 'Дополнительные поля', 'Дополнительные поля (TV)'],
        ['Resource Groups', 'Группы ресурсов'],
        ['Localization', 'Локализация'],
        ['SEO', 'SEO'],
    ];
    const result = {};
    for (const [tab, ...names] of tabs) {
        const found = await page.evaluate(([name, altNames]) => {
            const el = [...document.querySelectorAll('.x-tab-strip-text')]
                .find(e => [name, ...altNames].includes(e.textContent.trim()));
            if (el) {
                el.click();
                return true;
            }
            return false;
        }, [tab, names]);
        await page.waitForTimeout(1500);
        result[tab] = found ? await page.evaluate(() => {
            const visible = e => e.offsetParent !== null && e.offsetWidth > 0;
            const els = [...document.querySelectorAll(
                '#modx-content input, #modx-content textarea, #modx-content select, ' +
                '#modx-content button, #modx-content .x-form-item'
            )].filter(visible);
            const measurement = {};
            for (const el of els) {
                const key = (el.name || el.id || '').toString();
                if (!key) {
                    continue;
                }
                const rect = el.getBoundingClientRect();
                measurement[key] = `${Math.round(rect.width)}x${Math.round(rect.height)}`;
            }
            return measurement;
        }) : 'not found';
    }

    fs.writeFileSync(out, JSON.stringify(result, null, 2));
    console.log(`Wrote layout of ${tabs.length} tabs to ${out}`);
    if (!process.env.ALLOW_MISSING_TABS) {
        for (const [tab] of tabs) {
            if (result[tab] === 'not found') {
                console.error(`Tab not found: ${tab}`);
                process.exitCode = 1;
            }
        }
    }
} finally {
    await browser.close();
}
