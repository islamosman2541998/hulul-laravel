<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\Front;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminMediaFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_tables_use_available_logo_and_article_image_fallbacks(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $partner = Partner::query()->create(['name' => 'Sample partner']);
        $testimonial = Testimonial::query()->create([
            'client_name' => ['ar' => 'عميل', 'en' => 'Client'],
        ]);
        $post = Post::query()->create([
            'slug' => 'sample-post',
            'title' => ['ar' => 'مقال', 'en' => 'Article'],
        ]);

        $this->missingMedia($partner, 'logo', 'partner-1.webp');
        $this->missingMedia($testimonial, 'logo', 'partner-1.webp');
        $this->missingMedia($post, 'cover', 'cover-7693745.jpg', ['pexels_id' => 7693745]);

        $this->get('/admin/partners')->assertOk()->assertSee('assets/img/partners/partner-1.webp');
        $this->get('/admin/testimonials')->assertOk()->assertSee('assets/img/partners/partner-1.webp');
        $this->get('/admin/posts')->assertOk()->assertSee('images.pexels.com/photos/7693745/pexels-photo-7693745.jpeg');
    }

    public function test_existing_original_image_is_used_when_conversion_files_are_missing(): void
    {
        Storage::fake('public');
        $post = Post::query()->create([
            'slug' => 'original-cover',
            'title' => ['ar' => 'مقال', 'en' => 'Article'],
        ]);
        $this->missingMedia($post, 'cover', 'cover.jpg');
        $media = $post->getFirstMedia('cover');
        $media->generated_conversions = ['w400' => true];
        $media->save();
        Storage::disk('public')->put($media->id.'/cover.jpg', 'image content');

        $imageUrl = Front::mediaSet($media, 400)['src'];

        $this->assertSame($media->getUrl(), $imageUrl);
    }

    public function test_projects_list_renders_a_saved_cover_image(): void
    {
        Storage::fake('public');
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $project = Project::query()->create([
            'slug' => 'sample-project',
            'title' => ['ar' => 'عمل تجريبي', 'en' => 'Sample project'],
        ]);
        $this->missingMedia($project, 'cover_image', 'cover.jpg');
        $media = $project->getFirstMedia('cover_image');
        Storage::disk('public')->put($media->id.'/cover.jpg', 'image content');

        $this->assertSame($media->getUrl(), $project->fresh()->thumbUrl());
        $this->get('/admin/projects')->assertOk();
    }

    private function missingMedia(Model $record, string $collection, string $fileName, array $properties = []): void
    {
        $record->media()->create([
            'collection_name' => $collection,
            'name' => 'missing-image',
            'file_name' => $fileName,
            'mime_type' => 'image/'.(str_ends_with($fileName, '.webp') ? 'webp' : 'jpeg'),
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 1,
            'manipulations' => [],
            'custom_properties' => $properties,
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);
    }
}
