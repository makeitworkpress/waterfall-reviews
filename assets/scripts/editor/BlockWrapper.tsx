/**
 * BlockWrapper - Wraps block content with the WordPress block props, as in WP Components.
 * This enables the block supports (such as spacing and alignment) in the editor.
 */
/**
 * The Part Styles panel of WP Components (window.wpcEditor.PartStyles), which shows the parts of the block that are added to
 * window.wpcParts by Views\Blocks. Not shown with older versions of the Waterfall theme, which do not have the panel.
 */
function PartStyles() {
    const Panel = (window as any).wpcEditor?.PartStyles;

    return Panel ? <Panel /> : null;
}

const { useBlockProps } = wp.blockEditor;

interface BlockWrapperProps {
    children: JSX.Element | JSX.Element[];
    className?: string;
}

export default function BlockWrapper({ children, className = '' }: BlockWrapperProps) {
    const blockProps = useBlockProps({
        className: className ? `wfr-block-wrapper ${className}` : 'wfr-block-wrapper',
    });

    // The styles of the parts of the block, if it has any
    return <div {...blockProps}>{children}<PartStyles /></div>;
}
