<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Aturan Biaya, Komisi & Pencairan Dana Terpadu FoodieCampus
    |--------------------------------------------------------------------------
    | - min_product_price: Rp5.000 harga dasar minimal produk (tidak berlaku untuk varian)
    | - buyer_service_fee: Rp500 flat (ditanggung pembeli, sama untuk Midtrans/QRIS & COD)
    | - seller_commission_rate: 5% dari subtotal produk (sama untuk Midtrans/QRIS & COD)
    | - cod_debt_cap: Rp10.000 batas maksimal tagihan komisi & titipan layanan COD toko
    | - withdrawal_min_amount: Rp30.000 minimal penarikan saldo penjual
    | - withdrawal_cooldown_days: 7 hari (maks. 1x penarikan selesai per minggu)
    | - withdrawal_transfer_fee: Rp0 (gratis biaya transfer)
    */
    'min_product_price' => (int) env('FC_MIN_PRODUCT_PRICE', 5000),
    'buyer_service_fee' => (int) env('FC_BUYER_SERVICE_FEE', 500),
    'seller_commission_rate' => (float) env('FC_SELLER_COMMISSION_RATE', 0.05),
    'cod_debt_cap' => (int) env('FC_COD_DEBT_CAP', 10000),

    'withdrawal_min_amount' => (int) env('FC_WITHDRAWAL_MIN_AMOUNT', 30000),
    'withdrawal_cooldown_days' => (int) env('FC_WITHDRAWAL_COOLDOWN_DAYS', 7),
    'withdrawal_transfer_fee' => (int) env('FC_WITHDRAWAL_TRANSFER_FEE', 0),

    'contact' => [
        'location' => 'Lingkungan Kampus UIN Walisongo, Semarang',
        'email' => null,
        'whatsapp_number' => '6287741938973',
        'whatsapp_display' => '+62 877-4193-8973',
        'instagram_handle' => null,
        'instagram_url' => null,
        'support_hours' => 'Senin – Sabtu, 07.00 – 20.00 WIB',
    ],
];
