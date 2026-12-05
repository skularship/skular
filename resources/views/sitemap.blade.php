{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
{{-- XML sitemap rendered by SitemapController. Data: $urls (loc + lastmod). The XML declaration stays the first output; it
     is echoed as a string because a literal "<" + "?xml" is parsed as PHP where short_open_tag is on (QC 2026-12-05). --}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($urls as $url)
    <url>
        <loc>{{ $url['loc'] }}</loc>
        <lastmod>{{ $url['lastmod'] }}</lastmod>
    </url>
@endforeach
</urlset>
