@props(['formType' => 'Home Form Submission'])
@php
  $interests = \App\Models\Page::query()
      ->where('template', \App\Enums\PageTemplate::Service)
      ->orderBy('sort_order')
      ->pluck('title');
  $siteSettings = \App\Models\SiteSetting::current();
  $errorIdPrefix = 'contact-error-'.\Illuminate\Support\Str::slug($formType).'-';
@endphp
<form class="surface-card contact-form" action="{{ route('contact.store') }}"@if (filled($siteSettings->phone)) data-contact-phone="{{ $siteSettings->phone }}"@endif @if (filled($siteSettings->contact_email)) data-contact-email="{{ $siteSettings->contact_email }}"@endif method="post" novalidate>
  @csrf
  <input type="hidden" name="form_type" value="{{ $formType }}" />

  <div class="contact-form-row">
    <div class="contact-form-field">
      <label class="contact-form-label" for="contact-name-{{ $formType }}">Name</label>
      <input class="contact-form-input" type="text" id="contact-name-{{ $formType }}" name="name" required autocomplete="name" aria-describedby="{{ $errorIdPrefix }}name" />
      <p class="contact-form-error" id="{{ $errorIdPrefix }}name" data-field="name" hidden></p>
    </div>
    <div class="contact-form-field">
      <label class="contact-form-label" for="contact-email-{{ $formType }}">Email</label>
      <input class="contact-form-input" type="email" id="contact-email-{{ $formType }}" name="email" required autocomplete="email" aria-describedby="{{ $errorIdPrefix }}email" />
      <p class="contact-form-error" id="{{ $errorIdPrefix }}email" data-field="email" hidden></p>
    </div>
  </div>

  <div class="contact-form-field">
    <label class="contact-form-label" for="contact-phone-{{ $formType }}">Phone <span class="contact-form-optional">(optional)</span></label>
    <input class="contact-form-input" type="tel" id="contact-phone-{{ $formType }}" name="phone" autocomplete="tel" aria-describedby="{{ $errorIdPrefix }}phone" />
    <p class="contact-form-error" id="{{ $errorIdPrefix }}phone" data-field="phone" hidden></p>
  </div>

  @if ($interests->isNotEmpty())
  <div class="contact-form-field">
    <span class="contact-form-label">What are you interested in? <span class="contact-form-optional">(optional)</span></span>
    <div class="contact-form-checkboxes">
      @foreach ($interests as $interest)
      <label class="contact-form-checkbox">
        <input type="checkbox" name="interests[]" value="{{ $interest }}" />
        {{ $interest }}
      </label>
      @endforeach
    </div>
  </div>
  @endif

  <div class="contact-form-field">
    <label class="contact-form-label" for="contact-message-{{ $formType }}">Tell us about your event</label>
    <textarea class="contact-form-input contact-form-textarea" id="contact-message-{{ $formType }}" name="message" rows="4" required aria-describedby="{{ $errorIdPrefix }}message"></textarea>
    <p class="contact-form-error" id="{{ $errorIdPrefix }}message" data-field="message" hidden></p>
  </div>

  {{-- Hidden from real visitors via CSS (.contact-form-honeypot); a bot that
       fills every visible field fills this one too, which is exactly what
       marks it as a bot server-side (see StoreContactSubmissionRequest). --}}
  <div class="contact-form-honeypot" aria-hidden="true">
    <label for="contact-website-{{ $formType }}">Website</label>
    <input type="text" id="contact-website-{{ $formType }}" name="website" tabindex="-1" autocomplete="off" />
  </div>

  <button type="submit" class="button button-primary contact-form-submit">Send Inquiry</button>
  <p class="contact-form-status" role="status" hidden></p>
</form>
