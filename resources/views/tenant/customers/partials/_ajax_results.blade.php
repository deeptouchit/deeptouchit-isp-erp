<div data-customer-kpi-fragment>
    @include('tenant.customers.partials._kpi_strip')
</div>
<div data-customer-results-fragment>
    @include('tenant.customers.partials._table', [
        'isOnlineRoute' => $isOnlineRoute ?? false,
        'isDueRoute' => $isDueRoute ?? false,
        'isDisconnectedRoute' => $isDisconnectedRoute ?? false,
    ])
</div>
