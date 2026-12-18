/** A Laravel paginator wrapped in an API Resource collection. */
export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        per_page: number;
        to: number | null;
        total: number;
        path: string;
    };
};

export type Option<V = string | number> = {
    value: V;
    label: string;
};

/** An option returned by a server-side search (see RemotePicker). */
export type PickerOption = {
    value: number;
    label: string;
    detail?: string | null;
};

/** A column of a DataGrid. `label` is a translation key. */
export type GridColumn = {
    key: string;
    label: string;
    sortable?: boolean;
    /** Start with the highest value (dates, counts) on the first click. */
    descendingFirst?: boolean;
    align?: 'left' | 'right';
    class?: string;
};
