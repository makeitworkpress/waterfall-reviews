/**
 * Review Tables Block Editor
 * Attributes match Tables::get_atts()
 */
import { BlockWrapper, EntitySelect, Preview, TokenSelect, blockData } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, SelectControl, TextControl, ToggleControl } = wp.components;

interface TablesAttributes {
    reviews: number[];
    categories: number[];
    tags: number[];
    groups: string[];
    properties: string[];
    attributes: string[];
    form: boolean;
    label: string;
    load: boolean;
    price: boolean;
    price_label: string;
    title: boolean;
    view: string;
    weight: boolean;
}

interface EditProps {
    attributes: TablesAttributes;
    setAttributes: (attributes: Partial<TablesAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { reviews, categories, tags, groups, properties, form, label, load, price, price_label, title, view, weight } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Reviews', 'wfr')} initialOpen={true}>
                    <EntitySelect
                        label={__('Reviews to Display', 'wfr')}
                        help={__('Leave empty to display all reviews (from the categories and tags below).', 'wfr')}
                        kind="postType"
                        name="reviews"
                        value={reviews}
                        onChange={(value) => setAttributes({ reviews: value })}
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
                    <ToggleControl
                        label={__('Let Visitors Select Reviews', 'wfr')}
                        help={__('Shows a form to select at least two reviews to compare.', 'wfr')}
                        checked={form}
                        onChange={(value: boolean) => setAttributes({ form: value })}
                    />
                    {form && (
                        <TextControl
                            label={__('Selection Label', 'wfr')}
                            help={__('Leave empty to use the default label.', 'wfr')}
                            value={label}
                            onChange={(value: string) => setAttributes({ label: value })}
                        />
                    )}
                    <ToggleControl
                        label={__('Load the Table Directly', 'wfr')}
                        help={__('If disabled, the table is only loaded after visitors select reviews.', 'wfr')}
                        checked={load}
                        onChange={(value: boolean) => setAttributes({ load: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Table Contents', 'wfr')} initialOpen={false}>
                    <SelectControl
                        label={__('Display', 'wfr')}
                        value={view}
                        options={[
                            { value: 'table', label: __('Complete Table', 'wfr') },
                            { value: 'tabs', label: __('Tabs per Group', 'wfr') },
                        ]}
                        onChange={(value: string) => setAttributes({ view: value })}
                    />
                    <TokenSelect
                        label={__('Limit to Groups', 'wfr')}
                        help={__('Leave empty to show all groups.', 'wfr')}
                        options={blockData('tableGroups')}
                        value={groups}
                        onChange={(value) => setAttributes({ groups: value })}
                    />
                    <TokenSelect
                        label={__('Limit to Properties', 'wfr')}
                        help={__('Leave empty to show all properties.', 'wfr')}
                        options={blockData('properties')}
                        value={properties}
                        onChange={(value) => setAttributes({ properties: value })}
                    />
                    <TokenSelect
                        label={__('Limit to Criteria Attributes', 'wfr')}
                        help={__('Leave empty to show all attributes.', 'wfr')}
                        options={blockData('attributes')}
                        value={attributes.attributes}
                        onChange={(value) => setAttributes({ attributes: value })}
                    />
                    <ToggleControl
                        label={__('Show Review Titles', 'wfr')}
                        checked={title}
                        onChange={(value: boolean) => setAttributes({ title: value })}
                    />
                    <ToggleControl
                        label={__('Show Price Weighted Values', 'wfr')}
                        checked={weight}
                        onChange={(value: boolean) => setAttributes({ weight: value })}
                    />
                    <ToggleControl
                        label={__('Show Price Buttons', 'wfr')}
                        checked={price}
                        onChange={(value: boolean) => setAttributes({ price: value })}
                    />
                    {price && (
                        <TextControl
                            label={__('Price Button Label', 'wfr')}
                            help={__('Leave empty to use the default label.', 'wfr')}
                            value={price_label}
                            onChange={(value: string) => setAttributes({ price_label: value })}
                        />
                    )}
                </PanelBody>
            </InspectorControls>

            <Preview block="wfr/tables" attributes={attributes as any} title={__('Review Tables', 'wfr')} icon="editor-table" />
        </BlockWrapper>
    );
}
