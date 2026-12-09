<?php

namespace App\Http\Controllers;

use App\Support\Front;
use Illuminate\Contracts\View\View;

/** Front site pages (same pages and markup as the static site). */
class FrontController extends Controller
{
    private function c(): array
    {
        return Front::content();
    }

    public function home(): View
    {
        $P = $this->c()['T']['pages']['home'];

        return view('front.pages.home', ['title' => $P['title'], 'desc' => $P['desc'], 'active' => 'home', 'cls' => 'home']);
    }

    public function about(): View
    {
        $P = $this->c()['T']['pages']['about'];

        return view('front.pages.about', ['P' => $P, 'title' => $P['title'], 'desc' => $P['desc'], 'active' => 'about']);
    }

    public function services(): View
    {
        $P = $this->c()['T']['pages']['services'];

        return view('front.pages.services', ['P' => $P, 'title' => $P['title'], 'desc' => $P['desc'], 'active' => 'services']);
    }

    public function service(string $slug): View
    {
        $list = $this->c()['services'];
        $i = collect($list)->search(fn ($s) => $s['slug'] === $slug);
        abort_if($i === false, 404);
        $s = $list[$i];
        $others = collect($list)->reject(fn ($_, $j) => $j === $i)->take(3)->values()->all();

        return view('front.pages.service', [
            's' => $s, 'i' => $i, 'others' => $others,
            'title' => $s['name'].$this->c()['T']['pages']['suffix'], 'desc' => $s['intro'], 'active' => 'services',
        ]);
    }

    public function work(): View
    {
        $P = $this->c()['T']['pages']['work'];

        return view('front.pages.work', ['P' => $P, 'title' => $P['title'], 'desc' => $P['desc'], 'active' => 'work']);
    }

    public function blog(): View
    {
        $B = $this->c()['V']['blog'];

        return view('front.pages.blog', ['title' => $B['pageTitle'], 'desc' => $B['desc'], 'active' => 'blog']);
    }

    public function post(string $slug): View
    {
        $posts = collect($this->c()['posts']);
        $p = $posts->firstWhere('slug', $slug);
        abort_if(! $p, 404);
        $others = $posts->reject(fn ($q) => $q['slug'] === $slug);
        $related = $others->where('svc', $p['svc'])->concat($others->where('svc', '!=', $p['svc']))->take(3)->values()->all();
        $svc = collect($this->c()['services'])->firstWhere('slug', $p['svc']);

        return view('front.pages.post', [
            'p' => $p, 'svc' => $svc, 'related' => $related,
            'title' => $p['title'].$this->c()['T']['pages']['suffix'], 'desc' => $p['excerpt'], 'active' => 'blog',
        ]);
    }

    public function contact(): View
    {
        $P = $this->c()['T']['pages']['contact'];

        return view('front.pages.contact', ['P' => $P, 'title' => $P['title'], 'desc' => $P['desc'], 'active' => 'contact']);
    }

    public function startProject(): View
    {
        $P = $this->c()['T']['pages']['start'];

        return view('front.pages.start', ['title' => $P['title'], 'desc' => $P['desc'], 'active' => '']);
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
        $title = $this->c()['T'][$key];

        return view('front.pages.legal', ['heading' => $title, 'title' => $title.$this->c()['T']['pages']['suffix'], 'desc' => $title, 'active' => '']);
    }
}
