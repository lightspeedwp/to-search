/**
 * Editor pieces shared by the taxonomy and field filter blocks.
 */
import { __, sprintf } from '@wordpress/i18n';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	RangeControl,
} from '@wordpress/components';

export const DISPLAY_OPTIONS = [
	{ value: 'checkbox', label: __('Checkboxes (multi-select)', 'to-search') },
	{ value: 'radio', label: __('Radio buttons (single select)', 'to-search') },
	{ value: 'dropdown', label: __('Dropdown (single select)', 'to-search') },
];

/**
 * Display settings panel.
 *
 * @param {Object}   props               Props.
 * @param {Object}   props.attributes    Block attributes.
 * @param {Function} props.setAttributes Attribute setter.
 * @return {Element} Panel.
 */
export function DisplayPanel({ attributes, setAttributes }) {
	const {
		label,
		showLabel,
		displayType,
		allItemsText,
		showCount,
		hideEmpty,
		limitVisibleItems,
		visibleItemsNumber,
		expandText,
		collapseText,
		applyText,
	} = attributes;

	return (
		<PanelBody title={__('Display', 'to-search')}>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={__('Display as', 'to-search')}
				value={displayType}
				options={DISPLAY_OPTIONS}
				onChange={(value) => setAttributes({ displayType: value })}
			/>
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={__('Label', 'to-search')}
				value={label}
				onChange={(value) => setAttributes({ label: value })}
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={__('Show label', 'to-search')}
				help={__(
					'When off, the label is still read by screen readers.',
					'to-search'
				)}
				checked={showLabel}
				onChange={(value) => setAttributes({ showLabel: value })}
			/>
			{'checkbox' !== displayType && (
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={__('"All" option text', 'to-search')}
					value={allItemsText}
					onChange={(value) => setAttributes({ allItemsText: value })}
				/>
			)}
			<ToggleControl
				__nextHasNoMarginBottom
				label={__('Show counts', 'to-search')}
				checked={showCount}
				onChange={(value) => setAttributes({ showCount: value })}
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={__('Hide options with no results', 'to-search')}
				help={__(
					'When off, options with no results are shown greyed out.',
					'to-search'
				)}
				checked={hideEmpty}
				onChange={(value) => setAttributes({ hideEmpty: value })}
			/>
			{'dropdown' !== displayType && (
				<>
					<ToggleControl
						__nextHasNoMarginBottom
						label={__('Limit visible options', 'to-search')}
						checked={limitVisibleItems}
						onChange={(value) =>
							setAttributes({ limitVisibleItems: value })
						}
					/>
					{limitVisibleItems && (
						<>
							<RangeControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={__('Visible options', 'to-search')}
								min={1}
								max={30}
								value={visibleItemsNumber}
								onChange={(value) =>
									setAttributes({
										visibleItemsNumber: value,
									})
								}
							/>
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={__('"Show more" text', 'to-search')}
								help={__(
									'[number] is replaced with the number of hidden options.',
									'to-search'
								)}
								placeholder={__(
									'+ Show [number] more',
									'to-search'
								)}
								value={expandText}
								onChange={(value) =>
									setAttributes({ expandText: value })
								}
							/>
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={__('"Show less" text', 'to-search')}
								placeholder={__('- Show less', 'to-search')}
								value={collapseText}
								onChange={(value) =>
									setAttributes({ collapseText: value })
								}
							/>
						</>
					)}
				</>
			)}
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={__('"Apply" button text', 'to-search')}
				help={__(
					'Only shown when JavaScript is not available.',
					'to-search'
				)}
				placeholder={__('Apply filters', 'to-search')}
				value={applyText}
				onChange={(value) => setAttributes({ applyText: value })}
			/>
		</PanelBody>
	);
}

/**
 * Static preview of a filter in the editor canvas.
 *
 * @param {Object}   props            Props.
 * @param {Object}   props.attributes Block attributes.
 * @param {string}   props.label      Label to show.
 * @param {string}   props.allText    "All" text.
 * @param {string[]} props.items      Option labels.
 * @return {Element} Preview.
 */
export function FilterPreview({ attributes, label, allText, items }) {
	const { displayType, showLabel, showCount, limitVisibleItems } = attributes;
	const limit = limitVisibleItems ? attributes.visibleItemsNumber : 0;
	const visible = limit ? items.slice(0, limit) : items;
	const count = showCount ? ' (#)' : '';
	const allLabel = attributes.allItemsText || allText;

	if ('dropdown' === displayType) {
		return (
			<div className="to-search-filter to-search-filter--dropdown">
				{showLabel && (
					<span className="to-search-filter__label">{label}</span>
				)}
				<select className="to-search-filter__select" disabled>
					<option>{allLabel}</option>
					{items.map((item) => (
						<option key={item}>{item + count}</option>
					))}
				</select>
			</div>
		);
	}

	return (
		<fieldset className={`to-search-filter__fieldset`} disabled>
			<legend
				className={
					'to-search-filter__label' +
					(showLabel ? '' : ' screen-reader-text')
				}
			>
				{label}
			</legend>
			<ul className="to-search-filter__list">
				{'radio' === displayType && (
					<li className="to-search-filter__item">
						<input type="radio" readOnly checked />
						<span>{allLabel}</span>
					</li>
				)}
				{visible.map((item) => (
					<li className="to-search-filter__item" key={item}>
						<input
							type={
								'radio' === displayType ? 'radio' : 'checkbox'
							}
							readOnly
						/>
						<span>
							{item}
							{showCount && (
								<span className="to-search-filter__count">
									{' (#)'}
								</span>
							)}
						</span>
					</li>
				))}
			</ul>
			{limit > 0 && items.length > limit && (
				<span className="to-search-filter__more">
					{(
						attributes.expandText ||
						/* translators: [number] is replaced by a count. */
						__('+ Show [number] more', 'to-search')
					).replace('[number]', items.length - limit)}
				</span>
			)}
		</fieldset>
	);
}

/**
 * Returns a placeholder label for a filter without a chosen source.
 *
 * @param {string} what What still needs choosing.
 * @return {string} Text.
 */
export function chooseText(what) {
	/* translators: %s: what to choose, e.g. "a taxonomy". */
	return sprintf(__('Choose %s in the block settings.', 'to-search'), what);
}
