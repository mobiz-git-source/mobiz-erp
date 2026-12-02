{{-- (2026-11-17) modern print: the layout is in partials/note-print (shared by the four notes) --}}
@include('partials.note-print', ['docTitle' => 'TAX CREDIT NOTE', 'partyLabel' => 'Customer', 'shareDoc' => 'credit-note', 'party' => $record->customer])
