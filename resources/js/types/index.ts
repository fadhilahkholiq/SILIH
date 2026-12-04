export type UserRole = 'super_admin' | 'operator' | 'auditor' | 'member';

export type FeatureKey =
    | 'public_catalog'
    | 'reservations'
    | 'waitlist'
    | 'bast_pdf'
    | 'deposits'
    | 'maintenance'
    | 'policies'
    | 'webhooks';

export type FeatureToggles = Record<FeatureKey, boolean>;

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    roles: UserRole[];
    permissions: string[];
}

export interface OrganizationInfo {
    name: string;
    short_name: string;
    tagline: string;
    logo_url: string | null;
    email: string | null;
    phone: string | null;
    address: string | null;
    timezone: string;
    locale: 'id' | 'en';
    currency: string;
    default_requires_approval: boolean;
}

export interface FlashMessages {
    success: string | null;
    error: string | null;
    warning: string | null;
}

export type TranslationNode = string | { [key: string]: TranslationNode };
export type TranslationDictionary = Record<string, TranslationNode>;

export interface SeoMetadata {
    title: string;
    description: string;
    canonical: string;
    robots: string;
    og_type: string;
    image: string;
    site_name: string;
    locale: string;
    alternate_locale: string;
    schemas: Array<Record<string, unknown>>;
}

export interface SharedPageProps {
    auth: {
        user: AuthUser | null;
    };
    features: FeatureToggles;
    org: OrganizationInfo;
    locale: 'id' | 'en';
    available_locales: ('id' | 'en')[];
    translations: TranslationDictionary;
    seo?: SeoMetadata;
    installed: boolean;
    flash: FlashMessages;
    [key: string]: unknown;
}

export interface InstallerExtensionCheck {
    name: string;
    label_key: string;
    passed: boolean;
    required: boolean;
}

export interface InstallerPermissionCheck {
    path: string;
    label: string;
    passed: boolean;
}

export interface InstallerRequirements {
    php_version: string;
    php_ok: boolean;
    extensions: InstallerExtensionCheck[];
    permissions: InstallerPermissionCheck[];
    all_passed: boolean;
}

export interface InstallerDefaults {
    app_url: string;
    org_name: string;
    timezone: string;
    locale: 'id' | 'en';
    db_host: string;
    db_port: number;
    db_database: string;
    db_username: string;
}

export type CustomFieldType = 'text' | 'number' | 'date' | 'boolean' | 'select';

export type CustomFieldDefinition = {
    key: string;
    label: string;
    type: CustomFieldType;
    required: boolean;
    options?: string[];
};

export interface CategoryDto {
    id: number;
    parent_id: number | null;
    name: string;
    slug: string;
    description: string | null;
    requires_approval: boolean | null;
    custom_field_schema: CustomFieldDefinition[] | null;
    assets_count?: number;
    parent?: { id: number; name: string } | null;
}

export interface LocationDto {
    id: number;
    parent_id: number | null;
    code: string;
    name: string;
    address: string | null;
    notes: string | null;
    assets_count?: number;
    asset_units_count?: number;
    parent?: { id: number; name: string; code: string } | null;
}

export type AssetType = 'serialized' | 'bulk' | 'kit';
export type AssetStatus = 'active' | 'archived';
export type UnitCondition = 'good' | 'fair' | 'needs_repair' | 'damaged' | 'lost';
export type UnitStatus = 'available' | 'loaned' | 'reserved' | 'maintenance' | 'retired';

export interface LocationHierarchyRef {
    id: number;
    parent_id?: number | null;
    code: string;
    name: string;
    parent?: LocationHierarchyRef | null;
}

export interface AssetUnitDto {
    id: number;
    asset_id: number;
    location_id: number | null;
    unit_code: string;
    qr_token: string;
    serial_number: string | null;
    condition: UnitCondition;
    status: UnitStatus;
    acquired_at: string | null;
    custom_attributes: Record<string, string | number | boolean | null> | null;
    notes: string | null;
    location?: LocationHierarchyRef | null;
}

export interface AssetKitItemDto {
    id?: number;
    component_asset_id: number;
    component_unit_id: number | null;
    quantity: number;
    component_asset?: { id: number; name: string; sku: string; asset_type: AssetType; qr_token?: string };
    component_unit?: { id: number; unit_code: string } | null;
}

export interface LocationMovementDto {
    id: number;
    asset_id: number;
    asset_unit_id: number | null;
    from_location_id: number | null;
    to_location_id: number;
    quantity: number;
    notes: string | null;
    moved_at: string;
    asset?: { id: number; name: string; sku: string };
    asset_unit?: { id: number; unit_code: string } | null;
    from_location?: { id: number; code: string; name: string } | null;
    to_location?: { id: number; code: string; name: string };
    moved_by?: { id: number; name: string };
}

export interface AssetDto {
    id: number;
    category_id: number;
    location_id: number | null;
    asset_type: AssetType;
    sku: string;
    qr_token: string;
    name: string;
    slug: string;
    description: string | null;
    usage_guide: string | null;
    image_path: string | null;
    image_url: string | null;
    is_public: boolean;
    total_quantity: number;
    available_quantity: number;
    custom_attributes: Record<string, string | number | boolean | null> | null;
    checklist_template: string[] | null;
    requires_approval: boolean | null;
    deposit_amount: string;
    status: AssetStatus;
    category?: CategoryDto;
    location?: LocationHierarchyRef | null;
    units?: AssetUnitDto[];
    kit_items?: AssetKitItemDto[];
    location_movements?: LocationMovementDto[];
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

export interface QrLabelItem {
    id: string;
    title: string;
    code: string;
    subtitle: string;
    url: string;
}

export type LoanStatus = 'active' | 'partially_returned' | 'returned' | 'overdue' | 'cancelled';
export type LoanItemStatus = 'loaned' | 'partially_returned' | 'returned' | 'damaged' | 'lost';
export type DepositType = 'cash' | 'identity_card' | 'other';
export type DepositStatus = 'held' | 'returned' | 'forfeited';

export interface BorrowerDto {
    id: number;
    user_id: number | null;
    member_code: string | null;
    name: string;
    phone: string;
    email: string | null;
    organization_unit: string | null;
    address: string | null;
    identity_type: string | null;
    identity_number: string | null;
    is_suspended: boolean;
    suspended_until: string | null;
    suspension_reason: string | null;
    loans_count?: number;
}

export interface ChecklistResultItem {
    item: string;
    checked: boolean;
    note: string;
}

export interface InspectionPhotoDto {
    id: number;
    loan_inspection_id: number;
    file_path: string;
    caption: string | null;
    created_at: string;
}

export interface LoanInspectionDto {
    id: number;
    loan_item_id: number;
    phase: 'checkout' | 'checkin';
    inspector_id: number;
    checklist_results: ChecklistResultItem[] | null;
    condition: UnitCondition;
    notes: string | null;
    inspected_at: string;
    inspector?: { id: number; name: string };
    photos?: InspectionPhotoDto[];
}

export interface LoanItemDto {
    id: number;
    loan_id: number;
    asset_id: number;
    asset_unit_id: number | null;
    parent_kit_asset_id: number | null;
    quantity_loaned: number;
    quantity_returned: number;
    status: LoanItemStatus;
    due_at: string;
    returned_at: string | null;
    condition_out: 'good' | 'fair' | 'needs_repair';
    condition_in: UnitCondition | null;
    notes: string | null;
    asset?: {
        id: number;
        name: string;
        sku: string;
        asset_type: AssetType;
        checklist_template: string[] | null;
    };
    asset_unit?: { id: number; unit_code: string; condition: UnitCondition; status: UnitStatus } | null;
    parent_kit_asset?: { id: number; name: string; sku: string } | null;
    inspections?: LoanInspectionDto[];
}

export interface DepositDto {
    id: number;
    loan_id: number;
    type: DepositType;
    amount: string | null;
    description: string | null;
    status: DepositStatus;
    received_by: number;
    released_by: number | null;
    released_at: string | null;
    notes: string | null;
    receiver?: { id: number; name: string };
    releaser?: { id: number; name: string } | null;
}

export interface LoanDto {
    id: number;
    loan_code: string;
    borrower_id: number;
    operator_id: number;
    status: LoanStatus;
    loaned_at: string;
    due_at: string;
    returned_at: string | null;
    renewal_count: number;
    purpose: string | null;
    bast_pdf_path: string | null;
    borrower_signature_path: string | null;
    operator_signature_path: string | null;
    notes: string | null;
    items_count?: number;
    whatsapp_url?: string | null;
    borrower?: BorrowerDto;
    operator?: { id: number; name: string };
    items?: LoanItemDto[];
    deposits?: DepositDto[];
    renewal_requests?: RenewalRequestDto[];
}

export type ReservationStatus = 'pending' | 'approved' | 'rejected' | 'converted' | 'cancelled' | 'expired';
export type WaitlistStatus = 'waiting' | 'notified' | 'fulfilled' | 'cancelled';
export type RenewalRequestStatus = 'pending' | 'approved' | 'rejected';

export interface ReservationItemDto {
    id: number;
    reservation_id: number;
    asset_id: number;
    asset_unit_id: number | null;
    quantity: number;
    asset?: {
        id: number;
        name: string;
        sku: string;
        asset_type: AssetType;
        checklist_template?: string[] | null;
        available_quantity?: number;
    };
    asset_unit?: { id: number; unit_code: string } | null;
}

export interface ReservationDto {
    id: number;
    reservation_code: string;
    borrower_id: number;
    status: ReservationStatus;
    start_at: string;
    end_at: string;
    purpose: string | null;
    reviewed_by: number | null;
    reviewed_at: string | null;
    rejection_reason: string | null;
    borrower?: BorrowerDto;
    reviewer?: { id: number; name: string } | null;
    items?: ReservationItemDto[];
    loan?: { id: number; loan_code: string; reservation_id: number } | null;
}

export interface WaitlistDto {
    id: number;
    asset_id: number;
    borrower_id: number;
    desired_start_at: string | null;
    status: WaitlistStatus;
    notified_at: string | null;
    asset?: { id: number; name: string; sku: string; available_quantity: number };
}

export interface RenewalRequestDto {
    id: number;
    loan_id: number;
    requested_by: number;
    requested_due_at: string;
    reason: string | null;
    status: RenewalRequestStatus;
    reviewed_by: number | null;
    reviewed_at: string | null;
    review_notes: string | null;
    loan?: LoanDto;
    requester?: { id: number; name: string };
    reviewer?: { id: number; name: string } | null;
}

export type MaintenanceType = 'corrective' | 'preventive' | 'inspection';
export type MaintenanceStatus = 'scheduled' | 'in_progress' | 'completed' | 'cancelled';
export type IncidentSeverity = 'minor_damage' | 'major_damage' | 'lost';
export type IncidentResolution = 'open' | 'repaired' | 'replaced' | 'written_off';

export interface MaintenanceDto {
    id: number;
    asset_id: number;
    asset_unit_id: number | null;
    quantity: number;
    type: MaintenanceType;
    status: MaintenanceStatus;
    description: string;
    vendor_name: string | null;
    cost: string;
    scheduled_at: string | null;
    started_at: string | null;
    completed_at: string | null;
    next_maintenance_at: string | null;
    asset?: { id: number; name: string; sku: string; asset_type: AssetType };
    asset_unit?: { id: number; unit_code: string } | null;
    logger?: { id: number; name: string };
}

export interface IncidentReportDto {
    id: number;
    loan_item_id: number | null;
    asset_id: number;
    asset_unit_id: number | null;
    severity: IncidentSeverity;
    resolution: IncidentResolution;
    description: string;
    resolution_notes: string | null;
    resolved_at: string | null;
    asset?: { id: number; name: string; sku: string };
    asset_unit?: { id: number; unit_code: string } | null;
    reporter?: { id: number; name: string };
}

export interface LendingPolicyDto {
    id: number;
    category_id: number | null;
    max_active_items: number;
    max_loan_days: number;
    max_renewals: number;
    grace_period_days: number;
    auto_suspend_overdue_days: number | null;
    require_bast: boolean;
    require_deposit: boolean;
    category?: { id: number; name: string } | null;
}

export interface ActivityLogDto {
    id: number;
    log_name?: string;
    description: string;
    event_label?: string;
    subject_type: string | null;
    subject_id: number | null;
    subject_label?: string;
    summary?: string;
    causer_id?: number | null;
    causer_name?: string | null;
    properties: Record<string, unknown>;
    created_at: string;
    causer?: { id: number; name: string; email: string } | null;
}

export interface AdminUserDto {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    roles: UserRole[];
}

