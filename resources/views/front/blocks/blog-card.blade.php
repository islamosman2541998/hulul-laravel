<li class="bcard" data-cat="{{ Content::postCategory($p)?->slug }}">
  <a href="{{ Front::url('blog/'.$p->slug) }}">
    <span class="bcard__media">{{ Front::media($p->getFirstMedia('cover'), '', 960) }}</span>
    <span class="bcard__body">
      @include('front.blocks.blog-meta', ['link' => false])
      <h3>{{ $p->title }}</h3>
      <p>{{ $p->excerpt }}</p>
      <span class="more">{{ $V['blog']['read'] }}</span>
    </span>
  </a>
</li>
