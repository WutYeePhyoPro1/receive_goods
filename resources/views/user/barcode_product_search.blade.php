@extends('layout.layout')

@section('css')
    <style>
        #product-label-search {
            max-width: 760px;
            margin: 24px auto;
            color: #172033;
        }

        #product-label-search .search-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
            padding: 24px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, .06);
        }

        #product-label-search h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }

        #product-label-search p {
            color: #64748b;
        }

        #product-label-search .search-form,
        #product-label-search .print-options {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 12px;
        }

        #product-label-search label {
            display: grid;
            flex: 1 1 220px;
            gap: 6px;
            font-weight: 600;
        }

        #product-label-search input,
        #product-label-search select {
            min-height: 42px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
        }

        #product-label-search button {
            min-height: 42px;
            border: 0;
            border-radius: 6px;
            background: #b45309;
            color: #fff;
            padding: 8px 16px;
            font-weight: 600;
            cursor: pointer;
        }

        #product-label-search button:disabled {
            cursor: not-allowed;
            opacity: .55;
        }

        #product-label-search .product-result {
            margin-top: 20px;
            border-top: 1px solid #e2e8f0;
            padding-top: 18px;
        }

        #product-label-search .product-result[hidden] {
            display: none;
        }

        #product-label-search .product-name {
            font-size: 18px;
            font-weight: 700;
        }

        #product-label-search .product-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 24px;
        }

        #product-label-search .status {
            min-height: 24px;
            margin: 12px 0 0;
            color: #b91c1c;
        }

        #product-label-search .print-options {
            margin-top: 18px;
        }
    </style>
@endsection

@section('content')
    <main id="product-label-search"
        data-search-url="{{ route('barcode.search_product') }}"
        data-templates-url="{{ route('barcode.templates.index') }}"
        data-print-url="{{ route('barcode.product-labels.print') }}">
        <section class="search-card">
            <h1>Print Product Label</h1>
            <p>Search by product code, choose a shared label template, and print.</p>

            <form class="search-form" id="product-search-form">
                <label for="product-code">
                    Product code
                    <input id="product-code" name="product_code" type="text" autocomplete="off" required>
                </label>
                <button id="search-product-button" type="submit">Search</button>
            </form>

            <p class="status" id="product-search-status" role="status" aria-live="polite"></p>

            <section class="product-result" id="product-result" hidden>
                <div class="product-name" id="product-name"></div>
                <div class="product-meta">
                    <span>Product code: <strong id="product-code-result"></strong></span>
                    <span>Unit: <strong id="product-unit"></strong></span>
                </div>
                <p>Template text elements print the product unit returned by the product lookup (for example, set or pc).</p>
                <div class="print-options">
                    <label for="label-template">
                        Available template
                        <select id="label-template" required>
                            <option value="">Loading templates...</option>
                        </select>
                    </label>
                    <label for="label-quantity">
                        Quantity
                        <input id="label-quantity" type="number" min="1" max="500" value="1" required>
                    </label>
                    <button id="print-product-label" type="button" disabled>Print labels</button>
                </div>
            </section>
        </section>
    </main>
@endsection

@push('js')
    <script>
        (() => {
            const page = document.getElementById('product-label-search');
            const form = document.getElementById('product-search-form');
            const codeInput = document.getElementById('product-code');
            const searchButton = document.getElementById('search-product-button');
            const status = document.getElementById('product-search-status');
            const result = document.getElementById('product-result');
            const templateSelect = document.getElementById('label-template');
            const quantityInput = document.getElementById('label-quantity');
            const printButton = document.getElementById('print-product-label');
            let product = null;
            let templatesLoaded = false;

            function updatePrintButton() {
                const quantity = quantityInput.valueAsNumber;
                printButton.disabled = !product || !templateSelect.value ||
                    !quantityInput.validity.valid || !Number.isInteger(quantity) || quantity < 1 || quantity > 500;
            }

            async function loadTemplates() {
                const response = await fetch(page.dataset.templatesUrl, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || `Unable to load templates (${response.status}).`);
                }

                templateSelect.replaceChildren();
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = data.data.length ? 'Choose a template' : 'No templates available';
                templateSelect.appendChild(placeholder);
                data.data.forEach(template => {
                    const option = document.createElement('option');
                    option.value = String(template.id);
                    option.textContent = template.name;
                    templateSelect.appendChild(option);
                });
                templatesLoaded = true;
                updatePrintButton();
            }

            form.addEventListener('submit', async event => {
                event.preventDefault();
                const productCode = codeInput.value.trim();
                if (!productCode) return;

                searchButton.disabled = true;
                result.hidden = true;
                product = null;
                updatePrintButton();
                status.textContent = 'Searching products...';
                status.style.color = '#64748b';

                try {
                    const url = new URL(page.dataset.searchUrl, window.location.origin);
                    url.searchParams.set('product_code', productCode);
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const data = await response.json();
                    if (!response.ok) {
                        throw new Error(data.message || `Product search failed (${response.status}).`);
                    }

                    product = data[0];
                    if (!product) throw new Error('No matching product was found.');
                    document.getElementById('product-name').textContent = product.product_name || '';
                    document.getElementById('product-code-result').textContent = product.product_code || '';
                    document.getElementById('product-unit').textContent = product.unit || '';
                    result.hidden = false;
                    status.textContent = '';
                    if (!templatesLoaded) await loadTemplates();
                } catch (error) {
                    product = null;
                    status.textContent = error.message || 'Unable to search for this product.';
                    status.style.color = '#b91c1c';
                } finally {
                    searchButton.disabled = false;
                    updatePrintButton();
                }
            });

            templateSelect.addEventListener('change', updatePrintButton);
            quantityInput.addEventListener('input', updatePrintButton);
            printButton.addEventListener('click', () => {
                if (!product || !templateSelect.value) return;
                const quantity = quantityInput.valueAsNumber;
                if (!Number.isInteger(quantity) || quantity < 1 || quantity > 500) return;
                const params = new URLSearchParams({
                    product_code: product.product_code,
                    template_id: templateSelect.value,
                    qty: String(quantity),
                });
                window.open(`${page.dataset.printUrl}?${params.toString()}`, '_blank', 'noopener');
            });

            loadTemplates().catch(error => {
                templateSelect.replaceChildren();
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'Could not load templates';
                templateSelect.appendChild(option);
                status.textContent = error.message || 'Unable to load templates.';
                status.style.color = '#b91c1c';
            });
        })();
    </script>
@endpush
