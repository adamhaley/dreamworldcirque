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
      <div class="news-feed"></div>
    </div>
  </section>

  <x-cta-band :page="$page" />
</x-layouts.site>
