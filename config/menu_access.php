<?php

// (2026-11-18) server-side menu access (App\Http\Middleware\MenuAccess)
return [
    // off | log (allow, record what would be refused) | enforce (refuse with 403)
    'mode' => env('MENU_ACCESS_MODE', 'log'),
    // pages whose menu item still has an old address that redirects to them: page prefix => menu address
    'aliases' => [
        // (2026-12-04) Sales Backorders: its menu item now points to sales-backorders itself (sales_backorders_menu_v1.sql)
    ],
    // addresses used by several screens => the menus any one of which allows them
    'shared' => [
        // (2026-12-07) emirates / provinces are under Countries: either menu opens it
        'country' => ['country', 'province'],
        'province' => ['country', 'province'],
        // (2026-12-07) emirates-wise-sales now opens the sales summary By emirate / province
        'sales-summary' => ['sales-summary', 'emirates-wise-sales'],
        // (2026-12-05) the Deliveries board replaces Create PickList, Delivery Note, Delivery Schedule / Reschedule,
        // Invoice Confirmation and DN Cancel: any one of them opens it
        'deliveries' => ['deliveries', 'delivery-note', 'sales-schedule-pending', 'sales-re-schedule-pending', 'confirmation-invoice', 'delivery-note-cancel', 'sales-order-pending', 'picklists'],
        'delivery-note' => ['deliveries', 'delivery-note', 'sales-schedule-pending', 'sales-re-schedule-pending', 'confirmation-invoice', 'delivery-note-cancel'],
        // the deliverable window is on the Projects dashboard, Client Projects, My Work and Shoots
        'pm/deliverables' => ['pm', 'pm/projects', 'pm/my-work', 'pm/shoots'],
        'pm/cycles' => ['pm/projects'],
        'pm/costs' => ['pm/projects'],
        // (2026-11-20) allocation is opened from the Allocate buttons on these lists: whoever has one of the lists
        // (or the allocation menu itself) can allocate, save and undo
        'advance-receipt-allocation'   => ['advance-receipt-allocation', 'credit-note-customer', 'debit-note-customer', 'payment-collection-report', 'group-cheque-collection', 'payment-collection-new', 'payment-collection-new-filter'],
        'advance-collection-new-store' => ['advance-receipt-allocation', 'credit-note-customer', 'debit-note-customer', 'payment-collection-report', 'group-cheque-collection', 'payment-collection-new', 'payment-collection-new-filter'],
        'credit-allocation'            => ['advance-receipt-allocation', 'credit-note-customer', 'debit-note-customer', 'payment-collection-report', 'group-cheque-collection', 'payment-collection-new', 'payment-collection-new-filter'],
        'accounts-payment-advance-allocation'       => ['accounts-payment-advance-allocation', 'accounts-payment', 'credit-note-supplier', 'debit-note-supplier'],
        'accounts-payment/store-advance-allocation' => ['accounts-payment-advance-allocation', 'accounts-payment', 'credit-note-supplier', 'debit-note-supplier'],
        'supplier-allocation'          => ['accounts-payment-advance-allocation', 'accounts-payment', 'credit-note-supplier', 'debit-note-supplier'],
        // (2026-12-02) the fund flow statement opens from the cash flow statement: whoever has that menu has both
        'fund-flow-statement' => ['cash-flow-statement', 'fund-flow-statement'],
        // (2026-12-06) User access (web menus + app programs): whoever has User Access or Users (Users had the
        // per-user Menu page); the App programs tab saves to app-access/*
        'user-access-list' => ['user-access-list', 'user'],
        'user-access' => ['user-access-list', 'user'],
        'app-access' => ['user-access-list', 'app-access', 'user'],
        // (2026-12-05) Sales returns replaces SO Return and SO Return Cancel
        'sales-returns' => ['sales-returns', 'so-return', 'so-return/cancel-index'],
        // (2026-12-04) "Sales orders to pick" is now the New pick list button on Pick Lists (one menu item for both)
        'sales-order-pending' => ['picklists', 'picklist-report', 'sales-order-pending'],
        'picklists' => ['picklists', 'picklist-report'],
        // (2026-12-05) the order desk replaces SO, Edit SO and Close SO: any one of them opens it (and the old save address)
        // (2026-12-05) quotations & proformas desk: either old list menu opens it
        // (2026-12-10) app connection log: whoever manages users
        'app-logs' => ['app-logs', 'user'],
        // (2026-12-09) contra statement: whoever has a statement of account or party offsets
        'soa-contra' => ['soa-contra', 'soa-report', 'soa-report-supplier', 'party-offset'],
        'sales-quotes' => ['sales-quotes', 'sales-quotation/list', 'proforma-invoice/list'],
        'sales-orders' => ['sales-orders', 'sales-order-index', 'sales-order', 'close-so-report'],
        'sales-order'  => ['sales-orders', 'sales-order-index', 'sales-order', 'close-so-report'],
    ],
    // never checked (and their sub-pages)
    'exempt' => ['login', 'logout', 'password', 'profile', 'home', 'share', 's', 'storage', 'broadcasting', 'notifications', 'vat-alert',
        // (2026-11-20) approvers open these from their notification; the screens themselves allow only the invoice's approver
        'invoice/approvals',
        // (2026-11-21) standard port / airport codes (reference data) used by the freight, ASN and export invoice screens
        'std-locations'],
];
