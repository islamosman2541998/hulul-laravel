{{-- Table of contents of an article, from its H2/H3 (App\Support\PostBody). --}}
<ol class="toc__list">
  @foreach ($body->toc as $h)<li class="toc__item toc__item--h{{ $h['level'] }}"><a class="toc__link" href="#{{ $h['id'] }}" data-toc-link>{{ $h['text'] }}</a></li>@endforeach
</ol>
