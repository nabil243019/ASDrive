<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    private static function editable(): array
    {
        return Settings::definitions();
    }

    public function edit(): View
    {
        $groups = [];
        foreach (self::editable() as $key => $def) {
            $groups[$def['group']][$key] = $def + ['value' => Settings::get($key)];
        }

        return view('admin.settings.edit', ['groups' => $groups]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (self::editable() as $key => $def) {
            $field = str_replace('.', '__', $key);
            $rules[$field] = match ($def['type']) {
                'int' => ['required', 'integer', 'min:0', 'max:100000'],
                'bool' => ['nullable', 'boolean'],
                default => ['nullable', 'string', 'max:1000'],
            };
        }

        $rules['office__lat'] = ['nullable', 'numeric', 'between:-90,90'];
        $rules['office__lng'] = ['nullable', 'numeric', 'between:-180,180'];

        $data = $request->validate($rules, [
            'office__lat.numeric' => 'Lintang kantor harus berupa angka, contoh -6.5873.',
            'office__lat.between' => 'Lintang kantor harus antara -90 dan 90.',
            'office__lng.numeric' => 'Bujur kantor harus berupa angka, contoh 106.7985.',
            'office__lng.between' => 'Bujur kantor harus antara -180 dan 180.',
        ]);

        $old = [];
        $new = [];

        foreach (self::editable() as $key => $def) {
            $field = str_replace('.', '__', $key);
            $value = $def['type'] === 'bool' ? $request->boolean($field) : ($data[$field] ?? '');

            $old[$key] = Settings::get($key);
            Settings::set($key, $value);
            $new[$key] = Settings::get($key);
        }

        $this->audit->log('settings.updated', null, $old, $new);

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
