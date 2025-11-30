/**
 * Shared TinyMCE configuration for SES rich text areas.
 * Adds extended formatting including fonts, colors, tables,
 * superscript/subscript, line spacing, math symbols, and shapes.
 */
(function() {
    'use strict';

    const SHAPES = [
        { label: 'Rectangle', markup: '<div class="ses-shape ses-shape-rectangle"></div>' },
        { label: 'Square', markup: '<div class="ses-shape ses-shape-square"></div>' },
        { label: 'Circle', markup: '<div class="ses-shape ses-shape-circle"></div>' },
        { label: 'Arrow', markup: '<div class="ses-shape ses-shape-arrow"></div>' }
    ];

    const MATH_SYMBOLS = [
        { label: 'π (Pi)', symbol: '&pi;' },
        { label: '√ (Square Root)', symbol: '&radic;' },
        { label: '∞ (Infinity)', symbol: '&infin;' },
        { label: '∑ (Summation)', symbol: '&sum;' },
        { label: '± (Plus/Minus)', symbol: '&plusmn;' },
        { label: 'θ (Theta)', symbol: '&theta;' }
    ];

    const BASE_CONFIG = {
        selector: '',
        height: 360,
        menubar: 'file edit view insert format tools table help',
        plugins: 'advlist anchor autolink charmap code fullscreen image link lists media preview searchreplace table visualblocks wordcount insertdatetime emoticons lineheight',
        toolbar: [
            'undo redo | fontfamily fontsize lineheight | bold italic underline strikethrough | forecolor backcolor',
            '| superscript subscript | alignleft aligncenter alignright alignjustify | outdent indent | bullist numlist',
            '| table charmap emoticons mathsymbols insertshapes | link image | removeformat code fullscreen'
        ].join(' '),
        font_family_formats: [
            'Times New Roman=Times New Roman,Times,serif',
            'Georgia=Georgia,serif',
            'Arial=Arial,Helvetica,sans-serif',
            'Calibri=Calibri,Helvetica,sans-serif',
            'Courier New=Courier New,Courier,monospace'
        ].join(';'),
        fontsize_formats: '12px 14px 16px 18px 20px 24px 28px 32px',
        lineheight_formats: '1 1.15 1.5 2 2.5',
        branding: false,
        promotion: false,
        convert_urls: false,
        content_style: `
            body { font-family: 'Times New Roman', serif; font-size: 16px; line-height: 1.5; }
            .ses-shape { display: inline-block; margin: 0.35rem; border: 2px solid #1a1a1a; }
            .ses-shape-rectangle { width: 140px; height: 70px; }
            .ses-shape-square { width: 80px; height: 80px; }
            .ses-shape-circle { width: 90px; height: 90px; border-radius: 50%; }
            .ses-shape-arrow {
                width: 0;
                height: 0;
                border-top: 20px solid transparent;
                border-bottom: 20px solid transparent;
                border-left: 40px solid #1a1a1a;
            }
        `,
        setup(editor) {
            editor.ui.registry.addMenuButton('mathsymbols', {
                text: 'Math Symbols',
                fetch(callback) {
                    const items = MATH_SYMBOLS.map(symbol => ({
                        type: 'menuitem',
                        text: symbol.label,
                        onAction: () => editor.insertContent(symbol.symbol)
                    }));
                    callback(items);
                }
            });

            editor.ui.registry.addMenuButton('insertshapes', {
                text: 'Shapes',
                fetch(callback) {
                    const items = SHAPES.map(shape => ({
                        type: 'menuitem',
                        text: shape.label,
                        onAction: () => editor.insertContent(shape.markup)
                    }));
                    callback(items);
                }
            });
        }
    };

    window.initSesEditor = function(selector, overrides = {}) {
        if (typeof tinymce === 'undefined') {
            console.error('TinyMCE is not available. Ensure the CDN script is loaded before initSesEditor.');
            return;
        }

        // Destroy any existing editors bound to the selector to avoid duplicates.
        document.querySelectorAll(selector).forEach((element) => {
            const existingEditor = tinymce.get(element.id);
            if (existingEditor) {
                existingEditor.remove();
            }
        });

        const config = Object.assign({}, BASE_CONFIG, overrides, { selector });
        tinymce.init(config);
    };
})();

