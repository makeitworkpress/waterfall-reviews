/**
 * Review Charts Block Editor
 * Attributes match Charts::get_atts()
 */
import { BlockWrapper, EntitySelect, Preview, TokenSelect, blockData } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, SelectControl, TextControl, ToggleControl } = wp.components;

interface ChartsAttributes {
    categories: number[];
    tags: number[];
    include: number[];
    groups: string[];
    meta: string;
    form: boolean;
    label: string;
    select: string;
    weight: boolean;
    normal: string;
    weighted: string;
    id: string;
}

interface EditProps {
    attributes: ChartsAttributes;
    setAttributes: (attributes: Partial<ChartsAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { categories, tags, include, groups, meta, form, label, select, weight, normal, weighted, id } = attributes;
    const chartGroups = blockData('chartGroups');

    // The data that can be loaded by default, grouped by their group
    const metaOptions = [
        { value: '', label: __('None (only show the selector)', 'wfr') },
        ...chartGroups.flatMap((group) =>
            group.options.map((option) => ({ value: option.value, label: `${group.label}: ${option.label}` })),
        ),
    ];

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Chart Data', 'wfr')} initialOpen={true}>
                    <SelectControl
                        label={__('Load Data by Default', 'wfr')}
                        value={meta}
                        options={metaOptions}
                        onChange={(value: string) => setAttributes({ meta: value })}
                    />
                    <ToggleControl
                        label={__('Allow Price Weighted Values', 'wfr')}
                        help={__('Shows buttons to switch to values weighted by price, for data that supports this.', 'wfr')}
                        checked={weight}
                        onChange={(value: boolean) => setAttributes({ weight: value })}
                    />
                    {weight && (
                        <>
                            <TextControl
                                label={__('Normal Values Button', 'wfr')}
                                value={normal}
                                onChange={(value: string) => setAttributes({ normal: value })}
                            />
                            <TextControl
                                label={__('Weighted Values Button', 'wfr')}
                                value={weighted}
                                onChange={(value: string) => setAttributes({ weighted: value })}
                            />
                        </>
                    )}
                </PanelBody>
                <PanelBody title={__('Data Selector', 'wfr')} initialOpen={false}>
                    <ToggleControl
                        label={__('Show Data Selector', 'wfr')}
                        checked={form}
                        onChange={(value: boolean) => setAttributes({ form: value })}
                    />
                    {form && (
                        <>
                            <TextControl
                                label={__('Selector Label', 'wfr')}
                                help={__('Leave empty to use the default label.', 'wfr')}
                                value={label}
                                onChange={(value: string) => setAttributes({ label: value })}
                            />
                            <TextControl
                                label={__('Default Option Label', 'wfr')}
                                value={select}
                                onChange={(value: string) => setAttributes({ select: value })}
                            />
                            <TokenSelect
                                label={__('Limit to Groups', 'wfr')}
                                help={__('Leave empty to show all groups of data.', 'wfr')}
                                options={chartGroups.map((group) => ({ value: group.value.replace('_attributes', ''), label: group.label }))}
                                value={groups}
                                onChange={(value) => setAttributes({ groups: value })}
                            />
                        </>
                    )}
                </PanelBody>
                <PanelBody title={__('Reviews', 'wfr')} initialOpen={false}>
                    <EntitySelect
                        label={__('Only Include These Reviews', 'wfr')}
                        kind="postType"
                        name="reviews"
                        value={include}
                        onChange={(value) => setAttributes({ include: value })}
                    />
                    <EntitySelect
                        label={__('Review Categories', 'wfr')}
                        kind="taxonomy"
                        name="reviews_category"
                        value={categories}
                        onChange={(value) => setAttributes({ categories: value })}
                    />
                    <EntitySelect
                        label={__('Review Tags', 'wfr')}
                        kind="taxonomy"
                        name="reviews_tag"
                        value={tags}
                        onChange={(value) => setAttributes({ tags: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Advanced', 'wfr')} initialOpen={false}>
                    <TextControl
                        label={__('Chart ID', 'wfr')}
                        help={__('Optional unique id, only letters, numbers and underscores. Generated if empty.', 'wfr')}
                        value={id}
                        onChange={(value: string) => setAttributes({ id: value.replace(/[^A-Za-z0-9_]/g, '') })}
                    />
                </PanelBody>
            </InspectorControls>

            <Preview
                block="wfr/charts"
                attributes={attributes as any}
                title={__('Review Charts', 'wfr')}
                icon="chart-bar"
                empty={__('The chart is drawn on the front-end.', 'wfr')}
            />
        </BlockWrapper>
    );
}
