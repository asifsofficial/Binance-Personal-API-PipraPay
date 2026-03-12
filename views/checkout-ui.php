<?php
    global $db_prefix;
    
    $transaction_details = pp_get_transation($payment_id);
    $setting = pp_get_settings();
    $faq_list = pp_get_faq();
    $support_links = pp_get_support_links();
    
    // Use system standards for branding (colors + info)
    $brand_colors = [
        'global_text_color' => $setting['response'][0]['global_text_color'] ?? '#000',
        'primary' => $setting['response'][0]['primary_button_color'] ?? '#007bff',
        'button_bg' => $setting['response'][0]['primary_button_color'] ?? '#007bff',
        'button_text' => $setting['response'][0]['button_text_color'] ?? '#fff',
        'button_hover' => $setting['response'][0]['button_hover_color'] ?? '#0056b3',
        'button_text_hover' => $setting['response'][0]['button_hover_text_color'] ?? '#fff'
    ];
    
    $plugin_slug = 'binance-personal-api';
    $plugin_info = pp_get_plugin_info($plugin_slug);
    $settings = pp_get_plugin_setting($plugin_slug);
    
    $transaction_amount = convertToDefault($transaction_details['response'][0]['transaction_amount'], $transaction_details['response'][0]['transaction_currency'], $settings['currency'] ?? 'USD');
    $transaction_fee = safeNumber($settings['fixed_charge'] ?? 0) + ($transaction_amount * (safeNumber($settings['percent_charge'] ?? 0) / 100));
    $transaction_amount = $transaction_amount + $transaction_fee;
    
    session_start();
    
    $hash = crc32($payment_id);
    $order_number = (abs($hash) % 90000) + 10000;

    if (isset($_GET['action']) && $_GET['action'] == 'verify_payment') {
        header('Content-Type: application/json');
        
        $apiKey = $settings['api_key'] ?? null;
        $secretKey = $settings['secret_key'] ?? null;
        $orderNumberToCheck = $_POST['order_number'] ?? null;
        
        if (!$apiKey || !$secretKey || !$orderNumberToCheck) {
            echo json_encode(["status" => "false", "message" => "Configuration error."]);
            exit();
        }

        $verification_result = binance_verify_payment($apiKey, $secretKey, $orderNumberToCheck, $transaction_amount, $settings['currency']);
        
        if ($verification_result['status'] === "true") {
            $real_transaction_id = $verification_result['orderId'] ?? 'N/A';
            $sender_info = $verification_result['payerBinanceId'] ?? ($verification_result['payerName'] ?? 'N/A');
            if (pp_set_transaction_byid($payment_id, $plugin_slug, $plugin_info['plugin_name'], $sender_info, $real_transaction_id, 'completed')) {
                echo json_encode($verification_result);
                unset($_SESSION['order_number_' . $payment_id]);
            } else {
                echo json_encode(["status" => "false", "message" => "Payment found but failed to update system."]);
            }
        } else {
            echo json_encode($verification_result);
        }
        exit();
    }
    
    if(isset($_POST['binance-personal-api-manual'])){
        header('Content-Type: application/json');
        
        global $db, $db_host, $db_user, $db_pass, $db_name, $db_prefix;
        if (!isset($db)) {
            $config_path = null;
            $start = __DIR__;
            for ($i = 0; $i < 8; $i++) {
                $root = dirname($start, $i + 1);
                $cfg = $root . '/pp-config.php';
                if (is_file($cfg) && is_readable($cfg)) {
                    $config_path = realpath($cfg);
                    break;
                }
            }
            if ($config_path) {
                require_once $config_path;
                $db = new mysqli($db_host, $db_user, $db_pass, $db_name);
            } else {
                 echo json_encode(["status" => "false", "message" => "Critical Error: Could not establish database connection."]);
                 exit();
            }
        }

        $order_id = $_POST['order_id'] ?? "";
        
        if(empty($order_id)){
            echo json_encode(["status" => "false", "message" => "Please provide a valid Binance Order ID."]);
            exit();
        }

        if (pp_transaction_exists_by_txid($order_id)) {
            echo json_encode(["status" => "false", "message" => "This Order ID has already been used. If you believe this is an error, please contact support."]);
            exit();
        }
        
        $apiKey = $settings['api_key'] ?? null;
        $secretKey = $settings['secret_key'] ?? null;

        if (!$apiKey || !$secretKey) {
            echo json_encode(["status" => "false", "message" => "Gateway configuration error."]);
            exit();
        }

        $verification_result = binance_verify_payment_by_order_id($apiKey, $secretKey, $order_id, $transaction_amount, $settings['currency']);
        
        if ($verification_result['status'] === 'true') {
            $real_transaction_id = $verification_result['orderId'] ?? 'N/A';
            $sender_info = $verification_result['payerBinanceId'] ?? ($verification_result['payerName'] ?? 'N/A');
            if (pp_set_transaction_byid($payment_id, $plugin_slug, $plugin_info['plugin_name'], $sender_info, $real_transaction_id, 'completed')) {
                echo json_encode($verification_result);
            } else {
                echo json_encode(["status" => "false", "message" => "Payment verified but failed to update the system."]);
            }
        } else {
            echo json_encode($verification_result);
        }
        exit();
    }
    
    // Branding Logic Cleaned Up
    $brand_name_for_title = $setting['response'][0]['site_name'] ?? 'PipraPay';
    $favicon_url = pp_get_site_url() . '/external/media/favicon.png';
    $brand_logo_for_display = pp_get_site_url() . '/external/media/favicon.png';
    $brand_name_for_display = $setting['response'][0]['site_name'] ?? 'PipraPay';
    
    if(!empty($transaction_details['response'][0]['brand_id'])){
        $brand_id = $transaction_details['response'][0]['brand_id'];
        $brand_response = json_decode(getData($db_prefix.'brands', 'WHERE id="'.$brand_id.'"'), true);
        if($brand_response['status'] == true && !empty($brand_response['response'])){
            $brand_data = $brand_response['response'][0];
            $brand_name_for_title = $brand_data['brand_name'] ?? $brand_name_for_title;
            $brand_name_for_display = $brand_data['brand_name'] ?? $brand_name_for_display;
            
            if(!empty($brand_data['brand_icon'])){
                $favicon_url = (strpos($brand_data['brand_icon'], 'http') === 0) ? $brand_data['brand_icon'] : pp_get_site_url() . $brand_data['brand_icon'];
                $brand_logo_for_display = $favicon_url;
            }
        }
    } else {
        if(isset($setting['response'][0]['favicon']) && $setting['response'][0]['favicon'] != "--"){
            $favicon_url = (strpos($setting['response'][0]['favicon'], 'http') === 0) ? $setting['response'][0]['favicon'] : pp_get_site_url() . $setting['response'][0]['favicon'];
            $brand_logo_for_display = $favicon_url;
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($settings['display_name'] ?? 'Binance Personal API')?> - <?php echo $brand_name_for_title?></title>
    <link rel="icon" type="image/x-icon" href="<?php echo $favicon_url?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
    <style>
        :root {
            --primary: <?php echo $brand_colors['primary'] ?? '#00cec9'?>;
            --secondary: #00cec9;
            --success: #00b894;
            --danger: #d63031;
            --warning: #fdcb6e;
            --dark: #2d3436;
            --light: #f5f6fa;
            --gray: #636e72;
            --border: #dfe6e9;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
            <?php
                $_active_theme_slug = $setting['response'][0]['gateway_theme'] ?? '';
                if (!empty($_active_theme_slug)) {
                    $_theme_cfg = pp_get_theme_setting($_active_theme_slug);
                    if (!empty($_theme_cfg['bg_image'])) {
                        echo "background-image: url('/external/media/" . htmlspecialchars($_theme_cfg['bg_image']) . "');";
                        echo "background-size: cover;";
                        echo "background-position: center;";
                        echo "background-repeat: no-repeat;";
                        echo "background-attachment: fixed;";
                    }
                }
            ?>
            color: var(--dark);
            line-height: 1.6;
        }
        
        .accordion-button:not(.collapsed) {
            color: var(--bs-accordion-active-color);
            background-color: transparent;
            box-shadow: inset 0 calc(-1 * transparent) 0 transparent;
        }
        
        .payment-container {
            max-width: 600px;
            margin: 2rem auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        
        .payment-header {
            display: flex;
            background: var(--light);
            border-radius: 8px;
            padding: 1rem;
            align-items: center;
            margin-top: 1.5rem;
            margin-left: 1.5rem;
            color: <?php echo $setting['response'][0]['global_text_color']?>;
            margin-right: 1.5rem;
            justify-content: space-between;
        }
        
        .payment-logo {
            font-weight: 700;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .payment-logo img {
            height: 30px;
        }
        
        .merchant-info {
            margin-top: 1rem;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .payment-body {
            padding: 1.5rem;
        }
        
        /* Updated Payment Amount Section */
        .payment-amount {
            display: flex;
            background: var(--light);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            align-items: center;
            position: relative;
        }
        
        .merchant-logo {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            margin-right: 1rem;
            background: white;
            padding: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .merchant-details {
            flex: 1;
        }
        
        .merchant-name {
            font-weight: 600;
            margin-bottom: 0.1rem;
            line-height: 1;
        }
        
        .amount-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: <?php echo $setting['response'][0]['global_text_color'] ?? '#000'?>;
        }
        
        .amount-label {
            font-size: 0.8rem;
            color: var(--gray);
        }
        
        .list-unstyled {
            border: 1px solid #dfe6e9;
            border-radius: 8px;
            padding: 1rem;
        }
        
        .list-unstyled li {
            display: flex;
            align-items: center;
            min-height: 40px;
        }
        
        .list-unstyled .step-icon {
            width: 24px;
            height: 24px;
            flex-shrink: 0;
            background-color: <?php echo hexToRgba($brand_colors['primary'] ?? '#007bff', 0.1); ?>;
            color: <?php echo $brand_colors['primary'] ?? '#007bff'; ?>;
        }
        
        .btn-pay {
            width: 100%;
            padding: 1rem;
            background: <?php echo $brand_colors['button_bg'] ?? '#007bff'; ?>;
            color: <?php echo $brand_colors['button_text'] ?? '#ffffff'; ?>;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-pay:hover {
            background: <?php echo $brand_colors['button_hover'] ?? '#0056b3'; ?>;
            color: <?php echo $brand_colors['button_text_hover'] ?? '#ffffff'; ?>;
        }
        
        .payment-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border);
            font-size: 0.8rem;
            color: var(--gray);
            text-align: center;
            background: #fdfdfd;
        }
        
        .secure-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .btn-link-custom {
            color: <?php echo $brand_colors['primary'] ?? '#007bff'; ?>;
            text-decoration: none;
            font-size: 0.9rem;
            cursor: pointer;
            margin-top: 10px;
            display: block;
        }
        
        .waiting-message {
            transition: opacity 0.5s ease-in-out;
        }
        
        .loading-container {
            text-align: center;
            padding: 2rem;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .loading-container h5 {
            color: <?php echo $brand_colors['global_text_color']?>;
            margin: 1rem 0 0.5rem 0;
            font-weight: 600;
        }
        
        .loading-container p {
            color: var(--gray);
            margin: 0;
            font-size: 0.9rem;
        }
        
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(0, 0, 0, 0.1);
            border-left-color: <?php echo $brand_colors['global_text_color']?>;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        @media (max-width: 576px) {
            .payment-container {
                margin: 0;
                border-radius: 0;
                min-height: 100vh;
            }
            
            .payment-amount {
                padding: 0.75rem;
            }
            
            .merchant-logo {
                width: 50px;
                height: 50px;
                margin-right: 0.75rem;
            }
            
            .amount-value {
                font-size: 1rem;
            }
            
            .amount-label {
                font-size: 0.75rem;
            }
        }
                
        @media (max-width: 767px) {
          
          .payment-header{
            margin-top: 15px;
            margin-left: 15px;
            margin-right: 15px;
          }
          .payment-body {
            padding: 15px;
          }
            .payment-header{
                margin-top: 15px;
                margin-left: 15px;
                margin-right: 15px;
            }
            .payment-body {
                padding: 15px;
            }
            
            .btn-pay {
                width: 100%;
                padding: 0.9rem;
                background: <?php echo $brand_colors['button_bg'] ?? '#007bff'; ?>;
                color: <?php echo $brand_colors['button_text'] ?? '#ffffff'; ?>;
                border: none;
                border-radius: 8px;
                font-size: 0.9rem;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
            }
        }
        
        .list-unstyled{
            border: 1px solid #dddddd;
            border-radius: 8px;
            padding: 19px;
        }
        .list-unstyled li{
            height: 40px;
            font-size: 15px;
            align-items: center;
        }
        .list-unstyled li button{
            font-size: 10px;
        }
        
        .bg-primary{
            background-color: <?php echo hexToRgba($brand_colors['global_text_color'], 0.1);?> !important;
        }
        .text-primary{
            color: <?php echo $brand_colors['global_text_color']?> !important;
        }
        
        .btn-primary{
            background-color: <?php echo $brand_colors['button_bg'] ?? '#007bff'; ?> !important;
            border: 1px solid <?php echo $brand_colors['button_bg'] ?? '#007bff'; ?> !important;
            color: <?php echo $brand_colors['button_text'] ?? '#ffffff'; ?> !important;
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="payment-header">
            <i class="fas fa-arrow-left" style="cursor: pointer;" onclick="location.href='<?php echo pp_get_paymentlink($payment_id)?>'"></i>
        </div>
        
        <div class="payment-body">
            <center>
                <img src="<?php echo pp_get_site_url().'/pp-content/plugins/'.$plugin_info['plugin_dir'].'/'.$plugin_slug.'/assets/icon.png';?>" style=" height: 50px; margin-bottom: 20px; ">
            </center>

            <div class="payment-amount">
                <img src="<?php if(isset($setting['response'][0]['favicon'])){if($setting['response'][0]['favicon'] == "--"){echo 'https://cdn.piprapay.com/media/favicon.png';}else{echo $setting['response'][0]['favicon'];};}else{echo 'https://cdn.piprapay.com/media/favicon.png';}?>" alt="Merchant Logo" class="merchant-logo">
                <div class="merchant-details">
                    <div class="merchant-name"><?php echo $setting['response'][0]['site_name']?></div>
                    <div class="amount-value"><?php echo number_format($transaction_amount,2).' '.($settings['currency'] ?? 'USD')?></div>
                </div>
            </div>
            
            <div class="payment-form">
                
                <?php if (!empty($settings['qrcode_url'])): ?>
                <div id="qrcode-section" style="text-align: center; margin-bottom: 1.5rem; border: 1px solid #dfe6e9; border-radius: 8px; padding: 1rem;">
                    <p class="fw-semibold mb-2" style="color: <?php echo $brand_colors['global_text_color']?>;">Scan QR Code for Payment</p>
                    <p class="mb-2" style="color: var(--primary); font-size: 0.85rem;">Scan with Binance App to pay</p>
                    <img src="<?php echo htmlspecialchars($settings['qrcode_url']); ?>" alt="Binance QR Code" style="max-width: 200px; height: auto; display: block; margin: 0 auto;">
                    <div class="alert alert-warning mt-3 small" role="alert">
                        <i class="fas fa-exclamation-triangle me-1"></i> **Important:** You must still enter the <span class="fw-bold">Order Number</span> in the payment note for automated verification.
                    </div>
                </div>
                <?php endif; ?>
                
                <div id="payment-instructions">
                    <ul class="list-unstyled">
                         <li><div class="rounded-circle d-flex align-items-center justify-content-center me-3 step-icon">1</div><p class="mb-0">Open your <span class="fw-semibold" style="color: <?php echo $brand_colors['global_text_color']?>;">Binance</span> app.</p></li><hr class="my-2">
                        <li><div class="rounded-circle d-flex align-items-center justify-content-center me-3 step-icon">2</div><p class="mb-0">Choose to <span class="fw-semibold" style="color: <?php echo $brand_colors['global_text_color']?>;">Send to a Binance User</span>.</p></li><hr class="my-2">
                        <li><div class="rounded-circle d-flex align-items-center justify-content-center me-3 step-icon">3</div><p class="mb-0">Enter the email/ID: <span class="fw-semibold" style="color: <?php echo $brand_colors['global_text_color']?>;"><?php echo htmlspecialchars($settings['binance_email_id'] ?? '') ?></span></p></li><hr class="my-2">
                        <li><div class="rounded-circle d-flex align-items-center justify-content-center me-3 step-icon">4</div><p class="mb-0">Enter the Amount: <span class="fw-semibold" style="color: <?php echo $brand_colors['global_text_color']?>;;"><?php echo number_format($transaction_amount,2).' '.htmlspecialchars($settings['currency'] ?? '') ?></span></p></li><hr class="my-2">
                        <li><div class="rounded-circle d-flex align-items-center justify-content-center me-3 step-icon">5</div><p class="mb-0">Add this <span class="fw-semibold" style="color: <?php echo $brand_colors['global_text_color']?>;">Order Number</span> to the payment note: <span class="fw-semibold" style="color: <?php echo $brand_colors['primary'] ?? '#007bff'; ?>;"><?php echo $order_number; ?></span></p></li>
                    </ul>
                    <button class="btn-pay mt-3" id="confirm-payment-btn">I Have Sent The Payment</button>
                </div>

                <div id="waiting-for-payment" style="display: none;">
                    <div class="loading-container">
                        <div class="spinner"></div>
                        <p id="waiting-message-text" class="waiting-message">Waiting for payment confirmation...</p>
                        <a href="#" id="show-manual-form" class="btn-link-custom">My payment is not showing up. Verify with Order ID.</a>
                    </div>
                </div>
                
                <div id="manual-recovery-form" style="display: none; padding: 1.5rem 0;">
                    <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i> If automated detection fails, enter your Binance **Order ID** below to verify directly.</div>
                    <div class="mb-3">
                        <label class="form-label">Binance Order ID <span class="text-danger">*</span></label>
                        <input type="text" class="form-control manual-order-id" placeholder="Enter your Binance Order ID">
                    </div>
                    <span class="manual-response-message"></span>
                    <button class="btn-pay mt-3" id="submit-manual-btn">Verify Payment</button>
                </div>
                
                <div id="payment-success" style="display: none; padding: 20px 0;">
                    <h3 class="text-success text-center mb-3"><i class="fas fa-check-circle me-2"></i> Payment Successful!</h3>
                    <p class="text-center text-muted small mb-4">Here is a summary of your transaction. You will be redirected shortly.</p>
                    <ul class="list-group" id="transaction-glimpse"></ul>
                </div>

            </div>
        </div>
        
        <div class="payment-footer">
            <div>Your payment is secured with 256-bit encryption</div>
            <div class="secure-badge">
                <span>Powered by <a href="https://piprapay.com/" target="blank" style="color: <?php echo $setting['response'][0]['global_text_color']?>; text-decoration: none"><strong style="cursor: pointer">PipraPay</strong></a></span>
            </div>
        </div>
    </div>

    <script>
        function showSuccessScreen(data) {
            document.getElementById('waiting-for-payment').style.display = 'none';
            document.getElementById('manual-recovery-form').style.display = 'none';
            document.getElementById('payment-instructions').style.display = 'none';
            
            const qrcodeSection = document.getElementById('qrcode-section');
            if (qrcodeSection) qrcodeSection.style.display = 'none';

            const glimpseContainer = document.getElementById('transaction-glimpse');
            glimpseContainer.innerHTML = `
                <li class="list-group-item d-flex justify-content-between align-items-center"><span>Payer Nickname:</span><span class="fw-semibold">${data.payerName || 'N/A'}</span></li>
                <li class="list-group-item d-flex justify-content-between align-items-center"><span>Payer Binance ID:</span><span class="fw-semibold">${data.payerBinanceId || 'N/A'}</span></li>
                <li class="list-group-item d-flex justify-content-between align-items-center"><span>Amount:</span><span class="fw-semibold">${(data.tradeAmount ? parseFloat(data.tradeAmount).toFixed(2) : 'N/A')} ${data.tradeCurrency || ''}</span></li>
                <li class="list-group-item d-flex justify-content-between align-items-center"><span>Order Note:</span><span class="fw-semibold">${data.tradeNote || 'N/A'}</span></li>
                <li class="list-group-item d-flex justify-content-between align-items-center"><span>Binance Order ID:</span><span class="fw-semibold small">${data.orderId || 'N/A'}</span></li>
                <li class="list-group-item d-flex justify-content-between align-items-center"><span>Binance Transaction ID:</span><span class="fw-semibold small">${data.transactionId || 'N/A'}</span></li>
            `;
            
            document.getElementById('payment-success').style.display = 'block';
            
            setTimeout(function() {
                window.location.href = "<?php echo pp_get_paymentlink($payment_id)?>";
            }, 8000);
        }
            
        document.getElementById('confirm-payment-btn').addEventListener('click', function() {
            document.getElementById('payment-instructions').style.display = 'none';
            const qrcodeSection = document.getElementById('qrcode-section');
            if (qrcodeSection) qrcodeSection.style.display = 'none';
            document.getElementById('waiting-for-payment').style.display = 'block';

            const waitingMessages = [
                "Contacting Binance servers...",
                "Securely checking for your transaction...",
                "Almost there, just a moment...",
                "Confirming the details, please wait...",
                "This can take a minute, don't close the page!"
            ];
            let messageIndex = 0;
            const messageElement = document.getElementById('waiting-message-text');
            let messageInterval = setInterval(function() {
                messageElement.style.opacity = '0';
                setTimeout(() => {
                    messageIndex = (messageIndex + 1) % waitingMessages.length;
                    messageElement.textContent = waitingMessages[messageIndex];
                    messageElement.style.opacity = '1';
                }, 500);
            }, 4000);


            let paymentInterval = setInterval(function() {
                $.ajax({
                    type: "POST",
                    url: "<?php echo pp_get_paymentlink($payment_id)?>?method=<?php echo $plugin_slug; ?>&action=verify_payment",
                    data: { "order_number": "<?php echo $order_number; ?>" },
                    dataType: 'json',
                    success: function (response) {
                        if(response && response.status === "true"){
                            clearInterval(paymentInterval);
                            clearInterval(messageInterval);
                            showSuccessScreen(response);
                        }
                    }
                });
            }, 8000);

            document.getElementById('waiting-for-payment').dataset.paymentIntervalId = paymentInterval;
            document.getElementById('waiting-for-payment').dataset.messageIntervalId = messageInterval;
        });

        document.getElementById('show-manual-form').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('waiting-for-payment').style.display = 'none';
            document.getElementById('manual-recovery-form').style.display = 'block';
            
            let paymentIntervalId = document.getElementById('waiting-for-payment').dataset.paymentIntervalId;
            if (paymentIntervalId) clearInterval(parseInt(paymentIntervalId));

            let messageIntervalId = document.getElementById('waiting-for-payment').dataset.messageIntervalId;
            if (messageIntervalId) clearInterval(parseInt(messageIntervalId));
        });
        
        document.getElementById('submit-manual-btn').addEventListener('click', function() {
            var order_id = document.querySelector(".manual-order-id").value;
            var responseBox = document.querySelector(".manual-response-message");
            var submitBtn = this;
            
            if(order_id.trim() === ""){
                responseBox.innerHTML = '<div class="alert alert-danger mt-2">Please enter your Binance Order ID.</div>';
                return;
            }
            
            submitBtn.innerHTML = '<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';
            submitBtn.disabled = true;
            responseBox.innerHTML = '';
            
            $.ajax({
                type: "POST",
                url: "<?php echo pp_get_paymentlink($payment_id)?>?method=<?php echo $plugin_slug; ?>",
                data: { "binance-personal-api-manual": "<?php echo $payment_id?>", "order_id": order_id },
                dataType: 'json',
                success: function (response) {
                    if(response.status === "true" || response.status === true){
                        responseBox.innerHTML = '';
                        showSuccessScreen(response);
                    } else {
                        responseBox.innerHTML = `<div class="alert alert-danger mt-2">${response.message}</div>`;
                        submitBtn.innerHTML = 'Verify Payment';
                        submitBtn.disabled = false;
                    }
                },
                error: function() {
                    submitBtn.innerHTML = 'Verify Payment';
                    submitBtn.disabled = false;
                    responseBox.innerHTML = '<div class="alert alert-danger mt-2">An unexpected error occurred. Please try again.</div>';
                }
            });
        });
    </script>
</body>
</html>
