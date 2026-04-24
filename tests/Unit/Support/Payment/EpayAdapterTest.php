<?php

declare(strict_types=1);

use App\Support\Payment\EpayAdapter;

// ─── Property 7：支付签名验证正确性 ──────────────────────────────────────────

test('Property 7: valid signature passes verification', function () {
    $adapter = new EpayAdapter('https://pay.example.com', 'pid123', 'secret_key_abc');

    for ($i = 0; $i < 100; $i++) {
        $params = [
            'pid'          => 'pid123',
            'type'         => 'alipay',
            'out_trade_no' => 'ORDER' . random_int(100000, 999999),
            'trade_no'     => 'TRADE' . random_int(100000, 999999),
            'money'        => (string) (random_int(1, 10000) / 100),
            'trade_status' => 'TRADE_SUCCESS',
        ];

        // 生成正确签名
        $signParams = $params;
        ksort($signParams);
        $signStr         = http_build_query($signParams) . 'secret_key_abc';
        $params['sign']      = md5($signStr);
        $params['sign_type'] = 'MD5';

        expect($adapter->verifyCallback($params))->toBeTrue();
    }
});

test('Property 7: tampered params fail verification', function () {
    $adapter = new EpayAdapter('https://pay.example.com', 'pid123', 'secret_key_abc');

    for ($i = 0; $i < 100; $i++) {
        $params = [
            'pid'          => 'pid123',
            'out_trade_no' => 'ORDER' . random_int(100000, 999999),
            'money'        => '10.00',
            'trade_status' => 'TRADE_SUCCESS',
        ];

        ksort($params);
        $signStr         = http_build_query($params) . 'secret_key_abc';
        $params['sign']      = md5($signStr);
        $params['sign_type'] = 'MD5';

        // 篡改金额
        $tampered          = $params;
        $tampered['money'] = '999.99';

        expect($adapter->verifyCallback($tampered))->toBeFalse();
    }
});

test('Property 7: wrong sign fails verification', function () {
    $adapter = new EpayAdapter('https://pay.example.com', 'pid123', 'secret_key_abc');

    $params = [
        'pid'          => 'pid123',
        'out_trade_no' => 'ORDER123456',
        'money'        => '10.00',
        'trade_status' => 'TRADE_SUCCESS',
        'sign'         => 'invalid_sign_value',
        'sign_type'    => 'MD5',
    ];

    expect($adapter->verifyCallback($params))->toBeFalse();
});
