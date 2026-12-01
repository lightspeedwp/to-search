/**
 * Results Count block editor.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';

const SAMPLE = { total: 30, lower: 1, upper: 12, page: 1, pages: 3 };

const TAG_OPTIONS = ['p', 'div', 'span', 'h2', 'h3', 'h4'].map((tag) => ({
	value: tag,
	label: tag,
}));

/**
 * Replaces the count tokens with sample numbers.
 *
 * @param {string} text Text with tokens.
 * @return {string} Preview text.
 */
function preview(text) {
	return Object.keys(SAMPLE).reduce(
		(out, key) => out.split(`[${key}]`).join(String(SAMPLE[key])),
		text || ''
	);
}

/**
 * Edit component.
 *
 * @param {Object}   props               Props.
 * @param {Object}   props.attributes    Attributes.
 * @param {Function} props.setAttributes Setter.
 * @return {Element} Element.
 */
export default function Edit({ attributes, setAttributes }) {
	const { singularText, pluralText, noneText, tagName } = attributes;
	const Tag = tagName || 'p';
	const blockProps = useBlockProps({ className: 'to-search-results-count' });
	const help = __(
		'Tokens: [total], [lower], [upper], [page], [pages].',
		'to-search'
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Text', 'to-search')}>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('Several results', 'to-search')}
						help={help}
						value={pluralText}
						onChange={(value) =>
							setAttributes({ pluralText: value })
						}
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('One result', 'to-search')}
						help={help}
						value={singularText}
						onChange={(value) =>
							setAttributes({ singularText: value })
						}
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('No results', 'to-search')}
						value={noneText}
						onChange={(value) => setAttributes({ noneText: value })}
					/>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('HTML element', 'to-search')}
						value={tagName}
						options={TAG_OPTIONS}
						onChange={(value) => setAttributes({ tagName: value })}
					/>
				</PanelBody>
			</InspectorControls>
			<Tag {...blockProps}>{preview(pluralText)}</Tag>
		</>
	);
}
