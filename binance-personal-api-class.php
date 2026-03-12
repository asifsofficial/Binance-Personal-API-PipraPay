<?php
$plugin_meta = [
    'Plugin Name'       => 'Binance Personal API',
    'Description'       => 'Accept Binance payments with automated verification. Generates a unique order number for each transaction and verifies payment using the Binance API.',
    'Version'           => '1.0.0',
    'Author'            => 'iPayees',
    'Author URI'        => 'https://ipayees.com/',
    'License'           => 'Proprietary',
    'License URI'       => 'https://ipayees.com/license/',
    'Requires at least' => '1.0.0',
    'Plugin URI'        => 'https://ipayees.com/',
    'Text Domain'       => 'binance-personal-api',
    'Domain Path'       => '/languages',
    'Requires PHP'      => '7.4'
];

if (!function_exists('pp_transaction_exists_by_txid')) {
    function pp_transaction_exists_by_txid($transaction_id) {
        global $db, $db_prefix;
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM `{$db_prefix}transaction` WHERE `payment_verify_id` = ?");
            $stmt->bind_param("s", $transaction_id);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $stmt->close();
            return $count > 0;
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('binance_generate_signature')) {
    function binance_generate_signature($query_string, $secret_key) {
        return hash_hmac('sha256', $query_string, $secret_key);
    }
}

if (!function_exists('is_currency_match')) {
    function is_currency_match($expected_currency, $trade_asset) {
        $expected = strtoupper($expected_currency);
        $found = strtoupper($trade_asset);
        if ($expected === $found) return true;
        if (($expected === 'USD' && $found === 'USDT') || ($expected === 'USDT' && $found === 'USD')) return true;
        return false;
    }
}

if (!function_exists('binance_verify_payment')) {
    function binance_verify_payment($api_key, $secret_key, $order_note, $expected_amount, $currency) {
        $result = ['status' => 'false', 'message' => 'API failed to execute.'];
        $url = 'https://api.binance.com/sapi/v1/pay/transactions';
        $params = [
            'timestamp' => round(microtime(true) * 1000),
            'recvWindow' => 5000,
            'startTime' => (round(microtime(true) * 1000) - (86400 * 30 * 1000)),
            'endTime' => round(microtime(true) * 1000),
        ];
        $query_string = http_build_query($params);
        $signature = binance_generate_signature($query_string, $secret_key);
        $signed_url = $url . '?' . $query_string . '&signature=' . $signature;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $signed_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-MBX-APIKEY: ' . $api_key]);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = json_decode($response, true);
        if ($http_code !== 200 || !isset($data['code']) || $data['code'] !== '000000') {
            $result['message'] = "Binance API connection failed: " . ($data['message'] ?? "Unknown Error (HTTP: {$http_code})");
            return $result;
        }
        $input_order_note = trim((string)$order_note);
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $trade) {
                $api_note = isset($trade['note']) ? (string)$trade['note'] : '';
                if (!empty($api_note) && $api_note === $input_order_note && $trade['orderType'] === 'C2C') {
                    $trade_amount = (float)$trade['amount'];
                    $trade_asset = strtoupper($trade['currency']);
                    if ($trade_amount > 0 && is_currency_match($currency, $trade_asset) && abs($trade_amount - $expected_amount) < 0.01) {
                        $result['status'] = 'true';
                        $result['message'] = "Payment verified successfully.";
                        $result['orderId'] = $trade['orderId'] ?? 'N/A';
                        $result['tradeAmount'] = $trade_amount;
                        $result['tradeCurrency'] = $trade_asset;
                        $result['tradeNote'] = $api_note;
                        $result['payerName'] = $trade['payerInfo']['name'] ?? 'N/A';
                        $result['payerBinanceId'] = $trade['payerInfo']['binanceId'] ?? 'N/A';
                        $result['transactionId'] = $trade['transactionId'] ?? 'N/A';
                        return $result;
                    } else {
                        $result['message'] = "Order Note found, but amount/currency mismatch.";
                        return $result;
                    }
                }
            }
        }
        $result['message'] = "Transaction not found with the provided Order Note.";
        return $result;
    }
}

if (!function_exists('binance_verify_payment_by_order_id')) {
    function binance_verify_payment_by_order_id($api_key, $secret_key, $order_id, $expected_amount, $currency) {
        $result = ['status' => 'false', 'message' => 'API failed to execute.'];
        $url = 'https://api.binance.com/sapi/v1/pay/transactions';
        $params = [
            'timestamp' => round(microtime(true) * 1000),
            'recvWindow' => 5000,
            'startTime' => (round(microtime(true) * 1000) - (86400 * 30 * 1000)),
            'endTime' => round(microtime(true) * 1000),
        ];
        $query_string = http_build_query($params);
        $signature = binance_generate_signature($query_string, $secret_key);
        $signed_url = $url . '?' . $query_string . '&signature=' . $signature;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $signed_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-MBX-APIKEY: ' . $api_key]);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = json_decode($response, true);
        if ($http_code !== 200 || !isset($data['code']) || $data['code'] !== '000000') {
            $result['message'] = "Binance API connection failed: " . ($data['message'] ?? "Unknown Error (HTTP: {$http_code})");
            return $result;
        }
        $input_order_id = trim((string)$order_id);
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $trade) {
                if (isset($trade['orderId']) && $trade['orderId'] === $input_order_id) {
                    $trade_amount = (float)$trade['amount'];
                    $trade_asset = strtoupper($trade['currency']);
                    if ($trade_amount > 0 && is_currency_match($currency, $trade_asset) && abs($trade_amount - $expected_amount) < 0.01) {
                        $result['status'] = 'true';
                        $result['message'] = "Payment verified successfully.";
                        $result['orderId'] = $trade['orderId'] ?? 'N/A';
                        $result['tradeAmount'] = $trade_amount;
                        $result['tradeCurrency'] = $trade_asset;
                        $result['tradeNote'] = $trade['note'] ?? 'N/A';
                        $result['payerName'] = $trade['payerInfo']['name'] ?? 'N/A';
                        $result['payerBinanceId'] = $trade['payerInfo']['binanceId'] ?? 'N/A';
                        $result['transactionId'] = $trade['transactionId'] ?? 'N/A';
                        return $result;
                    } else {
                        $result['message'] = "Order ID found, but amount/currency mismatch.";
                        return $result;
                    }
                }
            }
        }
        $result['message'] = "Order ID not found in recent transaction history.";
        return $result;
    }
}

function binance_personal_api_admin_page() {
    $viewFile = __DIR__ . '/views/admin-ui.php';
    if (file_exists($viewFile)) {
        include $viewFile;
    } else {
        echo "<div class='alert alert-warning'>Admin UI not found.</div>";
    }
}

function binance_personal_api_checkout_page($payment_id) {
    $viewFile = __DIR__ . '/views/checkout-ui.php';
    if (file_exists($viewFile)) {
        include $viewFile;
    } else {
        echo "<div class='alert alert-warning'>Checkout UI not found.</div>";
    }
}

