<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Mail;

use Tests\TestCase;

class ResendMailConfigTest extends TestCase
{
    public function test_it_reads_the_resend_key_from_resend_api_key(): void
    {
        $services = file_get_contents(base_path('config/services.php'));

        $this->assertIsString($services);
        $this->assertStringContainsString("env('RESEND_API_KEY')", $services);
        $this->assertStringNotContainsString("env('RESEND_KEY')", $services);
    }

    public function test_it_keeps_log_as_the_default_mailer_in_env_example(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        $this->assertIsString($example);
        $this->assertStringContainsString('MAIL_MAILER=log', $example);
        $this->assertStringContainsString('RESEND_API_KEY=', $example);
        $this->assertStringContainsString('MAIL_MAILER=resend', $example);
        $this->assertStringNotContainsString('RESEND_KEY=', $example);
    }

    public function test_phpunit_uses_the_array_mailer(): void
    {
        $phpunit = file_get_contents(base_path('phpunit.xml'));
        $gemini = file_get_contents(base_path('phpunit.gemini.xml'));

        $this->assertIsString($phpunit);
        $this->assertIsString($gemini);
        $this->assertStringContainsString('name="MAIL_MAILER" value="array"', $phpunit);
        $this->assertStringContainsString('name="MAIL_MAILER" value="array"', $gemini);
    }

    public function test_composer_requires_the_resend_sdk(): void
    {
        $composer = file_get_contents(base_path('composer.json'));

        $this->assertIsString($composer);
        $this->assertStringContainsString('"resend/resend-php"', $composer);
    }
}
