<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="__token" content="{{ csrf_token() }}">
    <title>Receive Goods</title>
    <link rel="stylesheet" href="{{ asset('css/boxicons.min.css') }}">
    <link rel="icon" href="{{ asset('image/background_img/package.png') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="{{ asset('js/jquery.min.js') }}"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('css')
    {{-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" /> --}}

    {{-- <link href="https://cdn.jsdelivr.net/npm/selectize@0.12.6/dist/css/selectize.bootstrap3.min.css
    " rel="stylesheet">
    <link href="
    https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.6.0/css/fontawesome.min.css
    " rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous"> --}}

    <link rel="stylesheet" href="{{ asset('css/selectize.bootstrap3.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/fontawesome.min.css') }}">

    @if (!\Route::is('pull_rg', 'detail_rg', 'r008s.create', 'r008s.show'))
        <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    @endif

    <style>
        .information-modal {
            position: fixed;
            inset: 0;
            z-index: 1100;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(15, 23, 42, 0.55);
        }

        .information-modal.is-open {
            display: flex;
        }

        .information-dialog {
            width: min(100%, 520px);
            max-height: calc(100vh - 32px);
            overflow-y: auto;
            border-radius: 16px;
            background: white;
            padding: 24px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }

        .information-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            border-top: 1px solid #e2e8f0;
            padding: 14px 0;
            color: #334155;
        }

        .information-row>i {
            width: 20px;
            flex: 0 0 20px;
            color: #d97706;
            font-size: 1.25rem;
        }

        .information-trigger {
            width: 100%;
            border: 0;
            background: transparent;
            color: inherit;
            cursor: pointer;
            text-align: left;
        }

        @media (max-width: 767px) {
            .content {
                left: 0;
                top: 96px;
                width: 100%;
            }

            .side_bar {
                top: 12px;
                left: 12px;
                width: calc(100% - 24px);
                overflow-x: auto;
                border-radius: 12px;
                padding: 8px;
            }

            .side_bar:hover {
                width: calc(100% - 24px);
            }

            .sidebar_body {
                display: flex;
                gap: 8px;
                width: max-content;
                padding: 0;
            }

            .sidebar_items {
                width: 54px;
                flex: 0 0 54px;
                margin-bottom: 0;
            }

            .sidebar_text>span,
            .side_bar:hover .sidebar_text>span {
                display: none;
            }

        }
    </style>
    @yield('css')

</head>

<body>
    <div class="side_bar">
        <ul class="sidebar_body">
            <li class="sidebar_items" onclick="javascript:window.location.href='/home'">
                @if (request()->is('home') ||
                        request()->is('product_list*') ||
                        request()->is('finished_documents*') ||
                        request()->is('truck_list*') ||
                        request()->is('remove_list') ||
                        request()->is('shortage_list') ||
                        request()->is('detail_truck*') ||
                        request()->is('po_to_list*') ||
                        request()->is('detail_document*') ||
                        request()->is('detail_doc*'))
                    <div class=""
                        style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                    </div>
                @endif
                <div class="sidebar_text">
                    <i class='bx bxs-dashboard'></i>
                    <span>Dashboard</span>
                </div>
            </li>

            <li class="sidebar_items" onclick="javascript:window.location.href='{{ route('barcode.product-labels') }}'">
                @if (request()->routeIs('barcode.product-labels'))
                    <div class=""
                        style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                    </div>
                @endif
                <div class="sidebar_text">
                    <i class='bx bx-printer' style="font-size: 2rem;margin: 10px 0 0 10px;"></i>
                    <span>Print Label</span>
                </div>
            </li>

            @can('barcode-scan')
                <li class="sidebar_items" onclick="javascript:window.location.href='/car_info'">
                    @if (request()->is('receive_goodss*') ||
                            request()->is('car_info*') ||
                            request()->is('view_goods*') ||
                            request()->routeIs('receive_goods'))
                        <div class=""
                            style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                        </div>
                    @endif
                    <div class="sidebar_text">
                        <i class='bx bxs-truck' style="font-size: 2rem;margin: 10px 0 0 10px;"></i>
                        <span>Receive Goods</span>
                    </div>
                </li>
            @endcan

            @can('user-management')
                <li class="sidebar_items" onclick="javascript:window.location.href='{{ route('barcode.designer') }}'">
                    @if (request()->routeIs('barcode.designer'))
                        <div class=""
                            style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                        </div>
                    @endif
                    <div class="sidebar_text">
                        <i class='bx bx-barcode' style="font-size: 2rem;margin: 10px 0 0 10px;"></i>
                        <span>Barcode Designer</span>
                    </div>
                </li>
            @endcan

            <li class="sidebar_items" onclick="javascript:window.location.href='/list'">
                @if (request()->is('list'))
                    <div class=""
                        style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                    </div>
                @endif
                <div class="sidebar_text">
                    <i class='bx bx-list-ul' style="font-size: 2rem;margin: 10px 0 0 10px;"></i>
                    <span>List</span>
                </div>
            </li>

            <li class="sidebar_items" onclick="javascript:window.location.href='/documents'">
                @if (request()->is('documents*'))
                    <div class=""
                        style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                    </div>
                @endif
                <div class="sidebar_text">
                    <i class="bx bx-receipt"></i>
                    <span>Purchase Orders</span>
                </div>
            </li>

            <li class="sidebar_items" onclick="javascript:window.location.href='/receive_goods/rg_documents/list'">
                @if (request()->routeIs('rg_documents.index', 'rg_documents.*', 'rg_documents', 'detail_rg'))
                    <div class=""
                        style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                    </div>
                @endif
                <div class="sidebar_text">
                    <svg style="font-size: 2rem;margin: 10px 0 0 10px;" xmlns="http://www.w3.org/2000/svg"
                        width="26" height="26" fill="currentColor" class="bi bi-boxes" viewBox="0 0 16 16">
                        <path
                            d="M7.752.066a.5.5 0 0 1 .496 0l3.75 2.143a.5.5 0 0 1 .252.434v3.995l3.498 2A.5.5 0 0 1 16 9.07v4.286a.5.5 0 0 1-.252.434l-3.75 2.143a.5.5 0 0 1-.496 0l-3.502-2-3.502 2.001a.5.5 0 0 1-.496 0l-3.75-2.143A.5.5 0 0 1 0 13.357V9.071a.5.5 0 0 1 .252-.434L3.75 6.638V2.643a.5.5 0 0 1 .252-.434zM4.25 7.504 1.508 9.071l2.742 1.567 2.742-1.567zM7.5 9.933l-2.75 1.571v3.134l2.75-1.571zm1 3.134 2.75 1.571v-3.134L8.5 9.933zm.508-3.996 2.742 1.567 2.742-1.567-2.742-1.567zm2.242-2.433V3.504L8.5 5.076V8.21zM7.5 8.21V5.076L4.75 3.504v3.134zM5.258 2.643 8 4.21l2.742-1.567L8 1.076zM15 9.933l-2.75 1.571v3.134L15 13.067zM3.75 14.638v-3.134L1 9.933v3.134z" />
                    </svg>
                    <span>RG Documents</span>
                </div>
            </li>

            <li class="sidebar_items" onclick="javascript:window.location.href='/receive_good_rejects'">
                @if (request()->routeIs('receive_good_rejects.index'))
                    <div class=""
                        style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                    </div>
                @endif
                <div class="sidebar_text">
                    <svg style="font-size: 2rem;margin: 10px 0 0 10px;" xmlns="http://www.w3.org/2000/svg"
                        width="24" height="24" fill="currentColor" viewBox="0 0 24 24">
                        <!--Boxicons v3.0.8 https://boxicons.com | License  https://docs.boxicons.com/free-->
                        <path
                            d="M4.93 4.93C3.04 6.82 2 9.33 2 12s1.04 5.18 2.93 7.07c1.95 1.95 4.51 2.92 7.07 2.92s5.12-.97 7.07-2.92S22 14.67 22 12s-1.04-5.18-2.93-7.07c-3.9-3.9-10.24-3.9-14.14 0M12 4.01c1.73 0 3.46.56 4.9 1.68l-4.9 4.9-4.9-4.9A7.97 7.97 0 0 1 12 4.01m-8 8c0-1.8.6-3.5 1.68-4.9l4.9 4.9-4.9 4.9A7.92 7.92 0 0 1 4 12.01m3.1 6.32 4.9-4.9 4.9 4.9a8.014 8.014 0 0 1-9.8 0m11.22-1.41-4.9-4.9 4.9-4.9c1.09 1.4 1.68 3.1 1.68 4.9s-.6 3.5-1.68 4.9">
                        </path>
                    </svg>
                    <span>RG Cancel Requests</span>
                </div>
            </li>

            <li class="sidebar_items" onclick="javascript:window.location.href='/r008s'">
                @if (request()->is('r008s*'))
                    <div class=""
                        style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                    </div>
                @endif
                <div class="sidebar_text">
                    <svg style="font-size: 2rem;margin: 10px 0 0 10px;" xmlns="http://www.w3.org/2000/svg"
                        width="26" height="26" fill="currentColor" class="bi bi-shield-slash-fill"
                        viewBox="0 0 16 16">
                        <path fill-rule="evenodd"
                            d="M1.093 3.093c-.465 4.275.885 7.46 2.513 9.589a11.8 11.8 0 0 0 2.517 2.453c.386.273.744.482 1.048.625.28.132.581.24.829.24s.548-.108.829-.24a7 7 0 0 0 1.048-.625 11.3 11.3 0 0 0 1.733-1.525zm12.215 8.215L3.128 1.128A61 61 0 0 1 5.073.56C6.157.265 7.31 0 8 0s1.843.265 2.928.56c1.11.3 2.229.655 2.887.87a1.54 1.54 0 0 1 1.044 1.262c.483 3.626-.332 6.491-1.551 8.616m.338 3.046-13-13 .708-.708 13 13z" />
                    </svg>
                    <span>R008 Documents</span>
                </div>
            </li>

            @can('user-management')
                <li class="sidebar_items relative" id="user_lay">
                    @if (request()->is('user*') ||
                            request()->is('role*') ||
                            request()->is('permission*') ||
                            request()->is('gate*') ||
                            request()->is('car_type*'))
                        <div class=""
                            style="height:40px;background-color: rgb(255, 255, 255);width: 5px;position: absolute;top: 4px;left: -10px;">
                        </div>
                    @endif
                    <div class="sidebar_text">
                        <i class='bx bxs-user-rectangle' style="font-size: 2rem;margin: 10px 0 0 10px;"></i>
                        <span>User</span>
                    </div>
                    <ul class=" rounded-lg shadow-lg w-full p-2 absolute user_div" style="">
                        @can('user-management')
                            <li class="p-2 mt-1 hover:bg-amber-500 {{ request()->is('user*') ? 'bg-amber-500' : '' }}"
                                onclick="javascript:window.location.href='/user'">User</li>
                        @endcan
                        @can('role-management')
                            <li class="p-2 mt-1 hover:bg-amber-500 {{ request()->is('role*') ? 'bg-amber-500' : '' }}"
                                onclick="javascript:window.location.href='/role'">Role</li>
                        @endcan
                        @can('permission-management')
                            <li class="p-2 mt-1 hover:bg-amber-500 {{ request()->is('permission*') ? 'bg-amber-500' : '' }}"
                                onclick="javascript:window.location.href='/permission'">Permission</li>
                            <li class="p-2 mt-1 hover:bg-amber-500 {{ request()->is('gate*') ? 'bg-amber-500' : '' }}"
                                onclick="javascript:window.location.href='/gate'">Gate</li>
                            <li class="p-2 mt-1 hover:bg-amber-500 {{ request()->is('car_type*') ? 'bg-amber-500' : '' }}"
                                onclick="javascript:window.location.href='/car_type'">Car Type</li>
                        @endcan
                    </ul>
                </li>
            @endcan

            <li class="sidebar_items" onclick="this.childNodes[1].click()">
                @if (dc_staff())
                    <a href="{{ asset('image/received_goods_user_guide_dc.pdf') }}" target="_blank" id="user_guide"
                        hidden></a>
                @else
                    <a href="{{ asset('image/received_good_user_guide.pdf') }}" target="_blank" id="user_guide"
                        hidden></a>
                @endif
                <div class="sidebar_text">
                    <i class='bx bxs-book-content' style="font-size: 2rem;margin: 10px 0 0 10px;"></i>
                    <span>User's Guide</span>
                </div>
            </li>

            <li class="sidebar_items" id="information_trigger" role="button" tabindex="0" aria-haspopup="dialog"
                aria-controls="information_modal">
                <div class="sidebar_text information-trigger">
                    <i class='bx bx-info-circle' style="font-size: 2rem;margin: 10px 0 0 10px;"></i>
                    <span>Information</span>
                </div>
            </li>

            <!-- <li style="margin:50px 0;border-bottom:1px solid rgb(110, 109, 109)">
            </li> -->

            <li class="sidebar_items" style="margin-bottom:10px" onclick="$('#log_out').submit()">
                <div class="sidebar_text">
                    <i class='bx bx-log-out-circle' style="font-size: 2rem;margin: 10px 0 0 10px;"></i>
                    <span>Log Out</span>
                </div>
                <form action="{{ route('logout') }}" method="POST" id="log_out">
                    @csrf
                </form>
            </li>
        </ul>
    </div>
    <div class="content p-2">
        @yield('content')
    </div>
    <div class="information-modal" id="information_modal" role="dialog" aria-modal="true"
        aria-labelledby="information_title" aria-hidden="true">
        <section class="information-dialog">
            <div class="mb-4 flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('image/background_img/finallogo.png') }}" alt=""
                        class="h-10 w-auto object-contain">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-800" id="information_title">PRO 1 Global Home
                            Center</h2>
                        <a href="{{ getAuth()->employee_code == 'superadmin@mail.com' ? route('changelogs.index') : url('whatsnews?status=read') }}"
                            target="_blank" rel="noopener noreferrer"
                            class="text-sm font-medium text-amber-700 hover:text-amber-800">What is News?</a>
                    </div>
                </div>
                <button type="button" id="close_information_modal"
                    class="rounded-md px-2 py-1 text-xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                    aria-label="Close information">&times;</button>
            </div>

            <div class="information-row">
                <i class='bx bxs-user-account'></i>
                <div><span class="font-medium">User</span>
                    <div>{{ getAuth()->name }}</div>
                </div>
            </div>
            <div class="information-row">
                <i class='bx bx-user-voice'></i>
                <div><span class="font-medium">Role</span>
                    <div>{{ getAuth()->roleName() }}</div>
                </div>
            </div>
            <div class="information-row">
                <i class='bx bx-store-alt'></i>
                <div class="relative">
                    <span class="font-medium">Branch</span>
                    <div>
                        <span
                            class="{{ count(multi_br()) > 1 ? 'bg-amber-100 px-2 py-1 rounded ch_br cursor-pointer' : '' }}"
                            @if (count(multi_br()) > 1) role="button" tabindex="0" aria-haspopup="listbox" @endif>
                            {{ getAuth()->branch->branch_name }}
                        </span>
                    </div>
                    @if (count(multi_br()) > 1)
                        <ul id="change_br"
                            class="fixed z-[9999] hidden max-h-48 w-48 overflow-y-auto rounded-lg bg-rose-600 shadow-lg"
                            role="listbox" aria-label="Choose branch">
                            @foreach (multi_br() as $item)
                                @if (getAuth()->branch_id != $item->branch_id)
                                    <li class="cursor-pointer bg-amber-200 px-2 py-1 hover:bg-white" role="option"
                                        onclick="javascript:window.location.href='/change_branch/{{ $item->branch_id }}'">
                                        {{ $item->branch->branch_name }}</li>
                                @endif
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            <div class="information-row">
                <i class='bx bx-server'></i>
                <div><span class="font-medium">IP Computer</span>
                    <div>{{ request()->ip() }}</div>
                </div>
            </div>
        </section>
    </div>


    @include('components.fullloader')

</body>
{{-- <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script> --}}
{{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js" integrity="sha512-k2wo/BkbloaRU7gc/RkCekHr4IOVe10kYxJ/Q8dRPl7u3YshAQmg3WfZtIcseEk+nGBdK03fHBeLgXTxRmWCLQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script> --}}

{{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.15.2/js/selectize.min.js" integrity="sha512-IOebNkvA/HZjMM7MxL0NYeLYEalloZ8ckak+NDtOViP7oiYzG5vn6WVXyrJDiJPhl4yRdmNAG49iuLmhkUdVsQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script> --}}

{{-- <script src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.6.0/js/all.min.js
        "></script>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js
        "></script>
<script src="https://cdn.jsdelivr.net/npm/selectize@0.12.6/dist/js/standalone/selectize.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous">
</script> --}}

<!-- Local JS files -->
<script src="{{ asset('js/fontawesome/all.min.js') }}"></script>
<script src="{{ asset('js/jsbarcode/JsBarcode.all.min.js') }}"></script>
<script src="{{ asset('js/selectize/selectize.min.js') }}"></script>
<script src="{{ asset('js/bootstrap/bootstrap.bundle.min.js') }}"></script>

<script src="{{ asset('/assets/dist/js/app.js') }}" type="text/javascript"></script>

<script>
    $(document).ready(function(e) {
        var token = $("meta[name='__token']").attr('content');
        const informationModal = $('#information_modal');

        function openInformationModal() {
            informationModal.addClass('is-open').attr('aria-hidden', 'false');
            $('body').css('overflow', 'hidden');
            $('#close_information_modal').trigger('focus');
        }

        function closeInformationModal() {
            informationModal.removeClass('is-open').attr('aria-hidden', 'true');
            $('#change_br').hide();
            $('body').css('overflow', '');
            $('#information_trigger').trigger('focus');
        }

        $('#information_trigger').on('click', openInformationModal).on('keydown', function(event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openInformationModal();
            }
        });
        $('#close_information_modal').on('click', closeInformationModal);
        informationModal.on('click', function(event) {
            if (event.target === this) closeInformationModal();
        });
        $(document).on('keydown', function(event) {
            if (event.key === 'Escape' && informationModal.hasClass('is-open')) {
                closeInformationModal();
            }
        });

        $(document).on('keypress', '#driver_phone', function(e) {
            let filter = true;

            if ($(this).val().length < 11) {
                if (e.keyCode >= 48 && e.keyCode <= 57) {
                    filter = true;
                } else {
                    filter = false;
                }
            } else {
                filter = false;
            }

            if (!filter) {
                e.preventDefault();
            }
        })

        $(document).on('input', '#truck_no', function(e) {
            $val = $(this).val();
            let truckType = $('#truck_type').val();
            const alertSpan = document.getElementById('truck_alert');

            if (!truckType) {
                if ($val.length >= 2 && e.originalEvent.data != null) {
                    alertSpan.classList.remove('hidden');
                    if ($val.length == 2) {
                        $val = $val + '-';
                        $(this).val($val);
                    }
                } else {
                    alertSpan.classList.add('hidden');
                }
            } else {
                alertSpan.classList.add('hidden');
                if (truckType != 4) {
                    if ($val.length == 2 && e.originalEvent.data != null) {
                        $val = $val + '-';
                        $(this).val($val);
                    }
                }
            }

            // if($val.length == 2 && e.originalEvent.data != null)
            // {
            //     alertSpan.classList.remove('hidden');
            //     $val    = $val + '-';
            //     $(this).val($val);
            // } else {
            //     alertSpan.classList.add('hidden');
            // }

            if ($val != '') {
                $('.car_auto').html('');
                $.ajax({
                    url: "{{ route('search_car') }}",
                    type: 'POST',
                    data: {
                        _token: token,
                        data: $val
                    },
                    befroeSend: function() {
                        $('.car_auto').html('');
                    },
                    success: function(res) {
                        $list = '';
                        for ($i = 0; $i < res.length; $i++) {
                            $list += `
                                        <li class="ps-4 py-1 cursor-pointer hover:bg-slate-100 car_lists truck_div">${res[$i].car_no}</li>
                                    `;
                        }
                        $('.car_auto').append($list);
                    }
                })
            } else {
                $('.car_auto').html('');
            }
        })

        $('#truck_type').on('change', function() {
            $('#truck_no').val('');
        });

        $(document).on('keypress', '#truck_no', function(e) {
            $val = $(this).val();
            var truckType = $('#truck_type').find('option:selected').data('name');
            if (truckType !== "Motorcycle" && $val.length > 6) {
                e.preventDefault();
            } else if (truckType == "Motorcycle" && $val.length > 9) {
                e.preventDefault();
            }
        })


        $(document).on('click', document, function(e) {
            $link = e.target.matches('.truck_div');
            if ($link) {
                $('.car_auto').attr('hidden', false);
            } else {
                $('.car_auto').attr('hidden', true);
            }
        })

        $(document).on('click', '.car_lists', function(e) {
            $val = $(this).text();

            $.ajax({
                url: "{{ route('get_car') }}",
                type: 'POST',
                data: {
                    _token: token,
                    data: $val
                },
                success: function(res) {
                    $('#truck_no').val(res.car_no);
                    $('#driver_name').val(res.driver_name);
                    $('#truck_type option').each((i, v) => {
                        $(v).attr('selected', false);
                        if ($(v).val() == res.car_type) {
                            $(v).prop('selected', true);
                        }
                    });
                    $('.car_auto').html('');
                }
            })
        })

        $(document).on('click', '.ch_br', function(e) {
            e.stopPropagation();

            const branch = this.getBoundingClientRect();
            const menu = $('#change_br');

            menu.css({
                display: 'block',
                visibility: 'hidden',
                top: '0px',
                left: '0px'
            });

            const menuWidth = menu.outerWidth();
            const menuHeight = menu.outerHeight();

            let left = branch.left;
            let top = branch.top - menuHeight - 8;

            if (left + menuWidth > window.innerWidth - 8) {
                left = window.innerWidth - menuWidth - 8;
            }

            if (left < 8) {
                left = 8;
            }

            if (top < 8) {
                top = branch.bottom + 8;
            }

            menu.css({
                top: top + 'px',
                left: left + 'px',
                right: 'auto',
                bottom: 'auto',
                visibility: 'visible'
            });
        });

        $(document).on('click', function(e) {
            if (!$(e.target).closest('.ch_br, #change_br').length) {
                $('#change_br').hide();
            }
        });
    })
</script>
<script type="text/javascript">
    // function copyDocumentNo(button, targetId) {
    //     const text = targetId.trim();
    //         const icon = button.children[0];


    //     navigator.clipboard.writeText(text).then(() => {
    //         // icon.className = 'fa-solid fa-check text-green-600';
    //         $(icon).html('<i class="fa-solid fa-check text-green-600"></i>');

    //         setTimeout(() => {
    //             $(icon).html('<i class="fa-regular fa-copy"></i>');
    //         }, 1500);
    //     });
    // }

    // function copyDocumentNo(button, targetId) {
    //     const text = String(targetId || '').trim();
    //     const icon = button.querySelector('i');

    //     function copied() {
    //         icon.className = 'fa-solid fa-check text-green-600';

    //         setTimeout(() => {
    //             icon.className = 'fa-regular fa-copy';
    //         }, 1500);
    //     }

    //     if (navigator.clipboard && window.isSecureContext) {
    //         navigator.clipboard.writeText(text).then(copied);
    //         return;
    //     }

    //     const textarea = document.createElement('textarea');
    //     textarea.value = text;
    //     textarea.style.position = 'fixed';
    //     textarea.style.left = '-9999px';
    //     textarea.style.top = '-9999px';

    //     document.body.appendChild(textarea);
    //     textarea.focus();
    //     textarea.select();

    //     document.execCommand('copy');
    //     document.body.removeChild(textarea);

    //     copied();
    // }


    function copyDocumentNo(button, targetId) {
        const text = String(targetId || '').trim();
        const icon = button.children[0];

        function copied() {
            $(icon).html('<i class="fa-solid fa-check text-green-600"></i>');

            setTimeout(() => {
                $(icon).html('<i class="fa-regular fa-copy"></i>');
            }, 1500);
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(copied);
            return;
        }

        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.left = '-9999px';
        textarea.style.top = '-9999px';

        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();

        document.execCommand('copy');
        document.body.removeChild(textarea);

        copied();
    }
</script>
@stack('js')

</html>
