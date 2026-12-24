<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Docker;

use Tests\TestCase;

class HttpsRuntimeConfigTest extends TestCase
{
    public function test_it_forwards_proxy_headers_from_nginx_to_php_fpm(): void
    {
        $nginx = $this->readProjectFile('docker/nginx/default.conf');

        $this->assertStringContainsString('fastcgi_param HTTP_X_FORWARDED_PROTO $http_x_forwarded_proto;', $nginx);
        $this->assertStringContainsString('fastcgi_param HTTP_X_FORWARDED_FOR $http_x_forwarded_for;', $nginx);
        $this->assertStringContainsString('fastcgi_param HTTP_X_FORWARDED_HOST $http_x_forwarded_host;', $nginx);
        $this->assertStringContainsString('fastcgi_param HTTP_X_FORWARDED_PORT $http_x_forwarded_port;', $nginx);
    }

    public function test_it_reresolves_the_php_fpm_upstream_through_docker_dns(): void
    {
        $nginx = $this->readProjectFile('docker/nginx/default.conf');

        $this->assertStringContainsString('resolver 127.0.0.11', $nginx);
        $this->assertMatchesRegularExpression('/set\s+\$\w+\s+app:9000;/', $nginx);
        $this->assertMatchesRegularExpression('/fastcgi_pass\s+\$\w+;/', $nginx);
        $this->assertStringNotContainsString('fastcgi_pass app:9000;', $nginx);
    }

    public function test_it_limits_horizon_to_one_process_in_production(): void
    {
        $horizon = $this->readProjectFile('config/horizon.php');

        $this->assertMatchesRegularExpression(
            "/'production'\\s*=>\\s*\\[\\s*'supervisor-1'\\s*=>\\s*\\[\\s*'maxProcesses'\\s*=>\\s*1,/s",
            $horizon,
        );
        $this->assertDoesNotMatchRegularExpression(
            "/'production'\\s*=>\\s*\\[\\s*'supervisor-1'\\s*=>\\s*\\[\\s*'maxProcesses'\\s*=>\\s*10,/s",
            $horizon,
        );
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
