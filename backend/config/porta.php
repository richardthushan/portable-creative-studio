<?php

return [
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('PORTA_OPENAI_MODEL', 'gpt-image-2.6-sunburst'),
        'base_url' => 'https://api.openai.com/v1',
        'connect_timeout' => 5,
        'timeout' => 15,
    ],

    'image_upload_max_kilobytes' => (int) env('PORTA_IMAGE_UPLOAD_MAX_KILOBYTES', 20480),
    'image_max_width' => (int) env('PORTA_IMAGE_MAX_WIDTH', 12000),
    'image_max_height' => (int) env('PORTA_IMAGE_MAX_HEIGHT', 12000),
    'image_max_pixels' => (int) env('PORTA_IMAGE_MAX_PIXELS', 40000000),

    'studio_options' => [
        'photo' => [
            'professional_color_grading' => 'Professional color grading',
            'skin_retouching' => 'Skin retouching',
            'lighting_exposure' => 'Lighting and exposure correction',
            'background_replacement' => 'Background removal or replacement',
            'portrait_enhancement' => 'Portrait enhancement',
            'image_quality_enhancement' => 'Image quality enhancement',
        ],
        'poster' => [
            'background_refinement' => 'Background refinement or replacement',
            'typography_refinement' => 'Typography refinement',
            'text_alignment' => 'Text alignment',
            'color_correction' => 'Color correction',
            'image_replacement' => 'Image replacement',
            'layout_refinement' => 'Layout refinement',
        ],
    ],
];
