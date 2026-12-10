(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	var categories = (window.kinefiSssBlockData && window.kinefiSssBlockData.categories) || [
		{ label: 'Tüm Kategoriler', value: '' }
	];

	registerBlockType('kinefi-sss/liste', {
		title: 'SSS & Merak Edilenler',
		description: 'Kategorilere ayrılmış, canlı aramalı Sıkça Sorulan Sorular akordeon listesi.',
		icon: 'editor-help',
		category: 'widgets',
		attributes: {
			category: { type: 'string', default: '' },
			showSearch: { type: 'boolean', default: true },
			expandAll: { type: 'boolean', default: true }
		},
		edit: function (props) {
			var attrs = props.attributes;

			return el(
				wp.element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'SSS Görünüm Ayarları', initialOpen: true },
						el(SelectControl, {
							label: 'Bölüm Filtresi',
							value: attrs.category,
							options: categories,
							onChange: function (val) {
								props.setAttributes({ category: val });
							}
						}),
						el(ToggleControl, {
							label: 'Canlı Arama Kutusunu Göster',
							checked: !!attrs.showSearch,
							onChange: function (val) {
								props.setAttributes({ showSearch: val });
							}
						}),
						el(ToggleControl, {
							label: 'Tümünü Aç/Kapat Düğmesini Göster',
							checked: !!attrs.expandAll,
							onChange: function (val) {
								props.setAttributes({ expandAll: val });
							}
						})
					)
				),
				el(ServerSideRender, {
					block: 'kinefi-sss/liste',
					attributes: attrs
				})
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
