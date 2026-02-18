if (!window.realityShopSettings || !realityShopSettings.ajax_url) {
  console.warn('RealityShop3D: settings config is missing');
}

function updateOption(optionName, optionValue) {
    fetch(realityShopSettings.ajax_url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=update_reality_shop_option&option_name=' + encodeURIComponent(optionName) + '&option_value=' + encodeURIComponent(optionValue) + '&nonce=' + encodeURIComponent(realityShopSettings.nonce || '')
    })
    .then(response => response.text())
    .then(data => {
        console.log('آپدیت شد:', data);
    })
    .catch(error => {
        console.error('خطا در آپدیت:', error);
    });
}
