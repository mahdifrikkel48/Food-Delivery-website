<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $menu = [
            'burger' => [
                'Classic Burger' => 8.99, 'Cheeseburger' => 9.99, 'Chicken Burger' => 10.50,
                'Spicy Burger' => 10.99, 'Bacon Burger' => 11.99, 'Egg Burger' => 9.50,
                'Mushroom Burger' => 11.50, 'Double Burger' => 13.99,
                'Crispy Chicken Burger' => 10.99, 'Veggie Burger' => 8.50,
            ],
            'tacos' => [
                'Chicken Tacos' => 7.99, 'Beef Tacos' => 8.99,
                'Mix Tacos' => 10.50, 'XL Mega Tacos' => 12.99,
            ],
            'fries' => [
                'Classic French Fries' => 3.50, 'Cheese Fries' => 4.99,
                'Curly Fries' => 4.50, 'Loaded Bacon Fries' => 6.50,
            ],
            'drinks' => [
                'Coca Cola' => 2.50, 'Zero Coke' => 2.50,
                'Sprite' => 2.50, 'Fresh Juice' => 3.99,
            ],
        ];

        foreach ($menu as $category => $items) {
            foreach ($items as $name => $price) {
                Product::updateOrCreate(
                    ['name' => $name],
                    ['category' => $category, 'price' => $price, 'available' => true]
                );
            }
        }
    }
}