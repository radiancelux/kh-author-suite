/**
 * KH Author Suite — Trailer Video block editor. No build step.
 */
(function (blocks, element, blockEditor, components, i18n) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var Button = components.Button;
	var Placeholder = components.Placeholder;

	blocks.registerBlockType('kh-author-suite/trailer-video', {
		edit: function (props) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps();
			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Trailer', 'kh-author-suite'), initialOpen: true },
						el(TextControl, {
							label: __('Accessible title', 'kh-author-suite'),
							value: attrs.title,
							onChange: function (value) {
								set({ title: value });
							}
						}),
						el(TextControl, {
							label: __('Caption', 'kh-author-suite'),
							value: attrs.caption,
							onChange: function (value) {
								set({ caption: value });
							}
						}),
						el(MediaUploadCheck, null, el(MediaUpload, {
							allowedTypes: ['image'],
							onSelect: function (media) {
								set({ poster: media.url });
							},
							render: function (obj) {
								return el(Button, { variant: 'secondary', onClick: obj.open }, attrs.poster ? __('Replace poster', 'kh-author-suite') : __('Select poster', 'kh-author-suite'));
							}
						}))
					)
				),
				attrs.src
					? el(
							'figure',
							{ className: 'kh-trailer-figure' },
							el(
								'div',
								{ className: 'kh-trailer-wrap' },
								el('video', { controls: true, poster: attrs.poster, src: attrs.src }),
								el('button', { type: 'button', className: 'kh-trailer-play-overlay', 'aria-label': attrs.title ? 'Play ' + attrs.title : __('Play book trailer', 'kh-author-suite') },
									el('span', { className: 'kh-trailer-play-badge', 'aria-hidden': 'true' }, '▶')
								)
							),
							attrs.caption ? el('figcaption', null, attrs.caption) : null
					  )
					: el(
							Placeholder,
							{ icon: 'video-alt3', label: __('Trailer Video', 'kh-author-suite') },
							el(MediaUploadCheck, null, el(MediaUpload, {
								allowedTypes: ['video'],
								onSelect: function (media) {
									set({ src: media.url, title: attrs.title || media.title || '' });
								},
								render: function (obj) {
									return el(Button, { variant: 'primary', onClick: obj.open }, __('Select trailer video', 'kh-author-suite'));
								}
							}))
					  )
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n);
