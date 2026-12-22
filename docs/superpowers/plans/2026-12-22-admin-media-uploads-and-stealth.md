# Admin Media Uploads + Super Admin Stealth Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add venue cover-photo and site-logo uploads to the admin console, and hide super-admin identity from banquet admins.

**Architecture:** Reuse the existing `banquets.cover_image` column and `site_settings` table — no migrations. A small `PublicStorage` helper centralizes public-disk writes/deletes so seeded `/images/...` assets and external URLs are never touched. Blade conditionals render the uploaded logo with the existing lockup as fallback.

**Tech Stack:** Laravel 12, Blade, Tailwind 3.4, Alpine.js, SQLite, PHPUnit feature tests.

**Spec:** `docs/superpowers/specs/2026-12-22-admin-media-uploads-and-stealth-design.md`

## Global Constraints

- No migrations, schema changes, new `.env` keys, or new Composer/npm packages.
- Uploads accept JPG/JPEG/PNG/WebP only, max 4096 KB. Reject SVG.
- Delete only paths beginning with `/storage/`; never delete `/images/...` or external URLs.
- Keep all existing routes, policies, validation, CSRF, tenant scoping, and test-asserted strings.
- Escape all output in Blade.
- Do not commit or push unless the user asks.
- Baseline: 484 tests passed / 3891 assertions before this work.

## Review Focus

- A seeded `/images/...` cover is replaced or cleared: the static file must remain on disk.
- A `/storage/...` cover is cleared without a new upload: the old file must be deleted and the column set to null.
- Removing a logo when none exists: no error, no orphan file.
- A very wide or very tall logo on mobile and desktop: `object-contain`, max height/width, no horizontal overflow.
- A banquet admin opens blocked dates containing a super-admin-created block: the super admin's name must never appear.

---

### Task 1: Site logo setting and upload backend

**Files:**
- Modify: `app/Models/SiteSetting.php`
- Modify: `app/Http/Requests/Admin/UpdateSiteSettingsRequest.php`
- Modify: `app/Http/Controllers/Admin/SiteSettingController.php`
- Create: `app/Support/PublicStorage.php`
- Test: `tests/Feature/Admin/AdminSettingsTest.php`

**Interfaces:**
- Produces: `SiteSetting::publicUrl(?string $path): ?string`
- Produces: `SiteSetting::logoUrl(): ?string`
- Produces: `PublicStorage::store(UploadedFile $file, string $directory): string` → `/storage/{directory}/{name}`
- Produces: `PublicStorage::delete(?string $path): void`
- Produces: setting key `site_logo` (nullable string path).

- [ ] **Step 1: Write failing tests for logo upload, replace, remove, and invalid file**

Add to `tests/Feature/Admin/AdminSettingsTest.php`:

```php
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Test]
public function super_admin_can_upload_a_site_logo(): void
{
    Storage::fake('public');
    $superAdmin = $this->makeSuperAdmin();

    $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
        'site_name' => 'The Banquet',
        'site_logo_file' => UploadedFile::fake()->image('logo.png', 400, 120),
    ]);

    $response->assertSessionHasNoErrors();
    $logo = SiteSetting::value('site_logo');
    $this->assertStringStartsWith('/storage/branding/', $logo);
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $logo));
}

#[Test]
public function replacing_a_site_logo_deletes_the_old_file(): void
{
    Storage::fake('public');
    Storage::disk('public')->put('branding/old.png', 'old');
    SiteSetting::query()->create(['key' => 'site_logo', 'value' => '/storage/branding/old.png']);
    $superAdmin = $this->makeSuperAdmin();

    $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
        'site_name' => 'The Banquet',
        'site_logo_file' => UploadedFile::fake()->image('new.png', 400, 120),
    ]);

    $response->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing('branding/old.png');
    $this->assertNotSame('/storage/branding/old.png', SiteSetting::value('site_logo'));
}

#[Test]
public function removing_a_site_logo_deletes_the_file_and_setting(): void
{
    Storage::fake('public');
    Storage::disk('public')->put('branding/logo.png', 'logo');
    SiteSetting::query()->create(['key' => 'site_logo', 'value' => '/storage/branding/logo.png']);
    $superAdmin = $this->makeSuperAdmin();

    $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
        'site_name' => 'The Banquet',
        'remove_site_logo' => '1',
    ]);

    $response->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing('branding/logo.png');
    $this->assertNull(SiteSetting::value('site_logo'));
}

#[Test]
public function site_logo_upload_rejects_non_image_files(): void
{
    Storage::fake('public');
    $superAdmin = $this->makeSuperAdmin();

    $response = $this->actingAs($superAdmin)->put(route('admin.settings.update'), [
        'site_name' => 'The Banquet',
        'site_logo_file' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
    ]);

    $response->assertSessionHasErrors('site_logo_file');
    $this->assertNull(SiteSetting::value('site_logo'));
}
```

- [ ] **Step 2: Run the new tests and confirm they fail**

Run: `php artisan test --filter=AdminSettingsTest`
Expected: FAIL because `site_logo_file` is not validated/handled.

- [ ] **Step 3: Add `PublicStorage` and the `SiteSetting` helpers**

Create `app/Support/PublicStorage.php`:

```php
<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PublicStorage
{
    public static function store(UploadedFile $file, string $directory): string
    {
        return '/storage/'.$file->store($directory, 'public');
    }

    public static function delete(?string $path): void
    {
        if (! $path || ! str_starts_with($path, '/storage/')) {
            return;
        }

        $relative = Str::after($path, '/storage/');

        if ($relative !== '') {
            Storage::disk('public')->delete($relative);
        }
    }
}
```

In `app/Models/SiteSetting.php`, add:

```php
public static function publicUrl(?string $path): ?string
{
    if (! $path) {
        return null;
    }

    return str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
        ? $path
        : asset($path);
}

public static function logoUrl(): ?string
{
    return static::publicUrl(static::value('site_logo'));
}
```

- [ ] **Step 4: Validate and handle the logo upload**

In `app/Http/Requests/Admin/UpdateSiteSettingsRequest.php`, add to `rules()`:

```php
'site_logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
'remove_site_logo' => ['nullable', 'boolean'],
```

In `app/Http/Controllers/Admin/SiteSettingController.php`:

```php
use App\Support\PublicStorage;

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
```

- [ ] **Step 5: Run the tests**

Run: `php artisan test --filter=AdminSettingsTest`
Expected: PASS.

- [ ] **Step 6: Run Pint on the touched PHP files**

Run: `vendor/bin/pint app/Models/SiteSetting.php app/Http/Requests/Admin/UpdateSiteSettingsRequest.php app/Http/Controllers/Admin/SiteSettingController.php app/Support/PublicStorage.php`
Expected: clean.

---

### Task 2: Logo rendering and settings form

**Files:**
- Modify: `resources/views/admin/settings/edit.blade.php`
- Modify: `resources/views/layouts/public.blade.php`
- Modify: `resources/views/layouts/admin.blade.php`
- Modify: `resources/views/admin/_sidebar.blade.php`
- Modify: `resources/views/layouts/guest.blade.php`
- Test: `tests/Feature/Admin/AdminSettingsTest.php`

**Interfaces:**
- Consumes: `SiteSetting::logoUrl()`, `SiteSetting::publicUrl()` from Task 1.
- Consumes: `$settings['site_logo']` in the settings view.

- [ ] **Step 1: Add failing rendering tests**

Add to `tests/Feature/Admin/AdminSettingsTest.php`:

```php
#[Test]
public function public_header_footer_and_login_show_the_uploaded_logo(): void
{
    SiteSetting::query()->create(['key' => 'site_name', 'value' => 'The Banquet']);
    SiteSetting::query()->create(['key' => 'site_logo', 'value' => '/storage/branding/logo.png']);

    $this->get(route('home'))->assertOk()->assertSee('/storage/branding/logo.png');
    $this->get(route('login'))->assertOk()->assertSee('/storage/branding/logo.png');
}

#[Test]
public function admin_sidebar_shows_the_uploaded_logo(): void
{
    SiteSetting::query()->create(['key' => 'site_logo', 'value' => '/storage/branding/logo.png']);
    $superAdmin = $this->makeSuperAdmin();

    $this->actingAs($superAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('/storage/branding/logo.png');
}

#[Test]
public function brand_lockup_falls_back_when_no_logo_is_set(): void
{
    SiteSetting::query()->create(['key' => 'site_name', 'value' => 'The Banquet']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('The Banquet')
        ->assertDontSee('/storage/branding/');
}
```

- [ ] **Step 2: Run the tests and confirm they fail**

Run: `php artisan test --filter=AdminSettingsTest`
Expected: FAIL because the views do not render `site_logo`.

- [ ] **Step 3: Update the settings form**

- Add `enctype="multipart/form-data"` to the `<form>`.
- In the Brand card after the tagline, add the current-logo preview, `site_logo_file` file input, hint, error, and the remove checkbox (with hidden `remove_site_logo=0`). Use a `bg-surface` plate for the preview.
- Use `SiteSetting::publicUrl($settings['site_logo'])` for the preview URL.

- [ ] **Step 4: Render the logo in the public layout**

At the top of `resources/views/layouts/public.blade.php`, add:

```blade
@php
    $siteLogoUrl = \App\Models\SiteSetting::publicUrl($site['site_logo'] ?? null);
    $siteName = $site['site_name'] ?? 'The Banquet';
@endphp
```

Header: when `$siteLogoUrl` exists, replace the sparkles icon + wordmark with:

```blade
<img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-11 w-auto max-w-[200px] object-contain sm:h-12">
```

Keep the current icon + `$siteName` + "Kathmandu Valley" lockup as the `@else` fallback.

Footer: when `$siteLogoUrl` exists, wrap the image in a light plate:

```blade
<span class="inline-flex items-center rounded-xl bg-surface px-3 py-2">
    <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-9 w-auto max-w-[180px] object-contain">
</span>
```

Keep the existing icon + `$siteName` fallback.

- [ ] **Step 5: Render the logo in the admin sidebar**

In `resources/views/layouts/admin.blade.php`, extend the existing `@php` block with:

```php
$siteLogoUrl = \App\Models\SiteSetting::logoUrl();
$siteName = \App\Models\SiteSetting::value('site_name', 'The Banquet');
```

In `resources/views/admin/_sidebar.blade.php`, when `$siteLogoUrl` exists, render:

```blade
<span class="flex flex-col gap-1.5">
    <span class="inline-flex items-center rounded-2xl border border-gold-hairline/35 bg-surface px-2.5 py-2">
        <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" class="h-8 w-auto max-w-[140px] object-contain">
    </span>
    <span class="font-devanagari-sans text-body-sm text-marigold-gold/90">स्वागतम् · {{ $isSuper ? 'Console' : 'Venue Desk' }}</span>
</span>
```

Keep the existing icon + "The Banquet" + tagline as the `@else` fallback.

- [ ] **Step 6: Render the logo on the login/guest page**

In `resources/views/layouts/guest.blade.php`, compute:

```blade
@php
    $siteLogoUrl = \App\Models\SiteSetting::logoUrl();
    $siteName = \App\Models\SiteSetting::value('site_name', 'The Banquet');
@endphp
```

Replace the `<x-application-logo>` block with an `@if ($siteLogoUrl)` image (max height 16, max width 240, `object-contain`) and keep `<x-application-logo>` as the fallback. Use `aria-label="{{ $siteName }} home"`.

- [ ] **Step 7: Run the tests**

Run: `php artisan test --filter=AdminSettingsTest`
Expected: PASS.

---

### Task 3: Venue cover upload backend

**Files:**
- Modify: `app/Http/Requests/Admin/StoreBanquetRequest.php`
- Modify: `app/Http/Requests/Admin/UpdateBanquetRequest.php`
- Modify: `app/Http/Controllers/Admin/BanquetController.php`
- Test: `tests/Feature/Admin/AdminVenueTest.php`

**Interfaces:**
- Consumes: `PublicStorage::store()`, `PublicStorage::delete()` from Task 1.
- Produces: request field `cover_image_file` (nullable image, max 4096).
- Produces: `BanquetController::resolveCoverImage(Request $request, ?string $current, ?Banquet $banquet = null): ?string` (private).
- Produces: `/storage/gallery/...` value in `banquets.cover_image`.

- [ ] **Step 1: Write failing tests**

Add to `tests/Feature/Admin/AdminVenueTest.php`:

```php
use App\Models\Banquet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Test]
public function super_admin_can_upload_a_venue_cover_photo(): void
{
    Storage::fake('public');
    $superAdmin = $this->makeSuperAdmin();

    $response = $this->actingAs($superAdmin)
        ->post(route('admin.banquets.store'), $this->validBanquetPayload([
            'cover_image_file' => UploadedFile::fake()->image('cover.jpg', 1200, 800),
        ]));

    $response->assertSessionHasNoErrors();
    $banquet = Banquet::query()->where('slug', 'himalaya-hall')->firstOrFail();
    $this->assertStringStartsWith('/storage/gallery/', $banquet->cover_image);
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $banquet->cover_image));
}

#[Test]
public function banquet_admin_can_replace_their_venue_cover_photo(): void
{
    Storage::fake('public');
    Storage::disk('public')->put('gallery/old.jpg', 'old');
    $banquet = $this->makeBanquet(['cover_image' => '/storage/gallery/old.jpg']);
    $admin = $this->makeBanquetAdmin($banquet);

    $response = $this->actingAs($admin)
        ->put(route('admin.banquets.update', $banquet), $this->validBanquetPayload([
            'slug' => $banquet->slug,
            'cover_image_file' => UploadedFile::fake()->image('new.jpg', 1200, 800),
        ]));

    $response->assertSessionHasNoErrors();
    $banquet->refresh();
    $this->assertStringStartsWith('/storage/gallery/', $banquet->cover_image);
    Storage::disk('public')->assertMissing('gallery/old.jpg');
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $banquet->cover_image));
}

#[Test]
public function clearing_a_venue_cover_removes_the_uploaded_file(): void
{
    Storage::fake('public');
    Storage::disk('public')->put('gallery/old.jpg', 'old');
    $banquet = $this->makeBanquet(['cover_image' => '/storage/gallery/old.jpg']);
    $admin = $this->makeBanquetAdmin($banquet);

    $response = $this->actingAs($admin)
        ->put(route('admin.banquets.update', $banquet), $this->validBanquetPayload([
            'slug' => $banquet->slug,
            'cover_image' => null,
        ]));

    $response->assertSessionHasNoErrors();
    $this->assertNull($banquet->fresh()->cover_image);
    Storage::disk('public')->assertMissing('gallery/old.jpg');
}

#[Test]
public function venue_cover_upload_rejects_non_image_files(): void
{
    Storage::fake('public');
    $superAdmin = $this->makeSuperAdmin();

    $response = $this->actingAs($superAdmin)
        ->post(route('admin.banquets.store'), $this->validBanquetPayload([
            'cover_image_file' => UploadedFile::fake()->create('cover.txt', 10, 'text/plain'),
        ]));

    $response->assertSessionHasErrors('cover_image_file');
    $this->assertDatabaseMissing('banquets', ['slug' => 'himalaya-hall']);
}
```

- [ ] **Step 2: Run the tests and confirm they fail**

Run: `php artisan test --filter=AdminVenueTest`
Expected: FAIL because `cover_image_file` is not validated/handled.

- [ ] **Step 3: Add validation and strip the upload field**

In both `StoreBanquetRequest` and `UpdateBanquetRequest`:

```php
'cover_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
```

In `banquetData()`, add:

```php
unset($data['cover_image_file']);
```

- [ ] **Step 4: Handle the upload in the controller**

In `app/Http/Controllers/Admin/BanquetController.php`:

```php
use App\Support\PublicStorage;
use Illuminate\Http\Request;
```

Update `store()`:

```php
$data = $request->banquetData();
$data['cover_image'] = $this->resolveCoverImage($request, $data['cover_image'] ?? null);

$banquet = Banquet::query()->create($data);
```

Update `update()`:

```php
$data = $request->banquetData();
$data['cover_image'] = $this->resolveCoverImage($request, $data['cover_image'] ?? null, $banquet);

$banquet->update($data);
```

Add the private helper:

```php
private function resolveCoverImage(Request $request, ?string $current, ?Banquet $banquet = null): ?string
{
    if ($request->hasFile('cover_image_file')) {
        PublicStorage::delete($banquet?->cover_image);

        return PublicStorage::store($request->file('cover_image_file'), 'gallery');
    }

    if ($banquet && $current !== $banquet->cover_image) {
        PublicStorage::delete($banquet->cover_image);
    }

    return $current;
}
```

- [ ] **Step 5: Run the tests**

Run: `php artisan test --filter=AdminVenueTest`
Expected: PASS.

- [ ] **Step 6: Run Pint on the touched PHP files**

Run: `vendor/bin/pint app/Http/Requests/Admin/StoreBanquetRequest.php app/Http/Requests/Admin/UpdateBanquetRequest.php app/Http/Controllers/Admin/BanquetController.php`
Expected: clean.

---

### Task 4: Venue cover form UI and index fix

**Files:**
- Modify: `resources/views/admin/banquets/_form.blade.php`
- Modify: `resources/views/admin/banquets/index.blade.php`
- Test: `tests/Feature/Admin/AdminVenueTest.php`

- [ ] **Step 1: Add a failing form test**

Add to `tests/Feature/Admin/AdminVenueTest.php`:

```php
#[Test]
public function venue_form_renders_the_cover_upload_input(): void
{
    $superAdmin = $this->makeSuperAdmin();
    $banquet = $this->makeBanquet();

    $this->actingAs($superAdmin)
        ->get(route('admin.banquets.edit', $banquet))
        ->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="cover_image_file"', false);
}
```

- [ ] **Step 2: Run the test and confirm it fails**

Run: `php artisan test --filter=venue_form_renders_the_cover_upload_input`
Expected: FAIL.

- [ ] **Step 3: Update the venue form**

- Add `enctype="multipart/form-data"` to the `<form>`.
- Keep the `cover_image` path/URL input, add a hint that an upload replaces it.
- Add a full-width `cover_image_file` file input (accept JPG/PNG/WebP), hint, error, and a current-cover preview using `$banquet->coverImageUrl()` when it exists.
- Use the same file-input styling as the gallery form.

- [ ] **Step 4: Fix the duplicate `</thead>`**

Remove the second `</thead>` in `resources/views/admin/banquets/index.blade.php`.

- [ ] **Step 5: Run the tests**

Run: `php artisan test --filter=AdminVenueTest`
Expected: PASS.

---

### Task 5: Super admin stealth masking

**Files:**
- Modify: `app/Http/Controllers/Admin/BlockedDateController.php`
- Modify: `resources/views/admin/blocked-dates/index.blade.php`
- Modify: `resources/views/admin/banquets/edit.blade.php`
- Test: `tests/Feature/Admin/AdminBlockedDateTest.php`

- [ ] **Step 1: Write failing tests**

Add to `tests/Feature/Admin/AdminBlockedDateTest.php`:

```php
#[Test]
public function banquet_admin_does_not_see_a_super_admins_name_on_blocked_dates(): void
{
    $superAdmin = $this->makeSuperAdmin(['name' => 'Hidden Boss']);
    $banquet = $this->makeBanquet();
    $admin = $this->makeBanquetAdmin($banquet);
    $this->makeBlockedDate($banquet, [
        'created_by' => $superAdmin->getKey(),
        'reason' => 'Platform hold',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.blocked-dates.index'));

    $response->assertOk();
    $response->assertDontSee('Hidden Boss');
    $response->assertSee('The Banquet Team');
}

#[Test]
public function banquet_admin_sees_you_for_their_own_blocked_date(): void
{
    $banquet = $this->makeBanquet();
    $admin = $this->makeBanquetAdmin($banquet);
    $this->makeBlockedDate($banquet, ['created_by' => $admin->getKey()]);

    $response = $this->actingAs($admin)->get(route('admin.blocked-dates.index'));

    $response->assertOk();
    $response->assertSee('You');
}

#[Test]
public function super_admin_sees_the_real_creator_name_on_blocked_dates(): void
{
    $superAdmin = $this->makeSuperAdmin(['name' => 'Visible Boss']);
    $banquet = $this->makeBanquet();
    $this->makeBlockedDate($banquet, ['created_by' => $superAdmin->getKey()]);

    $response = $this->actingAs($superAdmin)->get(route('admin.blocked-dates.index'));

    $response->assertOk();
    $response->assertSee('Visible Boss');
}
```

- [ ] **Step 2: Run the tests and confirm they fail**

Run: `php artisan test --filter=AdminBlockedDateTest`
Expected: FAIL because the view renders the real creator name to everyone.

- [ ] **Step 3: Mask the creator and only eager-load it for super admins**

In `BlockedDateController@index`:

```php
->with($user->isSuperAdmin() ? ['banquet', 'createdBy'] : ['banquet'])
```

In `resources/views/admin/blocked-dates/index.blade.php`, replace the "Blocked by" cell with:

```blade
<td class="px-3 py-4 font-body text-body-sm text-on-espresso-muted">
    @if (auth()->user()->isSuperAdmin())
        {{ $blockedDate->createdBy?->name ?? '—' }}
    @else
        {{ $blockedDate->created_by === auth()->id() ? 'You' : 'The Banquet Team' }}
    @endif
</td>
```

In `resources/views/admin/banquets/edit.blade.php`, change:

```blade
Changes save immediately. Public visibility is controlled by a super admin's approval.
```

to:

```blade
Changes save immediately. Public visibility is controlled by The Banquet team's approval.
```

- [ ] **Step 4: Run the tests**

Run: `php artisan test --filter=AdminBlockedDateTest`
Expected: PASS.

---

### Task 6: Storage link, full verification, and live render check

**Files:** none.

- [ ] **Step 1: Create the public storage symlink**

Run: `php artisan storage:link`
Expected: `The [public/storage] link has been connected to [storage/app/public].`

- [ ] **Step 2: Run the full test suite**

Run: `php artisan test`
Expected: all tests pass (baseline 484 plus the new tests).

- [ ] **Step 3: Run Pint**

Run: `vendor/bin/pint --test`
Expected: clean.

- [ ] **Step 4: Build frontend assets**

Run: `npm run build`
Expected: build succeeds.

- [ ] **Step 5: Live render check**

Start `php artisan serve --host=127.0.0.1 --port=8011`, then use Playwright WebKit to:

- log in as the super admin and open Site settings, venue edit, and blocked dates;
- log in as a banquet admin and confirm the blocked-date creator is masked;
- verify no console errors and no horizontal overflow at 1440px and 390px;
- upload a temporary logo and a temporary cover photo, confirm they render, then remove
  the temporary logo and cover and delete the temporary files.

Stop the server afterward.

- [ ] **Step 6: Report**

Summarize what changed and what was verified. Do not commit or push unless asked.
