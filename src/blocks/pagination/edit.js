/**
 * Search Pagination block editor.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	ToggleControl,
	RangeControl,
} from '@wordpress/components';

/**
 * Edit component.
 *
 * @param {Object}   props               Props.
 * @param {Object}   props.attributes    Attributes.
 * @param {Function} props.setAttributes Setter.
 * @return {Element} Element.
 */
export default function Edit({ attributes, setAttributes }) {
	const { showPrevNext, prevText, nextText, midSize, label } = attributes;
	const blockProps = useBlockProps({ className: 'to-search-pagination' });

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Pagination', 'to-search')}>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__(
							'Page numbers either side of the current page',
							'to-search'
						)}
						min={0}
						max={5}
						value={midSize}
						onChange={(value) => setAttributes({ midSize: value })}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={__('Show previous and next links', 'to-search')}
						checked={showPrevNext}
						onChange={(value) =>
							setAttributes({ showPrevNext: value })
						}
					/>
					{showPrevNext && (
						<>
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={__('Previous link text', 'to-search')}
								value={prevText}
								onChange={(value) =>
									setAttributes({ prevText: value })
								}
							/>
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={__('Next link text', 'to-search')}
								value={nextText}
								onChange={(value) =>
									setAttributes({ nextText: value })
								}
							/>
						</>
					)}
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('Accessible label', 'to-search')}
						help={__(
							'Read by screen readers for the navigation landmark.',
							'to-search'
						)}
						value={label}
						onChange={(value) => setAttributes({ label: value })}
					/>
				</PanelBody>
			</InspectorControls>
			<nav {...blockProps} aria-label={label}>
				<span className="page-numbers current">1</span>
				<span className="page-numbers">2</span>
				<span className="page-numbers">3</span>
				{showPrevNext && (
					<span className="page-numbers next">{nextText}</span>
				)}
			</nav>
		</>
	);
}
