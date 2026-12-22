/**
 * Reviews Block Editor
 * Attributes match Reviews::get_atts()
 */
import { BlockWrapper, EntitySelect, Preview, blockData } from '../../editor';

const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, RangeControl, SelectControl, TextControl, ToggleControl } = wp.components;

interface ReviewsAttributes {
    inherit: boolean;
    number: number;
    offset: number;
    sort: string;
    categories: number[];
    tags: number[];
    include: number[];
    exclude: number[];
    pagination: boolean;
    view: string;
    grid: string;
    title: string;
    height: number;
    target: string;
    button: string;
    excerpt: boolean;
    price: boolean;
    price_button: string;
    rating: boolean;
    summary: boolean;
    image: boolean;
    featured: string;
    image_enlarge: boolean;
    image_float: string;
    image_size: string;
}

interface EditProps {
    attributes: ReviewsAttributes;
    setAttributes: (attributes: Partial<ReviewsAttributes>) => void;
}

const TITLE_TAGS = ['h2', 'h3', 'h4', 'h5'].map((tag) => ({ value: tag, label: tag.toUpperCase() }));

export default function Edit({ attributes, setAttributes }: EditProps) {
    const {
        inherit, number, offset, sort, categories, tags, include, exclude, pagination, view, grid, title, height, target,
        button, excerpt, price, price_button, rating, summary, image, featured, image_enlarge, image_float, image_size,
    } = attributes;

    return (
        <BlockWrapper>
            <InspectorControls>
                <PanelBody title={__('Query', 'wfr')} initialOpen={true}>
                    <ToggleControl
                        label={__('Use the Current Query', 'wfr')}
                        help={__('Displays the reviews of the current archive, such as a review category, with its pagination. Used by the archive templates of the site editor. The other query settings are used where there is no archive, such as in this preview.', 'wfr')}
                        checked={inherit}
                        onChange={(value: boolean) => setAttributes({ inherit: value })}
                    />
                    <RangeControl
                        label={__('Number of Reviews', 'wfr')}
                        value={number}
                        min={1}
                        max={100}
                        onChange={(value: number) => setAttributes({ number: value })}
                    />
                    <RangeControl
                        label={__('Offset', 'wfr')}
                        help={__('The number of reviews skipped at the beginning of the list.', 'wfr')}
                        value={offset}
                        min={0}
                        max={100}
                        onChange={(value: number) => setAttributes({ offset: value })}
                    />
                    <SelectControl
                        label={__('Ordering', 'wfr')}
                        value={sort}
                        options={blockData('sorts')}
                        onChange={(value: string) => setAttributes({ sort: value })}
                    />
                    <EntitySelect
                        label={__('Review Categories', 'wfr')}
                        kind="taxonomy"
                        name="reviews_category"
                        value={categories}
                        onChange={(value) => setAttributes({ categories: value })}
                    />
                    <EntitySelect
                        label={__('Review Tags', 'wfr')}
                        kind="taxonomy"
                        name="reviews_tag"
                        value={tags}
                        onChange={(value) => setAttributes({ tags: value })}
                    />
                    <EntitySelect
                        label={__('Include Reviews', 'wfr')}
                        kind="postType"
                        name="reviews"
                        value={include}
                        onChange={(value) => setAttributes({ include: value })}
                    />
                    <EntitySelect
                        label={__('Exclude Reviews', 'wfr')}
                        kind="postType"
                        name="reviews"
                        value={exclude}
                        onChange={(value) => setAttributes({ exclude: value })}
                    />
                    <ToggleControl
                        label={__('Show Pagination', 'wfr')}
                        checked={pagination}
                        onChange={(value: boolean) => setAttributes({ pagination: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Display', 'wfr')} initialOpen={false}>
                    <SelectControl
                        label={__('Display Type', 'wfr')}
                        value={view}
                        options={blockData('views')}
                        onChange={(value: string) => setAttributes({ view: value })}
                    />
                    <SelectControl
                        label={__('Grid Columns', 'wfr')}
                        value={grid}
                        options={blockData('columns')}
                        onChange={(value: string) => setAttributes({ grid: value })}
                    />
                    <SelectControl
                        label={__('Title Tag', 'wfr')}
                        value={title}
                        options={TITLE_TAGS}
                        onChange={(value: string) => setAttributes({ title: value })}
                    />
                    <RangeControl
                        label={__('Minimum Height in Pixels', 'wfr')}
                        help={__('Set to 0 for no minimum height.', 'wfr')}
                        value={height}
                        min={0}
                        max={1000}
                        onChange={(value: number) => setAttributes({ height: value })}
                    />
                    <TextControl
                        label={__('Target ID', 'wfr')}
                        help={__('A Reviews Filter block with the same Target ID filters these reviews.', 'wfr')}
                        value={target}
                        onChange={(value: string) => setAttributes({ target: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Elements', 'wfr')} initialOpen={false}>
                    <TextControl
                        label={__('Button Text', 'wfr')}
                        help={__('Button linking to the review. Leave empty to hide the button.', 'wfr')}
                        value={button}
                        onChange={(value: string) => setAttributes({ button: value })}
                    />
                    <ToggleControl
                        label={__('Show Excerpt', 'wfr')}
                        checked={excerpt}
                        onChange={(value: boolean) => setAttributes({ excerpt: value })}
                    />
                    <ToggleControl
                        label={__('Show Price', 'wfr')}
                        checked={price}
                        onChange={(value: boolean) => setAttributes({ price: value })}
                    />
                    {price && (
                        <TextControl
                            label={__('Price Button Text', 'wfr')}
                            help={__('Button linking to the first supplier. Leave empty to hide the button.', 'wfr')}
                            value={price_button}
                            onChange={(value: string) => setAttributes({ price_button: value })}
                        />
                    )}
                    <ToggleControl
                        label={__('Show Rating', 'wfr')}
                        checked={rating}
                        onChange={(value: boolean) => setAttributes({ rating: value })}
                    />
                    <ToggleControl
                        label={__('Show Summary', 'wfr')}
                        checked={summary}
                        onChange={(value: boolean) => setAttributes({ summary: value })}
                    />
                </PanelBody>
                <PanelBody title={__('Image', 'wfr')} initialOpen={false}>
                    <ToggleControl
                        label={__('Show Image', 'wfr')}
                        checked={image}
                        onChange={(value: boolean) => setAttributes({ image: value })}
                    />
                    {image && (
                        <>
                            <SelectControl
                                label={__('Image Source', 'wfr')}
                                value={featured}
                                options={[
                                    { value: 'standard', label: __('Standard Featured Image', 'wfr') },
                                    { value: 'logo', label: __('Image from Logo in Media', 'wfr') },
                                ]}
                                onChange={(value: string) => setAttributes({ featured: value })}
                            />
                            <SelectControl
                                label={__('Image Size', 'wfr')}
                                value={image_size}
                                options={blockData('imageSizes')}
                                onChange={(value: string) => setAttributes({ image_size: value })}
                            />
                            <SelectControl
                                label={__('Image Float', 'wfr')}
                                value={image_float}
                                options={blockData('floats')}
                                onChange={(value: string) => setAttributes({ image_float: value })}
                            />
                            <ToggleControl
                                label={__('Enlarge on Hover', 'wfr')}
                                checked={image_enlarge}
                                onChange={(value: boolean) => setAttributes({ image_enlarge: value })}
                            />
                        </>
                    )}
                </PanelBody>
            </InspectorControls>

            <Preview
                block="wfr/reviews"
                attributes={attributes as any}
                title={__('Reviews', 'wfr')}
                icon="star-filled"
                empty={__('No reviews match the current settings.', 'wfr')}
            />
        </BlockWrapper>
    );
}
