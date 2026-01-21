# QNB 3D Host Gateway for WooCommerce

This plugin adds a QNB 3D Host payment gateway for WooCommerce.

## Requirements

- WordPress + WooCommerce
- QNB Merchant ID, MbrId, MerchantPass (3D key)
- API user code/password (API role)
- Your server IP must be registered with QNB

## Installation

1. Upload this plugin to your WordPress `wp-content/plugins` directory.
2. Activate **QNB 3D Host Gateway for WooCommerce**.
3. Go to **WooCommerce > Settings > Payments > QNB 3D Host** and fill the settings.

## Configuration Notes

- **MbrId** is usually `5` for QNB. Confirm with the bank.
- **MerchantID** is your merchant id (example: `086800000030098`).
- **MerchantPass** is your 3D key.
- **User Code / User Password** must be API role credentials.
- **Currency Code** uses numeric ISO (TRY = `949`).
- **Test Mode** uses `https://vpostest.qnb.com.tr/Gateway/3DHost.aspx`.
- **Production URL** default is `https://vpos.qnb.com.tr/Gateway/3DHost.aspx`.

The plugin automatically sets **OkUrl** and **FailUrl** to the WooCommerce callback:

```
https://your-site.com/?wc-api=wc_gateway_qnb_3dhost
```

## Hash Details (from QNB docs)

Request hash:

```
hash_str = MbrId + OrderId + PurchAmount + OkUrl + FailUrl + TxnType + InstallmentCount + rnd + MerchantPass
hash = base64(sha1(hash_str))
```

Response hash:

```
hash_str = MerchantID + MerchantPass + OrderId + AuthCode + ProcReturnCode + 3DStatus + ResponseRnd + UserCode
hash = base64(sha1(hash_str))
```

## Testing

1. Enable **Test Mode** and use test credentials.
2. Place an order and complete the 3D Secure flow.
3. Verify the order status updates to **Processing/Completed**.

If there are issues, enable **Debug Log** in the gateway settings and check logs at:

```
WooCommerce > Status > Logs
```
