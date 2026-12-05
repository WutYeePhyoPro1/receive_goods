<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BarcodeLabelTemplateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('sqlite');

        Schema::create('barcode_label_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->json('layout');
            $table->timestamps();
        });
    }

    public function test_store_accepts_and_persists_fit_text_settings(): void
    {
        $this->withoutMiddleware();

        $response = $this->postJson('/barcode-templates', [
            'name' => 'Test label',
            'layout' => [
                'width' => 70,
                'height' => 42,
                'elements' => [
                    [
                        'id' => '1',
                        'type' => 'barcode',
                        'text' => '',
                        'x' => 10,
                        'y' => 10,
                        'width' => 40,
                        'height' => 20,
                    ],
                    [
                        'id' => '2',
                        'type' => 'productName',
                        'text' => 'Product name',
                        'x' => 5,
                        'y' => 5,
                        'width' => 90,
                        'height' => 20,
                        'align' => 'left',
                        'fontSize' => 18,
                        'fontWeight' => 700,
                        'fitText' => false,
                    ],
                    [
                        'id' => '3',
                        'type' => 'text',
                        'text' => 'Custom text',
                        'x' => 5,
                        'y' => 30,
                        'width' => 90,
                        'height' => 20,
                        'align' => 'left',
                        'fontSize' => 14,
                        'fontWeight' => 400,
                        'fitText' => true,
                    ],
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.layout.elements.1.fitText', false)
            ->assertJsonPath('data.layout.elements.2.fitText', true);
    }
}
