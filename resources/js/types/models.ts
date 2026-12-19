import type { StatusTone } from '@/components/StatusBadge.vue';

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
    boats?: Boat[];
};

export type TechSheet = {
    engine_oil_liters?: number | null;
    engine_oil_type?: string | null;
    filters?: { name: string; reference?: string | null }[];
    materials?: string | null;
};

export type Boat = {
    id: number;
    name: string;
    model: string | null;
    registration: string | null;
    client_id: number;
    port_id: number | null;
    pontoon: string | null;
    berth: string | null;
    tech_sheet: TechSheet | null;
    notes: string | null;
    client?: { id: number; name: string };
    port?: { id: number; name: string } | null;
};

export type FieldType = 'texto' | 'numero' | 'selector' | 'casilla';

export type FieldDefinition = {
    key: string;
    label: string;
    type: FieldType;
    required: boolean;
    options?: string[];
};

export type FieldAnswer = string | number | boolean | null;

export type WorkOrderTypeMode = 'campos' | 'texto_libre';

export type WorkOrderType = {
    id: number;
    name: string;
    color: string;
    mode: WorkOrderTypeMode;
    mode_label: string;
    fields_schema: FieldDefinition[];
    active: boolean;
};

export type WorkOrderStatusValue =
    | 'pendiente'
    | 'planificado'
    | 'en_curso'
    | 'terminado'
    | 'facturado'
    | 'cobrado';

export type WorkOrderStatusData = {
    value: WorkOrderStatusValue;
    label: string;
    tone: 'neutral' | 'info' | 'success' | 'warning' | 'danger';
};

export type WorkOrderStatusChange = {
    id: number;
    from: WorkOrderStatusData | null;
    to: WorkOrderStatusData;
    user: string | null;
    automatic: boolean;
    created_at: string;
};

export type WorkOrder = {
    id: number;
    code: string;
    title: string;
    description: string | null;
    client_id: number;
    boat_id: number;
    work_order_type_id: number;
    status: WorkOrderStatusData;
    previous_status: WorkOrderStatusData | null;
    next_status: WorkOrderStatusData | null;
    created_at: string;
    client?: { id: number; name: string };
    boat?: { id: number; name: string; port: string | null };
    type?: { id: number; name: string; color: string };
    creator?: string | null;
    status_changes?: WorkOrderStatusChange[];
    assignments?: WorkOrderAssignment[];
    materials?: PlannedMaterial[];
    attachments?: Attachment[];
    reports?: WorkOrderReport[];
    invoice_number: string | null;
    invoiced_on: string | null;
    invoiced_amount: number | null;
    paid_on: string | null;
    finished_at?: string | null;
    worked_minutes?: number;
    reports_count?: number;
    unsigned_reports_count?: number;
};

export type WorkOrderReport = {
    id: number;
    date: string;
    technician: string;
    status: StatusData<ReportStatus>;
    signed_by: string | null;
};

export type PlannedMaterial = {
    id: number;
    quantity: number;
    description: string;
};

export type Attachment = {
    id: number;
    name: string;
    mime_type: string;
    size: number;
    is_image: boolean;
    url: string;
    uploader?: string | null;
    created_at: string;
};

export type HolidayScope = 'nacional' | 'autonomico' | 'local';

export type Holiday = {
    id: number;
    date: string;
    name: string;
    scope: HolidayScope;
    scope_label: string;
    locality: string | null;
};

export type Absence = {
    id: number;
    user_id: number;
    absence_type_id: number;
    starts_on: string;
    ends_on: string;
    half_day: boolean;
    days: number;
    notes: string | null;
    user?: { id: number; name: string; color: string | null };
    type?: {
        id: number;
        name: string;
        color: string;
        blocks_assignment: boolean;
    };
    affected_count?: number;
};

/** A technician in a picker, with their calendar colour. */
export type TechnicianOption = {
    value: number;
    label: string;
    color: string | null;
};

export type AbsenceTypeOption = {
    value: number;
    label: string;
    color: string;
    blocks_assignment: boolean;
};

export type WorkOrderAssignment = {
    id: number;
    work_order_id: number;
    user_id: number;
    date: string;
    starts_at: string | null;
    ends_at: string | null;
    forced_reason: string | null;
    forced_by?: string | null;
    has_report?: boolean;
    user?: { id: number; name: string; color: string | null };
    work_order?: {
        id: number;
        code: string;
        title: string;
        boat?: string | null;
    };
};

export type PlanningConflict = {
    user_id: number | null;
    date: string;
    kind: 'absence' | 'holiday' | 'overlap' | 'duplicate';
    blocking: boolean;
    message: string;
};

export type CalendarViewValue = 'day' | 'week' | '2weeks' | 'month';

export type BoardAssignment = {
    id: number;
    work_order_id: number;
    code: string;
    title: string;
    boat: string;
    port: string | null;
    type: string;
    color: string;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
};

export type BoardAbsence = {
    id: number;
    label: string;
    color: string;
    half_day: boolean;
};

export type BoardDay = {
    date: string;
    is_weekend: boolean;
    is_today: boolean;
    holidays: string[];
};

export type BoardRow = {
    user: { id: number; name: string; color: string | null };
    cells: Record<
        string,
        { assignments: BoardAssignment[]; absences: BoardAbsence[] }
    >;
};

export type CalendarBoardData = {
    period: {
        view: CalendarViewValue;
        date: string;
        from: string;
        to: string;
        prev: string;
        next: string;
        today: string;
    };
    days: BoardDay[];
    rows: BoardRow[];
};

export type DisplayScreen = {
    id: number;
    name: string;
    default_view: CalendarViewValue;
    default_view_label: string;
    idle_seconds: number;
    active: boolean;
    url: string;
    last_seen_at: string | null;
};

export type StatusData<T extends string = string> = {
    value: T;
    label: string;
    tone: StatusTone;
};

export type ReportStatus = 'borrador' | 'enviado' | 'firmado';

export type MyAssignment = {
    id: number;
    date: string;
    starts_at: string | null;
    ends_at: string | null;
    work_order: {
        id: number;
        code: string;
        title: string;
        description?: string | null;
        client: string | null;
        type: { name: string; color: string } | null;
        materials?: PlannedMaterial[];
        attachments?: Attachment[];
    };
    boat: {
        name: string;
        model: string | null;
        registration: string | null;
        port: string | null;
        pontoon: string | null;
        berth: string | null;
        notes?: string | null;
        tech_sheet?: TechSheet | null;
    };
    report: { id: number; status: StatusData<ReportStatus> } | null;
    can_open_report: boolean;
};

export type TimeEntryType =
    | 'desplazamiento'
    | 'parada_compra'
    | 'parada_comida'
    | 'trabajo_in_situ';

export type TimeEntry = {
    id: number;
    type: TimeEntryType;
    type_label: string;
    started_at: string;
    ended_at: string | null;
    minutes: number | null;
    vehicle_id: number | null;
    vehicle: string | null;
    is_driver: boolean | null;
};

export type MaterialOrigin = 'previsto' | 'nuevo';

export type ReportMaterial = {
    id: number;
    work_order_material_id: number | null;
    origin: MaterialOrigin;
    quantity: number;
    description: string;
};

export type ReportLogEntry = {
    id: number;
    label: string;
    user: string | null;
    details: Record<string, unknown> | null;
    created_at: string;
};

export type Report = {
    id: number;
    date: string;
    status: StatusData<ReportStatus>;
    answers: Record<string, FieldAnswer>;
    free_text: string | null;
    submitted_at: string | null;
    signed_at: string | null;
    signed_by: string | null;
    has_pdf: boolean;
    updated_at: string;
    technician: { id: number; name: string };
    work_order: {
        id: number;
        code: string;
        title: string;
        description: string | null;
        client: { name: string; email: string | null };
        type: {
            name: string;
            color: string;
            mode: WorkOrderTypeMode;
            fields_schema: FieldDefinition[];
        };
    };
    boat: {
        name: string;
        port: string | null;
        pontoon: string | null;
        berth: string | null;
    };
    time_entries: TimeEntry[];
    materials: ReportMaterial[];
    attachments: Attachment[];
    logs?: ReportLogEntry[];
    can: { update: boolean; submit: boolean; sign: boolean; reopen: boolean };
};
