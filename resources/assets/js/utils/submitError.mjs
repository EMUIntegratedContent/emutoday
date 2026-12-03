/**
 * Turns a failed axios request into something we can show the person filling out a form.
 *
 * @param {object} error The error axios passes to .catch()
 * @returns {{title: string, messages: string[], fieldErrors: object, loginExpired: boolean}}
 */
export function describeSubmitError(error) {
	const result = {
		title: "There are errors.",
		messages: [],
		fieldErrors: {},
		loginExpired: false
	}
	const response = error && error.response

	// The request never got a reply (e.g. lost connection)
	if (!response) {
		result.title = "We couldn't reach the server."
		result.messages = [
			"Check your internet connection and try again. Your entries are still on this page."
		]
		return result
	}

	if (response.status === 401) {
		result.title = "Your login has expired."
		result.loginExpired = true
		return result
	}

	if (response.status === 419) {
		result.title = "This page has expired."
		result.loginExpired = true
		result.messages = [
			"If that doesn't work, copy any text you want to keep, reload this page, and submit again."
		]
		return result
	}

	if (response.status >= 500) {
		result.title = `The server had a problem (error ${response.status}).`
		result.messages = [
			"Your submission may not have been saved. Please try again. If this keeps happening, contact us and include the error number and the time it happened."
		]
		return result
	}

	const message = response.data && response.data.error && response.data.error.message
	if (message && typeof message === "object") {
		result.title = "Please fix the following:"
		result.fieldErrors = message
		result.messages = Object.values(message).flat()
	} else if (typeof message === "string") {
		result.messages = [message]
	}
	return result
}
