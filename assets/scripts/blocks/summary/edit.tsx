/**
 * Review Summary Block Editor
 * Attributes match Summary::get_atts()
 */
import { BlockWrapper, Preview } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, TextControl, ToggleControl, __experimentalNumberControl: NumberControl } = wp.components;

interface SummaryAttributes {
    id: number;
    summary: boolean;
    details: boolean;
    advantages_title: string;
    disadvantages_title: string;
    schema: boolean;
}

interface EditProps {
    attributes: SummaryAttributes;
    setAttributes: (attributes: Partial<SummaryAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { id, summary, details, advantages_title, disadvantages_title, schema } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Summary Settings', 'wfr')} initialOpen={true}>
                    <NumberControl
                        label={__('Review ID', 'wfr')}
                        help={__('Leave empty or 0 to use the current review.', 'wfr')}
                        min={0}
                        value={id || ''}
                        onChange={(value: string) => setAttributes({ id: parseInt(value, 10) || 0 })}
                    />
                    <ToggleControl
                        label={__('Show Summary', 'wfr')}
                        checked={summary}
                        onChange={(value: boolean) => setAttributes({ summary: value })}
                    />
                    <ToggleControl
                        label={__('Show Advantages and Disadvantages', 'wfr')}
                        checked={details}
                        onChange={(value: boolean) => setAttributes({ details: value })}
                    />
                    {details && (
                        <>
                            <TextControl
                                label={__('Advantages Title', 'wfr')}
                                help={__('Leave empty to use the title from the customizer.', 'wfr')}
                                value={advantages_title}
                                onChange={(value: string) => setAttributes({ advantages_title: value })}
                            />
                            <TextControl
                                label={__('Disadvantages Title', 'wfr')}
                                help={__('Leave empty to use the title from the customizer.', 'wfr')}
                                value={disadvantages_title}
                                onChange={(value: string) => setAttributes({ disadvantages_title: value })}
                            />
                        </>
                    )}
                    <ToggleControl
                        label={__('Add Schema.org Markup', 'wfr')}
                        help={__('Only enable this if the review template does not add review markup already.', 'wfr')}
                        checked={schema}
                        onChange={(value: boolean) => setAttributes({ schema: value })}
                    />
                </PanelBody>
            </InspectorControls>

            <Preview block="wfr/summary" attributes={attributes as any} title={__('Review Summary', 'wfr')} icon="editor-ul" />
        </BlockWrapper>
    );
}
