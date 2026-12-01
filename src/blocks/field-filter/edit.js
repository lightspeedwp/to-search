/**
 * Field Filter block editor.
 */
import { __, sprintf } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, Placeholder } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useEffect, useState } from '@wordpress/element';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import apiFetch from '@wordpress/api-fetch';

import { DisplayPanel, FilterPreview, chooseText } from '../../shared/editor';

const ORDER_OPTIONS = [
	{ value: 'label', label: __('Name', 'to-search') },
	{ value: 'count', label: __('Number of results', 'to-search') },
	{ value: 'menu_order', label: __('Menu order', 'to-search') },
];

/**
 * Edit component.
 *
 * @param {Object}   props               Props.
 * @param {Object}   props.attributes    Attributes.
 * @param {Function} props.setAttributes Setter.
 * @param {Object}   props.context       Block context.
 * @return {Element} Element.
 */
export default function Edit({ attributes, setAttributes, context }) {
	const { source, orderBy, label } = attributes;
	const postType = context?.query?.postType;
	const inherit = !!context?.query?.inherit;
	const [sources, setSources] = useState([]);

	useEffect(() => {
		apiFetch({ path: '/to-search/v1/field-sources' })
			.then(setSources)
			.catch(() => setSources([]));
	}, []);

	const usable = sources.filter(
		(item) =>
			inherit ||
			!postType ||
			!item.post_types.length ||
			item.post_types.includes(postType)
	);
	const current = sources.find((item) => item.key === source);
	const related = current?.related || {};

	const items = useSelect(
		(select) => {
			if (!current || 'post_relation' !== current.type) {
				return [];
			}
			const query = {
				per_page: 50,
				orderby: 'menu_order' === orderBy ? 'menu_order' : 'title',
				order: 'asc',
				_fields: 'id,title',
			};
			if (undefined !== related.post_parent) {
				query.parent = related.post_parent;
			}
			const records =
				select(coreStore).getEntityRecords(
					'postType',
					related.post_type,
					query
				) || [];
			return records.map((record) =>
				decodeEntities(record.title?.rendered || '')
			);
		},
		[current, orderBy, related.post_type, related.post_parent]
	);

	const blockProps = useBlockProps({
		className: `to-search-filter to-search-filter--${attributes.displayType}`,
	});

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Filter', 'to-search')}>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('Custom field', 'to-search')}
						value={source}
						options={[
							{
								value: '',
								label: __('Select a field', 'to-search'),
							},
							...usable.map((item) => ({
								value: item.key,
								label: item.label,
							})),
						]}
						help={__(
							'Fields are registered with the to_search_field_sources filter.',
							'to-search'
						)}
						onChange={(value) => setAttributes({ source: value })}
					/>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('Order options by', 'to-search')}
						value={orderBy}
						options={ORDER_OPTIONS}
						onChange={(value) => setAttributes({ orderBy: value })}
					/>
				</PanelBody>
				<DisplayPanel
					attributes={attributes}
					setAttributes={setAttributes}
				/>
			</InspectorControls>
			<div {...blockProps}>
				{!current ? (
					<Placeholder
						icon="filter"
						label={__('Field Filter', 'to-search')}
						instructions={chooseText(
							__('a custom field', 'to-search')
						)}
					/>
				) : (
					<FilterPreview
						attributes={attributes}
						label={label || current.label}
						allText={sprintf(
							/* translators: %s: field label, e.g. Country. */
							__('All %s', 'to-search'),
							current.label
						)}
						items={items}
					/>
				)}
			</div>
		</>
	);
}
