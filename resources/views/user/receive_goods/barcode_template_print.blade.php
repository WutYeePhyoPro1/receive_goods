<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    @php
        $sheetWidth = '4.4in';
        $sheetHeight = '1.1in';
        $columnsPerSheet = 3;
        $labelWidth = 34;
        $columnGap = 2;
        $gridWidth = $columnsPerSheet * $labelWidth + ($columnsPerSheet - 1) * $columnGap;
        $fullLabelHeight = 25;
        $rowsPerSheet = (float) $template->layout['height'] <= $fullLabelHeight / 2 ? 2 : 1;
        $labelHeight = $fullLabelHeight / $rowsPerSheet;
        $labelsPerSheet = $columnsPerSheet * $rowsPerSheet;
        $sheetCount = (int) ceil($quantity / $labelsPerSheet);
    @endphp
    <style>
        @page {
            size: {{ $sheetWidth }} {{ $sheetHeight }};
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #000;
        }

        .label-sheet {
            --right-column-shift: calc(({{ $sheetWidth }} - {{ $gridWidth }}mm) / 2);
            display: grid;
            grid-template-columns: repeat({{ $columnsPerSheet }}, {{ $labelWidth }}mm);
            grid-template-rows: repeat({{ $rowsPerSheet }}, {{ $labelHeight }}mm);
            column-gap: {{ $columnGap }}mm;
            place-content: start center;
            padding-top: 0.5mm;
            width: {{ $sheetWidth }};
            height: {{ $sheetHeight }};
            overflow: hidden;
            page-break-after: always;
        }

        .label-sheet.last {
            page-break-after: auto;
        }

        .label-cell {
            position: relative;
            overflow: hidden;
        }

        .label-artwork {
            position: absolute;
            inset: 0;
        }

        .label-sheet > .label-cell:nth-child({{ $columnsPerSheet }}n) {
            left: var(--right-column-shift);
        }

        .label-sheet > .label-cell:nth-child({{ $columnsPerSheet }}n) > .label-artwork {
            left: 0.5mm;
            right: var(--right-column-shift);
        }

        .label-sheet > .label-cell:nth-child({{ $columnsPerSheet }}n + 2) .element {
            transform: translateX(0.5mm);
        }

        .element {
            position: absolute;
            overflow: hidden;
            box-sizing: border-box;
        }

        .rectangle-element {
            border: 1px solid #000;
        }

        .text-element {
            display: flex;
            flex-direction: column;
            line-height: 1.15;
            overflow-wrap: anywhere;
            white-space: pre-wrap;
        }

        .text-element span {
            width: 100%;
        }

        .barcode-element {
            overflow: visible;
        }

        .barcode-element svg {
            position: absolute;
            top: 0;
            left: 50%;
            width: 100%;
            max-width: 100%;
            height: 100%;
            transform: translateX(-50%);
            shape-rendering: crispEdges;
        }

        @media screen {
            body {
                background: #d1d5db;
            }

            .label-sheet {
                background: #fff;
                margin: 12px auto;
                box-shadow: 0 1px 5px rgba(0, 0, 0, .3);
            }
        }
    </style>
</head>

<body>
    @for ($sheetIndex = 0; $sheetIndex < $sheetCount; $sheetIndex++)
        <div class="label-sheet {{ $sheetIndex === $sheetCount - 1 ? 'last' : '' }}">
            @for ($slotIndex = 0; $slotIndex < min($labelsPerSheet, $quantity - $sheetIndex * $labelsPerSheet); $slotIndex++)
                <div class="label-cell">
                    <div class="label-artwork">
                        @foreach ($template->layout['elements'] as $element)
                            @php
                                $left = number_format((float) $element['x'], 3, '.', '');
                                $top = number_format((float) $element['y'], 3, '.', '');
                                $width = number_format((float) $element['width'], 3, '.', '');
                                $height = number_format((float) $element['height'], 3, '.', '');
                                $style = "left:{$left}%;top:{$top}%;width:{$width}%;height:{$height}%;";
                            @endphp
                            @if ($element['type'] === 'barcode')
                                <div class="element barcode-element" style="{{ $style }}">{!! $barcodeHtml !!}</div>
                            @elseif ($element['type'] === 'rectangle')
                                <div class="element rectangle-element" style="{{ $style }}"></div>
                            @else
                                @php
                                    $text = match ($element['type']) {
                                        'productName' => $product->supplier_name,
                                        'barcodeValue' => $product->bar_code,
                                        'date' => $printedAt->format('d/m/Y'),
                                        'time' => $printedAt->format('h:i A'),
                                        default => $element['text'],
                                    };
                                    $fontSize = number_format((float) ($element['fontSize'] ?? 0), 2, '.', '');
                                    $fontFamily = \App\Models\BarcodeLabelTemplate::FONT_FAMILIES[$element['fontFamily'] ?? ''] ?? null;
                                    $verticalAlign = match ($element['verticalAlign'] ?? 'top') {
                                        'center' => 'center',
                                        'bottom' => 'flex-end',
                                        default => 'flex-start',
                                    };
                                    $textStyle =
                                        $style .
                                        "display:flex;flex-direction:column;justify-content:{$verticalAlign};" .
                                        "font-size:{$fontSize}pt;text-align:{$element['align']};" .
                                        "font-weight:{$element['fontWeight']};" .
                                        ($fontFamily ? "font-family:{$fontFamily};" : '');
                                @endphp
                                <div class="element text-element" style="{{ $textStyle }}"
                                    data-fit-font="{{ $fontSize }}"><span>{{ $text }}</span></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endfor
        </div>
    @endfor
    @if ($autoPrint ?? false)
        <script>
            function fitTextElements() {
                document.querySelectorAll('[data-fit-font]').forEach((element) => {
                    const initialSize = Number(element.dataset.fitFont);
                    const content = element.firstElementChild;
                    let low = 10;
                    let high = Math.max(low, Math.floor(initialSize * 10));

                    while (low < high) {
                        const size = Math.ceil((low + high) / 2);
                        element.style.fontSize = `${size / 10}pt`;
                        if (content &&
                            content.scrollWidth <= element.clientWidth &&
                            content.scrollHeight <= element.clientHeight) {
                            low = size;
                        } else {
                            high = size - 1;
                        }
                    }

                    element.style.fontSize = `${low / 10}pt`;
                });
            }

            window.addEventListener('load', async function() {
                if (document.fonts?.ready) await document.fonts.ready;
                fitTextElements();
                window.setTimeout(function() {
                    window.focus();
                    window.print();
                }, 250);
            });
        </script>
    @endif
</body>

</html>
