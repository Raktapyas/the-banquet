<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Models\SiteSetting;
use App\Support\PublicStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function edit(): View
    {
        $settings = SiteSetting::query()->pluck('value', 'key')->all();

        return view('admin.settings.edit', [
            'settings' => $settings,
        ]);
    }

    public function update(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $logoFile = $request->file('site_logo_file');
        $removeLogo = $request->boolean('remove_site_logo');

        unset($data['site_logo_file'], $data['remove_site_logo']);

        foreach ($data as $key => $value) {
            SiteSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        if ($logoFile) {
            PublicStorage::delete(SiteSetting::value('site_logo'));
            SiteSetting::query()->updateOrCreate(
                ['key' => 'site_logo'],
                ['value' => PublicStorage::store($logoFile, 'branding')],
            );
        } elseif ($removeLogo) {
            PublicStorage::delete(SiteSetting::value('site_logo'));
            SiteSetting::query()->where('key', 'site_logo')->delete();
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Site settings saved.');
    }
}
