<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AppConfigController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = DB::table('app_settings')->whereIn('setting_key', ['min_supported_version_android', 'min_supported_version_ios', 'latest_version_android', 'latest_version_ios', 'maintenance_mode', 'maintenance_message', 'privacy_policy_url'])->pluck('setting_value', 'setting_key');
        $data = ['minimum_versions' => ['android' => $settings['min_supported_version_android'] ?? '1.0.0', 'ios' => $settings['min_supported_version_ios'] ?? '1.0.0'], 'latest_versions' => ['android' => $settings['latest_version_android'] ?? '1.0.0', 'ios' => $settings['latest_version_ios'] ?? '1.0.0'], 'maintenance' => ['enabled' => ($settings['maintenance_mode'] ?? '0') === '1', 'message' => $settings['maintenance_message'] ?? null], 'privacy_policy_url' => $settings['privacy_policy_url'] ?? null];
        return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()])->header('Cache-Control', 'public, max-age=60');
    }
}
