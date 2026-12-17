/**
 * Reviews Filter Block Editor
 * Attributes match Filter::get_atts()
 */
import { BlockWrapper, Preview } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, SelectControl, TextControl, ToggleControl } = wp.components;
const { useSelect } = wp.data;
const { decodeEntities } = wp.htmlEntities;

interface FilterAttributes {
    category: number;
    target: string;
    instant: boolean;
    label: string;
    price: boolean;
    price_label: string;
    rating: boolean;
    rating_label: string;
    search: boolean;
    search_label: string;
    search_placeholder: string;
    sort: boolean;
    sort_label: string;
    taxonomy: boolean;
    taxonomy_label: string;
}

type ToggleKey = 'search' | 'sort' | 'price' | 'rating' | 'taxonomy';
type LabelKey = 'search_label' | 'sort_label' | 'price_label' | 'rating_label' | 'taxonomy_label';

interface EditProps {
    attributes: FilterAttributes;
    setAttributes: (attributes: Partial<FilterAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { category, target, instant, label, search_placeholder } = attributes;

    const categories: Array<{ id: number; name: string }> =
        useSelect(
            (select: any) =>
                select('core').getEntityRecords('taxonomy', 'reviews_category', { per_page: 100, hide_empty: false, _fields: 'id,name' }),
            [],
        ) ?? [];

    const fields: Array<{ toggle: ToggleKey; label: LabelKey; title: string }> = [
        { toggle: 'search', label: 'search_label', title: __('Search Field', 'wfr') },
        { toggle: 'sort', label: 'sort_label', title: __('Sorting Field', 'wfr') },
        { toggle: 'price', label: 'price_label', title: __('Price Field', 'wfr') },
        { toggle: 'rating', label: 'rating_label', title: __('Rating Field', 'wfr') },
        { toggle: 'taxonomy', label: 'taxonomy_label', title: __('Category Field', 'wfr') },
    ];

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Filter Settings', 'wfr')} initialOpen={true}>
                    <TextControl
                        label={__('Reviews Target ID', 'wfr')}
                        help={__('The filter updates the Reviews block with the same Target ID on this page.', 'wfr')}
                        value={target}
                        onChange={(value: string) => setAttributes({ target: value })}
                    />
                    <SelectControl
                        label={__('Only Filter Within Category', 'wfr')}
                        value={String(category)}
                        options={[
                            { value: '0', label: __('All categories', 'wfr') },
                            ...categories.map((term) => ({ value: String(term.id), label: decodeEntities(term.name) })),
                        ]}
                        onChange={(value: string) => setAttributes({ category: parseInt(value, 10) || 0 })}
                    />
                    <ToggleControl
                        label={__('Instant Filtering', 'wfr')}
                        help={__('Filters as soon as a field changes, without a filter button.', 'wfr')}
                        checked={instant}
                        onChange={(value: boolean) => setAttributes({ instant: value })}
                    />
                    {!instant && (
                        <TextControl
                            label={__('Filter Button Label', 'wfr')}
                            value={label}
                            onChange={(value: string) => setAttributes({ label: value })}
                        />
                    )}
                </PanelBody>
                <PanelBody title={__('Filter Fields', 'wfr')} initialOpen={false}>
                    {fields.map((field) => (
                        <div key={field.toggle}>
                            <ToggleControl
                                label={field.title}
                                checked={attributes[field.toggle]}
                                onChange={(value: boolean) => setAttributes({ [field.toggle]: value } as Partial<FilterAttributes>)}
                            />
                            {attributes[field.toggle] && (
                                <TextControl
                                    label={__('Label', 'wfr')}
                                    help={__('Leave empty to use the default label.', 'wfr')}
                                    value={attributes[field.label]}
                                    onChange={(value: string) => setAttributes({ [field.label]: value } as Partial<FilterAttributes>)}
                                />
                            )}
                            {field.toggle === 'search' && attributes.search && (
                                <TextControl
                                    label={__('Placeholder', 'wfr')}
                                    value={search_placeholder}
                                    onChange={(value: string) => setAttributes({ search_placeholder: value })}
                                />
                            )}
                        </div>
                    ))}
                </PanelBody>
            </InspectorControls>

            <Preview block="wfr/filter" attributes={attributes as any} title={__('Reviews Filter', 'wfr')} icon="filter" />
        </BlockWrapper>
    );
}
