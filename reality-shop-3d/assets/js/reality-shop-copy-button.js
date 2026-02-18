jQuery(document).ready(function ($) {
    $(".reality-shop-copy-button").on("click", function () {
        const shortcode = $(this).data("shortcode");

        // ایجاد یک input موقت برای کپی
        const tempInput = document.createElement("input");
        tempInput.value = shortcode;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand("copy");
        document.body.removeChild(tempInput);

        // نمایش پیام موفقیت
        alert("Shortcode copied: " + shortcode);
    });
});
