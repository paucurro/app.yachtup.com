export type Role = 'admin' | 'oficina' | 'tecnico';

export type User = {
    id: number;
    name: string;
    email: string;
    role: Role;
    role_label: string;
    color: string | null;
    locale: string;
    avatar?: string;
};

export type Auth = {
    user: User | null;
};
