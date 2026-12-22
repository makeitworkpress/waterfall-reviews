/**
 * Review Summary Block Editor
 * Attributes match Summary::get_atts()
 */
import { BlockWrapper, Preview, ReviewSelect } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, TextControl, ToggleControl } = wp.components;

interface SummaryAttributes {
    id: number;
    summary: boolean;
    details: boolean;
    advantages_title: string;
    disadvantages_title: string;
    /** Deprecated: structured data is added as JSON-LD to single reviews. */
    schema: boolean;
}

interface EditProps {
    attributes: SummaryAttributes;
    setAttributes: (attributes: Partial<SummaryAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { id, summary, details, advantages_title, disadvantages_title } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Summary Settings', 'wfr')} initialOpen={true}>
                    <ReviewSelect value={id} onChange={(value) => setAttributes({ id: value })} />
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
                </PanelBody>
            </InspectorControls>

            <Preview block="wfr/summary" attributes={attributes as any} title={__('Review Summary', 'wfr')} icon="editor-ul" />
        </BlockWrapper>
    );
}
