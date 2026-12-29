<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;

class SiteSettingController extends Controller
{
    public function index(): JsonResponse
    {
        // Only explicitly public site copy is returned. Unknown or secret-like
        // settings must never be exposed through this public endpoint.
        $publicKeys = [
            'business_name', 'tagline', 'phone', 'whatsapp_number', 'email', 'address',
            'facebook_url', 'instagram_url', 'tiktok_url', 'youtube_url',
            'ai_trial_text', 'ai_monthly_price', 'currency', 'album_page_price',
        ];
        $settings = SiteSetting::whereIn('key', $publicKeys)->pluck('value', 'key');

        return response()->json([
            'success' => true,
            'data' => $settings,
            'message' => null,
        ]);
    }
}
