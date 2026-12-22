/**
 * Review Rating Block Editor
 * Attributes match Rating::get_atts()
 */
import { BlockWrapper, Preview, ReviewSelect, TokenSelect, blockData, useDisplayStyle } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, SelectControl, TextControl, ToggleControl } = wp.components;

interface RatingAttributes {
    id: number;
    source: string[];
    criteria: string[];
    names: boolean;
    display_style: string;
    /** Deprecated: structured data is added as JSON-LD to single reviews. */
    schema: string;
    nothing: string;
}

interface EditProps {
    attributes: RatingAttributes;
    setAttributes: (attributes: Partial<RatingAttributes>) => void;
}

const SOURCES = [
    { value: 'overall', label: __('Overall Rating', 'wfr') },
    { value: 'users', label: __('Visitors Rating', 'wfr') },
    { value: 'criteria', label: __('Criteria Ratings', 'wfr') },
];

const STYLES = [
    { value: '', label: __('Default (Theme Settings)', 'wfr') },
    { value: 'stars', label: __('Stars', 'wfr') },
    { value: 'bars', label: __('Bars', 'wfr') },
    { value: 'circles', label: __('Circles', 'wfr') },
    { value: 'numbers', label: __('Numbers', 'wfr') },
    { value: 'smileys', label: __('Smileys', 'wfr') },
    { value: 'percentages', label: __('Percentages', 'wfr') },
];

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { id, source, criteria, names, display_style, nothing } = attributes;

    // Blocks saved before the style was renamed to display_style
    useDisplayStyle(attributes, setAttributes);

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Rating Settings', 'wfr')} initialOpen={true}>
                    <ReviewSelect value={id} onChange={(value) => setAttributes({ id: value })} />
                    <TokenSelect
                        label={__('Ratings to Show', 'wfr')}
                        options={SOURCES}
                        value={source}
                        onChange={(value) => setAttributes({ source: value })}
                    />
                    {source.includes('criteria') && (
                        <TokenSelect
                            label={__('Limit to Criteria', 'wfr')}
                            help={__('Leave empty to show all criteria.', 'wfr')}
                            options={blockData('criteria')}
                            value={criteria}
                            onChange={(value) => setAttributes({ criteria: value })}
                        />
                    )}
                    <SelectControl
                        label={__('Rating Style', 'wfr')}
                        value={display_style}
                        options={STYLES}
                        onChange={(value: string) => setAttributes({ display_style: value })}
                    />
                    <ToggleControl
                        label={__('Show Rating Names', 'wfr')}
                        checked={names}
                        onChange={(value: boolean) => setAttributes({ names: value })}
                    />
                    <TextControl
                        label={__('Text if no Ratings are Found', 'wfr')}
                        help={__('Leave empty to use the default text.', 'wfr')}
                        value={nothing}
                        onChange={(value: string) => setAttributes({ nothing: value })}
                    />
                </PanelBody>
            </InspectorControls>

            <Preview block="wfr/rating" attributes={attributes as any} title={__('Review Rating', 'wfr')} icon="star-half" />
        </BlockWrapper>
    );
}
