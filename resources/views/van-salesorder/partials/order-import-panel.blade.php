{{-- ================================================================
     Order Import panel (paste text / drop PO files) – no AI.
     Included by van-salesorder/create.blade.php, above the form.
     Uses the --so-* colour tokens defined on .so-page.
     ================================================================ --}}
<style>
    /* (2026-12-11) the panel's own colour tokens: the new Sales order page (sales-orders/builder) has no --so-* tokens,
       so borders, buttons and badges lost their styling there. The old page's .so-page values still win on that page. */
    :root {
        --so-border: #e6e8ef; --so-radius: 14px; --so-shadow: 0 1px 2px rgba(16,24,40,.05);
        --so-primary: #5a4ff0; --so-primary-50: #f4f3ff; --so-primary-100: #e9e7fe; --so-primary-600: #4b40d8;
        --so-ink: #1c1b2e; --so-text: #344054; --so-muted: #6b7280; --so-faint: #98a2b3; --so-bg: #f6f7fb;
        --so-danger: #d92d20; --so-danger-50: #fef3f2; --so-warn: #f59e0b; --so-warn-50: #fffbeb; --so-success: #12a594;
    }
    .oi-card .so-btn {
        display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 14px; border-radius: 9px;
        font-size: 13px; font-weight: 600; line-height: 1; cursor: pointer; white-space: nowrap;
        border: 1px solid var(--so-border); background: #fff; color: var(--so-text); box-shadow: none; transition: background .15s, border-color .15s, color .15s;
    }
    .oi-card .so-btn:hover { border-color: #c9c5fb; color: var(--so-primary-600); background: var(--so-primary-50); }
    .oi-card .so-btn-primary { background: var(--so-primary); border-color: var(--so-primary); color: #fff; }
    .oi-card .so-btn-primary:hover { background: var(--so-primary-600); border-color: var(--so-primary-600); color: #fff; }
    .oi-card .so-btn-ghost { background: #fff; }
    .oi-card .so-btn.oi-remove:hover { border-color: #fecaca; color: var(--so-danger); background: var(--so-danger-50); }
    .oi-card .so-btn i { font-size: 12px; }
    .oi-card .form-control {
        height: 34px; border: 1px solid var(--so-border); border-radius: 8px; font-size: 13px; color: var(--so-ink);
        background: #fff; box-shadow: none; padding: 4px 10px;
    }
    .oi-card textarea.form-control { height: auto; padding: 8px 10px; }
    .oi-card .form-control:focus { border-color: var(--so-primary); box-shadow: 0 0 0 3px rgba(90,79,240,.12); outline: 0; }
    .oi-card .select2-container .select2-selection--single { height: 34px; border: 1px solid var(--so-border); border-radius: 8px; }
    .oi-card .select2-container .select2-selection--single .select2-selection__rendered { line-height: 32px; font-size: 13px; color: var(--so-ink); }
    .oi-card .select2-container .select2-selection--single .select2-selection__arrow { height: 32px; }
    .oi-card { display: none; border: 1px solid var(--so-border); border-radius: var(--so-radius); background: #fff; box-shadow: var(--so-shadow); margin-bottom: 10px; overflow: hidden; }
    .oi-card.open { display: block; border-color: #c7d2fe; }
    .oi-head {
        display: flex; align-items: center; gap: 10px; padding: 7px 12px; cursor: pointer; user-select: none;
        background: #fff;
    }
    .oi-head .oi-ico {
        width: 30px; height: 30px; border-radius: 9px; background: var(--so-primary-50); color: var(--so-primary);
        display: inline-flex; align-items: center; justify-content: center; font-size: 12px; flex: 0 0 auto;
    }
    .oi-head h6 { margin: 0; font-size: 13px; font-weight: 700; color: var(--so-ink); display: inline; }
    .oi-head small { color: var(--so-muted); font-size: 12px; margin-left: 8px; }
    @media (max-width: 767px) { .oi-head small { display: none; } }
    .oi-head .oi-chev { margin-left: auto; color: var(--so-muted); width: 26px; height: 26px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; }
    .oi-head:hover .oi-chev { background: #fff; color: var(--so-danger); }
    .oi-body { padding: 10px 12px 12px; border-top: 1px solid var(--so-border); }

    .oi-grid { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 10px; }
    @media (max-width: 767px) { .oi-grid { grid-template-columns: 1fr; } }
    .oi-label { font-size: 11px; font-weight: 600; color: var(--so-muted); margin-bottom: 3px; display: block; }
    #oi-text { height: 110px !important; min-height: 110px; font-size: 13px; line-height: 1.5; resize: vertical; }
    .oi-drop {
        min-height: 110px; border: 1.5px dashed #c9c5fb; border-radius: 12px; background: #fbfbff;
        display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;
        color: var(--so-muted); padding: 8px; cursor: pointer; transition: background .15s, border-color .15s;
    }
    .oi-drop:hover, .oi-drop.dragover { background: var(--so-primary-50); border-color: var(--so-primary); }
    .oi-drop .oi-drop-ico { width: 32px; height: 32px; border-radius: 50%; background: var(--so-primary-100); color: var(--so-primary);
        display: flex; align-items: center; justify-content: center; font-size: 14px; margin-bottom: 5px; }
    .oi-drop b { color: var(--so-ink); }
    .oi-drop small { display: block; margin-top: 4px; font-size: 12px; color: var(--so-faint); }
    .oi-files { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px; }
    .oi-file-chip { display: inline-flex; align-items: center; gap: 6px; background: var(--so-bg); border: 1px solid var(--so-border);
        color: var(--so-text); border-radius: 999px; padding: 3px 6px 3px 10px; font-size: 12px; max-width: 100%; }
    .oi-file-chip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 220px; }
    .oi-file-chip b { cursor: pointer; width: 18px; height: 18px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: var(--so-muted); }
    .oi-file-chip b:hover { background: var(--so-danger-50); color: var(--so-danger); }
    .oi-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--so-border); }
    .oi-check { display: inline-flex; align-items: center; gap: 7px; margin: 0; font-size: 13px; color: var(--so-text); cursor: pointer; }
    .oi-check input { accent-color: var(--so-primary); width: 15px; height: 15px; }
    #oi-status { font-size: 13px; margin-left: auto; }
    #oi-status.text-danger { color: var(--so-danger) !important; }

    /* results */
    .oi-tabs { display: flex; flex-wrap: wrap; gap: 5px; margin: 10px 0 8px; }
    .oi-tab { display: inline-flex; align-items: center; gap: 8px; border: 1px solid var(--so-border); border-radius: 999px;
        padding: 3px 10px; cursor: pointer; background: #fff; font-size: 12px; color: var(--so-text); transition: all .15s; }
    .oi-tab:hover { border-color: #c7d2fe; }
    .oi-tab.active { background: var(--so-primary); border-color: var(--so-primary); color: #fff; font-weight: 600; }
    .oi-tab.active .oi-badge { background: rgba(255,255,255,.22) !important; color: #fff !important; }
    .oi-tab.done { opacity: .55; }
    .oi-pane { border: 1px solid var(--so-border); border-radius: 10px; padding: 10px; background: #fff; }
    .oi-pane-head { display: grid; grid-template-columns: minmax(0, 2fr) repeat(3, minmax(0, 1fr)); gap: 10px; align-items: end; margin-bottom: 4px; }
    @media (max-width: 991px) { .oi-pane-head { grid-template-columns: 1fr 1fr; } }
    .oi-field label { font-size: 11px; font-weight: 600; color: var(--so-muted); margin-bottom: 3px; display: flex; align-items: center; gap: 6px; }
    .oi-pane-head + .oi-said, .oi-said { font-size: 11px; color: var(--so-faint); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .oi-note, .oi-dup { border-radius: 10px; padding: 6px 10px; font-size: 12.5px; margin-bottom: 8px; display: flex; gap: 8px; align-items: flex-start; }
    .oi-note { background: var(--so-warn-50); border: 1px solid #fde68a; color: #92400e; }
    .oi-dup { background: var(--so-danger-50); border: 1px solid #fecaca; color: #991b1b; }

    .oi-table-wrap { overflow: auto; border: 1px solid var(--so-border); border-radius: 8px; max-height: 46vh; }
    .oi-table { width: 100%; font-size: 13px; border-collapse: collapse; min-width: 720px; }
    .oi-table th { font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: var(--so-muted); background: var(--so-bg);
        padding: 5px 8px; border-bottom: 1px solid var(--so-border); font-weight: 700; text-align: left; position: sticky; top: 0; z-index: 1; }
    .oi-table td { padding: 4px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    .oi-table tbody tr:last-child td { border-bottom: 0; }
    .oi-table tr td:first-child { width: 36px; }
    .oi-table tr.st-ok td:first-child    { box-shadow: inset 3px 0 0 var(--so-success); }
    .oi-table tr.st-check td:first-child { box-shadow: inset 3px 0 0 var(--so-warn); }
    .oi-table tr.st-none td:first-child  { box-shadow: inset 3px 0 0 var(--so-danger); }
    .oi-table tr.st-user td:first-child  { box-shadow: inset 3px 0 0 var(--so-primary); }
    .oi-table tr.off td { opacity: .45; }
    .oi-table input[type=checkbox] { accent-color: var(--so-primary); width: 14px; height: 14px; margin-top: 8px; }
    .oi-raw { color: var(--so-ink); font-weight: 600; }
    .oi-meta { color: var(--so-faint); font-size: 11px; margin-top: 1px; }
    .oi-qty { width: 80px; text-align: right; }
    .oi-table td { vertical-align: middle !important; }
    .oi-table td:first-child, .oi-table td:nth-child(2) { vertical-align: top !important; padding-top: 8px; }
    .oi-table input[type=checkbox] { margin-top: 2px !important; }
    .oi-uom { margin-top: 0 !important; }
    .oi-uom { display: inline-block; margin-top: 6px; font-size: 12px; color: var(--so-muted); background: var(--so-bg); border-radius: 6px; padding: 2px 8px; }
    .oi-badge { display: inline-flex; align-items: center; border-radius: 999px; padding: 1px 7px; font-size: 10.5px; font-weight: 700; line-height: 1.35; white-space: nowrap; }
    .oi-field label .oi-badge { padding: 0 6px; font-size: 10px; }
    .oi-badge.ok { background: #dcfce7; color: #166534; }
    .oi-badge.check { background: #fef3c7; color: #92400e; }
    .oi-badge.none { background: #fee2e2; color: #991b1b; }
    .oi-badge.user { background: var(--so-primary-100); color: var(--so-primary-600); }
    .oi-sugg { margin-top: 3px; font-size: 11.5px; display: flex; flex-wrap: wrap; gap: 4px; align-items: center; }
    .oi-sugg a { display: inline-flex; gap: 4px; padding: 0 8px; border-radius: 999px; background: var(--so-bg); border: 1px solid var(--so-border);
        color: var(--so-text); text-decoration: none; }
    .oi-sugg a:hover { background: var(--so-primary-50); border-color: #c7d2fe; color: var(--so-primary-600); }
    .oi-sugg a .oi-meta { margin: 0; }
    .oi-forget { font-size: 11px; color: var(--so-danger); cursor: pointer; text-decoration: underline; }
    .oi-preview { margin: 10px 0 14px; border: 1px solid var(--so-border); border-radius: 10px; overflow: auto; max-height: 540px; background: var(--so-bg); }
    .oi-preview img { max-width: 100%; display: block; margin: 0 auto; }
    .oi-preview iframe { width: 100%; height: 540px; border: 0; }
    .oi-pane-foot { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--so-border); justify-content: flex-end; }
    .oi-pending { background: var(--so-primary-50); color: var(--so-primary-600); border-radius: 7px; padding: 5px 10px; font-size: 12.5px; margin-top: 8px; }
    .oi-legend { display: flex; flex-wrap: wrap; gap: 10px; font-size: 11px; color: var(--so-muted); margin: 0 0 5px; }
    .oi-legend i { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; }

    /* rows loaded into the SO table */
    #editable-table tr.oi-loaded td:first-child { box-shadow: inset 3px 0 0 var(--so-primary); }
    #editable-table .oi-price-diff { border-color: var(--so-warn) !important; background: var(--so-warn-50) !important; }
    #editable-table .oi-unit-check { border-color: var(--so-warn) !important; background: var(--so-warn-50) !important; }
    #editable-table .oi-stock-low { color: var(--so-danger) !important; font-weight: 700; }
    body.oi-dragging .oi-card { outline: 3px dashed var(--so-primary); outline-offset: 3px; }
</style>

<div class="oi-card" id="oi-card">
    <div class="oi-head" id="oi-toggle" role="button" title="Close import">
        <span class="oi-ico"><i class="fas fa-magic"></i></span>
        <div>
            <h6>Import order</h6><small>Paste a WhatsApp / typed order or drop PO files – read straight away, customers and products matched for you</small>
        </div>
        <i class="fas fa-times oi-chev" title="Close"></i>
    </div>
    <div class="oi-body" id="oi-body">
        <div class="oi-grid">
            <div>
                <label class="oi-label" for="oi-text">Paste order text</label>
                <textarea class="form-control" id="oi-text" placeholder="Deira Al shams MALABAR SUPERMARKET
Mixed pickle 1kg 2ctn
Mixed pickle 330g 1 ctn rate 45
Kunafa chocolate 95g 84 pcs 15.50

Leave a blank line, then the next customer's name, to paste several orders."></textarea>
            </div>
            <div>
                <span class="oi-label">Or drop PO files</span>
                <div class="oi-drop" id="oi-drop" tabindex="0">
                    <div class="oi-drop-ico"><i class="fas fa-cloud-upload-alt"></i></div>
                    <div><b>Drop PDFs or photos here</b> or click to choose</div>
                    <small>Several at once · you can also paste a screenshot into the text box</small>
                </div>
                <input type="file" id="oi-file-input" multiple accept=".pdf,image/*" style="display:none">
                <div class="oi-files" id="oi-files"></div>
            </div>
        </div>
        <div class="oi-actions">
            <button type="button" class="so-btn so-btn-ghost" id="oi-clear">Clear</button>
            <label class="oi-check"><input type="checkbox" id="oi-use-po-price"> Use the customer's PO price when given</label>
            <span id="oi-status" class="text-muted"></span>
        </div>
        <div id="oi-pending"></div>
        <div id="oi-results"></div>
    </div>
</div>
