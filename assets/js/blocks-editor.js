(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var data = window.kinefiSssBlockData || { categories: [], defaults: {}, i18n: {} };

	wp.blocks.registerBlockType('kinefi-sss/liste', {
		edit: function (props) {
			var attrs = props.attributes;
			var blockProps = wp.blockEditor.useBlockProps();

			// Öznitelik ayarlanmamışsa anahtar genel ayarı gösterir.
			function toggle(name) {
				return el(wp.components.ToggleControl, {
					label: data.i18n[name],
					checked: attrs[name] === undefined ? !!data.defaults[name] : attrs[name],
					onChange: function (value) {
						var next = {};
						next[name] = value;
						props.setAttributes(next);
					}
				});
			}

			return el(
				'div',
				blockProps,
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: data.i18n.panel, initialOpen: true },
						el(wp.components.SelectControl, {
							label: data.i18n.category,
							value: attrs.category,
							options: data.categories,
							onChange: function (value) {
								props.setAttributes({ category: value });
							}
						}),
						toggle('showSearch'),
						toggle('expandAll')
					)
				),
				// Disabled: önizlemeye tıklamak form öğelerine değil bloğa odaklansın.
				el(
					wp.components.Disabled,
					null,
					el(wp.serverSideRender, { block: 'kinefi-sss/liste', attributes: attrs })
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
