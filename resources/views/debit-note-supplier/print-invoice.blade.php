{{-- (2026-11-17) modern print: the layout is in partials/note-print (shared by the four notes) --}}
@include('partials.note-print', ['docTitle' => 'TAX DEBIT NOTE', 'partyLabel' => 'Supplier', 'shareDoc' => 'supplier-debit-note', 'party' => $record->supplier])
