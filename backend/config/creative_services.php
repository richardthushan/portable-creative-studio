<?php

return [
    'photography' => [
        'title' => 'Photography',
        'description' => 'Photography for celebrations, milestones, and the moments you want to keep.',
        'intro' => 'Thoughtful photography shaped around your event, your people, and the moments that matter to you.',
        'icon' => 'photography',
        'portfolio_category_slugs' => ['photography'],
        'subservices' => ['Wedding Photography', 'Pre-Wedding Photography', 'Birthday Photography', 'Event Photography'],
    ],
    'videography' => [
        'title' => 'Videography',
        'description' => 'Films and event coverage that bring your story to life.',
        'intro' => 'From wedding films to event coverage, we capture the movement and feeling of your occasion.',
        'icon' => 'videography',
        'portfolio_category_slugs' => ['videography'],
        'subservices' => ['Wedding Films', 'Event Videos', 'Promotional Videos'],
    ],
    'graphic-design' => [
        'title' => 'Graphic Designing',
        'description' => 'Distinctive visual design for brands, events, print, and digital.',
        'intro' => 'Clear, considered design that gives your ideas a consistent visual voice across print and digital.',
        'icon' => 'design',
        'portfolio_category_slugs' => ['graphic-design', 'branding'],
        'subservices' => ['Posters', 'Invitations', 'Branding', 'Social Media Designs'],
    ],
    'video-editing' => [
        'title' => 'Video Editing',
        'description' => 'Careful editing that shapes footage into a polished story.',
        'intro' => 'We shape your footage with considered pacing, sound, and detail to make a cohesive final video.',
        'icon' => 'editing',
        'portfolio_category_slugs' => ['video-editing'],
        'subservices' => ['Wedding Film Editing', 'Event Video Editing', 'Promotional Video Editing', 'Reels and Shorts'],
    ],
    'printing-albums' => [
        'title' => 'Printing & Albums',
        'description' => 'Thoughtful print finishes for invitations, banners, albums, and more.',
        'intro' => 'Bring your designs and photographs into the real world with carefully prepared print and album work.',
        'icon' => 'printing',
        'route_slug' => 'printing',
        'portfolio_category_slugs' => ['albums'],
        'subservices' => ['Wedding Invitations', 'Banners', 'Albums', 'Cake Boxes'],
    ],
    'ai-services' => [
        'title' => 'AI Services',
        'description' => 'AI-powered creative workflows for photo editing and digital content.',
        'intro' => 'Explore AI-assisted creative work from Portable Creative Studio. Sign-in is required to enter the AI workspace.',
        'icon' => 'ai',
        'requires_login' => true,
        'portfolio_category_slugs' => [],
        'subservices' => ['AI Photo Editing'],
    ],
];
