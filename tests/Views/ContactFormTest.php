<?php

namespace Tests\Views;

use App\Models\SiteSetting;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversNothing]
class ContactFormTest extends TestCase
{
    #[Test]
    public function it_marks_the_status_element_as_a_status_role(): void
    {
        $this->blade('<x-contact-form />')
            ->assertSee('class="contact-form-status" role="status"', false);
    }

    #[Test]
    public function it_points_every_input_at_an_existing_error_element(): void
    {
        $html = (string) $this->blade('<x-contact-form form-type="Home Form Submission" />');

        preg_match_all('/aria-describedby="([^"]+)"/', $html, $matches);

        $this->assertCount(4, $matches[1]);
        $this->assertContains('contact-error-home-form-submission-email', $matches[1]);
        foreach ($matches[1] as $id) {
            $this->assertSame(1, preg_match('/<p class="contact-form-error" id="'.preg_quote($id, '/').'"/', $html));
        }
    }

    #[Test]
    public function it_uses_distinct_error_ids_per_form_type(): void
    {
        $first = (string) $this->blade('<x-contact-form form-type="First Form" />');
        $second = (string) $this->blade('<x-contact-form form-type="Second Form" />');

        $this->assertStringContainsString('contact-error-first-form-name', $first);
        $this->assertStringNotContainsString('contact-error-first-form-name', $second);
    }

    #[Test]
    public function it_sets_autocomplete_on_name_email_and_phone(): void
    {
        $html = (string) $this->blade('<x-contact-form />');

        $this->assertMatchesRegularExpression('/name="name"[^>]*autocomplete="name"/', $html);
        $this->assertMatchesRegularExpression('/name="email"[^>]*autocomplete="email"/', $html);
        $this->assertMatchesRegularExpression('/name="phone"[^>]*autocomplete="tel"/', $html);
    }

    #[Test]
    public function it_exposes_phone_and_email_as_data_attributes(): void
    {
        SiteSetting::current()->update(['phone' => '555-0100', 'contact_email' => 'hello@example.com']);

        $this->blade('<x-contact-form />')
            ->assertSee('data-contact-phone="555-0100"', false)
            ->assertSee('data-contact-email="hello@example.com"', false);
    }

    #[Test]
    public function it_omits_data_attributes_when_values_are_empty(): void
    {
        SiteSetting::current()->update(['phone' => null, 'contact_email' => null]);

        $this->blade('<x-contact-form />')
            ->assertDontSee('data-contact-phone', false)
            ->assertDontSee('data-contact-email', false);
    }
}
