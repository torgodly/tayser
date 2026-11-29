import { readFileSync, statSync } from 'node:fs';

const CODE_WAIT_MS = 15000;

/** The demo password: `SMOKE_PASSWORD`, else `DEMO_PASSWORD` from the environment or the project's `.env`. */
export function demoPassword(projectRoot) {
    const fromEnv = process.env.SMOKE_PASSWORD ?? process.env.DEMO_PASSWORD;

    if (fromEnv !== undefined) {
        return fromEnv;
    }

    const line = readFileSync(`${projectRoot}/.env`, 'utf8')
        .split('\n')
        .find((entry) => entry.startsWith('DEMO_PASSWORD='));

    if (line === undefined) {
        throw new Error(
            'Set SMOKE_PASSWORD or DEMO_PASSWORD (the demo seed password).',
        );
    }

    return line.slice('DEMO_PASSWORD='.length).replace(/^["']|["']$/g, '');
}

function sizeOf(path) {
    try {
        return statSync(path).size;
    } catch {
        return 0;
    }
}

const ARABIC_DIGITS = /[٠-٩]/g;

/** Waits for the sign-in code the log SMS driver wrote for `phone` after `offset` bytes. */
async function codeFor(smsLog, phone, offset) {
    const deadline = Date.now() + CODE_WAIT_MS;

    while (Date.now() < deadline) {
        const lines = readFileSync(smsLog)
            .subarray(offset)
            .toString('utf8')
            .replace(ARABIC_DIGITS, (digit) =>
                String(digit.charCodeAt(0) - 0x0660),
            )
            .split('\n')
            .filter((line) => line.includes(`"to":"${phone}"`));
        const code = lines.at(-1)?.match(/\b(\d{6})\b/)?.[1];

        if (code !== undefined) {
            return code;
        }

        await new Promise((resolve) => setTimeout(resolve, 250));
    }

    throw new Error(`No sign-in code for ${phone} in ${smsLog}`);
}

/**
 * Signs a demo user in through the portal's real sign-in screen. A new browser is asked for the SMS code: it is read
 * from the log SMS driver's file (`SMOKE_SMS_LOG`, default `storage/logs/sms.log`).
 */
export async function signIn(page, { baseUrl, smsLog, password }, account) {
    await page.goto(`${baseUrl}/${account.portal}/login`, {
        waitUntil: 'load',
    });
    await page.locator('input[name="phone"]').fill(account.phone);
    await page.locator('input[name="password"]').fill(password);
    const offset = sizeOf(smsLog);
    await page.locator('form button[type="submit"]').click();
    await page.waitForURL((url) => !url.pathname.endsWith('/login'), {
        timeout: 15000,
    });

    if (page.url().includes('/login/verify')) {
        const code = await codeFor(smsLog, account.phone, offset);
        await page.locator('input[autocomplete="one-time-code"]').fill(code);
        await page.locator('form button[type="submit"]').click();
        await page.waitForURL((url) => !url.pathname.includes('/login'), {
            timeout: 15000,
        });
    }
}
