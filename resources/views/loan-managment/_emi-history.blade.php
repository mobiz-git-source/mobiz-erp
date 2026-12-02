{{-- Skip / reschedule history of one installment, read from its remarks (2026-11-02), shown after the due date.
     @include('loan-managment._emi-history', ['emi' => $emi, 'fd' => $fd]) --}}
@if(empty($GLOBALS['loanEmiTagCss']))
@php $GLOBALS['loanEmiTagCss'] = true; @endphp
<style>
    /* reschedule / skip history: inline after the date, one line */
    .emi-tag { display:inline-flex; align-items:center; gap:4px; font-size:.7rem; color:#6b7280; margin-left:6px; }
    .emi-tag b { font-size:.62rem; font-weight:700; letter-spacing:.03em; text-transform:uppercase; border-radius:5px; padding:0 5px; }
    .emi-tag.moved b { background:#eef0ff; color:#4f46c7; }
    .emi-tag.skip b  { background:#e2e3e5; color:#41464b; }
    .emi-tag.carry b { background:#e7f8fb; color:#0a8fa8; }
    .emi-tag[title] { cursor:help; }
</style>
@endif
@php
    // history kept in the installment's remarks by skip / reschedule (2026-11-02)
    $hist = [];
    foreach (preg_split('/\s*\|\s*/', (string) $emi->remarks) as $part) {
        if (preg_match('/Rescheduled on (\d{4}-\d{2}-\d{2})(?: \((.*)\))?: (\d{4}-\d{2}-\d{2}) -> (\d{4}-\d{2}-\d{2})/', $part, $mm)) {
            $hist[] = ['moved', 'Rescheduled', 'from ' . $fd($mm[3]), trim(($mm[2] ?? '') . ' · on ' . $fd($mm[1]), ' ·')];
        } elseif (preg_match('/^Deferred \((.*)\) - appended as new EMI #(\d+) due (\d{4}-\d{2}-\d{2})/', $part, $mm)) {
            $hist[] = ['skip', 'Skipped', 'to EMI #' . $mm[2] . ' · ' . $fd($mm[3]), $mm[1]];
        } elseif (preg_match('/^Deferred \((.*)\) - merged into EMI #(\d+) due (\d{4}-\d{2}-\d{2})/', $part, $mm)) {
            $hist[] = ['skip', 'Skipped', 'into EMI #' . $mm[2] . ' · ' . $fd($mm[3]), $mm[1]];
        } elseif (preg_match('/Carried forward from skipped EMI #(\d+)/', $part, $mm)) {
            $hist[] = ['carry', 'Carried', 'from EMI #' . $mm[1], ''];
        } elseif (preg_match('/Merged EMI #(\d+) into this installment/', $part, $mm)) {
            $hist[] = ['carry', 'Merged', 'incl. EMI #' . $mm[1], ''];
        }
    }
@endphp
@foreach($hist as [$cls, $tag, $text, $why])<span class="emi-tag {{ $cls }}" @if($why) title="{{ $why }}" @endif><b>{{ $tag }}</b>{{ $text }}</span>@endforeach
