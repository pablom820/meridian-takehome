import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import type { BlockEditProps } from '@wordpress/blocks';
import {
	PanelBody,
	Placeholder,
	RangeControl,
	Spinner,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

import { StaffCardPreview, toStaffCardProps, type StaffRecord } from '../shared/staff-card-preview';

/**
 * Shape of a staff_department REST record (only the fields the preview uses).
 */
interface DepartmentRecord {
	id: number;
	name: string;
}

/*
 * Editor preview of the department filter.
 *
 * Mirrors the markup and class names rendered by markup.php so the block styles
 * apply to both. Items are inert here, with "All departments" shown as selected.
 */
const DepartmentFilterPreview = ({ departments }: { departments: DepartmentRecord[] }) => (
	<nav
		className="meridian-staff-filter"
		aria-label={__('Filter the team by department', 'meridian-theme')}
	>
		<ul className="meridian-staff-filter__list">
			<li className="meridian-staff-filter__item">
				<span className="meridian-staff-filter__link" aria-current="page">
					{__('All departments', 'meridian-theme')}
				</span>
			</li>
			{departments.map((department) => (
				<li key={department.id} className="meridian-staff-filter__item">
					<span className="meridian-staff-filter__link">
						{decodeEntities(department.name)}
					</span>
				</li>
			))}
		</ul>
	</nav>
);

export const BlockEdit = ({
	attributes,
	setAttributes,
}: BlockEditProps<Record<string, unknown>>) => {
	const blockProps = useBlockProps();
	const maxPosts = Number(attributes.maxPosts) || 0;
	const showDepartmentFilter = Boolean(attributes.showDepartmentFilter);

	// Same rule as the front end: only departments that have published staff.
	const departments = useSelect(
		(select) =>
			showDepartmentFilter
				? ((select('core') as any).getEntityRecords('taxonomy', 'staff_department', {
						per_page: -1,
						hide_empty: true,
						orderby: 'name',
						order: 'asc',
					}) as DepartmentRecord[] | null)
				: null,
		[showDepartmentFilter],
	);

	const staff = useSelect(
		(select) =>
			(select('core') as any).getEntityRecords('postType', 'staff_member', {
				per_page: -1,
				orderby: 'title',
				order: 'asc',
				_embed: true,
			}) as StaffRecord[] | null,
		[],
	);

	const controls = (
		<InspectorControls>
			<PanelBody title={__('Directory', 'meridian-theme')}>
				<RangeControl
					label={__('Number of staff to show', 'meridian-theme')}
					help={__(
						'0 shows everyone. A smaller number turns this into a teaser that links to the full team page.',
						'meridian-theme',
					)}
					value={maxPosts}
					onChange={(value) => setAttributes({ maxPosts: value ?? 0 })}
					min={0}
					max={12}
				/>
				<ToggleControl
					label={__('Show department filter', 'meridian-theme')}
					help={__(
						'Lets visitors narrow the list to one department. The selection is kept in the page address so it can be shared.',
						'meridian-theme',
					)}
					checked={showDepartmentFilter}
					onChange={(value) => setAttributes({ showDepartmentFilter: value })}
				/>
			</PanelBody>
		</InspectorControls>
	);

	if (staff === null) {
		return (
			<>
				{controls}
				<div {...blockProps}>
					<Placeholder icon="grid-view" label={__('Staff List', 'meridian-theme')}>
						<Spinner />
					</Placeholder>
				</div>
			</>
		);
	}

	if (staff.length === 0) {
		return (
			<>
				{controls}
				<div {...blockProps}>
					<Placeholder
						icon="grid-view"
						label={__('Staff List', 'meridian-theme')}
						instructions={__(
							'No staff members have been published yet.',
							'meridian-theme',
						)}
					/>
				</div>
			</>
		);
	}

	const visible = maxPosts > 0 ? staff.slice(0, maxPosts) : staff;

	return (
		<>
			{controls}
			<div {...blockProps}>
				{departments?.length ? <DepartmentFilterPreview departments={departments} /> : null}
				<div className="meridian-staff-list">
					{visible.map((member) => (
						<StaffCardPreview key={member.id} {...toStaffCardProps(member)} />
					))}
				</div>
			</div>
		</>
	);
};
