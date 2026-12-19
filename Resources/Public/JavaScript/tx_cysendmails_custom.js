/**
 *
 * This file is part of the "cy_send_mails" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */

// The editor (TinyMCE, self-hosted) for the message. Images, forms and scripts are not allowed in the mail.
// The server removes everything else that is not allowed (see MessageHtmlSanitizerService).
(function() {
	const editorScript = document.querySelector('script[src*="tinymce.min.js"]')
	const baseUrl = editorScript ? editorScript.src.split('?')[0].replace(/\/[^\/]*$/, '') : undefined
	const language = (document.documentElement.lang || '').toLowerCase().startsWith('de') ? 'de' : undefined
	const cssProperties = [
		'color', 'background-color', 'font-family', 'font-size', 'font-style', 'font-weight', 'text-align', 'text-decoration',
		'text-indent', 'line-height', 'vertical-align', 'list-style-type', 'width', 'height',
		'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
		'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
		'border', 'border-top', 'border-right', 'border-bottom', 'border-left',
		'border-color', 'border-style', 'border-width', 'border-collapse', 'border-spacing'
	].join(',')

	const messageField = document.getElementById('message')
	if (!messageField) {
		return
	}

	// The features that can be switched on and off in the plugin settings (default: on).
	let features = { strikethrough: true, table: true, blockquote: true }
	try {
		features = Object.assign(features, JSON.parse(messageField.getAttribute('data-editorfeatures') || '{}'))
	} catch (e) {
		console.error('cy_send_mails: invalid editor features', e)
	}
	const toolbar = [
		'undo redo',
		'blocks fontfamily fontsize',
		'bold italic underline' + (features.strikethrough ? ' strikethrough' : ''),
		'forecolor backcolor',
		'alignleft aligncenter alignright alignjustify',
		'bullist numlist outdent indent' + (features.blockquote ? ' blockquote' : ''),
		'link' + (features.table ? ' table' : ''),
		'charmap emoticons',
		'searchreplace',
		'removeformat'
	].join(' | ')
	const invalidElements = ['img', 'picture', 'source', 'video', 'audio', 'iframe', 'object', 'embed', 'script', 'style', 'form', 'input', 'button', 'select', 'textarea', 'svg']
	if (!features.strikethrough) {
		invalidElements.push('s', 'strike', 'del')
	}
	if (!features.blockquote) {
		invalidElements.push('blockquote')
	}
	if (!features.table) {
		invalidElements.push('table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'colgroup', 'col')
	}

	tinymce.init({
		selector: '#message',
		license_key: 'gpl',
		base_url: baseUrl,
		suffix: '.min',
		language: language,
		language_url: language && baseUrl ? baseUrl + '/langs/' + language + '.js' : undefined,
		promotion: false,
		menubar: false,
		height: 420,
		toolbar_mode: 'wrap',
		plugins: 'advlist autolink charmap emoticons link lists searchreplace' + (features.table ? ' table' : ''),
		toolbar: toolbar,
		contextmenu: features.table ? 'link table' : 'link',
		// Inline styles are needed, because mail clients ignore classes and style sheets.
		valid_styles: { '*': cssProperties },
		invalid_elements: invalidElements.join(','),
		paste_data_images: false,
		convert_urls: false,
		relative_urls: false,
		entity_encoding: 'raw',
		link_assume_external_targets: 'https',
		content_style: 'body { font-family: Arial, Helvetica, sans-serif; font-size: 14px; }'
	})
})();

// The receiver field (Tagify): tags for persons, "#group" and "- excluded person".
// The value of the input field stays a comma separated list, as the server expects it.
(function() {
	const input = document.getElementById('receivers')
	if (!input) {
		return
	}

	// The receiver list is delivered as JSON in a data attribute (see Show.html).
	let receivers = []
	try {
		receivers = JSON.parse(input.getAttribute('data-receivers') || '[]')
	} catch (e) {
		console.error('cy_send_mails: invalid receivers list', e)
	}

	const tagify = new Tagify(input, {
		whitelist: receivers,
		delimiters: ',',
		duplicates: false,
		originalInputValueFormat: function(tags) {
			return tags.map(function(tag) { return tag.value }).join(',')
		},
		dropdown: { enabled: 1, maxItems: 20, highlightFirst: true },
		transformTag: function(tag) {
			const value = String(tag.value ?? '').trim()
			tag.class = value.startsWith('#') ? 'group' : (value.startsWith('-') ? 'excludedPerson' : 'person')
		}
	})

	const label = document.getElementById('receiversLabel')
	if (label) {
		label.addEventListener('click', function(event) {
			event.preventDefault()
			tagify.DOM.input.focus()
		})
	}
})();

(function() {
	// marks the labels of the fields with errors (see ValidationResults.html)
	document.querySelectorAll('[data-error-field]').forEach(function(element) {
		const label = document.getElementById(element.getAttribute('data-error-field') + 'Label')
		if (label) {
			label.classList.add('error')
		}
	})

	const sendButton = document.getElementById('sendButton')
	const form = sendButton ? sendButton.closest('form') : null
	const waitContainer = document.getElementById('waitMessageContainer')
	if (!form || !waitContainer) {
		return
	}

	form.addEventListener('submit', function() {
		sendButton.disabled = true
		const message = document.createElement('div')
		message.className = 'waitMessage'
		message.textContent = waitContainer.getAttribute('data-wait-message') || ''
		waitContainer.appendChild(message)
	})

	// Browser "back" button: restore the usable state of the form.
	window.addEventListener('pageshow', function(event) {
		if (event.persisted) {
			sendButton.disabled = false
			waitContainer.textContent = ''
		}
	})
})();
