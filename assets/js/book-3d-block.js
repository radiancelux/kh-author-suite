/**
 * KH Author Suite — Gutenberg block kh-author-suite/book-3d
 *
 * No build step: uses wp.blocks, wp.element, wp.blockEditor, and wp.components.
 */
(function (blocks, element, blockEditor, components, i18n) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var Fragment = element.Fragment;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var SelectControl = components.SelectControl;
	var RangeControl = components.RangeControl;
	var ToggleControl = components.ToggleControl;
	var Button = components.Button;
	var Placeholder = components.Placeholder;

	var BLEED_IN = 0.125;
	var PAPER = { white: 0.002252, cream: 0.0025, color: 0.002347 };
	var TRIMS = {
		'5x8': { w: 5, h: 8, label: '5" × 8"' },
		'5.25x8': { w: 5.25, h: 8, label: '5.25" × 8"' },
		'5.5x8.5': { w: 5.5, h: 8.5, label: '5.5" × 8.5"' },
		'6x9': { w: 6, h: 9, label: '6" × 9"' },
		custom: { w: 6, h: 9, label: 'Custom' }
	};

	function trimSize(attrs) {
		if (attrs.trimPreset === 'custom') {
			return {
				w: Math.max(1, parseFloat(attrs.trimWidth) || 6),
				h: Math.max(1, parseFloat(attrs.trimHeight) || 9)
			};
		}
		return TRIMS[attrs.trimPreset] || TRIMS['6x9'];
	}

	function geometry(attrs) {
		var trim = trimSize(attrs);
		var paper = PAPER[attrs.paperType] ? attrs.paperType : 'cream';
		var pages = parseInt(attrs.pageCount, 10) || 0;
		var spine = pages > 0 ? pages * PAPER[paper] : 0.08 * trim.h;
		var bleed = BLEED_IN;
		var fullW = 2 * bleed + 2 * trim.w + spine;
		var fullH = 2 * bleed + trim.h;
		var imgW = parseFloat(attrs.wrapWidth) || 0;
		var imgH = parseFloat(attrs.wrapHeight) || 0;
		var trimW;
		var trimH;

		if (imgW > 0 && imgH > 0) {
			var scale = imgH / fullH;
			fullW = imgW;
			fullH = imgH;
			bleed = BLEED_IN * scale;
			trimW = trim.w * scale;
			trimH = trim.h * scale;
			if (attrs.sliceMode === 'manual') {
				bleed = Math.max(0, Math.min(20, parseFloat(attrs.bleedPercent) || 0)) / 100 * imgW;
				spine = Math.max(0.4, Math.min(30, parseFloat(attrs.spinePercent) || 6)) / 100 * imgW;
				trimW = Math.max(1, (imgW - 2 * bleed - spine) / 2);
				trimH = Math.max(1, imgH - 2 * bleed);
			} else {
				var measured = imgW - 2 * bleed - 2 * trimW;
				spine = measured > 1 ? measured : Math.max(1, spine * scale);
			}
		} else if (attrs.sliceMode === 'manual') {
			fullW = 100;
			fullH = 100 * (trim.h + 2 * BLEED_IN) / (2 * trim.w + 2 * BLEED_IN + spine);
			bleed = Math.max(0, Math.min(20, parseFloat(attrs.bleedPercent) || 1));
			spine = Math.max(0.4, Math.min(30, parseFloat(attrs.spinePercent) || 6));
			trimW = Math.max(1, (fullW - 2 * bleed - spine) / 2);
			trimH = Math.max(1, fullH - 2 * (bleed / fullW) * fullH);
		} else {
			trimW = trim.w;
			trimH = trim.h;
		}

		return {
			fullW: fullW,
			fullH: fullH,
			trimW: trimW,
			trimH: trimH,
			bleed: bleed,
			spine: spine,
			spineX: bleed + trimW,
			frontX: bleed + trimW + spine,
			spineRatio: trimH > 0 ? spine / trimH : 0.1
		};
	}

	function cssVars(geo) {
		return {
			'--kdp-full-w': geo.fullW,
			'--kdp-full-h': geo.fullH,
			'--kdp-trim-w': geo.trimW,
			'--kdp-trim-h': geo.trimH,
			'--kdp-bleed': geo.bleed,
			'--kdp-spine': geo.spine,
			'--kdp-spine-x': geo.spineX,
			'--kdp-front-x': geo.frontX,
			'--spine-ratio': geo.spineRatio
		};
	}

	function mediaButton(label, url, onSelect, onClear) {
		return el(
			MediaUploadCheck,
			null,
			el(MediaUpload, {
				onSelect: onSelect,
				allowedTypes: ['image'],
				value: undefined,
				render: function (obj) {
					return el(
						'div',
						{ className: 'kh-book-3d-media-row' },
						el(Button, { variant: 'secondary', onClick: obj.open }, url ? __('Replace image', 'kh-author-suite') : label),
						url
							? el(Button, { variant: 'link', isDestructive: true, onClick: onClear }, __('Remove', 'kh-author-suite'))
							: null
					);
				}
			})
		);
	}

	function wrapPreview(attrs, geo) {
		if (!attrs.wrapUrl) {
			return null;
		}
		var bleedPct = (geo.bleed / geo.fullW) * 100;
		var trimPct = (geo.trimW / geo.fullW) * 100;
		var spinePct = (geo.spine / geo.fullW) * 100;
		return el(
			'div',
			{ className: 'kh-kdp-wrap-preview' },
			el('img', { src: attrs.wrapUrl, alt: attrs.wrapAlt || attrs.title || '' }),
			el('div', { className: 'kh-kdp-slice kh-kdp-slice-back', style: { left: bleedPct + '%', width: trimPct + '%' } }, el('span', null, __('Back', 'kh-author-suite'))),
			el('div', { className: 'kh-kdp-slice kh-kdp-slice-spine', style: { left: bleedPct + trimPct + '%', width: spinePct + '%' } }, el('span', null, __('Spine', 'kh-author-suite'))),
			el('div', { className: 'kh-kdp-slice kh-kdp-slice-front', style: { left: bleedPct + trimPct + spinePct + '%', width: trimPct + '%' } }, el('span', null, __('Front', 'kh-author-suite')))
		);
	}

	function bookPreview(attrs, geo) {
		var wrapMode = attrs.mode !== 'separate';
		var front = wrapMode ? attrs.wrapUrl : attrs.frontUrl;
		var spine = wrapMode ? attrs.wrapUrl : attrs.spineUrl;
		var back = wrapMode ? attrs.wrapUrl : attrs.backUrl;
		if (!front) {
			return null;
		}
		var flipId = attrs.flipId || 'kh-flip-editor';
		var bookClass = wrapMode ? 'kh-3d-book kh-kdp-wrap' : 'kh-3d-book';
		var style = wrapMode ? cssVars(geo) : undefined;
		return el(
			'div',
			{ className: 'kh-book-stage' },
			back
				? el('input', { type: 'checkbox', className: 'kh-flip-toggle', id: flipId, 'aria-label': __('Flip cover', 'kh-author-suite') })
				: null,
			el(
				back ? 'label' : 'div',
				{ className: bookClass, htmlFor: back ? flipId : undefined, style: style },
				el('span', { className: 'kh-book-front' }, el('img', { src: front, alt: attrs.wrapAlt || attrs.title || '' })),
				el('span', { className: 'kh-book-spine', style: spine ? { backgroundImage: 'url(' + spine + ')' } : undefined }),
				el('span', { className: 'kh-book-pages', 'aria-hidden': 'true' }),
				back ? el('span', { className: 'kh-book-back' }, el('img', { src: back, alt: '' })) : null
			)
		);
	}

	function Edit(props) {
		var attrs = props.attributes;
		var set = props.setAttributes;
		var geo = geometry(attrs);
		var blockProps = useBlockProps({ className: 'kh-book-3d-editor' });
		var wrapMode = attrs.mode !== 'separate';
		var previewAttrs = Object.assign({}, attrs, {
			flipId: attrs.flipId || 'kh-flip-' + props.clientId.replace(/-/g, '').slice(0, 10)
		});

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Cover source', 'kh-author-suite'), initialOpen: true },
					el(ToggleControl, {
						label: __('Use separate front / spine / back images', 'kh-author-suite'),
						checked: !wrapMode,
						onChange: function (on) {
							set({ mode: on ? 'separate' : 'wrap' });
						}
					}),
					wrapMode
						? mediaButton(__('Select KDP full-wrap cover', 'kh-author-suite'), attrs.wrapUrl, function (media) {
								set({
									wrapId: media.id,
									wrapUrl: media.url,
									wrapAlt: media.alt || '',
									wrapWidth: media.width || 0,
									wrapHeight: media.height || 0
								});
						  }, function () {
								set({ wrapId: 0, wrapUrl: '', wrapAlt: '', wrapWidth: 0, wrapHeight: 0 });
						  })
						: el(
								Fragment,
								null,
								mediaButton(__('Front cover', 'kh-author-suite'), attrs.frontUrl, function (media) {
									set({ frontId: media.id, frontUrl: media.url });
								}, function () {
									set({ frontId: 0, frontUrl: '' });
								}),
								mediaButton(__('Spine image', 'kh-author-suite'), attrs.spineUrl, function (media) {
									set({ spineUrl: media.url });
								}, function () {
									set({ spineUrl: '' });
								}),
								mediaButton(__('Back cover', 'kh-author-suite'), attrs.backUrl, function (media) {
									set({ backUrl: media.url });
								}, function () {
									set({ backUrl: '' });
								})
						  )
				),
				wrapMode
					? el(
							PanelBody,
							{ title: __('KDP wrap slices', 'kh-author-suite'), initialOpen: true },
							el(SelectControl, {
								label: __('Trim size', 'kh-author-suite'),
								value: attrs.trimPreset,
								options: Object.keys(TRIMS).map(function (key) {
									return { label: TRIMS[key].label, value: key };
								}),
								onChange: function (value) {
									set({ trimPreset: value });
								}
							}),
							attrs.trimPreset === 'custom'
								? el(
										Fragment,
										null,
										el(TextControl, {
											label: __('Custom trim width (in)', 'kh-author-suite'),
											type: 'number',
											value: attrs.trimWidth,
											onChange: function (value) {
												set({ trimWidth: parseFloat(value) || 6 });
											}
										}),
										el(TextControl, {
											label: __('Custom trim height (in)', 'kh-author-suite'),
											type: 'number',
											value: attrs.trimHeight,
											onChange: function (value) {
												set({ trimHeight: parseFloat(value) || 9 });
											}
										})
								  )
								: null,
							el(TextControl, {
								label: __('Page count', 'kh-author-suite'),
								type: 'number',
								value: attrs.pageCount || '',
								onChange: function (value) {
									set({ pageCount: parseInt(value, 10) || 0 });
								}
							}),
							el(SelectControl, {
								label: __('Paper type', 'kh-author-suite'),
								value: attrs.paperType,
								options: [
									{ label: __('White — 0.002252"/page', 'kh-author-suite'), value: 'white' },
									{ label: __('Cream — 0.0025"/page', 'kh-author-suite'), value: 'cream' },
									{ label: __('Color — 0.002347"/page', 'kh-author-suite'), value: 'color' }
								],
								onChange: function (value) {
									set({ paperType: value });
								}
							}),
							el(ToggleControl, {
								label: __('Fine-tune slices manually', 'kh-author-suite'),
								help: __('Override the KDP calculator with spine width and bleed trim percentages of the wrap image.', 'kh-author-suite'),
								checked: attrs.sliceMode === 'manual',
								onChange: function (on) {
									set({ sliceMode: on ? 'manual' : 'kdp' });
								}
							}),
							attrs.sliceMode === 'manual'
								? el(
										Fragment,
										null,
										el(RangeControl, {
											label: __('Spine width %', 'kh-author-suite'),
											value: attrs.spinePercent,
											min: 0.5,
											max: 25,
											step: 0.1,
											onChange: function (value) {
												set({ spinePercent: value });
											}
										}),
										el(RangeControl, {
											label: __('Bleed trim %', 'kh-author-suite'),
											value: attrs.bleedPercent,
											min: 0,
											max: 8,
											step: 0.05,
											onChange: function (value) {
												set({ bleedPercent: value });
											}
										})
								  )
								: null,
							el(
								'p',
								{ className: 'kh-kdp-geo-readout' },
								__('Spine ratio', 'kh-author-suite') + ': ' + geo.spineRatio.toFixed(3)
							)
					  )
					: null,
				el(
					PanelBody,
					{ title: __('Book links', 'kh-author-suite'), initialOpen: false },
					el(TextControl, {
						label: __('Book title', 'kh-author-suite'),
						value: attrs.title,
						onChange: function (value) {
							set({ title: value });
						}
					}),
					el(TextControl, {
						label: __('Amazon / CTA URL', 'kh-author-suite'),
						value: attrs.ctaUrl,
						onChange: function (value) {
							set({ ctaUrl: value });
						}
					}),
					el(TextControl, {
						label: __('CTA label', 'kh-author-suite'),
						value: attrs.ctaLabel,
						onChange: function (value) {
							set({ ctaLabel: value });
						}
					}),
					el(TextControl, {
						label: __('Book Details URL', 'kh-author-suite'),
						value: attrs.detailsUrl,
						onChange: function (value) {
							set({ detailsUrl: value });
						}
					}),
					el(TextControl, {
						label: __('Book Details label', 'kh-author-suite'),
						value: attrs.detailsLabel,
						onChange: function (value) {
							set({ detailsLabel: value });
						}
					})
				)
			),
			el(
				'div',
				blockProps,
				attrs.title ? el('p', { className: 'kh-book-3d-title' }, attrs.title) : null,
				(wrapMode ? attrs.wrapUrl : attrs.frontUrl)
					? el(
							Fragment,
							null,
							bookPreview(previewAttrs, geo),
							wrapMode ? wrapPreview(attrs, geo) : null
					  )
					: el(
							Placeholder,
							{
								icon: 'book',
								label: __('3D Book Cover', 'kh-author-suite'),
								instructions: wrapMode
									? __('Select one Amazon KDP paperback full-wrap image: back cover on the left, spine in the center, front cover on the right.', 'kh-author-suite')
									: __('Select a front cover image. Spine and back cover are optional.', 'kh-author-suite')
							},
							wrapMode
								? mediaButton(__('Select KDP full-wrap cover', 'kh-author-suite'), '', function (media) {
										set({
											wrapId: media.id,
											wrapUrl: media.url,
											wrapAlt: media.alt || '',
											wrapWidth: media.width || 0,
											wrapHeight: media.height || 0
										});
								  }, function () {})
								: mediaButton(__('Front cover', 'kh-author-suite'), '', function (media) {
										set({ frontId: media.id, frontUrl: media.url });
								  }, function () {})
					  ),
				(attrs.ctaUrl && attrs.ctaLabel) || attrs.detailsUrl
					? el(
							'div',
							{ className: 'kh-book-cover-actions kh-book-3d-actions' },
							attrs.ctaUrl && attrs.ctaLabel
								? el('span', { className: 'wp-block-button__link wp-element-button' }, attrs.ctaLabel)
								: null,
							attrs.detailsUrl
								? el('span', { className: 'wp-block-button__link wp-element-button' }, attrs.detailsLabel || __('Book Details', 'kh-author-suite'))
								: null
					  )
					: null
			)
		);
	}

	blocks.registerBlockType('kh-author-suite/book-3d', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n);
