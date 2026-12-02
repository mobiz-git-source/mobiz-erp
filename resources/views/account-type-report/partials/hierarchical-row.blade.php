@php
    $hasChildren     = isset($account->children) && count($account->children) > 0;
    $hasTransactions = $account->classification === 'Normal'
                        && isset($account->transactions)
                        && count($account->transactions) > 0;
    $canToggle   = $hasChildren || $hasTransactions;
    $indentClass = 'account-level-' . $level;
    $rowId       = 'account-row-' . $account->id;
@endphp

{{-- Parent Account Row --}}
<tr class="hierarchical-row {{ $account->classification === 'Group' ? 'table-light' : '' }}"
    id="{{ $rowId }}"
    data-id="{{ $account->id }}"
    data-parent="{{ $account->parent_id ?? '' }}"
    data-level="{{ $level }}">

    <td class="{{ $indentClass }}">
        @if($canToggle)
            <button type="button"
                    class="toggle-children btn btn-sm btn-outline-primary"
                    data-id="{{ $account->id }}"
                    data-expanded="0"
                    aria-expanded="false">
                <i class="fa fa-plus-circle"></i>
            </button>
        @else
            <span style="display:inline-block;width:34px;"></span>
        @endif

        @if($account->classification === 'Group')
            <i class="fa fa-folder text-warning"></i>
            <strong>{{ $account->name }}</strong>
            <small class="text-muted">(Group)</small>
        @else
            <i class="fa fa-file text-secondary"></i>
            {{ $account->name }}
            <small class="text-muted">(Ledger)</small>
        @endif
    </td>

    <td class="text-right {{ $account->classification === 'Group' ? 'fw-bold' : '' }}">
        {{ number_format($account->group_dr ?? $account->total_dr ?? $account->dr ?? 0, $currencyDecimals ?? 2) }}
    </td>
    <td class="text-right {{ $account->classification === 'Group' ? 'fw-bold' : '' }}">
        {{ number_format($account->group_cr ?? $account->total_cr ?? $account->cr ?? 0, $currencyDecimals ?? 2) }}
    </td>
    <td class="text-right {{ $account->classification === 'Group' ? 'fw-bold' : '' }}">
        @php
            $balance = $account->group_balance ?? $account->balance ?? (($account->dr ?? 0) - ($account->cr ?? 0));
            $balanceClass = $balance > 0 ? 'text-danger' : ($balance < 0 ? 'text-success' : '');
        @endphp
        <span class="{{ $balanceClass }}">
            {{ number_format(abs($balance), $currencyDecimals ?? 2) }}
            {{ $balance > 0 ? 'Dr' : ($balance < 0 ? 'Cr' : '') }}
        </span>
    </td>
    <td class="text-right">
        <span class="badge {{ $account->classification === 'Group' ? 'bg-warning' : 'bg-secondary' }}">
            {{ $account->classification }}
        </span>
    </td>
</tr>

{{-- Transactions: plain sibling rows (no tbody) --}}
@if($hasTransactions)
    @foreach($account->transactions as $transaction)
        @if($transaction->dr != 0 || $transaction->cr != 0)
            <tr class="transaction-row" data-parent="{{ $account->id }}">
                <td style="padding-left: {{ 40 + ($level * 20) }}px;">
                    <small class="text-muted">
                        <i class="fa fa-arrow-right"></i>
                        {{ \Carbon\Carbon::parse($transaction->in_date)->format('d/m/Y') }} |
                        {{ $transaction->reference_no }}
                        @if($transaction->description)
                            <br><em>{{ Str::limit($transaction->description, 40) }}</em>
                        @endif
                    </small>
                </td>
                <td class="text-right">
                    @if($transaction->dr > 0)
                        {{ number_format($transaction->dr, $currencyDecimals ?? 2) }}
                    @endif
                </td>
                <td class="text-right">
                    @if($transaction->cr > 0)
                        {{ number_format($transaction->cr, $currencyDecimals ?? 2) }}
                    @endif
                </td>
                <td class="text-right">
                    @php
                        $transBalance = $transaction->dr - $transaction->cr;
                        $transClass = $transBalance > 0 ? 'text-danger' : ($transBalance < 0 ? 'text-success' : '');
                    @endphp
                    <small class="{{ $transClass }}">
                        {{ number_format(abs($transBalance), $currencyDecimals ?? 2) }}
                        {{ $transBalance > 0 ? 'Dr' : ($transBalance < 0 ? 'Cr' : '') }}
                    </small>
                </td>
                <td class="text-right">
                    <small class="badge bg-info">Transaction</small>
                </td>
            </tr>
        @endif
    @endforeach
@endif

{{-- Children: recursively rendered as SIBLING rows, not inside a nested tbody --}}
@if($hasChildren)
    @foreach($account->children as $child)
        @include('account-type-report.partials.hierarchical-row', [
            'account' => $child,
            'level'   => $level + 1,
        ])
    @endforeach
@endif