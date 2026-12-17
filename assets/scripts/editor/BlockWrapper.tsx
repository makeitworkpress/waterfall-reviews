/**
 * BlockWrapper - Wraps block content with the WordPress block props, as in WP Components.
 * This enables the block supports (such as spacing and alignment) in the editor.
 */
const { useBlockProps } = wp.blockEditor;

interface BlockWrapperProps {
    children: JSX.Element | JSX.Element[];
    className?: string;
}

export default function BlockWrapper({ children, className = '' }: BlockWrapperProps) {
    const blockProps = useBlockProps({
        className: className ? `wfr-block-wrapper ${className}` : 'wfr-block-wrapper',
    });

    return <div {...blockProps}>{children}</div>;
}
