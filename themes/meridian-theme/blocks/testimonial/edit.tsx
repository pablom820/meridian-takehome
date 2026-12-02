import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import type { BlockEditProps } from '@wordpress/blocks';
import { ComboboxControl, PanelBody, Placeholder, Spinner } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

/**
 * Shape of a testimonial REST record (edit context), limited to the fields used.
 */
interface TestimonialRecord {
	id: number;
	title: { raw?: string; rendered: string };
	content: { raw?: string; rendered: string };
	meta?: {
		meridian_testimonial_role?: string;
		meridian_testimonial_company?: string;
	};
}

interface TestimonialPreviewProps {
	quote: string;
	name: string;
	details: string[];
}

/**
 * Reduce stored content to plain text, as the server render does. DOMParser
 * documents never run scripts or load resources, so this is safe for any input.
 *
 * @param html Content markup.
 * @returns The text content.
 */
const toPlainText = (html: string): string =>
	(new window.DOMParser().parseFromString(html, 'text/html').body.textContent ?? '').trim();

/**
 * Map a testimonial record to preview props, applying the same rules as
 * markup.php: plain-text quote, the name, and only the attribution parts present.
 *
 * @param record The testimonial record.
 * @returns Preview props.
 */
const toPreviewProps = (record: TestimonialRecord): TestimonialPreviewProps => ({
	quote: toPlainText(record.content.raw ?? record.content.rendered),
	name: decodeEntities(record.title.raw ?? record.title.rendered).trim(),
	details: [record.meta?.meridian_testimonial_role, record.meta?.meridian_testimonial_company]
		.map((value) => (value ?? '').trim())
		.filter(Boolean),
});

/*
 * Editor preview of a testimonial. Mirrors the markup and class names rendered
 * by markup.php so the block styles apply to both.
 */
const TestimonialPreview = ({ quote, name, details }: TestimonialPreviewProps) => (
	<figure className="meridian-testimonial">
		<blockquote className="meridian-testimonial__quote">
			<p>{quote}</p>
		</blockquote>
		<figcaption className="meridian-testimonial__attribution">
			<span className="meridian-testimonial__name">{name}</span>
			{details.length ? (
				<span className="meridian-testimonial__details">{details.join(' · ')}</span>
			) : null}
		</figcaption>
	</figure>
);

export const BlockEdit = ({
	attributes,
	setAttributes,
}: BlockEditProps<Record<string, unknown>>) => {
	const postId = Number(attributes.postId) || 0;
	const blockProps = useBlockProps();

	const testimonials = useSelect(
		(select) =>
			(select('core') as any).getEntityRecords('postType', 'testimonial', {
				per_page: -1,
				status: 'publish',
				orderby: 'title',
				order: 'asc',
			}) as TestimonialRecord[] | null,
		[],
	);

	// Only testimonials the front end can show (published, with a quote and a name).
	const choices = (testimonials ?? [])
		.map((record) => ({ id: record.id, ...toPreviewProps(record) }))
		.filter((choice) => choice.quote && choice.name);

	const options = choices.map((choice) => ({
		value: String(choice.id),
		label: choice.details.length
			? `${choice.name} — ${choice.details.join(' · ')}`
			: choice.name,
	}));

	const selected = choices.find((choice) => choice.id === postId);

	const controls = (
		<InspectorControls>
			<PanelBody title={__('Testimonial', 'meridian-theme')}>
				<ComboboxControl
					label={__('Choose a testimonial', 'meridian-theme')}
					value={selected ? String(postId) : ''}
					options={options}
					onChange={(value) => setAttributes({ postId: value ? Number(value) : 0 })}
				/>
			</PanelBody>
		</InspectorControls>
	);

	let body;

	if (testimonials === null) {
		body = (
			<Placeholder icon="format-quote" label={__('Testimonial', 'meridian-theme')}>
				<Spinner />
			</Placeholder>
		);
	} else if (selected) {
		body = <TestimonialPreview {...selected} />;
	} else {
		let instructions: string = __(
			'Choose a testimonial to display in the block settings.',
			'meridian-theme',
		);

		if (postId) {
			instructions = __(
				'The chosen testimonial is no longer published, so nothing is shown on the site. Choose another in the block settings.',
				'meridian-theme',
			);
		} else if (!choices.length) {
			instructions = __('No testimonials have been published yet.', 'meridian-theme');
		}

		body = (
			<Placeholder
				icon="format-quote"
				label={__('Testimonial', 'meridian-theme')}
				instructions={instructions}
			/>
		);
	}

	return (
		<>
			{controls}
			<div {...blockProps}>{body}</div>
		</>
	);
};
