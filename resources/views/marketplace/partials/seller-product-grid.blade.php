@include('marketplace.partials.product-grid', [
    'products' => $products,
    'gridClass' => 'grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-5'
])
