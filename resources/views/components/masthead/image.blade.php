@props(['page', 'buttonLabel' => 'Get a Quote', 'buttonHref' => '/contact/'])
@php
  $heroSize = $page->hero_image ? @getimagesize(\Illuminate\Support\Facades\Storage::disk('public')->path($page->hero_image)) : false;
@endphp
<header class="image-masthead">
  @if ($page->hero_image)
  <img class="masthead-image" src="/storage/{{ $page->hero_image }}" alt="" aria-hidden="true" fetchpriority="high"@if ($heroSize) width="{{ $heroSize[0] }}" height="{{ $heroSize[1] }}"@endif />
  @endif
  <div class="masthead-image-overlay"></div>
  <div class="container">
    <h1 class="display-title">{{ $page->hero_heading ?: $page->title }}</h1>
    @if ($page->hero_subheading)
    <p class="masthead-subheading">{{ $page->hero_subheading }}</p>
    @endif
    <div class="button-row"><a class="hero-back-link" href="/" aria-label="Back to home"><x-icon.back /></a><x-button :href="$buttonHref">{{ $buttonLabel }}</x-button></div>
  </div>
</header>
