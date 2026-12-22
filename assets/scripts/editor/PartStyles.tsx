/**
 * PartStyles - Styles for parts of a block, such as the color of the rating or the background of a button.
 *
 * Shown under Styles in the block settings. The parts of each block are defined by Component::get_parts() and localized
 * by Blocks::localize_editor_data(). Each value is stored in the styles attribute, and set on the block as the css custom
 * property --wfr-{part}. Colors and backgrounds use the palette and gradients of the theme, sizes the font sizes of the theme.
 */
import { blockData } from './data';

const { __ } = wp.i18n;
const { BaseControl, FontSizePicker } = wp.components;
const ToolsPanel = wp.components.ToolsPanel || wp.components.__experimentalToolsPanel;
const ToolsPanelItem = wp.components.ToolsPanelItem || wp.components.__experimentalToolsPanelItem;
const { useSelect, useDispatch } = wp.data;
const blockEditor = wp.blockEditor;
const { InspectorControls, useBlockEditContext } = blockEditor;
const ColorDropdown = blockEditor.ColorGradientSettingsDropdown || blockEditor.__experimentalColorGradientSettingsDropdown;
const useColorsAndGradients = blockEditor.useMultipleOriginColorsAndGradients || blockEditor.__experimentalUseMultipleOriginColorsAndGradients;
const useSettings = blockEditor.useSettings || ((path: string) => [blockEditor.useSetting(path)]);

export default function PartStyles() {
    const { name, clientId } = useBlockEditContext();
    const parts = (blockData('parts') as unknown as Record<string, Record<string, { label: string; type: string }>>)[String(name).replace('wfr/', '')];
    const styles = useSelect((select: any) => (select('core/block-editor').getBlockAttributes(clientId) || {}).styles, [clientId]) || {};
    const { updateBlockAttributes } = useDispatch('core/block-editor');
    const colors = useColorsAndGradients ? useColorsAndGradients() : {};
    const [fontSizes] = useSettings('typography.fontSizes');

    if (!parts || !Object.keys(parts).length) {
        return null;
    }

    const setStyle = (part: string, value?: string) => {
        const updated = { ...styles };

        if (value) {
            updated[part] = value;
        } else {
            delete updated[part];
        }

        updateBlockAttributes(clientId, { styles: updated });
    };

    const entries = Object.entries(parts);
    const isGradient = (value: string) => value.indexOf('gradient(') !== -1;

    // Colors and backgrounds are dropdowns with the palette and gradients of the theme, as in the style settings of WordPress
    const colorSettings = entries
        .filter(([, { type }]) => type !== 'font-size')
        .map(([part, { label, type }]) => {
            const value = styles[part] || '';

            return {
                label,
                colorValue: isGradient(value) ? undefined : value || undefined,
                gradientValue: type === 'background' && isGradient(value) ? value : undefined,
                onColorChange: (color?: string) => setStyle(part, color),
                onGradientChange: type === 'background' ? (gradient?: string) => setStyle(part, gradient) : undefined,
                hasValue: () => !!styles[part],
                onDeselect: () => setStyle(part, ''),
                resetAllFilter: (attributes: Record<string, any>) => attributes,
                isShownByDefault: true,
                clearable: true,
            };
        });

    return (
        <InspectorControls group="styles">
            <ToolsPanel
                label={__('Part Styles', 'wfr')}
                panelId={clientId}
                resetAll={() => updateBlockAttributes(clientId, { styles: {} })}
            >
                {colorSettings.length > 0 && ColorDropdown && (
                    <ColorDropdown
                        settings={colorSettings}
                        panelId={clientId}
                        colors={colors.colors}
                        gradients={colors.gradients}
                        disableCustomColors={false}
                        disableCustomGradients={false}
                        __experimentalIsRenderedInSidebar
                    />
                )}
                {entries
                    .filter(([, { type }]) => type === 'font-size')
                    .map(([part, { label }]) => (
                        <ToolsPanelItem
                            key={part}
                            label={label}
                            panelId={clientId}
                            hasValue={() => !!styles[part]}
                            onDeselect={() => setStyle(part, '')}
                            isShownByDefault
                        >
                            <BaseControl label={label} __nextHasNoMarginBottom>
                                <FontSizePicker
                                    fontSizes={fontSizes || []}
                                    value={styles[part] || undefined}
                                    onChange={(size?: string | number) => setStyle(part, size ? String(size) : '')}
                                    withReset={false}
                                    __next40pxDefaultSize
                                />
                            </BaseControl>
                        </ToolsPanelItem>
                    ))}
            </ToolsPanel>
        </InspectorControls>
    );
}
