<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $categories = Category::factory()->count(3)->create();
        $suppliers = Supplier::factory()->count(5)->create();

        Product::factory()
            ->count(10)
            ->state(fn () => [
                'category_id' => $categories->random()->id,
            ])
            ->create()
            ->each(function (Product $product) use ($suppliers): void {
                $product->suppliers()->sync(
                    $suppliers->random(rand(1, 3))->pluck('id')->all()
                );
            });
    }
}
