jQuery(document).ready(function ($) {
    $('#reality-shop-usdz-button').on('click', function (e) {
        e.preventDefault();
        var mediaUploader = wp.media({
            title: 'Select USDZ File',
            button: { text: 'Use this USDZ file' },
            library: { type: 'model/vnd.usdz+zip' }, // فقط فایل‌های USDZ نمایش داده شوند
            multiple: false
        }); 

        mediaUploader.on('select', function () {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#reality-shop-usdz-url').val(attachment.url);
        });

        mediaUploader.open();
    });
});