<style>
    .order-list-table th.order-info-column,
    .order-list-table tbody td:nth-child(4) {
        min-width: 270px;
        width: 285px;
    }

    .order-list-table tbody td:nth-child(4) .card-body {
        padding: 8px;
    }

    .order-list-table tbody td:nth-child(3) {
        min-width: 220px;
        overflow-wrap: anywhere;
    }

    .order-list-table tbody td:nth-child(7) {
        min-width: 140px;
        white-space: nowrap;
    }

    .order-filter-toolbar,
    .order-filter-actions,
    .order-status-shortcuts {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .order-filter-toolbar {
        justify-content: space-between;
        padding-bottom: 12px;
        margin-bottom: 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    .order-filter-toolbar .btn {
        border-radius: 6px;
        font-weight: 600;
        padding: 7px 11px;
    }

    .order-filter-actions #assign-support-selected {
        color: #fff;
        background: #1d4ed8 !important;
        border-color: #1d4ed8 !important;
    }

    .order-filter-actions #assign-packager-selected {
        color: #fff;
        background: #7c3aed !important;
        border-color: #7c3aed !important;
    }

    .order-filter-actions .set-urgent-selected[data-urgent="1"] {
        color: #fff;
        background: #dc2626 !important;
        border-color: #dc2626 !important;
    }

    .order-filter-actions .set-urgent-selected[data-urgent="0"] {
        color: #475569 !important;
        background: #fff !important;
        border-color: #94a3b8 !important;
    }

    .order-status-pending {
        color: #92400e;
        background: #fffbeb;
        border-color: #fcd34d;
    }

    .order-status-not-picked {
        color: #475569;
        background: #f1f5f9;
        border-color: #cbd5e1;
    }

    .order-status-hold {
        color: #9a3412;
        background: #fff7ed;
        border-color: #fdba74;
    }

    .order-status-confirmed {
        color: #166534;
        background: #f0fdf4;
        border-color: #86efac;
    }

    .order-status-packaging {
        color: #4338ca;
        background: #eef2ff;
        border-color: #a5b4fc;
    }

    .order-status-shortcuts .btn:hover,
    .order-status-shortcuts .btn:focus-visible,
    .order-status-shortcuts .btn.active {
        color: inherit;
        box-shadow: inset 0 0 0 1px currentColor;
    }

    #order-filter-card .form-group {
        margin-bottom: 0;
    }

    #order-filter-card .form-label {
        margin-bottom: 4px;
        font-size: 12px;
    }

    #order-filter-card {
        padding: 12px 16px !important;
        margin-bottom: 16px;
    }

    #order-filter-card > .row {
        --bs-gutter-y: 12px;
    }

    #order-filter-card .form-control,
    #order-filter-card .form-select,
    #order-filter-card .select2-selection--single {
        height: 36px;
        min-height: 36px;
    }

    #order-filter-card .select2-selection--single .select2-selection__rendered {
        line-height: 34px;
    }

    #order-filter-card .select2-selection--single .select2-selection__arrow {
        height: 34px;
    }

    .order-filter-submit {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        min-height: 36px;
    }

    .order-filter-submit .btn {
        padding: 7px 10px;
    }

    #order-results-card > .card-body {
        padding: 12px;
    }

    #order-results-card .table-top {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
    }

    #order-results-card .table-top .search-set {
        margin: 0;
    }

    #order-results-card .table-top .dataTables_length {
        flex-shrink: 0;
        margin-left: auto !important;
    }

    #order-results-card .order-table-footer {
        display: flex;
        flex: 0 0 auto;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        padding-top: 12px;
    }

    #order-results-card .dataTables_info,
    #order-results-card .dataTables_length,
    #order-results-card .dataTables_paginate {
        position: static;
        float: none;
        padding: 0;
        margin: 0 !important;
    }

    #order-results-card .dataTables_length label {
        display: inline-flex !important;
        align-items: center;
        gap: 6px;
        margin: 0;
        white-space: nowrap;
        line-height: 36px;
    }

    #order-results-card .dataTables_length label::before,
    #order-results-card .dataTables_length label::after {
        display: inline-block;
        margin: 0;
    }

    #order-results-card .dataTables_length select {
        width: auto;
        min-width: 70px;
        height: 36px;
        margin: 0;
    }

    @media (min-width: 1200px) {
        .order-list-viewport #order-filter-card {
            position: sticky;
            top: 76px;
            z-index: 8;
        }

        #order-results-card.order-results-contained {
            height: var(--order-results-height);
            margin-bottom: 0;
        }

        #order-results-card.order-results-contained > .card-body {
            display: flex;
            flex-direction: column;
            min-height: 0;
            height: 100%;
        }

        #order-results-card.order-results-contained .table-top {
            flex: 0 0 auto;
        }

        #order-results-card.order-results-contained > .card-body > .table-responsive {
            flex: 1;
            min-height: 0;
            overflow: auto;
            overscroll-behavior: contain;
        }

        #order-results-card.order-results-contained .dataTables_wrapper {
            overflow: visible;
        }

        #order-results-card.order-results-contained thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #f8fafc;
        }
    }
</style>
