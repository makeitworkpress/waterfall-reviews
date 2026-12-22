/**
 * Access to the data localized for the block editor by Blocks::localize_editor_data (window.wfrBlocks).
 */
export interface Option {
    value: string;
    label: string;
}

export interface ChartGroup extends Option {
    options: Option[];
}

export interface BlocksData {
    parts: Option[];
    attributes: Option[];
    chartGroups: ChartGroup[];
    columns: Option[];
    criteria: Option[];
    floats: Option[];
    imageSizes: Option[];
    properties: Option[];
    sorts: Option[];
    tableGroups: Option[];
    views: Option[];
}

/**
 * Returns a set of localized options, or an empty list if the data is not available.
 *
 * @param key The key of the data set.
 */
export function blockData<K extends keyof BlocksData>(key: K): BlocksData[K] {
    const data = (window as unknown as { wfrBlocks?: Partial<BlocksData> }).wfrBlocks;
    return (data?.[key] ?? []) as BlocksData[K];
}

/**
 * Prepends an empty "default" option to a list of options for select controls.
 *
 * @param options The options.
 * @param label   The label for the empty option.
 */
export function withDefault(options: Option[], label: string): Option[] {
    return [{ value: '', label }, ...options];
}
