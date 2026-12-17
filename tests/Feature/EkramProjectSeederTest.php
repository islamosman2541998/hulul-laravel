<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Service;
use Database\Seeders\EkramProjectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The Ekram video is added once as a featured video work under content production, shown first on the home page. */
class EkramProjectSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_the_ekram_video_work_once(): void
    {
        Storage::fake('public');
        Service::query()->create(['slug' => 'content-production', 'name' => ['ar' => 'إنتاج المحتوى', 'en' => 'Content production']]);

        $this->seed(EkramProjectSeeder::class);
        $this->seed(EkramProjectSeeder::class);

        $this->assertSame(1, Project::query()->count());
        $p = Project::query()->with('services')->first();
        $this->assertSame('video', $p->type);
        $this->assertTrue((bool) $p->is_featured);
        $this->assertSame('video_crop', $p->coverMode());
        $this->assertSame(['content-production'], $p->services->pluck('slug')->all());
        $this->assertSame(['video' => 1], $p->mediaCounts());

        $this->get('/ar')->assertOk()->assertSee('work/'.$p->slug, false);
        $this->get('/ar/work/'.$p->slug)->assertOk()->assertSee('فيديو تعريفي لجمعية إكرام المسنين');
    }
}
