<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Models\Project;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Found while uploading every kind of work through the dashboard (13 Dec 2026). */
class WorkUploadsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_dashboard_uploads_land_on_the_public_disk(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        Livewire::actingAs($this->admin())->test(CreateProject::class)
            ->fillForm([
                'title' => ['ar' => 'عمل بصورة', 'en' => 'Image work'],
                'slug' => 'image-work',
                'type' => 'design',
                'cover_mode' => 'image',
                'cover_image' => [UploadedFile::fake()->image('cover.jpg', 600, 800)],
                'status' => 'published',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $media = Project::sole()->getFirstMedia('cover_image');
        $this->assertNotNull($media);
        $this->assertSame('public', $media->disk);
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
    }

    public function test_cover_mode_follows_the_type_until_one_is_chosen(): void
    {
        $page = Livewire::actingAs($this->admin())->test(CreateProject::class);

        $page->fillForm(['type' => 'website'])->assertSchemaStateSet(['cover_mode' => 'website']);
        $page->fillForm(['type' => 'video'])->assertSchemaStateSet(['cover_mode' => 'video_crop']);
        $page->fillForm(['type' => 'design'])->assertSchemaStateSet(['cover_mode' => 'image']);

        $page->fillForm(['cover_mode' => 'brand_logo'])->fillForm(['type' => 'website'])
            ->assertSchemaStateSet(['cover_mode' => 'brand_logo']);
    }

    public function test_arabic_title_fills_the_slug_and_english_replaces_it(): void
    {
        $page = Livewire::actingAs($this->admin())->test(CreateProject::class);

        $page->fillForm(['title' => ['ar' => 'اختبار تصميم']])->assertSchemaStateSet(['slug' => 'akhtbar-tsmym']);
        $page->fillForm(['title' => ['ar' => 'اختبار تصميم', 'en' => 'Design test']])->assertSchemaStateSet(['slug' => 'design-test']);

        $page->fillForm(['slug' => 'my-slug'])->fillForm(['title' => ['ar' => 'عنوان آخر', 'en' => 'Other title']])
            ->assertSchemaStateSet(['slug' => 'my-slug']);
    }

    public function test_deep_rich_text_inside_work_blocks_is_accepted(): void
    {
        // a bullet list with bold text in the "text" block sends paths about 15 levels deep
        $path = 'data.extra_blocks.b1.data.body.ar.content.2.content.0.content.0.content.0.text';
        $this->assertGreaterThanOrEqual(substr_count($path, '.') + 1, config('livewire.payload.max_nesting_depth'));
    }

    public function test_upload_limits_cover_the_largest_dashboard_field(): void
    {
        $rules = implode('|', (array) config('livewire.temporary_file_upload.rules'));
        $this->assertMatchesRegularExpression('/max:(\d+)/', $rules);
        preg_match('/max:(\d+)/', $rules, $m);
        $this->assertGreaterThanOrEqual(51200, (int) $m[1], 'Livewire would reject 50 MB videos before Filament sees them');

        $this->assertLessThanOrEqual(Uploads::serverKb(), Uploads::kb(51200));
        $this->assertSame(1, Uploads::kb(1));
    }
}
