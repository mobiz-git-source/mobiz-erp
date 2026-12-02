{{-- shared look of the account head create / edit pages (2026-11-11) --}}
<style>
  /* ===== Chart of Accounts — Edit page ===== */
    .coa-edit {
        --coa-primary: #4f46e5;
        --coa-primary-dark: #4338ca;
        --coa-primary-soft: #eef2ff;
        --coa-ink: #1f2330;
        --coa-muted: #6b7280;
        --coa-border: #e5e7eb;
        --coa-bg-soft: #f8f9fc;
        --coa-danger: #dc2626;
        --coa-amber: #b45309;
        --coa-amber-bg: #fef3c7;
        --coa-violet-bg: #ede9fe;
        --coa-violet: #6d28d9;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, Helvetica, Arial, sans-serif;
        color: var(--coa-ink);
        width: 100%;
    }

    /* Card */
    .coa-card {
        background: #fff;
        border: 1px solid var(--coa-border);
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04), 0 8px 24px rgba(16, 24, 40, 0.04);
        overflow: hidden;
    }
    .coa-form { padding: 1.75rem; }

    /* Header (inside card) */
    .coa-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.75rem 1.75rem 1.5rem;
        border-bottom: 1px solid var(--coa-border);
    }
    .coa-eyebrow {
        display: block;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--coa-primary);
        margin-bottom: 0.35rem;
    }
    .coa-title {
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.25;
        margin: 0 0 0.6rem 0;
        color: var(--coa-ink);
    }
    .coa-code-tag {
        display: inline-block;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--coa-muted);
        background: var(--coa-bg-soft);
        border: 1px solid var(--coa-border);
        border-radius: 6px;
        padding: 0.1rem 0.5rem;
        vertical-align: middle;
        margin-left: 0.4rem;
    }
    .coa-badges { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .coa-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.28rem 0.65rem;
        border-radius: 999px;
    }
    .coa-badge--blue { background: var(--coa-primary-soft); color: var(--coa-primary-dark); }
    .coa-badge--violet { background: var(--coa-violet-bg); color: var(--coa-violet); }
    .coa-badge--amber { background: var(--coa-amber-bg); color: var(--coa-amber); }

    .coa-back {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        flex-shrink: 0;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--coa-ink);
        background: #fff;
        border: 1px solid var(--coa-border);
        border-radius: 8px;
        padding: 0.5rem 0.9rem;
        text-decoration: none;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .coa-back:hover { background: var(--coa-bg-soft); border-color: #d1d5db; color: var(--coa-ink); }

    /* Alert */
    .coa-alert {
        display: flex;
        gap: 0.6rem;
        align-items: flex-start;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: var(--coa-danger);
        border-radius: 10px;
        padding: 0.85rem 1rem;
        margin: 1.5rem 1.75rem 0;
        font-size: 0.88rem;
    }
    .coa-alert i { font-size: 1.15rem; margin-top: 0.1rem; }
    .coa-alert ul { margin: 0; padding-left: 1.1rem; }

    /* Sections */
    .coa-section { padding-bottom: 1.75rem; margin-bottom: 1.75rem; border-bottom: 1px solid var(--coa-border); }
    .coa-section:last-of-type { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
    .coa-section__head {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--coa-ink);
        margin-bottom: 1.1rem;
    }
    .coa-section__head i { color: var(--coa-primary); font-size: 1.2rem; }

    /* Grid & fields */
    .coa-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 1.1rem 1.5rem;
    }
    .coa-grid > .coa-field { max-width: 420px; }
    .coa-field { display: flex; flex-direction: column; }
    .coa-label {
        font-size: 0.82rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.4rem;
    }
    .coa-label--required::after {
        content: " *";
        color: var(--coa-danger);
    }
    .coa-label__lock { margin-left: 0.3rem; color: var(--coa-muted); font-size: 0.9rem; }

    .coa-input {
        width: 100%;
        height: 42px;
        font-size: 0.92rem;
        color: var(--coa-ink);
        background: #fff;
        border: 1px solid var(--coa-border);
        border-radius: 9px;
        padding: 0.6rem 0.75rem;
        transition: border-color .15s ease, box-shadow .15s ease;
        box-sizing: border-box;
    }
    .coa-input::placeholder { color: #9ca3af; }
    .coa-input:focus {
        outline: none;
        border-color: var(--coa-primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
    }
    .coa-input:disabled { background: var(--coa-bg-soft); color: var(--coa-muted); cursor: not-allowed; }
    select.coa-select {
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%236b7280' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.75rem center;
        padding-right: 2.1rem;
    }

    /* Select2 override to match */
    .coa-edit .select2-container { width: 100% !important; }
    .coa-edit .select2-container .select2-selection--single {
        height: 42px;
        display: flex;
        align-items: center;
        border: 1px solid var(--coa-border);
        border-radius: 9px;
        padding: 0 0.75rem;
    }
    .coa-edit .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 1.4;
        color: var(--coa-ink);
        padding: 0;
        width: 100%;
    }
    .coa-edit .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px;
        top: 0;
        right: 0.5rem;
    }
    .coa-edit .select2-container--default.select2-container--focus .select2-selection--single,
    .coa-edit .select2-container--default.select2-container--open .select2-selection--single {
        border-color: var(--coa-primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
    }

    /* Permission rows */
    .coa-permlist {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        border: 1px solid var(--coa-border);
        border-radius: 10px;
        overflow: hidden;
    }
    .coa-permrow {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.85rem 1rem;
        background: #fff;
        transition: background-color .12s ease;
    }
    /* divider lines between grid cells */
    .coa-permrow:nth-child(odd) { border-right: 1px solid var(--coa-border); }
    .coa-permrow:nth-child(n+3) { border-top: 1px solid var(--coa-border); }
    /* avoid a dangling divider when the last row is a single (odd) cell */
    .coa-permlist > .coa-permrow:last-child:nth-child(odd) { border-right: none; }
    .coa-permrow:hover { background: var(--coa-bg-soft); }
    .coa-permrow__text { display: flex; flex-direction: column; gap: 0.15rem; }
    .coa-permrow__title { font-size: 0.88rem; font-weight: 600; color: var(--coa-ink); }
    .coa-permrow__sub { font-size: 0.78rem; color: var(--coa-muted); }

    /* Switch */
    .coa-switch { position: relative; display: inline-block; flex-shrink: 0; cursor: pointer; }
    .coa-switch input { position: absolute; opacity: 0; width: 100%; height: 100%; margin: 0; cursor: pointer; }
    .coa-switch__track {
        display: block;
        width: 2.6rem;
        height: 1.45rem;
        background: #d1d5db;
        border-radius: 999px;
        transition: background-color .18s ease;
    }
    .coa-switch__thumb {
        position: absolute;
        top: 0.16rem;
        left: 0.16rem;
        width: 1.13rem;
        height: 1.13rem;
        background: #fff;
        border-radius: 50%;
        box-shadow: 0 1px 2px rgba(0,0,0,0.25);
        transition: transform .18s ease;
    }
    .coa-switch input:checked ~ .coa-switch__track { background: var(--coa-primary); }
    .coa-switch input:checked ~ .coa-switch__track .coa-switch__thumb { transform: translateX(1.15rem); }
    .coa-switch input:focus-visible ~ .coa-switch__track { box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.25); }

    /* Footer */
    .coa-footer {
        display: flex;
        justify-content: flex-end;
        gap: 0.6rem;
        margin-top: 1.75rem;
        padding-top: 1.5rem;
        border-top: 1px solid var(--coa-border);
    }
    .coa-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.88rem;
        font-weight: 600;
        border-radius: 9px;
        padding: 0.62rem 1.15rem;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
    }
    .coa-btn--ghost { background: #fff; border-color: var(--coa-border); color: var(--coa-ink); }
    .coa-btn--ghost:hover { background: var(--coa-bg-soft); color: var(--coa-ink); }
    .coa-btn--primary { background: var(--coa-primary); color: #fff; box-shadow: 0 1px 2px rgba(79,70,229,0.3); }
    .coa-btn--primary:hover { background: var(--coa-primary-dark); }

    /* Responsive */
    @media (max-width: 767px) {
        .coa-grid { grid-template-columns: 1fr; }
        .coa-header { flex-direction: column; padding: 1.25rem 1.25rem 1.1rem; }
        .coa-form { padding: 1.25rem; }
        .coa-alert { margin: 1.25rem 1.25rem 0; }
        .coa-footer { flex-direction: column-reverse; }
        .coa-footer .coa-btn { width: 100%; justify-content: center; }
        .coa-permlist { grid-template-columns: 1fr; }
        .coa-permrow:nth-child(odd) { border-right: none; }
        .coa-permrow:nth-child(n+2) { border-top: 1px solid var(--coa-border); }
    }
</style>
<style>
    /* (2026-11-11) type rules */
    .coa-type-note { font-size:.76rem; color:var(--coa-muted); margin-top:.35rem; }
    .coa-type-note.bad { color:var(--coa-danger); font-weight:600; }
    .coa-warn { display:flex; gap:.6rem; align-items:flex-start; background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; border-radius:10px; padding:.85rem 1rem; margin:1.5rem 1.75rem 0; font-size:.88rem; }
    .coa-warn i { font-size:1.15rem; margin-top:.1rem; }
    .coa-pill { display:inline-block; padding:1px 8px; border-radius:999px; font-size:.72rem; font-weight:700; }
    .coa-pill.Asset { background:#e7f1ff; color:#1d4ed8; } .coa-pill.Liability { background:#fdf0e3; color:#b45309; }
    .coa-pill.Equity { background:#f1e9fc; color:#6b21a8; } .coa-pill.Revenue { background:#e6f6ef; color:#047857; } .coa-pill.Expense { background:#fde8ef; color:#be185d; }
    .coa-edit input[type=number]::-webkit-outer-spin-button, .coa-edit input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
</style>
