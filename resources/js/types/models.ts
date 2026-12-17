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

export type StaffUser = {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'oficina' | 'tecnico';
    role_label: string;
    color: string | null;
    locale: string;
    active: boolean;
};

export type ClientContact = {
    id: number;
    name: string;
    position: string | null;
    phone: string | null;
    email: string | null;
};

export type Client = {
    id: number;
    name: string;
    tax_id: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    postal_code: string | null;
    city: string | null;
    province: string | null;
    notes: string | null;
    factusol_code: string | null;
    contacts?: ClientContact[];
    contacts_count?: number;
};
