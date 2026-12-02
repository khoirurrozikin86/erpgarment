<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    <meta charset="UTF-8" />

    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        @yield('title', 'Dashboard') — {{ config('app.name') }}
    </title>

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">


    {{-- =========================
         CORE CSS
    ========================== --}}
    <link rel="stylesheet" href="{{ asset('vendor/nobleui/assets/vendors/core/core.css') }}">


    {{-- =========================
         ICON CSS
    ========================== --}}
    <link rel="stylesheet" href="{{ asset('vendor/nobleui/assets/fonts/feather-font/css/iconfont.css') }}">

    <link rel="stylesheet" href="{{ asset('vendor/nobleui/assets/vendors/flag-icon-css/css/flag-icon.min.css') }}">


    {{-- =========================
         NOBLEUI MAIN CSS
    ========================== --}}
    <link rel="stylesheet" href="{{ asset('vendor/nobleui/assets/css/demo1/style.css') }}">


    {{-- =========================
         DATATABLES CSS
    ========================== --}}
    <link rel="stylesheet"
        href="{{ asset('vendor/nobleui/assets/vendors/datatables.net-bs5/dataTables.bootstrap5.css') }}">


    {{-- =========================
         SWEETALERT CSS
    ========================== --}}
    <link rel="stylesheet" href="{{ asset('vendor/nobleui/assets/vendors/sweetalert2/sweetalert2.min.css') }}">


    {{-- CSS khusus halaman --}}
    @stack('vendor-styles')

    @stack('styles')


    <link rel="shortcut icon" href="{{ asset('vendor/nobleui/assets/images/favicon.png') }}">




    <style>

        /* =========================================================
   SIDEBAR - PRIMARY BLUE THEME
   ========================================================= */

        .sidebar {
            background: #ffffff !important;
            border-right: 1px solid #e5eee8;
            display: flex;
            flex-direction: column;
        }

        /* Keep the navigation independently scrollable when its menu grows. */
        .sidebar .sidebar-body {
            flex: 1 1 auto;
            min-height: 0;
            height: auto;
            max-height: none;
            overflow-y: auto !important;
            overflow-x: hidden;
            overflow-anchor: none;
            scrollbar-gutter: stable;
            scrollbar-width: thin;
            scrollbar-color: rgba(101, 113, 255, .20) transparent;
        }


        /* =========================================================
   SIDEBAR LOGO / BRAND
   ========================================================= */

        .sidebar .sidebar-header {
            background: #ffffff;
            flex: 0 0 60px;
            height: 60px;
            min-height: 60px;
            box-sizing: border-box;
            border-bottom: 1px solid #e9ecef;
        }


        /* =========================================================
   CATEGORY
   ========================================================= */

        .sidebar .sidebar-body .nav .nav-item.nav-category {
            text-transform: none;
            color: #82a08e !important;

            font-size: 10px;
            font-weight: 700;

            letter-spacing: .8px;

            padding-left: 20px;
        }


        /* =========================================================
   MENU DEFAULT
   ========================================================= */

        .sidebar .nav-link {
            color: #52665a !important;

            border-radius: 10px;

            margin: 3px 10px;

            padding: 10px 13px;

            transition:
                background .2s ease,
                color .2s ease;
        }


        /* ICON DEFAULT */

        .sidebar .nav-link .link-icon {
            color: #789084 !important;

            width: 18px;
            height: 18px;

            margin-right: 10px;

            transition: color .2s ease;
        }


        /* =========================================================
   HOVER
   ========================================================= */

        .sidebar .nav-link:hover {

            background: rgba(101, 113, 255, .07) !important;

            color: var(--bs-primary, #6571ff) !important;

        }

        .sidebar .nav-link:hover .link-icon {

            color: var(--bs-primary, #6571ff) !important;
        }


        /* =========================================================
   ACTIVE MENU
   ========================================================= */

        .sidebar .nav-link.active {

            background:
                linear-gradient(135deg,
                    rgba(101, 113, 255, .12),
                    rgba(101, 113, 255, .20)) !important;

            color: var(--bs-primary, #6571ff) !important;

            font-weight: 700;

            box-shadow:
                0 4px 12px rgba(101, 113, 255, .08);
        }


        .sidebar .nav-link.active .link-icon {

            color: var(--bs-primary, #6571ff) !important;
        }


        /* =========================================================
   ARROW
   ========================================================= */

        .sidebar .link-arrow {

            color: #8aa095 !important;

            transition:
                transform .2s ease,
                color .2s ease;
        }


        .sidebar .nav-link:hover .link-arrow {

            color: var(--bs-primary, #6571ff) !important;
        }


        /* =========================================================
   SUB MENU
   ========================================================= */

        .sidebar .sub-menu {

            margin-left: 15px;

            border-left:
                1px solid #dcebe1;
        }


        .sidebar .sub-menu .nav-link {

            margin-top: 2px;
            margin-bottom: 2px;

            padding-top: 8px;
            padding-bottom: 8px;

            font-size: 12px;
        }


        /* ACTIVE SUB MENU */

        .sidebar .sub-menu .nav-link.active {

            background: rgba(101, 113, 255, .07) !important;

            color: var(--bs-primary, #6571ff) !important;

            box-shadow: none;
        }


        /* =========================================================
   SIDEBAR SCROLLBAR
   ========================================================= */

        .sidebar::-webkit-scrollbar,
        .sidebar .sidebar-body::-webkit-scrollbar {

            width: 5px;
        }

        .sidebar::-webkit-scrollbar-track,
        .sidebar .sidebar-body::-webkit-scrollbar-track {

            background: transparent;
        }

        .sidebar::-webkit-scrollbar-thumb,
        .sidebar .sidebar-body::-webkit-scrollbar-thumb {

            background: rgba(101, 113, 255, .20);

            border-radius: 10px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover,
        .sidebar .sidebar-body::-webkit-scrollbar-thumb:hover {

            background: var(--bs-primary, #6571ff);
        }







        .sidebar-header {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            padding: 0 16px 0 20px;
        }

        .company-brand {
            display: flex !important;
            align-items: center;
            gap: 9px;
            min-width: 0;
            width: calc(100% - 35px);
            text-decoration: none;
        }

        .company-logo {
            width: 32px !important;
            height: 32px !important;
            min-width: 32px;
            object-fit: contain;
            margin: 0 !important;
        }

        .company-name {
            display: block;
            min-width: 0;
            max-width: 125px;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;

            font-size: 15px !important;
            font-weight: 500 !important;
            line-height: 1.2 !important;
            color: #53627a !important;
        }

        .sidebar-header .sidebar-toggler {
            flex-shrink: 0;
            width: 24px;
            margin-left: 5px;
        }

        .navbar .navbar-sidebar-toggle {
            flex: 0 0 71px;
            justify-content: center;
            padding: 0;
            background: transparent;
            color: #50665a;
            border: 0;
            border-inline-end: 1px solid #e9ecef;
        }

        .navbar-sidebar-icon {
            width: 20px;
            height: 14px;
            border-block: 2px solid currentColor;
            display: grid;
            align-items: center;
        }

        .navbar-sidebar-icon::before {
            content: "";
            border-top: 2px solid currentColor;
        }

        /* Keep long menu labels inside the expanded sidebar. */
        :is(body:not(.sidebar-folded), body.open-sidebar-folded) .sidebar .sidebar-body .nav {
            padding: 8px 10px 16px;
        }
        :is(body:not(.sidebar-folded), body.open-sidebar-folded) .sidebar .sidebar-body .nav .nav-item .nav-link {
            height: auto;
            min-height: 30px;
            margin: 1px 4px;
            padding: 5px 10px;
            gap: 10px;
            white-space: normal;
        }
        :is(body:not(.sidebar-folded), body.open-sidebar-folded) .sidebar .sidebar-body .nav .nav-item .nav-link .link-icon {
            position: static;
            flex: 0 0 18px;
            margin-right: 0;
        }
        :is(body:not(.sidebar-folded), body.open-sidebar-folded) .sidebar .sidebar-body .nav .nav-item .nav-link .link-title {
            flex: 1;
            min-width: 0;
            margin-left: 0;
            white-space: normal;
            overflow-wrap: anywhere;
            line-height: 1.4;
            transition: color .2s ease;
        }
        /* Keep the hover hit area and label width stable in the expanded sidebar. */
        :is(body:not(.sidebar-folded), body.open-sidebar-folded) .sidebar .sidebar-body .nav.sub-menu .nav-item:hover > .nav-link {
            margin-inline: 4px;
        }
        :is(body:not(.sidebar-folded), body.open-sidebar-folded) .sidebar .sidebar-body .nav .nav-item:hover > .nav-link .link-title {
            margin-inline-start: 0;
        }
        .sidebar-group > summary {
            cursor: pointer;
            list-style: none;
        }
        .sidebar-group > summary::-webkit-details-marker {display: none}
        .sidebar-group[open] > summary .link-arrow {transform: rotate(180deg)}
        :is(body:not(.sidebar-folded), body.open-sidebar-folded) .sidebar .sidebar-body .sidebar-group .sub-menu {
            padding: 0 0 4px 8px;
        }
        .sidebar .sidebar-group .sub-menu .nav-link::before {display:none}
        .sidebar-search {flex:0 0 auto;padding:12px 14px 0;background:#fff}
        .sidebar-search .form-control {min-width:0}
        .sidebar [hidden] {display:none !important}
        .sidebar-folded:not(.open-sidebar-folded) .sidebar-search {display:none}
        :is(body:not(.sidebar-folded), body.open-sidebar-folded) .sidebar .sidebar-body .nav .nav-item.nav-category {
            margin-top: 10px;
            margin-bottom: 3px;
            padding-top: 0;
            padding-bottom: 0;
            height: auto;
            line-height: 1.4;
        }
    </style>

    <link rel="stylesheet" href="{{ asset('css/admin-responsive.css') }}?v={{ filemtime(public_path('css/admin-responsive.css')) }}">
</head>


<body class="admin-layout">
    <div class="main-wrapper">
        {{-- Sidebar --}}
        @include('admin.partials.sidebar')

        <nav class="settings-sidebar">@includeWhen(View::exists('admin.partials.settings'), 'admin.partials.settings')</nav>

        <div class="page-wrapper">
            {{-- Navbar --}}
            @include('admin.partials.navbar')

            <div class="page-content">
                @yield('breadcrumb')
                @yield('content')
            </div>

            {{-- Footer --}}
            @include('admin.partials.footer')
        </div>
    </div>



    {{-- Core JS --}}
    <script src="{{ asset('vendor/nobleui/assets/vendors/core/core.js') }}"></script>


    {{-- DataTables --}}
    <script src="{{ asset('vendor/nobleui/assets/vendors/datatables.net/jquery.dataTables.js') }}"></script>

    <script src="{{ asset('vendor/nobleui/assets/vendors/datatables.net-bs5/dataTables.bootstrap5.js') }}"></script>

    <script>
        if (window.jQuery && $.fn.dataTable) {
            $(document).on('init.dt', '.mobile-list-table', function(event, settings) {
                const wrapper = settings.nTableWrapper.parentElement;
                if (wrapper.classList.contains('table-responsive')) {
                    $(this).wrap('<div class="table-responsive"></div>');
                    wrapper.classList.remove('table-responsive');
                }
            });

            $(document).on('draw.dt', '.mobile-list-table', function() {
                this.querySelectorAll('tbody [data-bs-toggle="dropdown"]').forEach(button => {
                    bootstrap.Dropdown.getOrCreateInstance(button, {
                        popperConfig: config => ({ ...config, strategy: 'fixed' })
                    });
                });
            });

            $.extend(true, $.fn.dataTable.defaults, {
                language: {
                    processing: @json(__('ui.common.data_processing')),
                    search: @json(__('ui.common.search') . ':'),
                    lengthMenu: @json(__('ui.common.show_entries')),
                    info: @json(__('ui.common.showing_entries')),
                    infoEmpty: @json(__('ui.common.no_data')),
                    zeroRecords: @json(__('ui.common.no_matching_data')),
                    emptyTable: @json(__('ui.common.empty_table')),
                    paginate: {
                        first: @json(__('ui.common.first')),
                        last: @json(__('ui.common.last')),
                        next: '›',
                        previous: '‹'
                    }
                }
            });
        }
    </script>


    {{-- SweetAlert --}}
    <script src="{{ asset('vendor/nobleui/assets/vendors/sweetalert2/sweetalert2.min.js') }}"></script>


    {{-- Feather --}}
    <script src="{{ asset('vendor/nobleui/assets/vendors/feather-icons/feather.min.js') }}"></script>


    {{-- NobleUI --}}
    <script src="{{ asset('vendor/nobleui/assets/js/template.js') }}?v={{ filemtime(public_path('vendor/nobleui/assets/js/template.js')) }}"></script>


    {{-- SweetAlert custom --}}
    <script src="{{ asset('vendor/nobleui/assets/js/sweet-alert.js') }}"></script>


    {{-- Vendor khusus halaman --}}
    @stack('vendor-scripts')


    {{-- Script khusus halaman --}}
    @stack('scripts')

</body>

</html>
