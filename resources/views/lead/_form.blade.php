{{-- Lead form — shared by lead.create and lead.edit (2026-11-10).
     Needs: $sources, $statuses, $users, $services, $leadTypes, $ipFields, $countries, $defaultCountry; $lead on edit.
     (2026-12-15) + $hasProfile, $hasLinkedin, $profileLists, $needLabel (prospect profile, SQL 98). --}}
@php
    $lead      = $lead ?? null;
    $v         = fn ($k, $d = null) => old($k, $lead ? $lead->{$k} : $d);
    $actTypes  = ['Call', 'Meeting', 'Email', 'WhatsApp', 'Follow-up', 'Note'];
    $dt        = fn ($x) => $x ? \Carbon\Carbon::parse($x)->format('Y-m-d\TH:i') : '';
    // a select whose saved value is no longer in the store's list still shows it
    $phoneDigitsMap = $countries->mapWithKeys(fn ($c) => [strtolower($c->iso_code) => (int) $c->phone_digits]);
    $withCur   = fn (array $list, $cur) => ($cur !== null && $cur !== '' && !in_array($cur, $list, true)) ? array_merge($list, [$cur]) : $list;
    $hasProfile  = $hasProfile ?? false;
    $hasLinkedin = $hasLinkedin ?? false;
    $profileLists = $profileLists ?? [];
@endphp
<style>
  .lf-grid { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:14px 16px; padding:16px 18px; }
  .lf-grid .w2 { grid-column:span 2; }
  @media (max-width: 900px) { .lf-grid { grid-template-columns:1fr 1fr; } }
  @media (max-width: 560px) { .lf-grid { grid-template-columns:1fr; } .lf-grid .w2 { grid-column:auto; } }
  .lf label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:4px; }
  .lf .fc { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px; font-size:.86rem; background:#fff; color:var(--ink); }
  .lf textarea.fc { height:auto; min-height:38px; padding:8px 11px; resize:vertical; }
  .lf .fc:focus { border-color:var(--accent); outline:none; box-shadow:var(--mz-focus-ring); }
  .lf .req::after { content:" *"; color:var(--bad); }
  .lf-warn { display:none; margin-top:5px; font-size:.76rem; color:var(--amber); }
  .lf-tabs { display:flex; gap:4px; padding:0 14px; border-bottom:1px solid var(--line); }
  .lf-tabs button { border:0; background:none; padding:12px 12px 10px; font-weight:600; font-size:.86rem; color:var(--muted); border-bottom:2px solid transparent; margin-bottom:-1px; cursor:pointer; }
  .lf-tabs button.on { color:var(--accent); border-bottom-color:var(--accent); }
  .lf-tabs .cnt { display:inline-block; min-width:18px; padding:0 5px; margin-left:4px; border-radius:99px; background:var(--soft); font-size:.72rem; }
  .lf-pane { padding:12px 14px 16px; }
  .lf-pane[hidden] { display:none; }
  .lf .mz-tbl td { padding:6px; white-space:normal; vertical-align:top; }
  .lf-rm { border:0; background:none; color:var(--bad); font-size:1.1rem; cursor:pointer; padding:6px; }
  .lf-add { margin-top:8px; border:1px dashed #c9cfe0; background:#fff; border-radius:9px; padding:7px 14px; font-weight:600; font-size:.82rem; color:var(--accent); cursor:pointer; }
  .lf-foot { display:flex; justify-content:flex-end; gap:8px; padding:12px 16px; border-top:1px solid var(--line); }
  .lf-btn { height:38px; padding:0 18px; border-radius:9px; font-weight:600; font-size:.86rem; display:inline-flex; align-items:center; gap:6px; cursor:pointer; border:1px solid #e3e7ef; background:#fff; color:#334155 !important; text-decoration:none; }
  .lf-btn.pri { border-color:var(--accent); background:var(--accent); color:#fff !important; }
  .lf-btn:disabled { opacity:.6; cursor:wait; }
  .lf .iti { width:100%; }
  .lf .iti input.fc { padding-left:92px !important; }
  .lf input.fu-over { border-color:var(--bad); background:var(--bad-soft); }
  .lf input.fu-soon { border-color:#e3a33a; background:var(--amber-soft); }
  .lf-sec { grid-column:1 / -1; display:flex; align-items:center; gap:10px; margin-top:4px; font-size:.78rem; font-weight:700; color:var(--accent); }
  .lf-sec::after { content:""; flex:1; height:1px; background:var(--line); }
  .lf-need { display:flex; flex-wrap:wrap; gap:6px; }
  .lf-need label { display:inline-flex; align-items:center; margin:0; padding:0 12px; height:34px; border:1px solid #e3e7ef; border-radius:99px; font-size:.8rem; font-weight:600;
    letter-spacing:0; text-transform:none; color:#334155; cursor:pointer; background:#fff; }
  .lf-need input { position:absolute; opacity:0; pointer-events:none; }
  .lf-need input:checked + span { color:var(--accent); }
  .lf-need label:has(input:checked) { border-color:var(--accent); background:#eef0ff; }
  .lf-need label:has(input:focus-visible) { box-shadow:var(--mz-focus-ring); }
  .lf .ig { position:relative; } .lf .ig span { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:.86rem; }
  .lf .ig input { padding-left:26px; }
  .lf .lf-tbc { display:inline-flex; align-items:center; gap:5px; margin:0; font-size:.72rem; font-weight:600; letter-spacing:0; text-transform:none; color:#475569; cursor:pointer; }
  .lf .lf-tbc input { width:14px; height:14px; accent-color:var(--accent); }
  .lf input[readonly].fc { background:#f8fafc; color:var(--muted); }
</style>

<div class="mz-card lf" style="overflow:hidden">
  <div class="mz-card-h" style="padding:12px 18px"><h3 style="margin:0;font-size:.95rem">Lead details</h3></div>
  <div class="lf-grid">
    <div class="w2">
      {{-- (2026-12-16) TBC = company not known yet (to be confirmed); the contact name identifies the lead --}}
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
        <label class="req" for="companyName">Company name</label>
        <label class="lf-tbc" title="Company not known yet: saved as TBC"><input type="checkbox" id="companyTbc" @checked(strtoupper(trim((string) $v('name'))) === 'TBC')> TBC (to be confirmed)</label>
      </div>
      <input type="text" name="name" id="companyName" class="fc" value="{{ $v('name') }}" required maxlength="255" autocomplete="off" @readonly(strtoupper(trim((string) $v('name'))) === 'TBC')>
      <div class="lf-warn" id="nameWarn"></div>
    </div>

    <div>
      <label>Type of service</label>
      @if(count($services))
        <select name="type_of_service" class="fc">
          <option value="">— select —</option>
          @foreach($withCur($services, $v('type_of_service')) as $o)<option value="{{ $o }}" @selected($v('type_of_service') === $o)>{{ $o }}</option>@endforeach
        </select>
      @else
        <input type="text" name="type_of_service" class="fc" value="{{ $v('type_of_service') }}" maxlength="100">
      @endif
    </div>
    <div>
      <label>Lead type</label>
      @if(count($leadTypes))
        <select name="lead_type" class="fc">
          <option value="">— select —</option>
          @foreach($withCur($leadTypes, $v('lead_type')) as $o)<option value="{{ $o }}" @selected($v('lead_type') === $o)>{{ $o }}</option>@endforeach
        </select>
      @else
        <input type="text" name="lead_type" class="fc" value="{{ $v('lead_type') }}" maxlength="100">
      @endif
    </div>

    @if($ipFields)
      <div class="w2"><label>Brands</label><input type="text" name="brands" class="fc" value="{{ $v('brands') }}" maxlength="500"></div>
      <div><label>Class</label><input type="text" name="class" class="fc" value="{{ $v('class') }}" maxlength="255"></div>
      <div><label>Country / jurisdiction</label><input type="text" name="country_jurisdiction" class="fc" value="{{ $v('country_jurisdiction') }}" maxlength="255"></div>
    @else
      {{-- keep any saved trademark values when the fields are hidden --}}
      @foreach(['brands', 'class', 'country_jurisdiction'] as $k)<input type="hidden" name="{{ $k }}" value="{{ $v($k) }}">@endforeach
    @endif

    <div>
      <label>Source</label>
      <select name="source_id" class="fc">
        <option value="">— select —</option>
        @foreach($sources as $s)<option value="{{ $s->id }}" @selected((string) $v('source_id') === (string) $s->id)>{{ $s->source_name }}</option>@endforeach
      </select>
    </div>
    <div>
      <label>Stage</label>
      <select name="status_id" class="fc">
        <option value="">— select —</option>
        @foreach($statuses as $s)<option value="{{ $s->id }}" @selected((string) $v('status_id', $lead ? null : optional($statuses->first())->id) === (string) $s->id)>{{ $s->status_name }}</option>@endforeach
      </select>
    </div>
    <div>
      <label>Lead owner</label>
      <select name="lead_owner" class="fc">
        <option value="">— select —</option>
        @foreach($users as $u)<option value="{{ $u->id }}" @selected((string) $v('lead_owner', $lead ? null : Auth::id()) === (string) $u->id)>{{ $u->name }}</option>@endforeach
      </select>
    </div>
    <div>
      <label>Assigned to</label>
      <select name="assigned_to" class="fc">
        <option value="">— select —</option>
        @foreach($users as $u)<option value="{{ $u->id }}" @selected((string) $v('assigned_to') === (string) $u->id)>{{ $u->name }}</option>@endforeach
      </select>
    </div>
    <div>
      <label>Potential value</label>
      <input type="number" step="0.01" min="0" name="potential_value" class="fc" value="{{ $v('potential_value') }}" style="text-align:right">
    </div>
    @if($hasWebsite ?? false)
      {{-- (2026-12-16) --}}
      <div class="w2">
        <label>Company website</label>
        <input type="text" name="website" class="fc" value="{{ $v('website') }}" maxlength="255" placeholder="e.g. acme.com" inputmode="url" autocomplete="off">
      </div>
    @endif

    @if($hasProfile)
      @php
        $pick = function (string $field, string $label) use ($profileLists, $v, $withCur) {
            $list = $profileLists[$field] ?? [];
            if (!count($list)) {
                return '<label>' . e($label) . '</label><input type="text" name="' . $field . '" class="fc" value="' . e($v($field)) . '" maxlength="100">';
            }
            $html = '<label>' . e($label) . '</label><select name="' . $field . '" class="fc"><option value="">— select —</option>';
            foreach ($withCur($list, $v($field)) as $o) $html .= '<option value="' . e($o) . '"' . ($v($field) === $o ? ' selected' : '') . '>' . e($o) . '</option>';
            return $html . '</select>';
        };
        $needs = $withCur($profileLists['need'] ?? [], $v('need'));
      @endphp
      <div class="lf-sec">Prospect profile</div>
      <div>{!! $pick('category', 'Category') !!}</div>
      <div>{!! $pick('company_size', 'Size (staff)') !!}</div>
      <div>{!! $pick('presence', 'Emirate / presence') !!}</div>
      <div>
        <label>Budget signal</label>
        <input type="text" name="budget_signal" class="fc" value="{{ $v('budget_signal') }}" maxlength="255" placeholder="e.g. Runs paid ads, new branch opening">
      </div>
      <div class="w2">
        <label>{{ $needLabel }} <span style="text-transform:none;letter-spacing:0;font-weight:500">(now / later)</span></label>
        @if(count($needs))
          <div class="lf-need" role="radiogroup">
            <label><input type="radio" name="need" value="" @checked(($v('need') ?? '') === '')><span>Not asked</span></label>
            @foreach($needs as $o)<label><input type="radio" name="need" value="{{ $o }}" @checked($v('need') === $o)><span>{{ $o }}</span></label>@endforeach
          </div>
        @else
          <input type="text" name="need" class="fc" value="{{ $v('need') }}" maxlength="50">
        @endif
      </div>
      <div>
        <label>Who to ask for</label>
        <input type="text" name="ask_for" class="fc" value="{{ $v('ask_for') }}" maxlength="255" placeholder="e.g. Marketing manager">
      </div>
      <div>
        <label>Instagram</label>
        <div class="ig"><span>@</span><input type="text" name="instagram" class="fc" value="{{ ltrim((string) $v('instagram'), '@') }}" maxlength="255" placeholder="handle or link"></div>
      </div>
      <div style="grid-column:1 / -1">
        <label>Why it qualifies</label>
        <textarea name="qualify_reason" class="fc" rows="2" maxlength="2000" placeholder="What makes this company a good fit">{{ $v('qualify_reason') }}</textarea>
      </div>
    @endif
  </div>

  <div class="lf-tabs">
    <button type="button" class="on" data-tab="contacts">Contacts <span class="cnt" id="cntContacts">0</span></button>
    <button type="button" data-tab="activities">Activities <span class="cnt" id="cntActivities">0</span></button>
  </div>

  <div class="lf-pane" id="pane-contacts">
    <div class="mz-scroll">
      <table class="mz-tbl" id="contactTable">
        <thead><tr><th>Name</th><th>Email</th><th style="width:260px">Phone</th><th>Role</th>@if($hasLinkedin)<th>LinkedIn</th>@endif<th style="width:40px"></th></tr></thead>
        <tbody>
          @foreach(optional($lead)->contacts ?? [] as $c)
            <tr>
              <td><input type="hidden" name="contact_id[]" value="{{ $c->id }}"><input type="text" name="contact_name[]" class="fc" value="{{ $c->contact_name }}" maxlength="255"></td>
              <td><input type="email" name="email[]" class="fc" value="{{ $c->email }}" maxlength="255"></td>
              <td><input type="tel" name="phone[]" class="fc contact-phone-input" data-value="{{ $c->phone }}"><input type="hidden" name="full_phone[]" class="contact-full-phone" value="{{ $c->phone }}"></td>
              <td><input type="text" name="role[]" class="fc" value="{{ $c->role }}" maxlength="100"></td>
              @if($hasLinkedin)<td><input type="text" name="linkedin[]" class="fc" value="{{ $c->linkedin }}" maxlength="255" placeholder="linkedin.com/in/…"></td>@endif
              <td><button type="button" class="lf-rm" title="Remove"><i class="mdi mdi-close"></i></button></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <button type="button" class="lf-add" id="addContact"><i class="mdi mdi-plus"></i> Add contact</button>
  </div>

  <div class="lf-pane" id="pane-activities" hidden>
    <div class="mz-scroll">
      <table class="mz-tbl" id="activityTable">
        <thead><tr><th style="width:150px">Type</th><th style="width:200px">Date</th><th>Description</th><th style="width:200px">Next follow-up</th><th style="width:40px"></th></tr></thead>
        <tbody>
          @foreach(optional($lead)->activities ?? [] as $a)
            <tr>
              <td><input type="hidden" name="activity_id[]" value="{{ $a->id }}">
                <select name="activity_type[]" class="fc">
                  @foreach($withCur($actTypes, $a->activity_type) as $t)<option value="{{ $t }}" @selected($a->activity_type === $t)>{{ $t }}</option>@endforeach
                </select></td>
              <td><input type="datetime-local" name="activity_date[]" class="fc" value="{{ $dt($a->activity_date) }}"></td>
              <td><textarea name="description[]" class="fc" rows="1">{{ $a->description }}</textarea></td>
              <td><input type="datetime-local" name="next_follow_up_date[]" class="fc fu" value="{{ $dt($a->follow_up_date) }}"></td>
              <td><button type="button" class="lf-rm" title="Remove"><i class="mdi mdi-close"></i></button></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <button type="button" class="lf-add" id="addActivity"><i class="mdi mdi-plus"></i> Add activity</button>
  </div>

  <div class="lf-foot">
    <a href="{{ $lead ? route('leads.show', $lead->id) : route('leads.index') }}" class="lf-btn">Cancel</a>
    <button type="submit" class="lf-btn pri" id="leadSave"><i class="mdi mdi-content-save-outline"></i> {{ $lead ? 'Save changes' : 'Save lead' }}</button>
  </div>
</div>

<template id="tplContact">
  <tr>
    <td><input type="text" name="contact_name[]" class="fc" maxlength="255"></td>
    <td><input type="email" name="email[]" class="fc" maxlength="255"></td>
    <td><input type="tel" name="phone[]" class="fc contact-phone-input"><input type="hidden" name="full_phone[]" class="contact-full-phone"></td>
    <td><input type="text" name="role[]" class="fc" maxlength="100"></td>
    @if($hasLinkedin)<td><input type="text" name="linkedin[]" class="fc" maxlength="255" placeholder="linkedin.com/in/…"></td>@endif
    <td><button type="button" class="lf-rm" title="Remove"><i class="mdi mdi-close"></i></button></td>
  </tr>
</template>
<template id="tplActivity">
  <tr>
    <td><select name="activity_type[]" class="fc">@foreach($actTypes as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></td>
    <td><input type="datetime-local" name="activity_date[]" class="fc"></td>
    <td><textarea name="description[]" class="fc" rows="1"></textarea></td>
    <td><input type="datetime-local" name="next_follow_up_date[]" class="fc fu"></td>
    <td><button type="button" class="lf-rm" title="Remove"><i class="mdi mdi-close"></i></button></td>
  </tr>
</template>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
<script>
(function () {
  const PHONE_DIGITS = {!! json_encode($phoneDigitsMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const DEFAULT_ISO  = {!! json_encode(strtolower(optional($defaultCountry)->iso_code ?? 'ae'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const NAME_URL     = {!! json_encode(url('/check-name-exists'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const EXCEPT_ID    = {!! json_encode(optional($lead)->id, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const CSRF         = {!! json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

  // phone with country picker; the full international number goes in full_phone[]
  function initPhone(input) {
    if (!input || input._iti || !window.intlTelInput) return;
    const iti = window.intlTelInput(input, {
      utilsScript: 'https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js',
      separateDialCode: true, preferredCountries: ['ae', 'sa', 'in', 'us', 'gb'], initialCountry: DEFAULT_ISO,
    });
    input._iti = iti;
    // the old code used an undefined maxDigits, which threw on every keystroke
    const maxDigits = () => PHONE_DIGITS[(iti.getSelectedCountryData().iso2 || '').toLowerCase()] || 15;
    const hidden = input.closest('td').querySelector('.contact-full-phone');
    const sync = () => {
      let d = input.value.replace(/\D/g, '');
      if (d.length > maxDigits()) d = d.slice(0, maxDigits());
      if (input.value !== d) input.value = d;
      input.setAttribute('maxlength', maxDigits());
      hidden.value = d ? iti.getNumber() : '';
    };
    input.addEventListener('input', sync);
    input.addEventListener('blur', sync);
    input.addEventListener('countrychange', sync);
    if (input.dataset.value) { iti.setNumber(input.dataset.value); }
    if (input.dataset.value && !input.value) input.value = input.dataset.value.replace(/\D/g, '');
  }

  const cT = document.querySelector('#contactTable tbody'), aT = document.querySelector('#activityTable tbody');
  const counts = () => {
    document.getElementById('cntContacts').textContent = cT.children.length;
    document.getElementById('cntActivities').textContent = aT.children.length;
  };

  function followUpColours() {
    const today = new Date(); today.setHours(0, 0, 0, 0);
    document.querySelectorAll('.lf input.fu').forEach(inp => {
      inp.classList.remove('fu-over', 'fu-soon');
      if (!inp.value) return;
      const d = new Date(inp.value); d.setHours(0, 0, 0, 0);
      const days = Math.round((d - today) / 864e5);
      if (days < 0) inp.classList.add('fu-over'); else if (days <= 2) inp.classList.add('fu-soon');
    });
  }

  document.querySelectorAll('.lf-tabs button').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('.lf-tabs button').forEach(x => x.classList.toggle('on', x === b));
    document.getElementById('pane-contacts').hidden = b.dataset.tab !== 'contacts';
    document.getElementById('pane-activities').hidden = b.dataset.tab !== 'activities';
  }));

  document.getElementById('addContact').addEventListener('click', () => {
    cT.insertAdjacentHTML('beforeend', document.getElementById('tplContact').innerHTML);
    const row = cT.lastElementChild; initPhone(row.querySelector('.contact-phone-input')); row.querySelector('input').focus(); counts();
  });
  document.getElementById('addActivity').addEventListener('click', () => {
    aT.insertAdjacentHTML('beforeend', document.getElementById('tplActivity').innerHTML);
    const row = aT.lastElementChild, now = new Date(); now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    row.querySelector('[name="activity_date[]"]').value = now.toISOString().slice(0, 16);
    row.querySelector('textarea').focus(); counts();
  });
  document.querySelector('.lf').addEventListener('click', e => {
    const rm = e.target.closest('.lf-rm'); if (rm) { rm.closest('tr').remove(); counts(); }
  });
  document.querySelector('.lf').addEventListener('change', e => { if (e.target.matches('input.fu')) followUpColours(); });

  // duplicate name warning (leads and customers in this company)
  const nameInput = document.getElementById('companyName'), warn = document.getElementById('nameWarn');
  const tbc = document.getElementById('companyTbc');
  let typedName = nameInput.value.trim().toUpperCase() === 'TBC' ? '' : nameInput.value;
  tbc.addEventListener('change', () => {
    if (tbc.checked) { typedName = nameInput.value.trim().toUpperCase() === 'TBC' ? typedName : nameInput.value; nameInput.value = 'TBC'; nameInput.readOnly = true; warn.style.display = 'none'; }
    else { nameInput.readOnly = false; nameInput.value = typedName; nameInput.focus(); }
  });
  nameInput.addEventListener('blur', () => {
    const name = nameInput.value.trim();
    warn.style.display = 'none';
    if (!name || name.toUpperCase() === 'TBC') return;   // many leads can be TBC
    fetch(NAME_URL, { method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify({ name: name, except_id: EXCEPT_ID }) })
      .then(r => r.json()).then(d => {
        if (!d.exists) return;
        warn.textContent = '⚠ This name already exists in ' + (d.in_leads && d.in_customers ? 'leads and customers' : d.in_leads ? 'leads' : 'customers') + '.';
        warn.style.display = 'block';
      }).catch(() => {});
  });

  document.getElementById('leadForm').addEventListener('submit', function () {
    document.querySelectorAll('.contact-phone-input').forEach(inp => {
      const h = inp.closest('td').querySelector('.contact-full-phone');
      if (inp._iti) h.value = inp.value.replace(/\D/g, '') ? inp._iti.getNumber() : '';
      else h.value = inp.value.trim();   // phone library not loaded: keep what was typed
    });
    const b = document.getElementById('leadSave'); b.disabled = true; b.innerHTML = 'Saving…';
  });

  document.querySelectorAll('.contact-phone-input').forEach(initPhone);
  followUpColours(); counts();
})();
</script>
