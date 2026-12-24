/**
 * KH Author Suite — Review Carousel Gutenberg blocks. No build step.
 */
(function (blocks, element, blockEditor, components, i18n) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var InnerBlocks = blockEditor.InnerBlocks;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var SelectControl = components.SelectControl;

	blocks.registerBlockType('kh-author-suite/review', {
		edit: function (props) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				useBlockProps({ className: 'kh-review-block-editor' }),
				el(TextareaControl, {
					label: __('Pull quote', 'kh-author-suite'),
					help: __('Use one or two verbatim sentences.', 'kh-author-suite'),
					value: attrs.quote,
					onChange: function (value) {
						set({ quote: value });
					}
				}),
				el(TextControl, {
					label: __('Reviewer name', 'kh-author-suite'),
					value: attrs.name,
					onChange: function (value) {
						set({ name: value });
					}
				}),
				el(TextControl, {
					label: __('Platform', 'kh-author-suite'),
					value: attrs.platform,
					onChange: function (value) {
						set({ platform: value });
					}
				}),
				el(TextControl, {
					label: __('Optional title', 'kh-author-suite'),
					value: attrs.title,
					onChange: function (value) {
						set({ title: value });
					}
				}),
				el(SelectControl, {
					label: __('Stars', 'kh-author-suite'),
					value: String(attrs.stars || 5),
					options: [5, 4, 3, 2, 1].map(function (n) {
						return { label: String(n), value: String(n) };
					}),
					onChange: function (value) {
						set({ stars: parseInt(value, 10) || 5 });
					}
				})
			);
		},
		save: function () {
			return null;
		}
	});

	blocks.registerBlockType('kh-author-suite/review-carousel', {
		edit: function (props) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				useBlockProps({ className: 'kh-review-carousel-editor' }),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Carousel', 'kh-author-suite'), initialOpen: true },
						el(SelectControl, {
							label: __('Quote mode', 'kh-author-suite'),
							value: attrs.mode || '',
							options: [
								{ label: __('Use plugin default', 'kh-author-suite'), value: '' },
								{ label: __('Pull quotes', 'kh-author-suite'), value: 'pullquote' },
								{ label: __('Expandable quotes', 'kh-author-suite'), value: 'expand' }
							],
							onChange: function (value) {
								set({ mode: value });
							}
						}),
						el(TextControl, {
							label: __('Amazon reviews URL', 'kh-author-suite'),
							value: attrs.amazon,
							onChange: function (value) {
								set({ amazon: value });
							}
						}),
						el(TextControl, {
							label: __('Goodreads reviews URL', 'kh-author-suite'),
							value: attrs.goodreads,
							onChange: function (value) {
								set({ goodreads: value });
							}
						})
					)
				),
				el('p', null, __('Add short verbatim pull quotes. Link out for the full reviews.', 'kh-author-suite')),
				el(InnerBlocks, {
					allowedBlocks: ['kh-author-suite/review'],
					template: [['kh-author-suite/review'], ['kh-author-suite/review']],
					renderAppender: InnerBlocks.ButtonBlockAppender
				})
			);
		},
		save: function () {
			return el(InnerBlocks.Content);
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n);
