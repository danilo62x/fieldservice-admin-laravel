<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Customer;
use App\Models\Job;
use App\Models\JobItem;
use App\Models\Technician;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $customers   = Customer::factory()->count(20)->create();
        $technicians = Technician::factory()->count(8)->create();

        // Create assets for customers
        $assets = collect();
        foreach ($customers->random(14) as $customer) {
            $newAssets = Asset::factory()
                ->count(rand(1, 3))
                ->create(['customer_id' => $customer->id]);
            $assets = $assets->merge($newAssets);
        }

        // Create jobs
        Job::factory()
            ->count(50)
            ->recycle($customers)
            ->recycle($technicians)
            ->create()
            ->each(function (Job $job) use ($assets): void {
                // Associate asset from same customer when possible
                $customerAssets = $assets->where('customer_id', $job->customer_id);
                if ($customerAssets->isNotEmpty() && rand(0, 1)) {
                    $job->asset_id = $customerAssets->random()->id;
                    $job->saveQuietly();
                }

                // Add 1-4 items (parts/labor) to each job
                $itemCount = rand(1, 4);
                JobItem::factory()
                    ->count($itemCount)
                    ->create(['job_id' => $job->id]);

                $job->recalculateValor();
            });
    }
}
