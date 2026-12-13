<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Every slug in the dashboard comes from the name while creating. */
class SlugAutofillTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        return $user;
    }

    public static function pages(): array
    {
        return [
            'services' => [CreateService::class, 'name'],
            'categories' => [CreateCategory::class, 'name'],
            'posts' => [CreatePost::class, 'title'],
            'works' => [CreateProject::class, 'title'],
        ];
    }

    #[DataProvider('pages')]
    public function test_slug_follows_the_name_while_creating(string $page, string $field): void
    {
        $form = Livewire::actingAs($this->admin())->test($page);

        $form->fillForm([$field => ['ar' => 'تسويق رقمي']])->assertSchemaStateSet(['slug' => 'tsoyk-rkmy']);
        $form->fillForm([$field => ['ar' => 'تسويق رقمي', 'en' => 'Digital']])->assertSchemaStateSet(['slug' => 'digital']);
        $form->fillForm([$field => ['ar' => 'تسويق رقمي', 'en' => 'Digital Marketing']])->assertSchemaStateSet(['slug' => 'digital-marketing']);
        $form->fillForm([$field => ['ar' => 'تسويق رقمي جديد', 'en' => 'Digital Marketing']])->assertSchemaStateSet(['slug' => 'digital-marketing']);

        // edited by hand: kept
        $form->fillForm(['slug' => 'my-own-link'])->fillForm([$field => ['ar' => 'تسويق رقمي', 'en' => 'Other name']])
            ->assertSchemaStateSet(['slug' => 'my-own-link']);
    }

    public function test_slug_never_changes_by_itself_when_editing(): void
    {
        $service = Service::query()->create(['name' => ['ar' => 'خدمة', 'en' => 'Service'], 'slug' => 'service', 'sort_order' => 1]);

        Livewire::actingAs($this->admin())->test(EditService::class, ['record' => $service->id])
            ->fillForm(['name' => ['ar' => 'خدمة', 'en' => 'Renamed service']])
            ->assertSchemaStateSet(['slug' => 'service']);
    }
}
