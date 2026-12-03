// Run with: npm run test:js
import test from "node:test"
import assert from "node:assert/strict"
import { describeSubmitError } from "../../resources/assets/js/utils/submitError.mjs"

test("lists every field problem on a 422", () => {
	const fields = {
		location: ["The location field is required."],
		cost: ["The cost field is required."]
	}
	const result = describeSubmitError({
		response: { status: 422, data: { error: { message: fields } } }
	})

	assert.deepEqual(result.fieldErrors, fields)
	assert.deepEqual(result.messages, [
		"The location field is required.",
		"The cost field is required."
	])
	assert.equal(result.loginExpired, false)
})

test("asks the person to log in again on a 401", () => {
	const result = describeSubmitError({
		response: { status: 401, data: { error: { message: "Login expired" } } }
	})

	assert.equal(result.loginExpired, true)
	assert.match(result.title, /login has expired/i)
	assert.deepEqual(result.fieldErrors, {})
})

test("explains an expired page on a 419", () => {
	const result = describeSubmitError({
		response: { status: 419, data: { message: "CSRF token mismatch." } }
	})

	assert.match(result.title, /page has expired/i)
	assert.equal(result.loginExpired, true)
	assert.match(result.messages.join(" "), /reload/i)
})

test("says the server had a problem on a 500, even when the reply is HTML", () => {
	const result = describeSubmitError({
		response: { status: 500, data: "<html>Server Error</html>" }
	})

	assert.match(result.title, /server/i)
	assert.match(result.title, /500/)
	assert.deepEqual(result.fieldErrors, {})
})

test("says the server could not be reached when there is no response", () => {
	const result = describeSubmitError({ message: "Network Error" })

	assert.match(result.title, /couldn't reach the server/i)
	assert.deepEqual(result.fieldErrors, {})
})

test("handles a plain text message without treating it as field errors", () => {
	const result = describeSubmitError({
		response: { status: 400, data: { error: { message: "Not allowed" } } }
	})

	assert.deepEqual(result.messages, ["Not allowed"])
	assert.deepEqual(result.fieldErrors, {})
})
