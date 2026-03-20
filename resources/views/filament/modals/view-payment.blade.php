<div class="space-y-4">
    <div>
        <p class="text-sm text-gray-500 mb-2">Order Screenshot</p>
        @if($order->screenshot)
            <img src="{{ asset('storage/' . $order->screenshot) }}" alt="Order Screenshot" class="w-full rounded border border-gray-200">
        @else
            <div class="p-8 bg-gray-100 rounded text-center text-gray-600">
                <p>No screenshot uploaded</p>
            </div>
        @endif
    </div>
</div>
