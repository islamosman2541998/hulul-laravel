{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>{{ $V['blog']['feedTitle'] }}</title>
    <link>{{ Front::url('blog') }}</link>
    <description>{{ $V['blog']['desc'] }}</description>
    <language>{{ $lang }}</language>
    <lastBuildDate>{{ $updated->toRssString() }}</lastBuildDate>
    <atom:link href="{{ Front::url('feed') }}" rel="self" type="application/rss+xml"/>
@foreach ($posts as $p)
    <item>
      <title>{{ $p->title }}</title>
      <link>{{ Front::url('blog/'.$p->slug) }}</link>
      <guid isPermaLink="true">{{ Front::url('blog/'.$p->slug) }}</guid>
      @if ($p->published_at)<pubDate>{{ $p->published_at->toRssString() }}</pubDate>@endif
      @if ($cat = Content::postCategory($p))<category>{{ $cat->name }}</category>@endif
      <description>{{ $p->excerpt }}</description>
      @if ($cover = $p->getFirstMedia('cover'))<media:content url="{{ Front::mediaSet($cover, 1200)['src'] }}" medium="image"/>@endif
    </item>
@endforeach
  </channel>
</rss>
