/**
 * Sort block editor.
 */
import { __, sprintf } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	CheckboxControl,
	Button,
	Flex,
	FlexItem,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

/**
 * Edit component.
 *
 * @param {Object}   props               Props.
 * @param {Object}   props.attributes    Attributes.
 * @param {Function} props.setAttributes Setter.
 * @return {Element} Element.
 */
export default function Edit({ attributes, setAttributes }) {
	const { label, options } = attributes;
	const [registry, setRegistry] = useState([]);

	useEffect(() => {
		apiFetch({ path: '/to-search/v1/sort-options' })
			.then(setRegistry)
			.catch(() => setRegistry([]));
	}, []);

	const defaultLabel = (key) =>
		registry.find((item) => item.key === key)?.label || key;

	const isOn = (key) => options.some((item) => item.key === key);

	const toggle = (key, on) =>
		setAttributes({
			options: on
				? [...options, { key, label: '' }]
				: options.filter((item) => item.key !== key),
		});

	const update = (key, value) =>
		setAttributes({
			options: options.map((item) =>
				item.key === key ? { ...item, label: value } : item
			),
		});

	const move = (index, delta) => {
		const next = [...options];
		const [item] = next.splice(index, 1);
		next.splice(index + delta, 0, item);
		setAttributes({ options: next });
	};

	const blockProps = useBlockProps({ className: 'to-search-sort' });

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Sort', 'to-search')}>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={__('Placeholder text', 'to-search')}
						help={__(
							'Shown as the first option, and read as the label by screen readers.',
							'to-search'
						)}
						value={label}
						onChange={(value) => setAttributes({ label: value })}
					/>
				</PanelBody>
				<PanelBody title={__('Options', 'to-search')}>
					{registry.map((item) => (
						<CheckboxControl
							__nextHasNoMarginBottom
							key={item.key}
							label={item.label}
							checked={isOn(item.key)}
							onChange={(on) => toggle(item.key, on)}
						/>
					))}
				</PanelBody>
				<PanelBody title={__('Option labels and order', 'to-search')}>
					{options.map((item, index) => (
						<Flex key={item.key} align="flex-end">
							<FlexItem isBlock>
								<TextControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={defaultLabel(item.key)}
									placeholder={defaultLabel(item.key)}
									value={item.label}
									onChange={(value) =>
										update(item.key, value)
									}
								/>
							</FlexItem>
							<FlexItem>
								<Button
									icon="arrow-up-alt2"
									label={sprintf(
										/* translators: %s: option label. */
										__('Move %s up', 'to-search'),
										defaultLabel(item.key)
									)}
									disabled={0 === index}
									onClick={() => move(index, -1)}
								/>
								<Button
									icon="arrow-down-alt2"
									label={sprintf(
										/* translators: %s: option label. */
										__('Move %s down', 'to-search'),
										defaultLabel(item.key)
									)}
									disabled={options.length - 1 === index}
									onClick={() => move(index, 1)}
								/>
							</FlexItem>
						</Flex>
					))}
				</PanelBody>
			</InspectorControls>
			<div {...blockProps}>
				<select className="to-search-filter__select" disabled>
					<option>{label}</option>
					{options.map((item) => (
						<option key={item.key}>
							{item.label || defaultLabel(item.key)}
						</option>
					))}
				</select>
			</div>
		</>
	);
}
