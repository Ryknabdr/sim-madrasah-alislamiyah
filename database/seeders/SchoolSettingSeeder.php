<?php

namespace Database\Seeders;

use App\Core\Settings\SchoolSettingService;
use Illuminate\Database\Seeder;

class SchoolSettingSeeder extends Seeder
{
    /**
     * Seed canonical school profile, geofencing, and attendance settings idempotently.
     */
    public function run(): void
    {
        app(SchoolSettingService::class)->seedDefaults();
    }
}
