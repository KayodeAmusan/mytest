<?php

namespace App\Providers;

use App\Contracts\AssessmentProvider;
use App\Services\HttpAlocClient;
use Illuminate\Support\ServiceProvider;

class AssessmentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AssessmentProvider::class, HttpAlocClient::class);
    }
}
