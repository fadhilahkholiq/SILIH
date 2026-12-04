<?php

return [
    'user_role' => [
        'super_admin' => 'Super Admin',
        'operator' => 'Operator',
        'auditor' => 'Auditor',
        'member' => 'Member',
    ],
    'asset_type' => [
        'serialized' => 'Serialized',
        'bulk' => 'Bulk',
        'kit' => 'Kit',
    ],
    'asset_status' => [
        'active' => 'Active',
        'archived' => 'Archived',
    ],
    'unit_condition' => [
        'good' => 'Good',
        'fair' => 'Fair',
        'needs_repair' => 'Needs Repair',
        'damaged' => 'Damaged',
        'lost' => 'Lost',
    ],
    'unit_status' => [
        'available' => 'Available',
        'loaned' => 'Loaned',
        'reserved' => 'Reserved',
        'maintenance' => 'Maintenance',
        'retired' => 'Retired',
    ],
    'custom_field_type' => [
        'text' => 'Text',
        'number' => 'Number',
        'date' => 'Date',
        'boolean' => 'Boolean',
        'select' => 'Select',
    ],
    'loan_status' => [
        'active' => 'Active',
        'partially_returned' => 'Partially Returned',
        'returned' => 'Returned',
        'overdue' => 'Overdue',
        'cancelled' => 'Cancelled',
    ],
    'loan_item_status' => [
        'loaned' => 'Loaned',
        'partially_returned' => 'Partially Returned',
        'returned' => 'Returned',
        'damaged' => 'Damaged',
        'lost' => 'Lost',
    ],
    'deposit_type' => [
        'cash' => 'Cash',
        'identity_card' => 'Identity Card',
        'other' => 'Other',
    ],
    'deposit_status' => [
        'held' => 'Held',
        'returned' => 'Returned',
        'forfeited' => 'Forfeited',
    ],
    'reservation_status' => [
        'pending' => 'Pending Approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'converted' => 'Converted to Loan',
        'cancelled' => 'Cancelled',
        'expired' => 'Expired',
    ],
    'waitlist_status' => [
        'waiting' => 'Waiting',
        'notified' => 'Notified (Available)',
        'fulfilled' => 'Fulfilled',
        'cancelled' => 'Cancelled',
    ],
    'renewal_request_status' => [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],
    'maintenance_type' => [
        'corrective' => 'Corrective/Repair',
        'preventive' => 'Preventive',
        'inspection' => 'Inspection',
    ],
    'maintenance_status' => [
        'scheduled' => 'Scheduled',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],
    'incident_severity' => [
        'minor_damage' => 'Minor Damage',
        'major_damage' => 'Major Damage',
        'lost' => 'Lost',
    ],
    'incident_resolution' => [
        'open' => 'Open',
        'repaired' => 'Repaired',
        'replaced' => 'Replaced',
        'written_off' => 'Written Off',
    ],
];
