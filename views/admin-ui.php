<?php
    $plugin_slug = 'binance-personal-api';
    $plugin_info = pp_get_plugin_info($plugin_slug);
    $settings = pp_get_plugin_setting($plugin_slug);
?>

<form id="smtpSettingsForm" method="post" action="">
    <div class="page-header">
      <div class="row align-items-end">
        <div class="col-sm mb-2 mb-sm-0">
          <h1 class="page-header-title">Edit Gateway</h1>
        </div>
      </div>
    </div>

    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="d-grid gap-3 gap-lg-5">
          <div class="card">
            <div class="card-header"><h2 class="card-title h4">Gateway Information</h2></div>
            <div class="card-body">
                <input type="hidden" name="action" value="plugin_update-submit">
                <input type="hidden" name="plugin_slug" value="<?php echo $plugin_slug?>">
                <div class="row mb-4">
                  <div class="col-sm-6">
                    <label for="name" class="col-sm-12 col-form-label form-label">Name</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="name" id="name" value="<?= htmlspecialchars($settings['name'] ?? $plugin_info['plugin_name']) ?>" readonly>
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                  <div class="col-sm-6">
                    <label for="display_name" class="col-sm-12 col-form-label form-label">Display name</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="display_name" id="display_name" value="<?= htmlspecialchars($settings['display_name'] ?? $plugin_info['plugin_name']) ?>">
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                </div>

                <div class="row mb-4">
                  <div class="col-sm-6">
                    <label for="min_amount" class="col-sm-12 col-form-label form-label">Min amount</label>
                    <div class="input-group">
                      <span class="input-group-text">USD</span>
                      <input type="text" class="form-control" name="min_amount" id="min_amount" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');" value="<?= htmlspecialchars($settings['min_amount'] ?? '0') ?>">
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                  <div class="col-sm-6">
                    <label for="max_amount" class="col-sm-12 col-form-label form-label">Max amount</label>
                    <div class="input-group">
                      <span class="input-group-text">USD</span>
                      <input type="text" class="form-control" name="max_amount" id="max_amount" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');" value="<?= htmlspecialchars($settings['max_amount'] ?? '0') ?>">
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                </div>

                <div class="row mb-4">
                  <div class="col-sm-6">
                    <label for="fixed_charge" class="col-sm-12 col-form-label form-label">Fixed charge</label>
                    <div class="input-group">
                      <span class="input-group-text">USD</span>
                      <input type="text" class="form-control" name="fixed_charge" id="fixed_charge" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');" value="<?= htmlspecialchars($settings['fixed_charge'] ?? '0') ?>">
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                  <div class="col-sm-6">
                    <label for="percent_charge" class="col-sm-12 col-form-label form-label">Percent charge</label>
                    <div class="input-group">
                      <span class="input-group-text">USD</span>
                      <input type="text" class="form-control" name="percent_charge" id="percent_charge" oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');" value="<?= htmlspecialchars($settings['percent_charge'] ?? '0') ?>">
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                </div>

                <div class="row mb-4">
                  <div class="col-sm-6">
                    <label for="status" class="col-sm-12 col-form-label form-label">Status</label>
                    <div class="input-group">
                      <select class="form-select" name="status" id="status">
                        <?php $status_gateway = isset($settings['status']) ? strtolower($settings['status']) : ''; ?>
                        <option value="disable" <?php echo ($status_gateway === 'disable') ? 'selected' : ''; ?>>Disable</option>
                        <option value="enable" <?php echo ($status_gateway === 'enable') ? 'selected' : ''; ?>>Enable</option>
                      </select>
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                  <div class="col-sm-6">
                    <label for="category" class="col-sm-12 col-form-label form-label">Category</label>
                    <div class="input-group">
                      <select class="form-control" name="category" id="category">
                        <?php 
                            $current_category = $settings['category'] ?? 'International';
                            $categories = ['Mobile Banking', 'IBanking', 'Card', 'International'];
                            foreach ($categories as $cat) {
                                $selected = ($cat === $current_category) ? 'selected' : '';
                                echo "<option value=\"$cat\" $selected>$cat</option>";
                            }
                        ?>
                      </select>
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                </div>

                <div class="row mb-4">
                  <div class="col-sm-6">
                    <label for="currency" class="col-sm-12 col-form-label form-label">Currency</label>
                    <div class="input-group">
                      <input type="text" class="form-control" name="currency" id="currency" value="USD" readonly>
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                </div>
            </div>
          </div>
          
          <div class="card">
            <div class="card-header"><h2 class="card-title h4">Configuration</h2></div>
            <div class="card-body">
                <div class="row mb-4">
                  <div class="col-sm-12">
                    <label for="binance_email_id" class="col-sm-12 col-form-label form-label">Binance Email or ID</label>
                    <div class="input-group">
                      <input type="text" class="form-control" name="binance_email_id" id="binance_email_id" value="<?= htmlspecialchars($settings['binance_email_id'] ?? '') ?>">
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                </div>
                <div class="row mb-4">
                  <div class="col-sm-12">
                    <label for="qrcode_url" class="col-sm-12 col-form-label form-label">Binance QR Code URL (Optional)</label>
                    <div class="input-group">
                      <input type="url" class="form-control" name="qrcode_url" id="qrcode_url" value="<?= htmlspecialchars($settings['qrcode_url'] ?? '') ?>" placeholder="https://example.com/your-binance-qr.png">
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                </div>
                <div class="row mb-4">
                  <div class="col-sm-6">
                    <label for="api_key" class="col-sm-12 col-form-label form-label">API Key</label>
                    <div class="input-group">
                      <input type="text" class="form-control" name="api_key" id="api_key" value="<?= htmlspecialchars($settings['api_key'] ?? '') ?>">
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                  <div class="col-sm-6">
                    <label for="secret_key" class="col-sm-12 col-form-label form-label">Secret Key</label>
                    <div class="input-group">
                      <input type="text" class="form-control" name="secret_key" id="secret_key" value="<?= htmlspecialchars($settings['secret_key'] ?? '') ?>">
                    </div>
                    <div class="text-secondary mt-2"> </div>
                  </div>
                </div>
            </div>
          </div>
          <div id="ajaxResponse"></div>
          <button type="submit" class="btn btn-primary btn-primary-add" style="max-width: 150px;">Save Settings</button>
        </div>
      </div>
    </div>
</form>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">      
<script src="../external/assets/vendor/tom-select/dist/js/tom-select.complete.min.js"></script>
<script>
    $(document).ready(function() {
        $('#smtpSettingsForm').on('submit', function(e) {
            e.preventDefault();
            document.querySelector(".btn-primary-add").innerHTML = '<div class="spinner-border text-light spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>';
            $.ajax({
                url: $(this).attr('action'), type: 'POST', data: new FormData(this), processData: false, contentType: false, dataType: 'json',
                success: function(response) {
                    document.querySelector(".btn-primary-add").innerHTML = 'Save Settings';
                    let alertClass = response.status ? 'alert-success' : 'alert-danger';
                    $('#ajaxResponse').removeClass('alert-success alert-danger').addClass('alert ' + alertClass + ' mb-3').html(response.message);
                },
                error: function() {
                    document.querySelector(".btn-primary-add").innerHTML = 'Save Settings';
                    $('#ajaxResponse').removeClass('alert-success').addClass('alert alert-danger mb-3').html('An error occurred. Please try again.');
                }
            });
        });
    });
</script>

