/**
 * Laravel refreshes the XSRF-TOKEN cookie on every page load, and axios sends it automatically. The token printed in
 * the page goes stale if the person logs in again in another tab, so only use it when the cookie isn't there.
 * (Laravel ignores the cookie's token if X-CSRF-TOKEN is also sent.)
 *
 * @param {string} cookies document.cookie
 * @param {string} pageToken The token printed in the page when it loaded
 * @returns {object} Headers to add to the request
 */
export function csrfHeaders(cookies, pageToken) {
	const hasCookie = cookies.split("; ").some((cookie) => cookie.startsWith("XSRF-TOKEN="))
	return hasCookie ? {} : { "X-CSRF-TOKEN": pageToken }
}
