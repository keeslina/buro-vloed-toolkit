/**
 * ACFE Vervanger – admin JS voor de nagebouwde veldtypes en instellingen.
 */
(function ($) {
	'use strict';

	if (typeof acf === 'undefined') {
		return;
	}

	var data = window.acfevData || {};

	function inClone($el) {
		return $el.closest('.acf-clone').length > 0;
	}

	/* ------------------------------------------------------------------
	 * Post types / taxonomy terms: zelfde gedrag als ACF's select (select2 bij "Stylised UI")
	 * ------------------------------------------------------------------ */
	if (acf.models && acf.models.SelectField) {
		['acfe_post_types', 'acfe_taxonomy_terms'].forEach(function (type) {
			acf.registerFieldType(acf.models.SelectField.extend({
				type: type,
				$input: function () {
					return this.$('select').first();
				},
				initialize: function () {
					if (!this.$input().length) {
						return; // radio / checkbox: niets te doen.
					}
					acf.models.SelectField.prototype.initialize.apply(this, arguments);
				}
			}));
		});
	}

	/* ------------------------------------------------------------------
	 * Code editor (CodeMirror via wp.codeEditor)
	 * ------------------------------------------------------------------ */
	function initCodeEditor(field) {
		var $wrap = field.$el.find('.acfev-code-editor').first();
		var $textarea = $wrap.find('textarea');

		if (!$textarea.length || $wrap.data('acfevReady') || inClone(field.$el)) {
			return;
		}
		if (!window.wp || !wp.codeEditor || !wp.codeEditor.initialize) {
			return; // Geen CodeMirror (bijv. syntax highlighting uitgezet): gewone textarea blijft werken.
		}

		var rows = parseInt($wrap.data('rows'), 10) || 4;
		var maxRows = parseInt($wrap.data('max_rows'), 10) || 0;
		var settings = $.extend(true, {}, wp.codeEditor.defaultSettings || {});

		settings.codemirror = $.extend({}, settings.codemirror, {
			mode: $wrap.data('mode') || 'text/html',
			lineNumbers: !!parseInt($wrap.data('lines'), 10),
			indentUnit: parseInt($wrap.data('indent_unit'), 10) || 4,
			tabSize: parseInt($wrap.data('indent_unit'), 10) || 4,
			indentWithTabs: false,
			lineWrapping: true,
			viewportMargin: Infinity
		});

		var editor = wp.codeEditor.initialize($textarea[0], settings);
		var cm = editor.codemirror;
		var lineHeight = 20;

		$wrap.data('acfevReady', true);
		$wrap.find('.CodeMirror').css({
			'min-height': (rows * lineHeight + 10) + 'px',
			'max-height': maxRows ? (maxRows * lineHeight + 10) + 'px' : ''
		});
		if (maxRows) {
			cm.setSize(null, maxRows * lineHeight + 10);
		} else {
			cm.setSize(null, 'auto');
		}

		cm.on('change', function () {
			cm.save();
			$textarea.trigger('change');
		});

		field.set('acfevCodeMirror', cm);
		setTimeout(function () { cm.refresh(); }, 50);
	}

	acf.addAction('new_field/type=acfe_code_editor', initCodeEditor);

	function refreshCodeEditors($el) {
		$el.find('.acf-field-acfe-code-editor .CodeMirror').each(function () {
			if (this.CodeMirror) {
				this.CodeMirror.refresh();
			}
		});
	}

	acf.addAction('show', function ($el) { refreshCodeEditors($el); });
	acf.addAction('show_field', function (field) { refreshCodeEditors(field.$el); });
	acf.addAction('sortstop', function ($el) { refreshCodeEditors($el); });

	/* ------------------------------------------------------------------
	 * Advanced link
	 * ------------------------------------------------------------------ */
	function linkPreview($link) {
		var type = $link.find('.acfev-link__type').val();
		var title = $.trim($link.find('.acfev-link__title').val());
		var target = '';
		var text = '';

		if (type === 'url') {
			target = $.trim($link.find('.acfev-link__url').val());
		} else {
			target = $.trim($link.find('.acfev-link__' + type + ' option:selected').text());
		}

		if (title && target) {
			text = '<strong>' + acf.escHtml(title) + '</strong> <span class="acfev-link__muted">' + acf.escHtml(target) + '</span>';
		} else if (title || target) {
			text = '<strong>' + acf.escHtml(title || target) + '</strong>';
		} else {
			text = '<span class="acfev-link__muted">Geen link gekozen</span>';
		}

		if ($link.find('.acfev-link__target').is(':checked')) {
			text += ' <span class="dashicons dashicons-external" title="Nieuw venster"></span>';
		}

		$link.find('.acfev-link__preview').html(text);
		$link.attr('data-type', type);
		$link.toggleClass('is-empty', !title && !target);
	}

	function initLinkSelect($select, fieldKey) {
		if (!$.fn.select2 || $select.data('select2')) {
			return;
		}
		$select.select2({
			width: '100%',
			allowClear: true,
			placeholder: 'Zoeken…',
			minimumInputLength: 0,
			ajax: {
				url: data.ajaxUrl,
				dataType: 'json',
				delay: 250,
				data: function (params) {
					return {
						action: 'acfev_link_query',
						nonce: data.nonce,
						field_key: fieldKey,
						kind: $select.data('kind'),
						s: params.term || '',
						page: params.page || 1
					};
				},
				processResults: function (res) {
					return res && res.results ? res : { results: [] };
				}
			}
		});
	}

	acf.addAction('new_field/type=acfe_advanced_link', function (field) {
		var $link = field.$el.find('.acfev-link').first();
		if (!$link.length || $link.data('acfevReady') || inClone(field.$el)) {
			return;
		}
		$link.data('acfevReady', true);

		var key = $link.data('key');
		initLinkSelect($link.find('.acfev-link__post'), key);
		initLinkSelect($link.find('.acfev-link__term'), key);

		$link.on('click', '.acfev-link__toggle', function (e) {
			e.preventDefault();
			$link.toggleClass('is-open');
		});

		$link.on('click', '.acfev-link__clear', function (e) {
			e.preventDefault();
			$link.find('.acfev-link__url, .acfev-link__title').val('');
			$link.find('.acfev-link__post, .acfev-link__term').val(null).trigger('change');
			$link.find('.acfev-link__target').prop('checked', false);
			linkPreview($link);
		});

		$link.on('change input', 'input, select', function () {
			linkPreview($link);
		});

		linkPreview($link);
		if ($link.hasClass('is-empty')) {
			$link.addClass('is-open');
		}
	});

	/* ------------------------------------------------------------------
	 * Wysiwyg: hoogte, minimale hoogte, meegroeien en eigen knoppenbalk
	 * ------------------------------------------------------------------ */
	var skipButtons = ['source_code', 'wp_add_media'];

	acf.addFilter('wysiwyg_tinymce_settings', function (init, id, field) {
		var $el = field && field.$el ? field.$el : $('#' + id).closest('.acf-field');
		if (!$el.length) {
			return init;
		}

		var height = parseInt($el.attr('data-acfev-height'), 10) || 0;
		var minHeight = parseInt($el.attr('data-acfev-min-height'), 10) || 0;
		var maxHeight = parseInt($el.attr('data-acfev-max-height'), 10) || 0;
		var autoresize = $el.attr('data-acfev-autoresize') === '1';
		var toolbar = $el.attr('data-acfev-toolbar');

		if (height) {
			init.height = autoresize && minHeight ? minHeight : height;
		}
		if (minHeight) {
			init.min_height = minHeight;
		}

		if (toolbar) {
			try {
				var rows = JSON.parse(toolbar);
				for (var i = 1; i <= 4; i++) {
					var row = rows['toolbar' + i] || '';
					init['toolbar' + i] = row.split(',').filter(function (b) {
						return b && skipButtons.indexOf(b) === -1;
					}).join(',');
				}
			} catch (e) {}
		}

		if (autoresize) {
			var originalSetup = init.setup;
			init.setup = function (editor) {
				if (typeof originalSetup === 'function') {
					originalSetup.apply(this, arguments);
				}
				var resize = function () {
					var body = editor.getBody();
					var iframe = editor.iframeElement;
					if (!body || !iframe) {
						return;
					}
					var h = body.scrollHeight;
					var min = minHeight || height || 100;
					h = Math.max(h, min);
					if (maxHeight) {
						h = Math.min(h, maxHeight);
						body.style.overflowY = body.scrollHeight > maxHeight ? 'auto' : 'hidden';
					}
					iframe.style.height = h + 'px';
				};
				editor.on('init', function () {
					editor.getBody().style.overflowY = 'hidden';
					resize();
					setTimeout(resize, 200);
				});
				editor.on('change keyup input SetContent NodeChange ExecCommand', resize);
			};
		}

		// Ook de "Tekst"-tab dezelfde hoogte geven.
		if (height || minHeight) {
			$('#' + id).css('height', (autoresize && minHeight ? minHeight : (height || minHeight)) + 'px');
		}

		return init;
	});


	/* ------------------------------------------------------------------
	 * Bestandsveld met meerdere bestanden
	 * ------------------------------------------------------------------ */
	function fileItem(name, attachment) {
		var a = attachment;
		var size = a.filesizeHumanReadable || '';
		var icon = a.icon || '';
		return $(
			'<li class="acfev-files__item" data-id="' + a.id + '">' +
				'<input type="hidden" name="' + acf.escAttr(name) + '[]" value="' + a.id + '" />' +
				'<img src="' + acf.escAttr(icon) + '" alt="" />' +
				'<span class="acfev-files__title">' + acf.escHtml(a.title || '') + '</span>' +
				'<a class="acfev-files__name" href="' + acf.escAttr(a.url || '#') + '" target="_blank">' + acf.escHtml(a.filename || '') + '</a>' +
				'<span class="acfev-files__size">' + acf.escHtml(size) + '</span>' +
				'<a href="#" class="acfev-files__remove acf-icon -cancel small"></a>' +
			'</li>'
		);
	}

	acf.addAction('new_field/type=file', function (field) {
		var $wrap = field.$el.find('.acfev-files').first();
		if (!$wrap.length || $wrap.data('acfevReady') || inClone(field.$el)) {
			return;
		}
		$wrap.data('acfevReady', true);

		var $list = $wrap.find('.acfev-files__list');
		var name = $wrap.data('name');
		var max = parseInt($wrap.data('max'), 10) || 0;

		if ($.fn.sortable) {
			$list.sortable({ items: '> li', cursor: 'move', tolerance: 'pointer', stop: function () { $list.trigger('change'); } });
		}

		$wrap.on('click', '.acfev-files__remove', function (e) {
			e.preventDefault();
			$(this).closest('li').remove();
			$list.trigger('change');
		});

		$wrap.on('click', '.acfev-files__add', function (e) {
			e.preventDefault();
			if (!window.wp || !wp.media) {
				return;
			}
			var library = { };
			var mimes = String($wrap.data('mime_types') || '');
			if (mimes) {
				library.type = mimes.split(',').map(function (m) { return $.trim(m); }).filter(Boolean);
			}
			if ($wrap.data('library') === 'uploadedTo' && acf.get('post_id')) {
				library.uploadedTo = acf.get('post_id');
			}

			var frame = wp.media({
				title: $(this).text(),
				multiple: 'add',
				library: library,
				button: { text: $(this).text() }
			});

			frame.on('select', function () {
				frame.state().get('selection').each(function (attachment) {
					var a = attachment.toJSON();
					if ($list.find('li[data-id="' + a.id + '"]').length) {
						return;
					}
					if (max && $list.children('li').length >= max) {
						return;
					}
					$list.append(fileItem(name, a));
				});
				$list.trigger('change');
			});

			frame.open();
		});
	});

	// Flexible content: bestaande layouts dichtgeklapt tonen (acfe_flexible_layouts_state = collapse).
	acf.addAction('new_field/type=flexible_content', function (field) {
		if (field.$el.hasClass('acfev-fc-collapse')) {
			field.$el.find('> .acf-input > .acf-flexible-content > .values > .layout').addClass('-collapsed');
		}
	});

})(jQuery);
