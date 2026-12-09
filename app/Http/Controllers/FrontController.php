<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Support\Content;
use Illuminate\Contracts\View\View;

/** Front site pages. Content comes from App\Support\Content (database). */
class FrontController extends Controller
{
    private function suffix(): string
    {
        return __('front.T.pages.suffix');
    }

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
            'privacy', 'terms' => view('front.pages.legal', ['page' => $page, 'active' => '', 'title' => $page->seo_title ?: $page->title.$this->suffix(), 'desc' => $page->seo_description ?: $page->title]),
            'start' => view('front.pages.start', ['page' => $page, 'active' => ''] + $this->meta($page)),
            default => view('front.pages.'.$page->key, ['page' => $page, 'active' => $page->key] + $this->meta($page)),
        };
    }

    private function meta(Page $page): array
    {
        return [
            'title' => $page->seo_title ?: $page->title.$this->suffix(),
            'desc' => $page->seo_description ?: (string) $page->intro,
        ];
    }

    public function home(): View
    {
        $P = __('front.T.pages.home');

        return view('front.pages.home', ['title' => $P['title'], 'desc' => $P['desc'], 'active' => 'home', 'cls' => 'home']);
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

        return view('front.pages.service', [
            's' => $s, 'i' => $i, 'others' => $list->reject(fn ($o) => $o->id === $s->id)->take(3)->values(),
            'title' => $s->seo_title ?: $s->name.$this->suffix(), 'desc' => $s->seo_description ?: (string) $s->intro, 'active' => 'services',
        ]);
    }

    public function work(): View
    {
        return $this->renderPage($this->page('work'));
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
        return view('front.pages.work-show', [
            'p' => $p, 'related' => Content::relatedProjects($p),
            'title' => $p->seo_title ?: $p->title.$this->suffix(),
            'desc' => $p->seo_description ?: ((string) $p->summary ?: $p->title),
            'active' => 'work',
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
        $svc = Content::postService($p);
        $others = Content::posts()->reject(fn ($q) => $q->id === $p->id);
        $sameSvc = fn ($q) => $svc && $q->services->contains('id', $svc->id);
        $related = $others->filter($sameSvc)->concat($others->reject($sameSvc))->take(3)->values();

        return view('front.pages.post', [
            'p' => $p, 'svc' => $svc, 'related' => $related,
            'title' => $p->seo_title ?: $p->title.$this->suffix(), 'desc' => $p->seo_description ?: (string) $p->excerpt, 'active' => 'blog',
        ]);
    }

    public function contact(): View
    {
        return $this->renderPage($this->page('contact'));
    }

    public function startProject(): View
    {
        return $this->renderPage($this->page('start'));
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
