<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Docker;

use Tests\TestCase;

class GithubDeployConfigTest extends TestCase
{
    public function test_it_requires_a_git_checkout_and_env_file_in_the_deploy_script(): void
    {
        $script = $this->readProjectFile('scripts/deploy-droplet.sh');

        $this->assertStringContainsString('/opt/nutrisave', $script);
        $this->assertStringContainsString('.git', $script);
        $this->assertStringContainsString('.env', $script);
    }

    public function test_it_updates_main_unless_the_caller_already_reset_git(): void
    {
        $script = $this->readProjectFile('scripts/deploy-droplet.sh');

        $this->assertStringContainsString('DEPLOY_SKIP_GIT', $script);
        $this->assertStringContainsString('git fetch', $script);
        $this->assertStringContainsString('checkout main', $script);
        $this->assertStringContainsString('reset --hard origin/main', $script);
    }

    public function test_it_rebuilds_the_production_compose_stack(): void
    {
        $script = $this->readProjectFile('scripts/deploy-droplet.sh');

        $this->assertStringContainsString('docker-compose.yml', $script);
        $this->assertStringContainsString('docker-compose.prod.yml', $script);
        $this->assertStringContainsString('up -d --build', $script);
    }

    public function test_it_installs_php_and_frontend_assets_without_host_node(): void
    {
        $script = $this->readProjectFile('scripts/deploy-droplet.sh');

        $this->assertStringContainsString('composer install --no-dev --optimize-autoloader --no-interaction', $script);
        $this->assertStringContainsString('node:22-alpine', $script);
        $this->assertStringContainsString('npm ci && npm run build', $script);
    }

    public function test_it_migrates_and_caches_config_routes_and_views(): void
    {
        $script = $this->readProjectFile('scripts/deploy-droplet.sh');

        $this->assertStringContainsString('migrate --force', $script);
        $this->assertStringContainsString('config:cache', $script);
        $this->assertStringContainsString('route:cache', $script);
        $this->assertStringContainsString('view:cache', $script);
    }

    public function test_it_restarts_horizon_and_checks_the_up_endpoint(): void
    {
        $script = $this->readProjectFile('scripts/deploy-droplet.sh');

        $this->assertTrue(
            str_contains($script, 'horizon:terminate') || str_contains($script, 'restart horizon'),
            'deploy script should restart Horizon',
        );
        $this->assertStringContainsString('curl -fsS http://127.0.0.1:8080/up', $script);
    }

    public function test_it_reloads_nginx_before_the_health_check(): void
    {
        $script = $this->readProjectFile('scripts/deploy-droplet.sh');

        $reloadAt = strpos($script, 'nginx -s reload');
        $restartWebAt = strpos($script, 'restart web');
        $healthAt = strpos($script, 'curl -fsS http://127.0.0.1:8080/up');

        $this->assertNotFalse($healthAt);
        $this->assertTrue(
            $reloadAt !== false || $restartWebAt !== false,
            'deploy script should reload or restart nginx so it picks up config and the current app IP',
        );

        $nginxReadyAt = $reloadAt !== false ? $reloadAt : $restartWebAt;
        $this->assertLessThan($healthAt, $nginxReadyAt);
    }

    public function test_it_never_seeds_wipes_volumes_or_generates_an_app_key(): void
    {
        $script = $this->readProjectFile('scripts/deploy-droplet.sh');

        $this->assertStringNotContainsString('db:seed', $script);
        $this->assertStringNotContainsString('down -v', $script);
        $this->assertStringNotContainsString('key:generate', $script);
    }

    public function test_it_clones_the_repo_into_opt_and_preserves_env_during_bootstrap(): void
    {
        $script = $this->readProjectFile('scripts/bootstrap-droplet-git.sh');

        $this->assertStringContainsString('git@github.com:DaniDM2/NutriSave.git', $script);
        $this->assertStringContainsString('/opt/nutrisave', $script);
        $this->assertStringContainsString('.env', $script);
        $this->assertStringContainsString('/root/.ssh/nutrisave_github_ro', $script);
    }

    public function test_it_calls_the_deploy_script_from_bootstrap_without_generating_a_key(): void
    {
        $script = $this->readProjectFile('scripts/bootstrap-droplet-git.sh');

        $this->assertStringContainsString('deploy-droplet.sh', $script);
        $this->assertStringNotContainsString('key:generate', $script);
        $this->assertStringNotContainsString('db:seed', $script);
        $this->assertStringNotContainsString('down -v', $script);
    }

    public function test_it_deploys_after_ci_succeeds_on_push_to_main(): void
    {
        $workflow = $this->readProjectFile('.github/workflows/deploy.yml');

        $this->assertStringContainsString('workflow_run:', $workflow);
        $this->assertMatchesRegularExpression('/workflows:\s*\[CI\]/', $workflow);
        $this->assertMatchesRegularExpression('/types:\s*\[completed\]/', $workflow);
        $this->assertMatchesRegularExpression('/branches:\s*\[main\]/', $workflow);
        $this->assertStringContainsString("github.event.workflow_run.conclusion == 'success'", $workflow);
        $this->assertStringContainsString("github.event.workflow_run.event == 'push'", $workflow);
        $this->assertStringContainsString("github.event.workflow_run.head_branch == 'main'", $workflow);
        $this->assertStringContainsString('appleboy/ssh-action', $workflow);
        $this->assertStringContainsString('DEPLOY_SKIP_GIT=1', $workflow);
        $this->assertStringContainsString('scripts/deploy-droplet.sh', $workflow);
    }

    public function test_it_does_not_deploy_on_push_to_main(): void
    {
        $workflow = $this->readProjectFile('.github/workflows/deploy.yml');

        $this->assertStringNotContainsString("  push:\n    branches: [main]", $workflow);
    }

    public function test_it_keeps_manual_dispatch_as_an_emergency_override(): void
    {
        $workflow = $this->readProjectFile('.github/workflows/deploy.yml');

        $this->assertStringContainsString('workflow_dispatch', $workflow);
        $this->assertStringContainsString("github.event_name == 'workflow_dispatch'", $workflow);
    }

    public function test_the_deploy_workflow_still_resets_to_origin_main(): void
    {
        $workflow = $this->readProjectFile('.github/workflows/deploy.yml');

        $this->assertStringContainsString('git fetch origin main', $workflow);
        $this->assertStringContainsString('git reset --hard origin/main', $workflow);
    }

    public function test_the_ci_workflow_is_named_ci_so_deploy_can_wait_for_it(): void
    {
        $ci = $this->readProjectFile('.github/workflows/ci.yml');

        $this->assertMatchesRegularExpression('/^name: CI$/m', $ci);
    }

    public function test_it_uses_only_droplet_secrets_in_the_deploy_workflow(): void
    {
        $workflow = $this->readProjectFile('.github/workflows/deploy.yml');

        $this->assertStringContainsString('secrets.DROPLET_HOST', $workflow);
        $this->assertStringContainsString('secrets.DROPLET_USER', $workflow);
        $this->assertStringContainsString('secrets.DROPLET_SSH_KEY', $workflow);
        $this->assertStringNotContainsString('GEMINI_KEY', $workflow);
        $this->assertStringNotContainsString('RESEND_API_KEY', $workflow);
        $this->assertStringNotContainsString('APP_KEY', $workflow);
    }

    public function test_ci_does_not_call_gemini_or_resend(): void
    {
        $ci = $this->readProjectFile('.github/workflows/ci.yml');

        $this->assertStringNotContainsString('GEMINI_KEY', $ci);
        $this->assertStringNotContainsString('RESEND_API_KEY', $ci);
        $this->assertStringNotContainsString('DROPLET_SSH_KEY', $ci);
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
