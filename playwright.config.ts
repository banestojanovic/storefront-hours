import { defineConfig } from '@playwright/test';

export default defineConfig( {
	testDir: 'tests/e2e',
	timeout: 60_000,
	// Playground's automatic login does not cope with several new sessions at once.
	workers: 1,
	forbidOnly: !! process.env.CI,
	use: {
		baseURL: 'http://127.0.0.1:9400',
		// Uses the installed Chrome, so there is no browser to download.
		channel: 'chrome',
		screenshot: 'only-on-failure',
	},
	webServer: {
		command: 'npm run wp',
		// A static file: every page redirects once to log the visitor in.
		url: 'http://127.0.0.1:9400/license.txt',
		reuseExistingServer: ! process.env.CI,
		timeout: 120_000,
	},
} );
