import { useBlockProps } from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';

// Same indices and labels as markup.php.
const INDICES = [
	__('Dow Jones', 'meridian-theme'),
	__('S&P 500', 'meridian-theme'),
	__('Nasdaq', 'meridian-theme'),
];

/*
 * Editor preview of the market snapshot.
 *
 * Mirrors the markup and class names rendered by markup.php, with placeholder
 * values: live index levels are fetched only when the published page is viewed,
 * so the editor never calls the market-data source.
 */
export const BlockEdit = () => {
	const blockProps = useBlockProps();

	return (
		<div {...blockProps}>
			<dl className="meridian-markets__grid">
				{INDICES.map((label) => (
					<div key={label} className="meridian-markets__item">
						<dt className="meridian-markets__label">{label}</dt>
						<dd className="meridian-markets__value">—</dd>
						<dd className="meridian-markets__change">
							{__('Live on the site', 'meridian-theme')}
						</dd>
					</div>
				))}
			</dl>
			<p className="meridian-markets__note">
				{__(
					'Index levels and daily changes are fetched when the page is viewed.',
					'meridian-theme',
				)}
			</p>
		</div>
	);
};
