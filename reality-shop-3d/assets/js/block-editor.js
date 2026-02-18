// ثبت بلوک گوتنبرگ برای ویرایشگر
wp.blocks.registerBlockType('reality-shop-3d/glb-block', {
    title: 'Reality Shop 3D',
    icon: 'images-alt2', // یا از آیکون دلخواه استفاده کنید
    category: 'common',  // می‌توانید دسته‌بندی دلخواه خودتون رو بذارید
    attributes: {
        canvasWidth: {
            type: 'number',
            default: 500
        },
        canvasHeight: {
            type: 'number',
            default: 500
        },
        sliderMin: {
            type: 'number',
            default: 0
        },
        sliderMax: {
            type: 'number',
            default: 5
        },
        customShortcode: {
            type: 'string',
            default: ''
        },
    },

    // اینجا شما محتوای بلوک رو رندر می‌کنید
    edit: function(props) {
        const { attributes, setAttributes } = props;

        // تغییرات از طریق کنترل‌ها
        const onChangeWidth = (value) => {
            setAttributes({ canvasWidth: value });
        };

        const onChangeHeight = (value) => {
            setAttributes({ canvasHeight: value });
        };

        const onChangeSliderMin = (value) => {
            setAttributes({ sliderMin: value });
        };

        const onChangeSliderMax = (value) => {
            setAttributes({ sliderMax: value });
        };

        return (
            <div className="reality-shop-3d-block">
                <div>
                    <label>Canvas Width</label>
                    <input 
                        type="number" 
                        value={attributes.canvasWidth} 
                        onChange={(e) => onChangeWidth(e.target.value)} 
                    />
                </div>
                <div>
                    <label>Canvas Height</label>
                    <input 
                        type="number" 
                        value={attributes.canvasHeight} 
                        onChange={(e) => onChangeHeight(e.target.value)} 
                    />
                </div>
                <div>
                    <label>Slider Min</label>
                    <input 
                        type="number" 
                        value={attributes.sliderMin} 
                        onChange={(e) => onChangeSliderMin(e.target.value)} 
                    />
                </div>
                <div>
                    <label>Slider Max</label>
                    <input 
                        type="number" 
                        value={attributes.sliderMax} 
                        onChange={(e) => onChangeSliderMax(e.target.value)} 
                    />
                </div>

                {/* اینجا باید کد مربوط به پیش‌نمایش یا Canvas رو اضافه کنید */}
                <canvas className="threeDWidgetCanvas" 
                        style={{ width: `${attributes.canvasWidth}px`, height: `${attributes.canvasHeight}px` }}>
                </canvas>
            </div>
        );
    },

    // نمایش محتوا در فرانت‌اند
    save: function(props) {
        const { attributes } = props;

        return (
            <div className="reality-shop-3d-block">
                {/* رندر Canvas با اندازه‌های مشخص */}
                <canvas className="threeDWidgetCanvas" 
                        style={{ width: `${attributes.canvasWidth}px`, height: `${attributes.canvasHeight}px` }}>
                </canvas>

                {/* بارگذاری اسلایدر */}
                <input className="slider3D" 
                       type="range" 
                       min={attributes.sliderMin} 
                       max={attributes.sliderMax} 
                       value="0" />
            </div>
        );
    }
});
