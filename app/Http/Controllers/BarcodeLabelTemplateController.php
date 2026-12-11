<?php

namespace App\Http\Controllers;

use App\Models\BarcodeLabelTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Milon\Barcode\DNS1D;

class BarcodeLabelTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => BarcodeLabelTemplate::query()
                ->orderBy('name')
                ->get(['id', 'name', 'updated_at']),
        ]);
    }

    public function show(BarcodeLabelTemplate $barcodeTemplate): JsonResponse
    {
        return response()->json(['data' => $barcodeTemplate]);
    }

    public function store(Request $request): JsonResponse
    {
        $template = BarcodeLabelTemplate::create($this->validatedData($request));

        return response()->json(['data' => $template], 201);
    }

    public function update(Request $request, BarcodeLabelTemplate $barcodeTemplate): JsonResponse
    {
        $barcodeTemplate->update($this->validatedData($request, $barcodeTemplate));

        return response()->json(['data' => $barcodeTemplate->fresh()]);
    }

    public function rename(Request $request, BarcodeLabelTemplate $barcodeTemplate): JsonResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('barcode_label_templates', 'name')->ignore($barcodeTemplate->id),
            ],
        ]);
        $barcodeTemplate->update(['name' => $data['name']]);

        return response()->json(['data' => $barcodeTemplate->fresh()]);
    }

    public function destroy(BarcodeLabelTemplate $barcodeTemplate): JsonResponse
    {
        $barcodeTemplate->delete();

        return response()->json([], 204);
    }

    public function productLabelSearch(): View
    {
        return view('user.barcode_product_search');
    }

    public function printProductLabel(Request $request): View
    {
        $data = $request->validate([
            'product_code' => ['required', 'string', 'max:100'],
            'qty' => ['required', 'integer', 'min:1', 'max:500'],
            'template_id' => ['required', 'integer', 'exists:barcode_label_templates,id'],
        ]);
        $productData = $this->findProductByCode($data['product_code']);

        abort_if(!$productData, 404, 'Product not found.');

        $product = (object) [
            'bar_code' => $productData->product_code,
            'supplier_name' => $productData->product_name,
            'unit' => $productData->unit ?? '',
        ];
        $template = BarcodeLabelTemplate::findOrFail($data['template_id']);
        $printedAt = now();
        $quietZoneUnits = 20;
        $barcodeHtml = (new DNS1D())->getBarcodeSVG(
            (string) ($product->bar_code ?: '1'),
            'C128',
            5,
            70,
            'black',
            false,
            true
        );
        $barcodeHtml = preg_replace_callback(
            '/<svg\b([^>]*)>/',
            function (array $matches) use ($quietZoneUnits): string {
                preg_match('/\bwidth="([0-9.]+)"/', $matches[1], $width);
                preg_match('/\bheight="([0-9.]+)"/', $matches[1], $height);
                if (!isset($width[1], $height[1])) {
                    throw new \RuntimeException('Unable to determine generated barcode dimensions.');
                }

                $attributes = preg_replace('/\bwidth="[^"]+"/', 'width="100%"', $matches[1], 1);
                $attributes = preg_replace('/\bheight="[^"]+"/', 'height="100%"', $attributes, 1);
                $viewBoxWidth = (float) $width[1] + ($quietZoneUnits * 2);

                return '<svg' . $attributes . ' viewBox="-' . $quietZoneUnits . ' 0 ' . $viewBoxWidth . ' ' . $height[1]
                    . '" preserveAspectRatio="none" style="display:block;width:100%;height:100%;">';
            },
            $barcodeHtml,
            1
        );

        return view('user.receive_goods.barcode_template_print', [
            'product' => $product,
            'quantity' => (int) $data['qty'],
            'template' => $template,
            'barcodeHtml' => $barcodeHtml,
            'printedAt' => $printedAt,
            'autoPrint' => true,
            'dynamicText' => true,
        ]);
    }

    private function validatedData(Request $request, ?BarcodeLabelTemplate $template = null): array
    {
        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('barcode_label_templates', 'name')->ignore($template?->id),
            ],
            'layout' => ['required', 'array:width,height,elements'],
            'layout.width' => ['required', 'numeric', 'between:10,300'],
            'layout.height' => ['required', 'numeric', 'between:10,300'],
            'layout.elements' => ['required', 'array', 'min:1', 'max:100'],
            'layout.elements.*' => [
                'required',
                'array:id,type,text,x,y,width,height,align,verticalAlign,fontFamily,fontSize,fontWeight,fixedSize,fitText',
            ],
            'layout.elements.*.id' => ['required', 'string', 'max:100'],
            'layout.elements.*.type' => [
                'required',
                Rule::in(['productName', 'barcode', 'barcodeValue', 'date', 'time', 'text', 'rectangle']),
            ],
            'layout.elements.*.text' => ['present', 'nullable', 'string', 'max:500'],
            'layout.elements.*.x' => ['required', 'numeric', 'between:0,100'],
            'layout.elements.*.y' => ['required', 'numeric', 'between:0,100'],
            'layout.elements.*.width' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'layout.elements.*.height' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'layout.elements.*.align' => ['sometimes', Rule::in(['left', 'center', 'right'])],
            'layout.elements.*.verticalAlign' => ['sometimes', Rule::in(['top', 'center', 'bottom'])],
            'layout.elements.*.fontFamily' => ['sometimes', 'string', Rule::in(array_keys(BarcodeLabelTemplate::FONT_FAMILIES))],
            'layout.elements.*.fontSize' => ['sometimes', 'numeric', 'between:1,72'],
            'layout.elements.*.fontWeight' => ['sometimes', Rule::in([300, 400, 500, 600, 700, 800, 900])],
            'layout.elements.*.fixedSize' => ['sometimes', 'boolean'],
            'layout.elements.*.fitText' => ['sometimes', 'boolean'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $elements = $request->input('layout.elements');
            if (!is_array($elements)) {
                return;
            }

            $ids = [];
            foreach ($elements as $index => $element) {
                if (!is_array($element)) {
                    continue;
                }

                if (isset($element['id'])) {
                    if (in_array($element['id'], $ids, true)) {
                        $validator->errors()->add("layout.elements.$index.id", 'Element IDs must be unique.');
                    }
                    $ids[] = $element['id'];
                }

                foreach (['x' => 'width', 'y' => 'height'] as $position => $size) {
                    if (
                        isset($element[$position], $element[$size]) &&
                        is_numeric($element[$position]) &&
                        is_numeric($element[$size]) &&
                        (float) $element[$position] + (float) $element[$size] > 100
                    ) {
                        $validator->errors()->add(
                            "layout.elements.$index.$position",
                            'The element must fit inside the label.'
                        );
                    }
                }

                if (
                    array_key_exists('fixedSize', $element) &&
                    ($element['type'] ?? null) !== 'productName'
                ) {
                    $validator->errors()->add(
                        "layout.elements.$index.fixedSize",
                        'Fixed-size text fitting is only available for product names.'
                    );
                }

                if (
                    array_key_exists('fitText', $element) &&
                    !in_array(($element['type'] ?? null), ['productName', 'barcodeValue', 'date', 'time', 'text'], true)
                ) {
                    $validator->errors()->add(
                        "layout.elements.$index.fitText",
                        'Text fitting is only available for text elements.'
                    );
                }

                if (in_array(($element['type'] ?? null), ['barcode', 'rectangle'], true)) {
                    continue;
                }

                foreach (['align', 'fontSize', 'fontWeight'] as $key) {
                    if (!array_key_exists($key, $element)) {
                        $validator->errors()->add(
                            "layout.elements.$index.$key",
                            'This setting is required for text elements.'
                        );
                    }
                }
            }
        });

        $validated = $validator->validate();
        foreach ($validated['layout']['elements'] as &$element) {
            $element['text'] = $element['text'] ?? '';
            if (!in_array(($element['type'] ?? null), ['barcode', 'rectangle'], true)) {
                $element['verticalAlign'] = $element['verticalAlign'] ?? 'top';
            }
        }
        unset($element);

        return $validated;
    }
    public function search_product(Request $request)
    {
        $data = $request->validate([
            'product_code' => ['required', 'string', 'max:100'],
        ]);
        $productData = $this->findProductByCode($data['product_code']);

        if ($productData) {
            return response()->json([$productData], 200);
        }

        return response()->json(['message' => 'Product not found.'], 404);
    }

    private function findProductByCode(string $productCode): ?object
    {
        $productData = DB::connection('read_master_product')->selectOne("SELECT bc.barcode_code AS product_code, bc.barcode_bill_name AS product_name, ee.product_unit_code AS unit
        FROM master_data.master_product bb
        left join master_data.master_product_barcode bc on
        bb.product_id=bc.product_id
        LEFT JOIN master_data.master_product_unit ee ON bc.product_unit_id = ee.product_unit_id
        WHERE bc.barcode_code=?
        AND bb.inactive = 'A'", [$productCode]);

        return $productData ?: null;
    }
}
