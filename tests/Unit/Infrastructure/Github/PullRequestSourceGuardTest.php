<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Github;

use Tests\TestCase;

class PullRequestSourceGuardTest extends TestCase
{
    public function test_it_runs_when_a_pull_request_targets_main(): void
    {
        $workflow = $this->readProjectFile('.github/workflows/pr-source-guard.yml');

        $this->assertMatchesRegularExpression('/^name: PR source guard$/m', $workflow);
        $this->assertMatchesRegularExpression('/pull_request:\s*\n\s*branches:\s*\[main\]/', $workflow);
        $this->assertStringContainsString('opened', $workflow);
        $this->assertStringContainsString('reopened', $workflow);
        $this->assertStringContainsString('synchronize', $workflow);
        $this->assertStringContainsString('edited', $workflow);
    }

    public function test_it_exposes_a_from_develop_check_that_main_can_require(): void
    {
        $workflow = $this->readProjectFile('.github/workflows/pr-source-guard.yml');

        $this->assertMatchesRegularExpression('/^\s+from-develop:$/m', $workflow);
        $this->assertStringContainsString('name: from-develop', $workflow);
    }

    public function test_it_allows_only_develop_from_this_repository(): void
    {
        $workflow = $this->readProjectFile('.github/workflows/pr-source-guard.yml');

        $this->assertStringContainsString('github.head_ref', $workflow);
        $this->assertStringContainsString('github.event.pull_request.head.repo.full_name', $workflow);
        $this->assertStringContainsString('github.repository', $workflow);
        $this->assertStringContainsString('develop', $workflow);
        $this->assertStringContainsString('exit 1', $workflow);
    }

    public function test_it_does_not_check_out_pull_request_code_or_use_secrets(): void
    {
        $workflow = $this->readProjectFile('.github/workflows/pr-source-guard.yml');

        $this->assertStringNotContainsString('actions/checkout', $workflow);
        $this->assertStringNotContainsString('pull_request_target', $workflow);
        $this->assertStringNotContainsString('secrets.', $workflow);
        $this->assertStringContainsString('contents: read', $workflow);
    }

    private function readProjectFile(string $relativePath): string
    {
        $path = base_path($relativePath);
        $this->assertFileExists($path);

        $contents = file_get_contents($path);
        $this->assertIsString($contents);

        return $contents;
    }
}
