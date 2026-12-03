// Run with: npm run test:js
import test from "node:test"
import assert from "node:assert/strict"
import { csrfHeaders } from "../../resources/assets/js/utils/csrfHeaders.mjs"

test("leaves the page token out when the XSRF cookie exists, so axios sends the newer one", () => {
	assert.deepEqual(csrfHeaders("a=1; XSRF-TOKEN=abc; b=2", "page-token"), {})
})

test("falls back to the page token when there is no XSRF cookie", () => {
	assert.deepEqual(csrfHeaders("a=1; NOT-XSRF-TOKEN=abc", "page-token"), {
		"X-CSRF-TOKEN": "page-token"
	})
})
