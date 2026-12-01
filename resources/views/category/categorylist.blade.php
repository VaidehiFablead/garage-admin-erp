@extends('layout.app')

@section('title', 'Category List')

@section('content')
    <style>
        table.datanew {
            width: 100% !important;
        }
        .sorting_1 {
            display: flex !important;
            align-items: center !important;
            gap: 5px !important;
        }

        /* Category name proper word wrapping */
        table.datanew tbody td:first-child a {
            display: flex;
            align-items: center;
            max-width: 100%;
        }

        /* Correct wrapping behaviour */
        .category-name {
            display: inline-block;
            max-width: calc(100% - 50px);
            margin-left: 8px;
            font-size: 14px;
            line-height: 1.4;

            white-space: normal !important;
            /* allow wrapping */
            word-break: keep-all !important;
            /* DO NOT break words */
            overflow-wrap: normal !important;
            /* wrap only at spaces */
        }

        /* ✅ Hide default DataTables search box completely */
        .dataTables_filter,
        .dataTables_length,
        .dataTables_info,
        .dataTables_paginate {
            display: none !important;
        }

        /* Remove extra top spacing created by DataTables */
        .dataTables_wrapper .row:first-child {
            display: none !important;
        }

        /* Remove unwanted search input alignment space */
        .dataTables_wrapper {
            margin-top: 0 !important;
            padding-top: 0 !important;
        }

        @media screen and (max-width: 768px) {
            .table-scroll-top {
                display: block;
                -webkit-overflow-scrolling: touch !important;
            }

            .table-responsive {
                /* overflow-x: auto; */
                -webkit-overflow-scrolling: touch !important;
            }

            .search-set {
                margin-right: 1rem !important;
            }
        }

        /* Desktop: show all columns normally */
        @media (min-width: 769px) {

            table.datanew thead th,
            table.datanew tbody td {
                display: table-cell !important;
            }

            /* Hide the Details toggle column on desktop */
            table.datanew thead th.details-column,
            table.datanew tbody td:nth-child(2) {
                display: none !important;
            }
        }

        /* Mobile: hide non-essential columns, show Details toggle */
        @media (max-width: 768px) {

            .collapse .card-body .mt-2 {
                display: flex;
                flex-direction: row;
                justify-content: flex-start;
                align-items: center;
                gap: 15px;
                flex-wrap: wrap;
            }

            .collapse .card-body .mt-2 a {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 44px;
                /* Better touch target */
                min-height: 44px;
                padding: 8px;
                background-color: #f8f9fa;
                border-radius: 6px;
                transition: background-color 0.2s;
            }

            .collapse .card-body .mt-2 a:hover,
            .collapse .card-body .mt-2 a:active {
                background-color: #e9ecef;
            }

            .collapse .card-body .mt-2 img {
                width: 25px;
                height: 25px;
            }

            /* Adjust toggle icon size and alignment */
            .toggle-details {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 40px;
                height: 40px;
            }

            .toggle-details i {
                font-size: 24px;
            }

            table.datanew thead th:nth-child(n+3),
            table.datanew tbody td:nth-child(n+3) {
                display: none !important;
            }

            table.datanew {
                table-layout: fixed;
                width: 100% !important;
            }

            table.datanew thead th:first-child,
            table.datanew tbody td:first-child {
                width: 80% !important;
            }

            table.datanew thead th.details-column,
            table.datanew tbody td:nth-child(2) {
                display: table-cell !important;
                text-align: center;
                vertical-align: middle;
                width: 20% !important;
            }

            /* .toggle-details i {
                    font-size: 18px;
                } */

            /* Style for category name wrapping */
            table.datanew tbody td:first-child {
                display: flex !important;
                align-items: center !important;
                max-width: calc(100vw - 100px) !important;
            }

            table.datanew tbody td:first-child a {
                /* display: flex !important; */
                align-items: center !important;
                text-align: left !important;
                max-width: 100% !important;
                word-wrap: break-word !important;
                word-break: break-word !important;
                overflow-wrap: break-word !important;
                white-space: normal !important;
                line-height: 1.3 !important;
            }

            .category-name {
                display: inline-block !important;
                max-width: calc(100% - 50px) !important;
                margin-left: 8px !important;
                font-size: 14px !important;
                word-break: break-word !important;
                hyphens: auto !important;
                -webkit-hyphens: auto !important;
                -ms-hyphens: auto !important;
            }

            /* Limit to 2 lines with ellipsis */
            .category-name.truncated {
                display: -webkit-box !important;
                -webkit-line-clamp: 2 !important;
                -webkit-box-orient: vertical !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }
        }

        .category-details-row {
            display: none;
        }

        .category-details-row.show {
            display: table-row;
        }

        .category-details-content {
            padding: 14px 8px !important;
            background: #fff;
            border-top: 2px solid #e0e0e0;
        }

        table.datanew tbody tr.category-details-row td.category-details-content {
            display: table-cell !important;
            width: 100% !important;
            max-width: none !important;
        }

        .category-details-list {
            margin-bottom: 15px;
        }

        .category-detail-row-simple {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
            gap: 12px;
        }

        .category-detail-row-simple:last-of-type {
            border-bottom: none;
        }

        .category-detail-label-simple {
            font-weight: 600;
            color: #595b5d;
            font-size: 13px;
            white-space: nowrap;
        }

        .category-detail-value-simple {
            color: #1b2850;
            font-size: 13px;
            text-align: right;
            word-break: break-word;
        }

        .mobile-action-buttons-simple {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-start;
            padding-top: 15px;
        }

        .mobile-action-buttons-simple a {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #1b2850;
            margin-right: 0 !important;
        }

        .mobile-action-buttons-simple img {
            width: 18px;
            height: 18px;
        }

        .mobile-toggle-btn-table {
            background: #ff9f43;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: white;
            font-size: 16px;
            font-weight: bold;
            line-height: 1;
            transition: all 0.3s;
        }

        .mobile-toggle-btn-table.minus {
            background: #dc3545;
        }

        @media (min-width: 769px) {
            .category-details-row {
                display: none !important;
            }
        }

        /* Tablet specific fixes */
        /* ===========================
       TABLET VIEW FIX (769px–1024px)
       =========================== */
        @media (min-width: 769px) and (max-width: 1024px) {

            /* Keep table structure intact */
            table.datanew tbody td,
            table.datanew thead th {
                display: table-cell !important;
                vertical-align: middle;
            }

            /* Hide mobile toggle column */
            table.datanew thead th.details-column,
            table.datanew tbody td:nth-child(2) {
                display: none !important;
            }

            /* Category column alignment */
            table.datanew tbody td:first-child {
                display: flex !important;
                display: table-cell !important;
                white-space: normal !important;
            }

            table.datanew tbody td:first-child a {
                display: flex !important;
                align-items: center;
                gap: 10px;
            }

            /* Proper wrapping without breaking layout */
            .category-name {
                max-width: 300px;
                white-space: normal !important;
                word-break: break-word !important;
                overflow-wrap: anywhere;
            }

            /* Improve spacing */
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            /* Pagination alignment */
            .pagination-controls {
                flex-wrap: wrap;
                gap: 10px;
            }
        }

        /* Fade out animation for error messages */
        .fade-out {
            opacity: 1;
            transition: opacity 0.5s ease-out;
        }

        .fade-out.hidden {
            opacity: 0;
        }

        @media (max-width: 767.98px) {
            .table-top .search-set {
                display: flex;
                justify-content: flex-start !important;
                width: 100%;
            }

            .table-top .search-input {
                margin-left: 0 !important;
            }
        }

        /* Custom Pagination Styling */
        .pagination .page-item .page-link {
            background-color: #5d6d7e;
            /* Dark gray for other pages */
            color: #fff;
            border: none;
            margin: 0 4px;
            padding: 6px 15px;
            border-radius: 6px;
            font-weight: bold;
        }

        .pagination .page-item.active .page-link {
            background-color: #ff9f43 !important;
            /* Orange for active page */
            color: #fff;
        }

        .pagination .page-item .page-link:hover {
            background-color: #4a5766;
            color: #fff;
        }

        .pagination .page-item.active .page-link:hover {
            background-color: #e68a35 !important;
        }

        /* Search input styling */
        .search-input input {
            padding-left: 35px !important;
            border-radius: 5px;
        }

        .search-input {
            position: relative;
            display: flex;
            align-items: center;
        }

        .btn-searchset {
            position: absolute;
            left: 10px;
            z-index: 10;
            padding: 0;
            top: 7px !important;
        }

        /* ===== Mobile & iPad Mini (<= 768px) card design ===== */
        .category-mobile-card {
            display: none;
        }

        @media (max-width: 768px) {
            .content {
                padding: 10px 8px 72px !important;
                background: #f5f7fb;
            }

            .page-header {
                background: #fff;
                border: 1px solid #edf0f6;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
                margin-bottom: 8px;
                padding: 10px;
            }

            .page-header .page-title h4 {
                color: #092c4c;
                font-size: 14px;
                font-weight: 800;
                margin: 0;
            }

            .page-header .page-btn .btn-added {
                border-radius: 8px !important;
                font-size: 11px !important;
                font-weight: 700 !important;
                min-height: 34px;
                padding: 6px 10px !important;
            }

            .card {
                background: transparent;
                border: 0;
                box-shadow: none;
                margin-bottom: 0;
            }

            .card .card-body {
                padding: 0 !important;
            }

            .category-toolbar {
                background: #fff;
                border: 1px solid #edf0f6;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
                padding: 8px;
                margin-bottom: 8px !important;
            }

            .category-toolbar .search-set {
                margin-right: 0 !important;
            }

            .category-toolbar .search-input {
                width: 100%;
                margin: 0 !important;
            }

            .category-toolbar .search-input input {
                border: 1px solid #e5eaf2;
                border-radius: 6px;
                color: #092c4c;
                font-size: 11px !important;
                font-weight: 700;
                height: 40px;
                padding-left: 38px !important;
            }

            .category-toolbar .btn-searchset {
                left: 12px;
                top: 10px !important;
            }

            .category-toolbar .btn-searchset img {
                display: none;
            }

            .category-toolbar .btn-searchset::before {
                color: #7b8798;
                content: "\f002";
                font-family: "Font Awesome 5 Free";
                font-size: 12px;
                font-weight: 900;
            }

            .table-container {
                overflow: visible !important;
            }

            table.datanew thead {
                display: none !important;
            }

            table.datanew,
            table.datanew tbody,
            table.datanew tbody tr,
            table.datanew tbody td {
                display: block !important;
                width: 100% !important;
            }

            table.datanew {
                border-collapse: separate !important;
                border-spacing: 0 8px !important;
                min-width: 0 !important;
            }

            table.datanew tbody tr {
                background: #fff !important;
                border: 1px solid #edf0f6 !important;
                border-radius: 8px !important;
                box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06) !important;
                margin-bottom: 8px !important;
                overflow: hidden !important;
            }

            table.datanew tbody tr.category-details-row {
                display: none !important;
            }

            table.datanew tbody td {
                border: 0 !important;
                padding: 0 !important;
            }

            table.datanew tbody td:nth-child(n+2),
            table.datanew thead th.details-column,
            table.datanew tbody td:nth-child(2) {
                display: none !important;
            }

            table.datanew tbody td:first-child {
                display: block !important;
                width: 100% !important;
                max-width: none !important;
                min-width: 0 !important;
                padding: 0 !important;
            }

            .category-desktop-cell {
                display: none !important;
            }

            .category-mobile-card {
                display: grid !important;
                grid-template-columns: 40px minmax(0, 1fr) auto;
                column-gap: 10px;
                align-items: center;
                box-sizing: border-box;
                padding: 10px;
                width: 100%;
            }

            .category-mobile-img {
                width: 40px;
                height: 40px;
                background: #f8fafc;
                border: 1px solid #edf0f6;
                border-radius: 6px;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .category-mobile-img img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .category-mobile-main {
                min-width: 0;
            }

            .category-mobile-title {
                color: #001b44;
                font-size: 12px;
                font-weight: 800;
                line-height: 1.25;
                text-transform: uppercase;
                overflow-wrap: anywhere;
            }

            .category-mobile-code {
                color: #8a94a6;
                font-size: 10px;
                font-weight: 600;
                margin-top: 3px;
            }

            .category-mobile-actions {
                display: flex;
                align-items: center;
                gap: 6px;
            }

            .category-mobile-actions a {
                margin: 0 !important;
                min-width: 30px;
                min-height: 30px;
                padding: 0 !important;
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                border-radius: 6px;
                background: #f5f7fb;
            }

            .category-mobile-actions img {
                width: 16px;
                height: 16px;
            }

            .pagination-controls {
                background: #fff;
                border: 1px solid #edf0f6;
                border-radius: 8px;
                margin-top: 8px !important;
                padding: 8px;
            }
        }
    </style>

    @if (session('error'))
        <div class="alert alert-danger" id="error-message">
            {{ session('error') }}
        </div>

        <script>
            setTimeout(function() {
                let alert = document.getElementById('error-message');
                if (alert) {
                    alert.classList.add('hidden');
                    setTimeout(function() {
                        alert.style.display = 'none';
                    }, 500);
                }
            }, 4000);
        </script>
    @endif

    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>All Categories</h4>
            </div>
            <div class="page-btn">
                <a href="{{ route('category.add') }}" class="btn btn-sm btn-added">
                    <img src="{{ env('ImagePath') . 'admin/assets/img/icons/plus.svg' }}" class="me-1" alt="img">New
                    Category
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="mb-2 category-toolbar">
                    <div class="search-set d-flex justify-content-md-start justify-content-start w-100">
                        <div class="search-path"></div>
                        <div class="search-input">
                            <a class="btn btn-searchset">
                                <img src="{{ env('ImagePath') . 'admin/assets/img/icons/search-white.svg' }}"
                                    alt="img">
                            </a>
                            <input type="text" id="search-input" class="form-control" placeholder="Search...">
                        </div>
                    </div>
                </div>

                <div class="table-container">
                    <table class="table datanew">
                        <thead>
                            <tr>
                                <th>Category Name</th>
                                <th class="details-column">Details</th>
                                <th>Created At</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data will be populated by JavaScript -->
                        </tbody>
                    </table>
                </div>
                <!-- Pagination Controls -->
                <div
                    class="pagination-controls d-flex flex-column flex-md-row justify-content-between align-items-center mt-3">
                    <div class="d-flex align-items-center mb-3 mb-md-0">
                        <span class="me-2" style="font-size: 14px; color: #555;">Show per page :</span>
                        <select id="per-page-select" class="form-select form-select-sm"
                            style="width: auto; border: 1px solid #ddd;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="ms-3" style="font-size: 14px; color: #555;">
                            <span id="pagination-from">0</span> - <span id="pagination-to">0</span> of <span
                                id="pagination-total">0</span> items
                        </span>
                    </div>
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0" id="pagination-numbers">
                            <!-- Page numbers will be populated by JS -->
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            var authToken = localStorage.getItem("authToken");
            var table = $('.datanew').DataTable({
                "destroy": true,
                "bFilter": false,
                "paging": false,
                "info": false,
                "searching": false,
                "dom": 't',
                "ordering": false
            }); // Initialize DataTable
            const selectedSubAdminId = localStorage.getItem('selectedSubAdminId');



            // Pagination state
            let currentPage = 1;
            let lastPage = 1;
            let perPage = 10;
            let searchQuery = '';
            window.categoryDataMap = {};

            function buildCategoryExpandableRowContent(category) {
                return `
                    <td colspan="4" class="category-details-content">
                        <div class="category-details-list">
                            <div class="category-detail-row-simple">
                                <span class="category-detail-label-simple">Created At:</span>
                                <span class="category-detail-value-simple">${category.createdAt}</span>
                            </div>
                        </div>
                        <div class="mobile-action-buttons-simple">
                            ${getActionButtons(category.id)}
                        </div>
                    </td>
                `;
            }

            window.toggleCategoryRowDetails = function(categoryId) {
                const btn = $(`.mobile-toggle-btn-table[data-category-id="${categoryId}"]`);
                if (btn.length === 0) {
                    return;
                }

                const row = btn.closest('tr');
                let detailsRow = row.next(`tr.category-details-row[data-category-id="${categoryId}"]`);
                const icon = btn.find('.toggle-icon');

                if (detailsRow.length === 0) {
                    const categoryData = window.categoryDataMap && window.categoryDataMap[categoryId];
                    if (!categoryData) {
                        return;
                    }

                    detailsRow = $('<tr>')
                        .addClass('category-details-row')
                        .attr('data-category-id', categoryId)
                        .html(buildCategoryExpandableRowContent(categoryData));
                    row.after(detailsRow);
                }

                if (detailsRow.hasClass('show')) {
                    detailsRow.removeClass('show');
                    btn.removeClass('minus');
                    icon.text('+');
                } else {
                    detailsRow.addClass('show');
                    btn.addClass('minus');
                    icon.text('-');
                }
            };

            // Initial fetch
            fetchCategories(currentPage);

            // Handle search input
            let searchTimer;
            $('#search-input').on('keyup', function() {
                searchQuery = $(this).val();
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function() {
                    fetchCategories(1);
                }, 500);
            });




            // function fetchCategories() {
            //     $.ajax({
            //         url: url,
            //         type: "GET",
            //         dataType: "json",
            //         headers: {
            //             "Authorization": "Bearer " + authToken,
            //         },
            //         success: function(response) {
            //             if (response.status) {
            //                 let categories = response.data;
            //                 let tableBody = [];

            //                 // Function to capitalize first letter of each word
            //                 function capitalizeWords(str) {
            //                     if (!str || str.trim() === '') return 'N/A';
            //                     return str.replace(/\b\w/g, function(char) {
            //                         return char.toUpperCase();
            //                     });
            //                 }

            //                 categories.forEach((category) => {
            //                     // let createdAt = category.created_at ? category.created_at.split("T")[0] : "N/A";
            //                     let createdAt = "N/A";
            //                     if (category.created_at) {
            //                         let dateParts = category.created_at.split("T")[0].split(
            //                         "-");
            //                         if (dateParts.length === 3) {
            //                             createdAt = dateParts[2] + "/" + dateParts[1] + "/" +
            //                                 dateParts[0];
            //                         }
            //                     }
            //                     let categoryName = capitalizeWords(category.name);

            //                     // Details toggle for mobile
            //                     let detailsToggle = `
        //                         <a href="#details-${category.id}" class="toggle-details" data-bs-toggle="collapse">
        //                             <i class="fas fa-plus-circle" style="color: #ff9f43;"></i>
        //                         </a>
        //                     `;

            //                     // Image URL
            //                     let imageUrl = category.image ?
            //                         '{{ env('ImagePath') . 'storage/' }}' + category.image :
            //                         '{{ env('ImagePath') . '/admin/assets/img/product/noimage.png' }}';

            //                     tableBody.push([
            //                         // Column 1: Category Name with image AND collapsible details
            //                         `<div>
        //                             <div style="display: flex; align-items: center;">
        //                                 <a href="javascript:void(0);" class="d-flex align-items-center">
        //                                     <img src="${imageUrl}"
        //                                         alt="category"
        //                                         style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px; margin-right: 10px;">
        //                                     <span class="category-name truncated">${categoryName}</span>
        //                                 </a>
        //                             </div>

        //                             <!-- Collapsible Details (visible only on mobile) - AFTER the category name -->
        //                             <div class="collapse mt-2 d-lg-none" id="details-${category.id}">
        //                                 <div class="card card-body p-2 bg-light border">
        //                                     <p class="mb-1"><strong>Created At:</strong> ${createdAt}</p>
        //                                     <div class="mt-2">
        //                                         ${getActionButtons(category.id)}
        //                                     </div>
        //                                 </div>
        //                             </div>
        //                         </div>`,

            //                         // Column 2: Details Toggle (only for mobile)
            //                         detailsToggle,

            //                         // Column 3: Created At (hidden on mobile)
            //                         createdAt,

            //                         // Column 4: Action Buttons (hidden on mobile)
            //                         getActionButtons(category.id)
            //                     ]);
            //                 });

            //                 table.clear().rows.add(tableBody).draw();

            //                 // Sync top scrollbar
            //                 const topScroll = document.querySelector('.table-scroll-top');
            //                 const tableResponsive = document.querySelector('.table-responsive');
            //                 const tableElement = document.querySelector('.datanew');

            //                 if (topScroll && tableResponsive && tableElement) {
            //                     const topInnerDiv = topScroll.querySelector('div');
            //                     topInnerDiv.style.width = tableElement.scrollWidth + 'px';

            //                     topScroll.onscroll = () => {
            //                         tableResponsive.scrollLeft = topScroll.scrollLeft;
            //                     };
            //                     tableResponsive.onscroll = () => {
            //                         topScroll.scrollLeft = tableResponsive.scrollLeft;
            //                     };
            //                 }
            //             } else {
            //                 table.clear().draw();
            //                 $(".datanew tbody").html(
            //                     '<tr><td colspan="4">No categories found</td></tr>');
            //             }
            //         },
            //         error: function(xhr) {
            //             // console.log("Error:", xhr);
            //         },
            //     });
            // }

            // Function to fetch categories with pagination
            function fetchCategories(page = 1) {
                const selectedSubAdminId = localStorage.getItem('selectedSubAdminId');
                $.ajax({
                    url: "/api/getAllCategory",
                    type: "GET",
                    dataType: "json",
                    headers: {
                        "Authorization": "Bearer " + authToken,
                    },
                    data: {
                        page: page,
                        per_page: perPage,
                        search: searchQuery,
                        selectedSubAdminId: selectedSubAdminId
                    },
                    success: function(response) {
                        if (response.status) {
                            let categories = response.data;
                            let pagination = response.pagination;

                            // Update pagination state
                            currentPage = pagination.current_page;
                            lastPage = pagination.last_page;

                            // Update pagination UI
                            updatePaginationUI(pagination);

                            // Build table rows (same as before)
                            let tableBody = [];
                            window.categoryDataMap = {};

                            // Function to capitalize first letter of each word
                            function capitalizeWords(str) {
                                if (!str || str.trim() === '') return 'N/A';
                                return str.replace(/\b\w/g, function(char) {
                                    return char.toUpperCase();
                                });
                            }

                            categories.forEach((category) => {
                                let createdAt = "N/A";
                                if (category.created_at) {
                                    let dateParts = category.created_at.split("T")[0].split(
                                        "-");
                                    if (dateParts.length === 3) {
                                        createdAt = dateParts[2] + "/" + dateParts[1] + "/" +
                                            dateParts[0];
                                    }
                                }
                                let categoryName = capitalizeWords(category.name);

                                let detailsToggle = `
                                    <button class="mobile-toggle-btn-table" onclick="toggleCategoryRowDetails('${category.id}')" data-category-id="${category.id}">
                                        <span class="toggle-icon">+</span>
                                    </button>
                                `;

                                let imageUrl = category.image ?
                                    '{{ env('ImagePath') . 'storage/' }}' + category.image :
                                    '{{ env('ImagePath') . '/admin/assets/img/product/noimage.png' }}';

                                window.categoryDataMap[category.id] = {
                                    id: category.id,
                                    createdAt: createdAt
                                };

                                let mobileCategoryCard = `
                                    <div class="category-mobile-card">
                                        <div class="category-mobile-img">
                                            <img src="${imageUrl}" alt="category">
                                        </div>
                                        <div class="category-mobile-main">
                                            <div class="category-mobile-title">${categoryName}</div>
                                            <div class="category-mobile-code">Created: ${createdAt}</div>
                                        </div>
                                        <div class="category-mobile-actions">
                                            ${getActionButtons(category.id)}
                                        </div>
                                    </div>
                                `;

                                tableBody.push([
                                    `<div class="category-desktop-cell">
                                <div style="display: flex; align-items: center;">
                                    <a href="javascript:void(0);" class="d-flex align-items-center">
                                        <img src="${imageUrl}"
                                            alt="category"
                                            style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px; margin-right: 10px;">
                                        <span class="category-name truncated">${categoryName}</span>
                                    </a>
                                </div>
                            </div>
                            ${mobileCategoryCard}`,
                                    detailsToggle,
                                    createdAt,
                                    getActionButtons(category.id)
                                ]);
                            });

                            table.clear().rows.add(tableBody).draw();
                        } else {
                            table.clear().draw();
                            $(".datanew tbody").html(
                                '<tr><td colspan="4">No categories found</td></tr>');
                            // Hide pagination if no data
                            $('.pagination-controls').hide();
                        }
                    },
                    error: function(xhr) {
                        console.error("Error fetching categories:", xhr);
                    },
                });
            }
            // Helper function to generate action buttons
            function getActionButtons(categoryId) {
                return `
                    <a class="me-3 edit-category" href="/edit-category/${categoryId}">
                        <img src="{{ env('ImagePath') . '/admin/assets/img/icons/edit.svg' }}" alt="img">
                    </a>
                    <a class="me-3 confirm-text delete-category" data-id="${categoryId}" href="javascript:void(0);">
                        <img src="{{ env('ImagePath') . '/admin/assets/img/icons/delete.svg' }}" alt="img">
                    </a>
                `;
            }

            // Update pagination controls and info
            function updatePaginationUI(pagination) {
                let from = (pagination.current_page - 1) * pagination.per_page + 1;
                let to = pagination.current_page * pagination.per_page;
                if (to > pagination.total) to = pagination.total;
                if (pagination.total === 0) from = 0;

                $('#pagination-from').text(from);
                $('#pagination-to').text(to);
                $('#pagination-total').text(pagination.total);

                let paginationHtml = '';

                // Page Numbers
                let startPage = Math.max(1, pagination.current_page - 2);
                let endPage = Math.min(pagination.last_page, startPage + 4);
                if (endPage - startPage < 4) {
                    startPage = Math.max(1, endPage - 4);
                }

                for (let i = startPage; i <= endPage; i++) {
                    paginationHtml += `
                        <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                            <a class="page-link" href="javascript:void(0);" data-page="${i}">${i}</a>
                        </li>
                    `;
                }

                $('#pagination-numbers').html(paginationHtml);

                // Show pagination container if there's data
                $('.pagination-controls').show();
            }

            // Handle page number clicks
            $(document).on('click', '#pagination-numbers .page-link', function(e) {
                e.preventDefault();
                let page = $(this).data('page');
                if (page && page !== currentPage && page >= 1 && page <= lastPage) {
                    fetchCategories(page);
                }
            });

            // Handle per-page change
            $('#per-page-select').on('change', function() {
                perPage = $(this).val();
                fetchCategories(1);
            });


            // Toggle details icon
            $(document).on('click', '.toggle-details', function() {
                let icon = $(this).find('i');
                if (icon.hasClass('fa-plus-circle')) {
                    icon.removeClass('fa-plus-circle')
                        .addClass('fa-minus-circle')
                        .css('color', 'red');
                } else {
                    icon.removeClass('fa-minus-circle')
                        .addClass('fa-plus-circle')
                        .css('color', '#ff9f43');
                }
            });

            // Delete category function
            $(document).on('click', '.delete-category', function() {
                var categoryId = $(this).data('id');
                Swal.fire({
                    title: "Are you sure?",
                    text: "You won't be able to revert this!",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#ff9f43",
                    cancelButtonColor: "#6c757d",
                    confirmButtonText: "Yes, delete it!"
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `/api/deleteCategory/${categoryId}`,
                            type: 'POST',
                            headers: {
                                "Authorization": "Bearer " + authToken,
                            },
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function(response) {
                                if (response.status) {
                                    Swal.fire({
                                        title: "Deleted!",
                                        text: response.message,
                                        icon: "success",
                                        confirmButtonColor: "#ff9f43",
                                        confirmButtonText: "OK"
                                    }).then(() => {
                                        fetchCategories(); // Refresh the table
                                    });
                                } else {
                                    Swal.fire({
                                        title: "Error!",
                                        text: response.message,
                                        icon: "error",
                                        confirmButtonColor: "#ff9f43",
                                        confirmButtonText: "OK"
                                    });
                                }
                            },
                            error: function(xhr) {
                                let message = "Something went wrong!";
                                if (xhr.responseJSON && xhr.responseJSON.message) {
                                    message = xhr.responseJSON.message;
                                }

                                Swal.fire({
                                    title: "Error!",
                                    text: message,
                                    icon: "error",
                                    confirmButtonColor: "#ff9f43",
                                    confirmButtonText: "OK"
                                });
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
