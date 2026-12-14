<?php

namespace Database\Seeders;

use App\Models\JobImpor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JobImporSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        JobImpor::factory()->count(5)->create();
    }
}
