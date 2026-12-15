<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetFrontLocale;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Vacancy;
use App\Support\Front;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Preview of an item as it looks on the site, even when it is a draft (spec 7.10).
 * The link is signed and works for one hour, so it can be sent to someone without an account.
 * Pages are marked noindex and show a small "preview" bar.
 */
class PreviewController extends Controller
{
    public const TYPES = ['service' => Service::class, 'post' => Post::class, 'page' => Page::class, 'work' => Project::class, 'category' => Category::class, 'job' => Vacancy::class];

    public static function url(Model $model, ?string $locale = null): string
    {
        $type = array_search($model::class, self::TYPES, true);

        return URL::temporarySignedRoute('preview', now()->addHour(), [
            'type' => $type, 'id' => $model->getKey(), 'locale' => $locale ?? (app()->getLocale() === 'en' ? 'en' : 'ar'),
        ]);
    }

    public function __invoke(Request $request, string $type, int $id): Response
    {
        $class = self::TYPES[$type] ?? abort(404);
        $locale = in_array($request->query('locale'), Front::LOCALES, true) ? $request->query('locale') : 'ar';
        $model = $class::withTrashed()->findOrFail($id);

        $path = match ($type) {
            'service' => 'services/'.$model->slug,
            'post' => 'blog/'.$model->slug,
            'work' => 'work/'.$model->slug,
            'category' => 'blog/category/'.$model->slug,
            'job' => 'jobs/'.$model->slug,
            'page' => match ($model->key) {
                'start' => 'start-project', default => $model->key
            },
        };

        // same language setup as the real pages
        $request->server->set('REQUEST_URI', '/'.trim(($locale === Front::DEFAULT_LOCALE ? '' : $locale.'/').$path, '/'));
        app(SetFrontLocale::class)->handle($request, fn () => response(''), $locale);
        Front::$path = $path;
        Front::$preview = true;

        $front = app(FrontController::class);
        $view = match ($type) {
            'service' => $front->renderService($model),
            'post' => $front->renderPost($model),
            'work' => $front->renderWork($model),
            'category' => $front->renderCategory($model),
            'job' => app(JobController::class)->renderJob($model),
            'page' => $model->key === 'jobs' ? app(JobController::class)->renderIndex($model) : $front->renderPage($model),
        };

        return response($view->render())->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
