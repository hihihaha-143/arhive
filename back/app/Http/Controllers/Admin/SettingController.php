<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public const LOGO_KEY = 'org_logo';

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'org_name' => ['required', 'string', 'max:255'],
            'org_responsible' => ['nullable', 'string', 'max:255'],
        ], [
            'org_name.required' => 'Укажите название организации.',
        ]);

        Setting::set(Setting::ORG_NAME, $data['org_name']);
        Setting::set(Setting::ORG_RESPONSIBLE, $data['org_responsible'] ?? '');

        return back()->with('success', 'Параметры сохранены.');
    }

    public function uploadLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,svg', 'max:2048'],
        ], [
            'logo.mimes' => 'Логотип: PNG, JPG или SVG.',
            'logo.max' => 'Файл больше 2 МБ.',
        ]);

        if (Setting::get(self::LOGO_KEY)) {
            Storage::disk('local')->delete(Setting::get(self::LOGO_KEY));
        }

        $path = $request->file('logo')->store('branding', 'local');
        Setting::set(self::LOGO_KEY, $path);

        return back()->with('success', 'Логотип загружен.');
    }

    public function logo()
    {
        $path = Setting::get(self::LOGO_KEY);
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
