<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Outlet;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $outlet = Outlet::firstOrFail();

        foreach (['Makanan', 'Minuman', 'Snack'] as $nama) {
            Category::firstOrCreate(['nama' => $nama, 'outlet_id' => $outlet->id], ['is_active' => true]);
        }
    }
}