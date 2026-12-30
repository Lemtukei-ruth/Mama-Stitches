<div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0 small">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Date</th>
                @if ($showItem)
                    <th>Item</th>
                @endif
                <th>Location</th>
                <th>Type</th>
                <th class="text-end">Quantity</th>
                <th class="text-end">Balance After</th>
                <th>Reason / Reference</th>
                <th>By</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr>
                    <td class="text-muted">{{ $movement->id }}</td>
                    <td class="text-nowrap">{{ $movement->created_at?->format('d M Y H:i') }}</td>
                    @if ($showItem)
                        <td>
                            <a href="{{ route('admin.inventory.items.show', $movement->stock_item_id) }}" class="text-decoration-none">
                                <code>{{ $movement->item->code }}</code>
                            </a>
                        </td>
                    @endif
                    <td>{{ $movement->location->name }}</td>
                    <td><span class="badge {{ $movement->movement_type->badgeClass() }}">{{ $movement->movement_type->label() }}</span></td>
                    <td class="text-end fw-semibold {{ (float) $movement->quantity < 0 ? 'text-danger' : 'text-success' }}">
                        {{ (float) $movement->quantity > 0 ? '+' : '' }}{{ \App\Models\StockItem::formatQty($movement->quantity) }}
                    </td>
                    <td class="text-end">{{ \App\Models\StockItem::formatQty($movement->balance_after) }}</td>
                    <td class="text-muted">
                        {{ $movement->reason ?? '' }}
                        @if ($movement->transfer_group_id)
                            <div><small>Transfer {{ \Illuminate\Support\Str::limit($movement->transfer_group_id, 8, '') }}</small></div>
                        @endif
                        @if ($movement->reference_type)
                            <div><small>{{ class_basename($movement->reference_type) }} #{{ $movement->reference_id }}</small></div>
                        @endif
                        @if (! $movement->reason && ! $movement->transfer_group_id && ! $movement->reference_type)
                            —
                        @endif
                    </td>
                    <td class="text-muted">{{ $movement->creator?->name ?? 'System' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $showItem ? 9 : 8 }}" class="text-center text-muted py-4">No movements recorded.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
