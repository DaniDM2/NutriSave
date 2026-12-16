<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Ai;

use Tests\TestCase;

class NeuronDevConfigTest extends TestCase
{
    public function test_it_defaults_neuron_to_gemini_flash_lite(): void
    {
        $config = file_get_contents(base_path('config/neuron.php'));

        $this->assertIsString($config);
        $this->assertStringContainsString("env('NEURON_AI_PROVIDER', 'gemini')", $config);
        $this->assertStringContainsString("env('GEMINI_MODEL', 'gemini-3.5-flash-lite')", $config);
        $this->assertStringContainsString("env('GEMINI_FALLBACK_MODEL', 'gemini-3.5-flash-lite')", $config);
        $this->assertStringNotContainsString('gemini-3-pro-preview', $config);
    }

    public function test_it_documents_gemini_as_the_dev_provider_in_env_example(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        $this->assertIsString($example);
        $this->assertStringContainsString('NEURON_AI_PROVIDER=gemini', $example);
        $this->assertStringContainsString('GEMINI_MODEL=gemini-3.5-flash-lite', $example);
        $this->assertStringContainsString('GEMINI_FALLBACK_MODEL=gemini-3.5-flash-lite', $example);
    }
}
