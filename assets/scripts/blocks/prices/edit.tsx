/**
 * Review Prices Block Editor
 * Attributes match Prices::get_atts()
 */
import { BlockWrapper, Preview, ReviewSelect } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, TextControl, ToggleControl } = wp.components;

interface PricesAttributes {
    id: number;
    best: boolean;
    button: boolean;
    button_label: string;
    names: boolean;
    single: boolean;
    /** Deprecated: structured data is added as JSON-LD to single reviews. */
    schema: boolean;
}

interface EditProps {
    attributes: PricesAttributes;
    setAttributes: (attributes: Partial<PricesAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
    const { id, best, button, button_label, names, single } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Prices Settings', 'wfr')} initialOpen={true}>
                    <ReviewSelect value={id} onChange={(value) => setAttributes({ id: value })} />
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
                </PanelBody>
            </InspectorControls>

            <Preview block="wfr/prices" attributes={attributes as any} title={__('Review Prices', 'wfr')} icon="money-alt" />
        </BlockWrapper>
    );
}
