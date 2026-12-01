/**
 * Shared Interactivity API store for the to-search blocks.
 *
 * Every filter, sort and pagination block uses the `to-search` namespace.
 * Changes become a new URL (filter-{key}=a,b / sort=key, page number
 * dropped) and the Interactivity API router swaps the Query Loop region, so
 * the page does not reload. If the router is not available the browser
 * loads the URL instead.
 */
import { store, getContext, getElement } from '@wordpress/interactivity';

const DEBOUNCE_MS = 300;
let debounceTimer = null;

/**
 * Builds the URL for new values of one parameter.
 *
 * @param {string}   param   URL parameter, e.g. `filter-who` or `sort`.
 * @param {string[]} values  New values; empty clears the parameter.
 * @param {number}   queryId Query Loop ID, for its page parameter.
 * @return {string} URL.
 */
export function buildUrl(param, values, queryId) {
	const url = new URL(window.location.href);

	url.searchParams.delete(param);
	url.searchParams.delete(`${param}[]`);
	url.searchParams.delete('paged');
	url.searchParams.delete(`query-${queryId}-page`);
	url.searchParams.delete('query-page');
	url.pathname = url.pathname.replace(/\/page\/\d+\/?$/, '/');

	const clean = values.filter(Boolean);
	if (clean.length) {
		url.searchParams.set(param, clean.join(','));
	}

	return url.toString();
}

/**
 * Reads the selected values from a filter form.
 *
 * @param {HTMLFormElement} form  The filter form.
 * @param {string}          param URL parameter.
 * @param {string}          mode  `dropdown`, `checkbox` or `radio`.
 * @return {string[]} Values.
 */
function readValues(form, param, mode) {
	if ('dropdown' === mode) {
		const select = form.querySelector('select');
		return select && select.value ? [select.value] : [];
	}

	const name = 'checkbox' === mode ? `${param}[]` : param;

	return Array.from(form.elements)
		.filter((el) => el.name === name && el.checked && '' !== el.value)
		.map((el) => el.value);
}

const { actions } = store('to-search', {
	state: {
		/**
		 * "Show more" / "Show less" button text.
		 *
		 * @return {string} Text.
		 */
		get moreText() {
			const context = getContext();
			return context.isExpanded
				? context.collapseText
				: context.expandText;
		},
	},

	actions: {
		/**
		 * Navigates to a URL with the router, keeping focus on the control.
		 *
		 * @param {string} url     Target URL.
		 * @param {string} focusId ID of the element to focus afterwards.
		 */
		*navigate(url, focusId) {
			try {
				const { actions: router } =
					yield import('@wordpress/interactivity-router');
				yield router.navigate(url);
			} catch {
				window.location.assign(url);
				return;
			}

			if (focusId) {
				const el = document.getElementById(focusId);
				if (el) {
					el.focus({ preventScroll: true });
				}
			}
		},

		/**
		 * A filter control changed.
		 *
		 * @param {Event} event Change event.
		 */
		*change(event) {
			const target = event.target;

			// Options with no results stay focusable but cannot be chosen.
			if (
				'true' === target.getAttribute('aria-disabled') &&
				target.checked
			) {
				target.checked = false;
				return;
			}

			const context = getContext();
			const url = buildUrl(
				context.param,
				readValues(target.form, context.param, context.mode),
				context.queryId
			);

			if ('checkbox' === context.mode) {
				// Let a visitor tick several boxes before the results load.
				clearTimeout(debounceTimer);
				yield new Promise((resolve) => {
					debounceTimer = setTimeout(resolve, DEBOUNCE_MS);
				});

				// A later change replaced this one.
				const latest = buildUrl(
					context.param,
					readValues(target.form, context.param, context.mode),
					context.queryId
				);
				if (latest !== url) {
					return;
				}
			}

			yield actions.navigate(url, target.id);
		},

		/**
		 * The no-JS "Apply" button was used with JS on (e.g. Enter key).
		 *
		 * @param {Event} event Submit event.
		 */
		*submit(event) {
			event.preventDefault();
			const context = getContext();
			const form = event.target;

			yield actions.navigate(
				buildUrl(
					context.param,
					readValues(form, context.param, context.mode),
					context.queryId
				)
			);
		},

		/**
		 * Shows or hides the options past the visible limit.
		 */
		toggleMore() {
			const context = getContext();
			context.isExpanded = !context.isExpanded;
		},

		/**
		 * Follows a pagination link through the router.
		 *
		 * @param {MouseEvent} event Click event.
		 */
		*paginate(event) {
			if (
				event.defaultPrevented ||
				event.button !== 0 ||
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}

			event.preventDefault();
			const { ref } = getElement();
			const href = ref.getAttribute('href');
			const region = ref.closest('[data-wp-router-region]');

			yield actions.navigate(href);

			// Bring the top of the results into view and move focus there.
			const target = region
				? document.querySelector(
						`[data-wp-router-region="${region.getAttribute(
							'data-wp-router-region'
						)}"]`
					)
				: null;
			if (target) {
				if (!target.hasAttribute('tabindex')) {
					target.setAttribute('tabindex', '-1');
				}
				target.focus({ preventScroll: true });
				target.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}
		},
	},

	callbacks: {
		/**
		 * Marks the block as hydrated, which hides the no-JS Apply button.
		 */
		init() {
			const context = getContext();
			context.ready = true;
		},
	},
});
