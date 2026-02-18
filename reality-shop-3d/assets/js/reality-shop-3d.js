jQuery(document).ready(function ($) {
    $('#reality-shop-media-button').on('click', function (e) {
        e.preventDefault();

        var mediaUploader = wp.media({
            title: 'Select GLB File',
            button: {
                text: 'Use this file',
            },
            library: {
                type: 'model/gltf-binary', // نمایش فقط فایل‌های GLB
            },
            multiple: false,
        });

        mediaUploader.on('select', function () {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#reality-shop-url').val(attachment.url); // نمایش URL فایل
        });

        mediaUploader.open();
    });
});
