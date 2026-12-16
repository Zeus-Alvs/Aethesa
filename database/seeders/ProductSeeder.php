<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'sku' => 'AET-001CG',
                'name' => 'Calça cargo cintura baixa com corrente adicional',
                'description' => 'Denim reciclado de alta durabilidade com modelagem cargo utilitária e corrente removível.',
                'price' => 119.99,
                'stock' => 20,
                'image' => 'images/produto1.jpg',
                'sold_count' => 18,
            ],
            [
                'sku' => 'AET-002JQ',
                'name' => 'Jaqueta Jeans esbranquiçada - coleção Magic',
                'description' => 'Lavagem sustentável de baixo impacto hídrico com acabamento desconstruído.',
                'price' => 159.99,
                'stock' => 15,
                'image' => 'images/produto2.jpg',
                'sold_count' => 21,
            ],
            [
                'sku' => 'AET-003JQ',
                'name' => 'Jaqueta Jeans - coleção Urbana',
                'description' => 'Corte estruturado urbano em algodão certificado para uso diário.',
                'price' => 99.99,
                'stock' => 25,
                'image' => 'images/produto3.jpg',
                'sold_count' => 19,
            ],
            [
                'sku' => 'AET-004VS',
                'name' => 'Vestido Midi Denim "Urban Chic" com Cinto',
                'description' => 'Vestido midi em sarja reciclada com ajuste estruturado e cinto acoplado.',
                'price' => 219.99,
                'stock' => 12,
                'image' => 'images/produto9.jpg',
                'sold_count' => 7,
            ],
            [
                'sku' => 'AET-005CG',
                'name' => 'Calça Cargo Modular "Desert Storm" - Transform Edition',
                'description' => 'Peça modular conversível com bolsos utilitários e costura reforçada.',
                'price' => 329.99,
                'stock' => 10,
                'image' => 'images/produto10.jpg',
                'sold_count' => 9,
            ],
            [
                'sku' => 'AET-006CG',
                'name' => 'Calça Jeans Cargo Wide Leg "Skate Vibe"',
                'description' => 'Modelagem ampla wide leg com foco em mobilidade e resistência.',
                'price' => 178.00,
                'stock' => 18,
                'image' => 'images/produto11.jpg',
                'sold_count' => 7,
            ],
            [
                'sku' => 'AET-007BH',
                'name' => 'Bucket Hat "Yellow Monarch" - Drop Aethesa',
                'description' => 'Acessório em lona têxtil reaproveitada de edição limitada.',
                'price' => 59.99,
                'stock' => 30,
                'image' => 'images/produto5.jpeg',
                'sold_count' => 6,
            ],
            [
                'sku' => 'AET-008CL',
                'name' => 'Colar Aethesa "Urban Fly" Prateado',
                'description' => 'Corrente urbana com pingente exclusivo da coleção Aethesa.',
                'price' => 49.99,
                'stock' => 35,
                'image' => 'images/produto7.jpg',
                'sold_count' => 15,
            ],
            [
                'sku' => 'AET-009SH',
                'name' => 'Short Denim "Vintage Blue" - Summer Edition',
                'description' => 'Short em jeans vintage reaproveitado com barra desfiada.',
                'price' => 45.00,
                'stock' => 22,
                'image' => 'images/produto8.jpg',
                'sold_count' => 5,
            ],
            [
                'sku' => 'AET-010BL',
                'name' => 'Bolsa Crossbody "Denim Quilted" Utilitária',
                'description' => 'Bolsa transversal matelassê confeccionada a partir de retalhos denim.',
                'price' => 89.99,
                'stock' => 16,
                'image' => 'images/produto12.jpeg',
                'sold_count' => 11,
            ],
            [
                'sku' => 'AET-011JQ',
                'name' => 'Jaqueta Denim "Ice Wash" Desconstruída',
                'description' => 'Jaqueta streetwear em lavagem gelo com recortes assimétricos.',
                'price' => 79.99,
                'stock' => 14,
                'image' => 'images/produto4.png',
                'sold_count' => 23,
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['sku' => $product['sku']],
                $product
            );
        }
    }
}
