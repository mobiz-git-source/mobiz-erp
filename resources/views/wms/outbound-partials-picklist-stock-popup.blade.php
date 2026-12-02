<div class="modal-header">
    <h5 class="modal-title">Stock Allocation for {{ $detail->item->name ?? 'Item' }}</h5>
    <button type="button" class="close" data-dismiss="modal">&times;</button>
</div>
<div class="modal-body">
    <table class="table table-bordered table-sm">
        <thead>
            <tr>
                <th>Bin</th>
                <th>Available Qty</th>
                <th>Allocated Qty</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stockAllocations as $alloc)
                <tr>
                    <td>{{ $alloc['bin'] }}</td>
                    <td>{{ $alloc['available'] }}</td>
                    <td>{{ $alloc['allocated'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center">No stock available</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
</div>
