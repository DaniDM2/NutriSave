<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class UnusedStarterLeftoversTest extends TestCase
{
    public function test_it_omits_the_laravel_welcome_view(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/welcome.blade.php'));
    }

    public function test_it_does_not_register_the_inspire_command(): void
    {
        $this->assertArrayNotHasKey('inspire', Artisan::all());
    }

    public function test_it_omits_fortify_actions_for_disabled_features(): void
    {
        $this->assertFileDoesNotExist(app_path('Actions/Fortify/UpdateUserPassword.php'));
        $this->assertFileDoesNotExist(app_path('Actions/Fortify/UpdateUserProfileInformation.php'));
    }
}
