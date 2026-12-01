@props(['quote'])
@php
  $quoteBody = trim((string) $quote->body);
  $openingMark = preg_match('/^[“"]/u', $quoteBody) ? '' : '“';
  $closingMark = preg_match('/[”"]$/u', $quoteBody) ? '' : '”';
@endphp
<blockquote {{ $attributes->class('quote-band') }}>
  <p class="quote-text">{!! $openingMark !!}{!! nl2br(e($quoteBody)) !!}{!! $closingMark !!}</p>
  <footer class="quote-attribution">&mdash; {{ $quote->name }}@if ($quote->affiliation), {{ $quote->affiliation }}@endif</footer>
</blockquote>
