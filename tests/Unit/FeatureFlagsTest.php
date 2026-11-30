<?php

namespace Tests\Unit;

use App\Support\Repes;
use Tests\TestCase;

class FeatureFlagsTest extends TestCase
{
    public function test_offer_feature_mapping_matches_commercial_tiers(): void
    {
        config()->set('repes.offer', 'essential');
        $this->assertTrue(Repes::enabled('portal.public'));
        $this->assertFalse(Repes::enabled('dashboards'));
        $this->assertFalse(Repes::enabled('ai.summaries'));

        config()->set('repes.offer', 'intermediate');
        $this->assertTrue(Repes::enabled('dashboards'));
        $this->assertTrue(Repes::enabled('ai.summaries'));
        $this->assertFalse(Repes::enabled('ai.assistant'));
        $this->assertFalse(Repes::enabled('bilingual'));

        config()->set('repes.offer', 'complete');
        $this->assertTrue(Repes::enabled('ai.assistant'));
        $this->assertTrue(Repes::enabled('bilingual'));
        $this->assertTrue(Repes::enabled('budget'));
    }

    public function test_surveillance_is_independent_from_offer(): void
    {
        config()->set('repes.offer', 'complete');
        config()->set('repes.surveillance_enabled', false);
        $this->assertFalse(Repes::enabled('surveillance'));

        config()->set('repes.surveillance_enabled', true);
        $this->assertTrue(Repes::enabled('surveillance'));
    }
}
