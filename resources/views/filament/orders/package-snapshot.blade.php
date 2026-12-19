@if ($getRecord()->package_snapshot)
    @include('shop.partials.package-purchase-details', ['snapshot' => $getRecord()->package_snapshot])
@endif
