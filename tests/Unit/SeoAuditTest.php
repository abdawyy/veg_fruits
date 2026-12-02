<?php

namespace Tests\Unit;

use App\Filament\Forms\SeoAudit;
use Tests\TestCase;

final class SeoAuditTest extends TestCase
{
    public function test_a_complete_title_and_description_score_higher_than_empty_fields(): void
    {
        $empty = SeoAudit::analyze('', '');
        $filled = SeoAudit::analyze(
            title: str_pad('Fresh mango guide', 55, '.'),
            description: str_pad('Choose a ripe mango at the market', 140, '.'),
            keyword: 'mango',
        );

        $this->assertGreaterThan($empty['score'], $filled['score']);
        $this->assertSame(55, $filled['title_length']);
        $this->assertSame(140, $filled['description_length']);
        $this->assertTrue(collect($filled['checks'])->contains(
            fn (array $check): bool => $check['status'] === 'pass' && $check['label'] === 'Title Length',
        ));
    }
}
