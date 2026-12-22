/**
 * Analytics screen: asks before a form that deletes data is sent.
 */
document.addEventListener('submit', function (event) {
	const message = event.target.getAttribute('data-infocards-confirm');

	// eslint-disable-next-line no-alert
	if (message && !window.confirm(message)) {
		event.preventDefault();
	}
});
