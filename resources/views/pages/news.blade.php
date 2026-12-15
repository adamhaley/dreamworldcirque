<x-layouts.site :page="$page">
  <x-masthead.image :page="$page" />

  <section class="section">
    <div class="container">
      <div class="section-heading">
        <div>
          @if ($page->section_eyebrow)
          <p class="eyebrow">{{ $page->section_eyebrow }}</p>
          @endif
          <h2 class="section-title">{{ $page->section_heading }}</h2>
        </div>
        @if ($page->body)
        <p class="section-copy">{!! nl2br(e($page->body)) !!}</p>
        @endif
      </div>
      <div class="news-feed">
        @forelse ($newsPosts as $post)
        <article class="surface-card news-post">
          <header class="news-post-header">
            <h3 class="news-post-title">{{ $post->title }}</h3>
            <time class="news-post-date" datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('F j, Y') }}</time>
          </header>
          @if (! empty($post->images))
          <div class="news-post-images" data-count="{{ min(count($post->images), 5) }}">
            @foreach (array_slice($post->images, 0, 5) as $image)
            <img src="{{ Storage::disk('public')->url($image) }}" alt="{{ $post->title }}" loading="lazy">
            @endforeach
          </div>
          @endif
          <div class="news-post-body">{!! $post->bodyHtml() !!}</div>
        </article>
        @empty
        <p class="news-empty">No news yet. Check back soon.</p>
        @endforelse
      </div>
      @if ($newsPosts->hasPages())
      <div class="news-pagination">{{ $newsPosts->links() }}</div>
      @endif
    </div>
  </section>

  <x-cta-band :page="$page" />
</x-layouts.site>
