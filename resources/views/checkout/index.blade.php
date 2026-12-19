@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    @php
        $checkoutLabels = [
            'address_section' => 'Alamat pengiriman',
            'add_new_address' => 'Tambah alamat',
            'shipping_section' => 'Kurir',
            'voucher_section' => 'Voucher',
            'voucher_placeholder' => 'Kode voucher',
            'apply_voucher' => 'Pakai',
            'voucher_invalid' => __('shop.checkout.voucher_invalid'),
            'payment_section' => 'Metode pembayaran',
            'summary_section' => 'Ringkasan pembayaran',
            'processing' => 'Memproses…',
            'submit' => 'Buat Pesanan',
        ];
    @endphp

    <div class="mb-6"><p class="text-xs uppercase tracking-widest text-[#E5A93C]">IEMMarket</p><h1 class="mt-1 text-2xl font-bold">Checkout</h1><p class="mt-1 text-sm text-[var(--text-secondary)]">Pesanan akan dipisah berdasarkan toko.</p></div>
    <div id="checkout-console-app" data-shipping-url="{{ route('api.shipping.rates') }}" data-voucher-url="{{ route('api.checkout.voucher') }}" data-address-url="{{ route('addresses.store') }}" data-checkout-url="{{ route('checkout.store') }}"></div>
    <script id="checkout-initial-data" type="application/json">@json($checkoutPayload)</script>
    <script id="checkout-labels-data" type="application/json">@json($checkoutLabels)</script>
@endsection
