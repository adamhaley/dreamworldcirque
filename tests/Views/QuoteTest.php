<?php

namespace Tests\Views;

use App\Models\Quote;
use Generator;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversNothing]
class QuoteTest extends TestCase
{
    /**
     * @return Generator<string, array{string, string}>
     */
    public static function quoteBodies(): Generator
    {
        yield 'plain body' => ['Absolutely magical', '“Absolutely magical”'];
        yield 'surrounding whitespace' => ["  Absolutely magical \n", '“Absolutely magical”'];
        yield 'already curly quoted' => ['“Absolutely magical”', '“Absolutely magical”'];
        yield 'already straight quoted' => ['"Absolutely magical"', '&quot;Absolutely magical&quot;'];
        yield 'only opening mark' => ['“Absolutely magical', '“Absolutely magical”'];
        yield 'only closing mark' => ['Absolutely magical”', '“Absolutely magical”'];
    }

    #[Test]
    #[DataProvider('quoteBodies')]
    public function it_wraps_the_body_in_curly_quotes_without_doubling_existing_marks(string $body, string $expected): void
    {
        $quote = Quote::factory()->create(['body' => $body]);

        $this->blade('<x-quote :quote="$quote" />', ['quote' => $quote])
            ->assertSee('<p class="quote-text">'.$expected.'</p>', false);
    }
}
