/**
 * Taxonomy Filter block editor.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	FormTokenField,
	Placeholder,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';

import { DisplayPanel, FilterPreview, chooseText } from '../../shared/editor';

const ORDER_OPTIONS = [
	{ value: 'name', label: __('Name', 'to-search') },
	{ value: 'count', label: __('Number of results', 'to-search') },
	{ value: 'term_order', label: __('Term order', 'to-search') },
	{ value: 'slug', label: __('Slug', 'to-search') },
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
	const { taxonomy, orderBy, include, exclude, label } = attributes;
	const postType = context?.query?.postType;
	const inherit = !!context?.query?.inherit;

	const { taxonomies, terms, taxonomyObject } = useSelect(
		(select) => {
			const all = select(coreStore).getTaxonomies({ per_page: -1 }) || [];
			const usable = all.filter(
				(tax) =>
					tax.visibility?.publicly_queryable &&
					(inherit ||
						!postType ||
						(tax.types || []).includes(postType))
			);
			return {
				taxonomies: usable,
				taxonomyObject: all.find((tax) => tax.slug === taxonomy),
				terms: taxonomy
					? select(coreStore).getEntityRecords('taxonomy', taxonomy, {
							per_page: 100,
							hide_empty: true,
							orderby: 'name',
							context: 'view',
						}) || []
					: [],
			};
		},
		[taxonomy, postType, inherit]
	);

	const blockProps = useBlockProps({
		className: `to-search-filter to-search-filter--${attributes.displayType}`,
	});

	const termName = (id) => {
		const term = terms.find((item) => item.id === id);
		return term ? decodeEntities(term.name) : String(id);
	};
	const termId = (name) => {
		const term = terms.find((item) => decodeEntities(item.name) === name);
		return term ? term.id : null;
	};
	const termNames = terms.map((term) => decodeEntities(term.name));

	const previewItems = terms
		.filter(
			(term) =>
				(!include.length || include.includes(term.id)) &&
				!exclude.includes(term.id)
		)
		.map((term) => decodeEntities(term.name));

	const restBase = taxonomyObject?.rest_base || taxonomy;

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Filter', 'to-search')}>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('Taxonomy', 'to-search')}
						value={taxonomy}
						options={[
							{
								value: '',
								label: __('Select a taxonomy', 'to-search'),
							},
							...taxonomies.map((tax) => ({
								value: tax.slug,
								label: `${decodeEntities(tax.name)} (${tax.slug})`,
							})),
						]}
						onChange={(value) =>
							setAttributes({
								taxonomy: value,
								include: [],
								exclude: [],
							})
						}
					/>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('Order options by', 'to-search')}
						value={orderBy}
						options={ORDER_OPTIONS}
						onChange={(value) => setAttributes({ orderBy: value })}
					/>
					{taxonomy && (
						<>
							<FormTokenField
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={__('Only show these terms', 'to-search')}
								value={include.map(termName)}
								suggestions={termNames}
								onChange={(names) =>
									setAttributes({
										include: names
											.map(termId)
											.filter(Boolean),
									})
								}
							/>
							<FormTokenField
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={__('Hide these terms', 'to-search')}
								value={exclude.map(termName)}
								suggestions={termNames}
								onChange={(names) =>
									setAttributes({
										exclude: names
											.map(termId)
											.filter(Boolean),
									})
								}
							/>
						</>
					)}
				</PanelBody>
				<DisplayPanel
					attributes={attributes}
					setAttributes={setAttributes}
				/>
			</InspectorControls>
			<div {...blockProps}>
				{!taxonomy ? (
					<Placeholder
						icon="filter"
						label={__('Taxonomy Filter', 'to-search')}
						instructions={chooseText(__('a taxonomy', 'to-search'))}
					/>
				) : (
					<FilterPreview
						attributes={attributes}
						label={
							label ||
							decodeEntities(
								taxonomyObject?.labels?.singular_name ||
									taxonomyObject?.name ||
									restBase
							)
						}
						allText={decodeEntities(
							taxonomyObject?.labels?.all_items ||
								__('All', 'to-search')
						)}
						items={previewItems}
					/>
				)}
			</div>
		</>
	);
}
