<?php

namespace Tests\Feature;

use App\Http\Controllers\BarcodeLabelTemplateController;
use App\Models\BarcodeLabelTemplate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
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

    public function test_template_can_be_renamed_without_changing_its_layout(): void
    {
        $layout = ['width' => 70, 'height' => 42, 'elements' => []];
        $template = BarcodeLabelTemplate::create([
            'name' => 'Original name',
            'layout' => $layout,
        ]);

        $request = Request::create("/barcode-templates/{$template->id}", 'PATCH', [
            'name' => 'New name',
        ]);
        $response = (new BarcodeLabelTemplateController())->rename($request, $template);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('New name', $response->getData(true)['data']['name']);
        $this->assertSame($layout, $response->getData(true)['data']['layout']);
    }

    public function test_product_label_print_uses_the_returned_unit_for_custom_text(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
        });

        $template = new BarcodeLabelTemplate([
            'layout' => [
                'height' => 42,
                'elements' => [[
                    'type' => 'text',
                    'text' => 'Static template text',
                    'x' => 5,
                    'y' => 30,
                    'width' => 90,
                    'height' => 20,
                    'fontSize' => 14,
                    'align' => 'left',
                    'fontWeight' => 400,
                ]],
            ],
        ]);
        $viewData = [
            'product' => (object) ['supplier_name' => 'Product', 'bar_code' => 'P-123', 'unit' => 'pc'],
            'quantity' => 1,
            'template' => $template,
            'barcodeHtml' => '',
            'printedAt' => now(),
            'autoPrint' => false,
        ];

        $dynamicPrint = view('user.receive_goods.barcode_template_print', $viewData + ['dynamicText' => true])->render();
        $regularPrint = view('user.receive_goods.barcode_template_print', $viewData)->render();

        $this->assertStringContainsString('>pc</span>', $dynamicPrint);
        $this->assertStringNotContainsString('Static template text', $dynamicPrint);
        $this->assertStringContainsString('>Static template text</span>', $regularPrint);
    }
}
