<?php

namespace App\Http\Controllers;

use App\Models\BarcodeLabelTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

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

    public function destroy(BarcodeLabelTemplate $barcodeTemplate): JsonResponse
    {
        $barcodeTemplate->delete();

        return response()->json([], 204);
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
        $product_code = $request->product_code ?? '';
        $read_conn = DB::connection('read_master_product');

        $product_data = $read_conn->select("SELECT bb.product_code AS product_code, bb.product_name1 AS product_name, ee.product_unit_code AS unit  
        FROM master_data.master_product bb   
        LEFT JOIN master_data.master_product_unit ee ON bb.main_product_unit_id = ee.product_unit_id
        WHERE bb.product_code=?
        AND bb.inactive = 'A'", [$product_code]);

        if ($product_data) {
            return response()->json($product_data, 200);
        } else {
            return response()->json([], 500);
        }
    }
}
