export type Port = {
    id: number;
    name: string;
    locality: string;
    notes: string | null;
    boats_count?: number;
};

export type Vehicle = {
    id: number;
    name: string;
    plate: string;
    type: string;
    type_label: string;
};

export type AbsenceType = {
    id: number;
    name: string;
    color: string;
    blocks_assignment: boolean;
};
