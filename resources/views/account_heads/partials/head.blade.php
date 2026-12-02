<tr>
    <td>{{ $index }}</td>

    <td style="text-align:left; padding-left: {{ $level * 20 }}px;
        font-weight: {{ $accountHead->classification == 'Group' ? 'bold' : 'normal' }}">
        {{ $accountHead->Code }}
    </td>

    <td style="text-align:left; 
        font-weight: {{ $accountHead->classification == 'Group' ? 'bold' : 'normal' }}">
        {{ $accountHead->name }}
    </td>

    <td style="text-align: left">{{ $accountHead->account_type }}</td>
    <td style="text-align: left">{{ $accountHead->classification }}</td>
@php
    $specialFlags = [];
    if (!empty($accountHead->is_emp_receivable))      $specialFlags[] = 'Is Employee Receivable';
    if (!empty($accountHead->is_emp_discount))        $specialFlags[] = 'Is Employee Discount';
    if (!empty($accountHead->is_sales_discount))      $specialFlags[] = 'Is Sales Discount';
    if (!empty($accountHead->is_purchase_discount))   $specialFlags[] = 'Is Purchase Discount';
    if (!empty($accountHead->is_emp_sales_deduction)) $specialFlags[] = 'Is Employee Sales Deduction';
    if (!empty($accountHead->is_round_off)) $specialFlags[] = 'Is Round Off';
    if (!empty($accountHead->is_customer_advance))    $specialFlags[] = 'Is Customer Advance';
    if (!empty($accountHead->is_supplier_advance))    $specialFlags[] = 'Is Supplier Advance';
    if (!empty($accountHead->is_salary_advance_clearing))    $specialFlags[] = 'Is Salary Advance Clearing';
    if (!empty($accountHead->is_customer_group))    $specialFlags[] = 'Is Customer Group';
    if (!empty($accountHead->is_supplier_group))    $specialFlags[] = 'Is Supplier Group';
    if (!empty($accountHead->is_bank))    $specialFlags[] = 'Is Bank';
    if (!empty($accountHead->is_salesman_cash_collection))    $specialFlags[] = 'Is SalesMan Cash Collection';
    if (!empty($accountHead->is_inventory_write_off))    $specialFlags[] = 'Is Inventory Write-Off';
    if (!empty($accountHead->is_pdc_receivable))    $specialFlags[] = 'Is PDC Receivable';
    if (!empty($accountHead->is_pdc_payable))    $specialFlags[] = 'Is PDC Payable';
    if (!empty($accountHead->is_card_clearing))    $specialFlags[] = 'Is Card Clearing';
    if (!empty($accountHead->is_rebate))    $specialFlags[] = 'Is Rebate';
    if (!empty($accountHead->is_bank_charges))    $specialFlags[] = 'Is Bank Charges';
    if (!empty($accountHead->is_cost_of_goods_purchase))    $specialFlags[] = 'Is Cost of Goods Purchase';
    
@endphp

<td style="text-align: left; vertical-align: top;">
    @if (count($specialFlags))
        @foreach ($specialFlags as $flag)
            <div>{{ $flag }}</div>
        @endforeach
    @else
        <!-- — -->
    @endif
</td>

    <td>
    <a class="btn btn-warning btn-sm"
       href="{{ url('account-heads.edit', $accountHead->id) }}">
        Edit
    </a>

   <form action="{{ route('account-heads.destroy', $accountHead->id) }}" 
      method="POST" 
      style="display:inline-block;"
      onsubmit="return confirm('Are you sure you want to delete this account?');">
    @csrf
    @method('DELETE')
       <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
    <button class="btn btn-danger btn-sm">Delete</button>
</form>
</td>
</tr>

{{-- Display child accounts --}}
@if ($accountHead->children && $accountHead->children->count())
    @foreach ($accountHead->children as $child)
        @include('account_heads.partials.head', [
            'accountHead' => $child,
            'level' => $level + 1,
            'index' => ''
        ])
    @endforeach
@endif
