<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use Illuminate\Http\Request;

class ThemeSettingsController extends Controller
{
    public function index()
    {
        $presets = AppSettings::themePresets();
        $config = AppSettings::themeConfig();

        $darkPresets = array_filter($presets, fn (array $p) => $p['mode'] === 'dark');
        $lightPresets = array_filter($presets, fn (array $p) => $p['mode'] === 'light');

        return view('admin.theme-settings.index', [
            'presets' => $presets,
            'darkPresets' => $darkPresets,
            'lightPresets' => $lightPresets,
            'config' => $config,
        ]);
    }

    public function update(Request $request)
    {
        $validKeys = array_keys(AppSettings::themePresets());

        $validated = $request->validate([
            'theme_public' => ['required', 'string', 'in:'.implode(',', $validKeys)],
            'theme_dashboard' => ['required', 'string', 'in:'.implode(',', $validKeys)],
        ]);

        AppSettings::set('theme_public', $validated['theme_public']);
        AppSettings::set('theme_dashboard', $validated['theme_dashboard']);

        return redirect()
            ->route('admin.theme.settings')
            ->with('success', 'Tema RuangLari berhasil disimpan dan langsung aktif tanpa rebuild.');
    }

    public function reset()
    {
        AppSettings::set('theme_public', 'dark-lime');
        AppSettings::set('theme_dashboard', 'dark-lime');

        return redirect()
            ->route('admin.theme.settings')
            ->with('success', 'Tema dikembalikan ke default (Midnight Lime).');
    }
}
