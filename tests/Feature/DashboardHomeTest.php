<?php

namespace Tests\Feature;

use App\Filament\Support\DailyCounts;
use App\Filament\Widgets\ContentStats;
use App\Filament\Widgets\JobStats;
use App\Filament\Widgets\QuickActions;
use App\Filament\Widgets\RecentApplications;
use App\Filament\Widgets\RecentSubmissions;
use App\Filament\Widgets\SubmissionChart;
use App\Filament\Widgets\SubmissionServicesChart;
use App\Filament\Widgets\SubmissionStats;
use App\Models\FormSubmission;
use App\Models\JobApplication;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\AccountWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The dashboard home: each role sees the widgets of its own sections. */
class DashboardHomeTest extends TestCase
{
    use RefreshDatabase;

    private const WIDGETS = [
        QuickActions::class, SubmissionStats::class, SubmissionChart::class, SubmissionServicesChart::class,
        RecentSubmissions::class, JobStats::class, RecentApplications::class, ContentStats::class,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** @return array<string, array{string, list<class-string>}> */
    public static function roleWidgets(): array
    {
        return [
            'super admin' => [User::SUPER_ADMIN, self::WIDGETS],
            'content editor' => ['editor', [QuickActions::class, ContentStats::class]],
            'seo' => ['seo', [ContentStats::class]],
            'hr' => ['hr', [QuickActions::class, JobStats::class, RecentApplications::class]],
            'sales' => ['sales', [SubmissionStats::class, SubmissionChart::class, SubmissionServicesChart::class, RecentSubmissions::class]],
        ];
    }

    /** @param list<class-string> $visible */
    #[DataProvider('roleWidgets')]
    public function test_each_role_sees_only_its_widgets(string $role, array $visible): void
    {
        $this->actingAs(tap(User::factory()->create())->assignRole($role));

        foreach (self::WIDGETS as $widget) {
            $this->assertSame(in_array($widget, $visible, true), $widget::canView(), $widget);
        }
        $response = $this->get('/admin')->assertOk();
        foreach ($visible as $widget) {
            $response->assertSeeLivewire($widget);
        }
        $response->assertDontSeeLivewire(AccountWidget::class);
    }

    public function test_quick_add_lists_only_what_the_user_may_create(): void
    {
        $this->actingAs(tap(User::factory()->create())->assignRole('hr'));

        $urls = array_column(QuickActions::shortcuts(), 'url');

        $this->assertSame([url('/admin/vacancies/create')], $urls);
    }

    public function test_widgets_render_with_data(): void
    {
        $this->actingAs(tap(User::factory()->create())->assignRole(User::SUPER_ADMIN));
        FormSubmission::query()->create([
            'form' => 'start_project', 'name' => 'Omar', 'email' => 'omar@example.com', 'phone' => '+966500000000',
            'services' => ['branding', 'other'], 'message' => 'Brand', 'locale' => 'ar', 'consent_at' => now(),
        ]);
        JobApplication::query()->create([
            'name' => 'Sara', 'email' => 'sara@example.com', 'phone' => '+201012345678', 'vacancy_title' => 'Designer', 'locale' => 'ar',
            'cv_path' => 'cvs/sara.pdf', 'cv_name' => 'sara.pdf', 'consent_at' => now(),
        ]);

        foreach (self::WIDGETS as $widget) {
            Livewire::test($widget)->assertOk();
        }
        Livewire::test(RecentSubmissions::class)->assertSee('Omar');
        Livewire::test(RecentApplications::class)->assertSee('Sara')->assertSee('Designer');
    }

    public function test_daily_counts_put_today_last(): void
    {
        $this->travelTo(today()->addHours(12));
        foreach ([0, 0, 2] as $daysAgo) {
            FormSubmission::query()->create([
                'form' => 'contact', 'name' => 'A', 'phone' => '+201012345678', 'services' => ['other'],
                'locale' => 'en', 'consent_at' => now(), 'created_at' => now()->subDays($daysAgo),
            ]);
        }

        $counts = DailyCounts::lastDays(FormSubmission::query(), 3);

        $this->assertSame([1, 0, 2], $counts->all());
    }
}
