<?php

declare(strict_types=1);

/**
 * Application paths and upload rules.
 *
 * env: "auto" detects local vs production from HTTP_HOST.
 * Set env to "production" on live hosting to force production-safe behavior.
 */
return [
    'site_name' => 'Archevo Design',
    'timezone' => 'Asia/Kolkata',
    'env' => 'auto',
    'admin_session_timeout' => 7200,
    'login_max_attempts' => 5,
    'login_lockout_seconds' => 900,
    /** Generate -640w / -1280w JPEG variants plus AVIF and WebP siblings (enable after FTP upload). */
    'image_responsive_variants' => false,
    /** Serve AVIF/WebP picture elements — set true only after optimized uploads/ are on the server. */
    'modern_image_delivery' => false,
    'upload_max_bytes' => 25 * 1024 * 1024,
    'upload_allowed_mimes' => [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ],
    'upload_folders' => [
        'branding' => 'uploads/branding',
        'hero' => 'uploads/hero',
        'about' => 'uploads/about',
        'gallery' => 'uploads/gallery',
        'projects' => 'uploads/projects',
        'services' => 'uploads/services',
        'studio' => 'uploads/studio',
        'general' => 'uploads/general',
        'team' => 'uploads/team',
    ],
];
