<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\SuccessStory;
use App\Settings\SeoSettings;
use App\Support\Content;
use App\Support\Front;
use App\Support\PostBody;
use App\Support\Schema;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** Front site pages. Content comes from App\Support\Content (database). */
class FrontController extends Controller
{
    /** A fixed page; 404 when it is hidden, a draft or not translated in this language. */
    private function page(string $key): Page
    {
        $page = Content::page($key);
        abort_unless($page && $page->isPublic(), 404);

        return $page;
    }

    /** Renders a fixed page (also used by the preview, which skips the visibility check). */
    public function renderPage(Page $page): View
    {
        return match ($page->key) {
            'privacy', 'terms' => view('front.pages.legal', ['page' => $page, 'active' => '', 'seo' => Seo::make($page->title, $page->intro ?: $page->title, $page)]),
            'thanks' => view('front.pages.thanks', ['page' => $page, 'active' => '', 'seo' => Seo::make($page->title, $page->intro, $page)]),
            'start' => view('front.pages.start', ['page' => $page, 'active' => '', 'seo' => Seo::make($page->title, $page->intro, $page)]),
            'success-stories' => $this->renderSuccessStories($page),
            default => view('front.pages.'.$page->key, ['page' => $page, 'active' => $page->key, 'seo' => $this->pageSeo($page)]),
        };
    }

    /** Head and structured data of a fixed page: lists for work and blog (spec 6.4), branches on contact. */
    private function pageSeo(Page $page): Seo
    {
        $seo = Seo::make($page->title, $page->intro, $page);

        return match ($page->key) {
            'work' => $seo->schema(Schema::collection($page->title, $seo->description, Content::projects()->map(fn ($p) => Front::url('work/'.$p->slug)))),
            'blog' => $seo->schema(Schema::collection($page->title, $seo->description, Content::posts()->map(fn ($p) => Front::url('blog/'.$p->slug)))),
            'contact' => $seo->schema(...Schema::localBusinesses()),
            default => $seo,
        };
    }

    public function home(): View
    {
        // title and description from the SEO settings, the language file if they are empty
        $P = __('front.T.pages.home');
        $s = app(SeoSettings::class);
        $title = trim(Front::tr($s->home_title)) ?: $P['title'];
        $desc = trim(Front::tr($s->home_description)) ?: $P['desc'];

        $seo = Seo::make($title, $desc, raw: true)->schema(...Schema::localBusinesses());

        return view('front.pages.home', ['seo' => $seo, 'active' => 'home', 'cls' => 'home']);
    }

    public function about(): View
    {
        return $this->renderPage($this->page('about'));
    }

    public function services(): View
    {
        return $this->renderPage($this->page('services'));
    }

    public function service(string $slug): View
    {
        $s = Content::service($slug);
        abort_if(! $s, 404);

        return $this->renderService($s);
    }

    public function renderService(Service $s): View
    {
        $list = Content::services()->values();
        $i = $list->search(fn ($o) => $o->id === $s->id);
        $i = $i === false ? $list->count() : $i;

        $seo = Seo::make($s->name, $s->intro ?: $s->short, $s);

        return view('front.pages.service', [
            's' => $s, 'i' => $i, 'others' => $list->reject(fn ($o) => $o->id === $s->id)->take(3)->values(),
            'works' => Content::serviceProjects($s), 'faqs' => Content::serviceFaqs($s),
            'seo' => $seo->schema(Schema::service($s, $seo)), 'active' => 'services',
        ]);
    }

    public function work(): View
    {
        return $this->renderPage($this->page('work'));
    }

    /** Extra cards and viewer details for a single home service filter. */
    public function homeWork(string $slug): JsonResponse
    {
        $service = Content::service($slug);
        abort_if(! $service, 404);

        $projects = $service->projects()->visible()->ordered()->with(['media', 'services'])->get()
            ->filter(fn (Project $project): bool => $project->hasCover())->values();

        return response()->json([
            'cards' => $projects->map(fn (Project $w, int $i): string => view('front.blocks.work-card', compact('w', 'i'))->render())->implode(''),
            'works' => $projects->mapWithKeys(fn (Project $project): array => [$project->slug => Content::viewerData($project)]),
        ], headers: ['X-Robots-Tag' => 'noindex']);
    }

    /** A work's own page (spec 4.6): what search engines index, and what a shared /work/{slug} link opens. */
    public function workShow(string $slug): View
    {
        $p = Content::project($slug);
        abort_if(! $p, 404);

        return $this->renderWork($p);
    }

    public function renderWork(Project $p): View
    {
        $seo = Seo::make($p->title, Seo::workDescription($p), $p);

        return view('front.pages.work-show', [
            'p' => $p, 'related' => Content::relatedProjects($p),
            'seo' => $seo->schema(Schema::creativeWork($p, $seo)), 'active' => 'work',
        ]);
    }

    /** Client success stories (designer brief 2027, section 07): tabs of story cards, each opening the full story. */
    public function successStories(): View
    {
        return $this->renderPage($this->page('success-stories'));
    }

    private function renderSuccessStories(Page $page): View
    {
        $stories = Content::successStories();
        $seo = Seo::make($page->title, $page->intro, $page);

        return view('front.pages.success-stories', [
            'page' => $page, 'active' => 'success-stories',
            'stories' => $stories->where('category', '!=', 'partnership')->values(),
            'partners' => $stories->where('category', 'partnership')->values(),
            'seo' => $seo->schema(Schema::collection($page->title, $seo->description, $stories->map(fn (SuccessStory $s) => Front::url('success-stories').'#'.$s->slug))),
        ]);
    }

    public function blog(): View
    {
        abort_if(Content::posts()->isEmpty(), 404);

        return $this->renderPage($this->page('blog'));
    }

    public function post(string $slug): View
    {
        $p = Content::post($slug);
        abort_if(! $p, 404);

        return $this->renderPost($p);
    }

    public function renderPost(Post $p): View
    {
        return view('front.pages.post', [
            'p' => $p, 'svc' => Content::postService($p), 'related' => Content::relatedPosts($p),
            'body' => PostBody::make($p->body),
            'seo' => ($seo = Seo::make($p->title, $p->excerpt, $p))->schema(Schema::blogPosting($p, $seo)), 'active' => 'blog',
        ]);
    }

    /** A blog category: /blog/category/{slug} (spec 2.3). */
    public function category(string $slug): View
    {
        $c = Content::category($slug);
        abort_if(! $c, 404);

        return $this->renderCategory($c);
    }

    public function renderCategory(Category $c): View
    {
        $B = __('front.V.blog');
        $posts = Content::posts()->where('category_id', $c->id)->values();
        $seo = Seo::make($c->name.app(SeoSettings::class)->separator.$B['eyebrow'], (string) $c->description ?: Front::fmt($B['catLead'], $c->name), $c);

        return view('front.pages.category', [
            'c' => $c, 'posts' => $posts, 'active' => 'blog',
            'seo' => $seo->schema(Schema::collection($c->name, $seo->description, $posts->map(fn ($p) => Front::url('blog/'.$p->slug)))),
        ]);
    }

    /** RSS 2.0 of the latest articles in this language: /feed and /ar/feed. */
    public function feed(): Response
    {
        $posts = Content::posts()->take(20);

        return response()->view('front.feed', ['posts' => $posts, 'updated' => $posts->max('updated_at') ?? now()], 200)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function contact(): View
    {
        return $this->renderPage($this->page('contact'));
    }

    public function startProject(): View
    {
        return $this->renderPage($this->page('start'));
    }

    public function thanks(): View
    {
        return $this->renderPage($this->page('thanks'));
    }

    public function privacy(): View
    {
        return $this->legal('privacy');
    }

    public function terms(): View
    {
        return $this->legal('terms');
    }

    private function legal(string $key): View
    {
        return $this->renderPage($this->page($key));
    }
}
