/**
 * Converts the style attribute of blocks saved before it was renamed to display_style.
 * The style attribute of blocks holds the block supports of WordPress, such as colors and spacing.
 */
const { useEffect } = wp.element;

export function useDisplayStyle(attributes: Record<string, any>, setAttributes: (attributes: Record<string, any>) => void) {
    useEffect(() => {
        if (typeof attributes.style === 'string') {
            setAttributes({ display_style: attributes.style, style: undefined });
        }
    }, []);
}
