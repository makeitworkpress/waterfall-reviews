/**
 * Shared controls for the block editor interfaces.
 */
import type { Option } from './data';

const { FormTokenField } = wp.components;
const { useSelect } = wp.data;
const { decodeEntities } = wp.htmlEntities;

interface TokenSelectProps {
    label: string;
    help?: string;
    options: Option[];
    value: string[];
    onChange: (value: string[]) => void;
}

/**
 * Selects multiple values from a fixed list of options, such as criteria or groups.
 * The tokens show the labels, while the values (keys) are saved.
 */
export function TokenSelect({ label, help, options, value, onChange }: TokenSelectProps) {
    const labelOf = (key: string): string => options.find((option) => option.value === key)?.label ?? key;
    const valueOf = (token: string): string | undefined =>
        options.find((option) => option.label === token || option.value === token)?.value;

    return (
        <div className="wfr-token-select">
            <FormTokenField
                __next40pxDefaultSize
                __experimentalExpandOnFocus
                label={label}
                value={(value ?? []).map(labelOf)}
                suggestions={options.map((option) => option.label)}
                onChange={(tokens: Array<string | { value: string }>) => {
                    const keys = tokens
                        .map((token) => valueOf(typeof token === 'string' ? token : token.value))
                        .filter((key): key is string => !!key);
                    onChange(Array.from(new Set(keys)));
                }}
            />
            {help && <p className="components-form-token-field__help">{help}</p>}
        </div>
    );
}

interface EntitySelectProps {
    label: string;
    help?: string;
    kind: 'taxonomy' | 'postType';
    name: string;
    value: number[];
    onChange: (value: number[]) => void;
}

interface EntityRecord {
    id: number;
    name?: string;
    title?: { rendered?: string; raw?: string };
}

/**
 * Selects multiple terms or posts by their title, while saving their ids.
 */
export function EntitySelect({ label, help, kind, name, value, onChange }: EntitySelectProps) {
    const ids = value ?? [];

    const records: EntityRecord[] = useSelect(
        (select: any) => {
            const core = select('core');
            const query =
                kind === 'postType'
                    ? { per_page: 100, status: 'publish', orderby: 'title', order: 'asc', _fields: 'id,title' }
                    : { per_page: 100, hide_empty: false, _fields: 'id,name' };

            const available = core.getEntityRecords(kind, name, query) ?? [];
            const selected = ids.length ? core.getEntityRecords(kind, name, { ...query, include: ids }) ?? [] : [];

            const merged = new Map<number, EntityRecord>();
            [...available, ...selected].forEach((record: EntityRecord) => merged.set(record.id, record));
            return Array.from(merged.values());
        },
        [kind, name, ids.join(',')],
    );

    const titleOf = (record: EntityRecord): string =>
        decodeEntities(record.name ?? record.title?.rendered ?? record.title?.raw ?? '') || `#${record.id}`;

    const options: Option[] = records.map((record) => ({
        value: String(record.id),
        label: `${titleOf(record)} (${record.id})`,
    }));

    return (
        <TokenSelect
            label={label}
            help={help}
            options={options}
            value={ids.map(String)}
            onChange={(keys) => onChange(keys.map((key) => parseInt(key, 10)).filter((id) => id > 0))}
        />
    );
}
