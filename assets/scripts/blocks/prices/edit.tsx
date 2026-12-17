/**
 * Review Prices Block Editor
 * Attributes match Prices::get_atts()
 */
import { BlockWrapper, Preview } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, TextControl, ToggleControl, __experimentalNumberControl: NumberControl } = wp.components;

interface PricesAttributes {
    id: number;
    best: boolean;
    button: boolean;
    button_label: string;
    names: boolean;
    single: boolean;
    schema: boolean;
}

interface EditProps {
    attributes: PricesAttributes;
    setAttributes: (attributes: Partial<PricesAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { id, best, button, button_label, names, single, schema } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Prices Settings', 'wfr')} initialOpen={true}>
                    <NumberControl
                        label={__('Review ID', 'wfr')}
                        help={__('Leave empty or 0 to use the current review.', 'wfr')}
                        min={0}
                        value={id || ''}
                        onChange={(value: string) => setAttributes({ id: parseInt(value, 10) || 0 })}
                    />
                    <ToggleControl
                        label={__('Only Show the Best Price', 'wfr')}
                        checked={single}
                        onChange={(value: boolean) => setAttributes({ single: value })}
                    />
                    <ToggleControl
                        label={__('Show Best Price on Top', 'wfr')}
                        checked={best}
                        onChange={(value: boolean) => setAttributes({ best: value })}
                    />
                    <ToggleControl
                        label={__('Show Supplier Names', 'wfr')}
                        checked={names}
                        onChange={(value: boolean) => setAttributes({ names: value })}
                    />
                    <ToggleControl
                        label={__('Show Buttons to Suppliers', 'wfr')}
                        checked={button}
                        onChange={(value: boolean) => setAttributes({ button: value })}
                    />
                    {button && (
                        <TextControl
                            label={__('Button Label', 'wfr')}
                            help={__('Leave empty to use the label from the customizer. A label set for a price itself has preference.', 'wfr')}
                            value={button_label}
                            onChange={(value: string) => setAttributes({ button_label: value })}
                        />
                    )}
                    <ToggleControl
                        label={__('Add Schema.org Markup', 'wfr')}
                        help={__('Only enable this if the review template does not add offer markup already.', 'wfr')}
                        checked={schema}
                        onChange={(value: boolean) => setAttributes({ schema: value })}
                    />
                </PanelBody>
            </InspectorControls>

            <Preview block="wfr/prices" attributes={attributes as any} title={__('Review Prices', 'wfr')} icon="money-alt" />
        </BlockWrapper>
    );
}
