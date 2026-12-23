<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Docker;

use Tests\TestCase;

class ProdComposeOverlayTest extends TestCase
{
    public function test_it_keeps_the_development_compose_publishing_local_ports_and_vite(): void
    {
        $compose = $this->readProjectFile('docker-compose.yml');

        $this->assertStringContainsString('"${APP_PORT:-8080}:80"', $compose);
        $this->assertStringContainsString('"${FORWARD_DB_PORT:-5432}:5432"', $compose);
        $this->assertStringContainsString('"${FORWARD_REDIS_PORT:-6379}:6379"', $compose);
        $this->assertStringContainsString('"5173:5173"', $compose);
        $this->assertStringContainsString("vite:\n", $compose);
        $this->assertStringNotContainsString('127.0.0.1:8080:80', $compose);
        $this->assertStringNotContainsString('prod-disabled', $compose);
    }

    public function test_it_binds_nginx_to_loopback_in_the_production_overlay(): void
    {
        $overlay = $this->readProjectFile('docker-compose.prod.yml');

        $this->assertStringContainsString('ports: !override', $overlay);
        $this->assertStringContainsString('127.0.0.1:8080:80', $overlay);
        $this->assertStringNotContainsString('"${APP_PORT:-8080}:80"', $overlay);
    }

    public function test_it_stops_publishing_postgres_and_redis_ports_in_the_production_overlay(): void
    {
        $overlay = $this->readProjectFile('docker-compose.prod.yml');

        $this->assertMatchesRegularExpression('/pgsql:.*?ports: !reset \[\]/s', $overlay);
        $this->assertMatchesRegularExpression('/redis:.*?ports: !reset \[\]/s', $overlay);
        $this->assertStringNotContainsString('5432:5432', $overlay);
        $this->assertStringNotContainsString('6379:6379', $overlay);
    }

    public function test_it_disables_the_vite_service_in_the_production_overlay(): void
    {
        $overlay = $this->readProjectFile('docker-compose.prod.yml');

        $this->assertMatchesRegularExpression('/vite:\s+profiles:\s+- prod-disabled/s', $overlay);
    }

    public function test_it_restarts_production_services_unless_stopped(): void
    {
        $overlay = $this->readProjectFile('docker-compose.prod.yml');

        foreach (['app', 'web', 'horizon', 'pgsql', 'redis'] as $service) {
            $this->assertMatchesRegularExpression(
                '/'.$service.':.*?restart: unless-stopped/s',
                $overlay,
                $service.' should restart unless stopped',
            );
        }
    }

    public function test_it_binds_storage_for_app_web_and_horizon_in_the_production_overlay(): void
    {
        $overlay = $this->readProjectFile('docker-compose.prod.yml');

        foreach (['app', 'web', 'horizon'] as $service) {
            $this->assertMatchesRegularExpression(
                '/'.$service.':.*?\.\/storage:\/var\/www\/html\/storage/s',
                $overlay,
                $service.' should bind-mount storage',
            );
        }

        $this->assertStringNotContainsString('pgsql_data:', $overlay);
        $this->assertStringNotContainsString('redis_data:', $overlay);
    }

    public function test_it_documents_production_env_comments_without_changing_local_defaults(): void
    {
        $example = $this->readProjectFile('.env.example');

        $this->assertStringContainsString('APP_ENV=local', $example);
        $this->assertStringContainsString('APP_DEBUG=true', $example);
        $this->assertStringContainsString('APP_URL=http://localhost:8080', $example);
        $this->assertStringContainsString('DB_PASSWORD=secret', $example);

        $this->assertStringContainsString('APP_ENV=production', $example);
        $this->assertStringContainsString('APP_DEBUG=false', $example);
        $this->assertStringContainsString('APP_URL=https://nutrisave.danidm2.dev', $example);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $example);
        $this->assertMatchesRegularExpression('/DB_PASSWORD.*secret|secret.*DB_PASSWORD/s', $example);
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
