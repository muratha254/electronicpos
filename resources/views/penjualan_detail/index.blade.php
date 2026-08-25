@extends('layouts.master')

@section('title')
Sales Transactions
@endsection

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
    .pos-page .box {
        border-top: 3px solid #3c8dbc;
    }

    .pos-header {
        padding: 12px 15px 10px;
        border-bottom: 1px solid #e0e0e0;
        background: #fafafa;
    }

    .pos-header-top {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 12px;
    }

    .pos-header-search {
        flex: 1 1 360px;
        min-width: 280px;
    }

    .pos-header-search > label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #444;
        margin-bottom: 6px;
    }

    .pos-header-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: flex-end;
        flex-shrink: 0;
    }

    .pos-header-field label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #666;
        margin-bottom: 4px;
    }

    .pos-header-field input {
        width: 110px;
        height: 38px;
    }

    .pos-header-field.pos-customer-field {
        min-width: 0;
        flex: 0 0 auto;
    }

    .pos-customer-select-row {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .pos-customer-select-wrap {
        position: relative;
        width: 220px;
        min-width: 220px;
        max-width: 220px;
        overflow: visible;
        z-index: 20;
    }

    .pos-customer-select-wrap .select2-container,
    .pos-customer-select-wrap .select2-container .select2-selection--single {
        width: 220px !important;
        min-width: 0 !important;
        max-width: 100% !important;
    }

    .pos-customer-select-wrap .select2-container--default .select2-selection--single {
        height: 38px !important;
        font-size: 13px !important;
        line-height: 36px !important;
        padding: 0 8px !important;
    }

    .pos-customer-select-wrap .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        font-size: 13px !important;
        padding-left: 0 !important;
        padding-right: 18px !important;
    }

    .pos-customer-select-wrap .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        top: 0 !important;
        right: 4px !important;
    }

    .select2-customer-dropdown {
        min-width: 0 !important;
        width: 220px !important;
        max-width: 220px !important;
        z-index: 10050 !important;
        box-sizing: border-box !important;
    }

    .select2-customer-dropdown .select2-search--dropdown .select2-search__field {
        height: 32px !important;
        font-size: 13px !important;
        padding: 4px 8px !important;
        margin: 6px !important;
        width: calc(100% - 12px) !important;
        border-width: 1px !important;
    }

    .select2-customer-dropdown .select2-results {
        max-height: 220px !important;
    }

    .select2-customer-dropdown .select2-results__option {
        padding: 6px 10px !important;
        font-size: 13px !important;
        line-height: 1.3 !important;
        min-height: 0 !important;
    }

    .pos-customer-add {
        height: 38px;
        flex-shrink: 0;
    }

    .pos-header-actions-row {
        display: flex;
        margin-top: 10px;
    }

    .pos-header-spacer {
        flex: 1 1 auto;
    }

    .pos-header-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 8px;
        flex-shrink: 0;
    }

    .pos-header-actions .btn {
        height: 36px;
        padding: 7px 14px;
    }

    .pos-main {
        margin: 0;
    }

    .pos-left {
        padding: 15px;
        border-right: 1px solid #e0e0e0;
    }

    .pos-left .table-penjualan {
        margin-bottom: 0;
        border-top: 2px solid #3c8dbc;
    }

    .pos-sidebar {
        padding: 0;
        background: #fff;
    }

    .pos-pay-header.tampil-bayar {
        font-size: 2.2em;
        font-weight: bold;
        text-align: center;
        padding: 22px 12px;
        margin: 0;
        height: auto;
        color: #fff;
        background: #3c8dbc !important;
    }

    .pos-pay-terbilang.tampil-terbilang {
        padding: 8px 12px;
        background: #f5f5f5;
        text-align: center;
        font-size: 13px;
        color: #666;
        border-bottom: 1px solid #e0e0e0;
    }

    .pos-sidebar-body {
        padding: 15px;
    }

    .pos-discount-row {
        margin-bottom: 12px;
    }

    .pos-discount-row .radio {
        margin-top: 0;
        margin-bottom: 4px;
    }

    .pos-summary-box {
        border: 2px solid #3c8dbc;
        border-radius: 4px;
        padding: 12px;
        margin-bottom: 0;
        background: #fff;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px 12px;
    }

    .pos-summary-field {
        margin-bottom: 0;
    }

    .pos-summary-field label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #333;
        margin-bottom: 4px;
    }

    .pos-summary-field .form-control {
        text-align: right;
        background: #f9f9f9;
        border: 1px solid #ccc;
        height: 34px;
    }

    .pos-summary-field.pos-total-payable .form-control {
        background: #d4edda !important;
        border: 2px solid #28a745 !important;
        font-weight: bold;
        font-size: 15px;
        color: #155724;
    }

    .pos-summary-payment {
        grid-column: 1;
    }

    .pos-summary-status {
        grid-column: 2;
    }

    .pos-summary-paid,
    .pos-summary-balance,
    .pos-summary-paystatus {
        grid-column: span 1;
    }

    .pos-summary-paystatus .form-control {
        font-weight: bold;
        text-align: center;
    }

    .pos-summary-paystatus .form-control.is-paid {
        background: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }

    .pos-summary-paystatus .form-control.is-partial {
        background: #fff3cd;
        color: #856404;
        border-color: #ffeeba;
    }

    .pos-summary-paystatus .form-control.is-credit {
        background: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }

    .pos-pay-modal-total {
        font-size: 22px;
        font-weight: 700;
        color: #155724;
        margin: 0 0 12px;
    }

    .pos-pay-modal-amount {
        font-size: 28px !important;
        height: 52px !important;
        font-weight: 700;
        text-align: right;
    }
    }

    .pos-summary-payment label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #333;
        margin-bottom: 4px;
    }

    .pos-summary-payment .form-control {
        text-align: left;
        background: #fff;
    }

    .pos-summary-complete {
        grid-column: 1 / -1;
        margin-top: 4px;
    }

    .pos-complete-btn {
        width: 100%;
        padding: 14px 12px;
        font-size: 14px;
        font-weight: 600;
        border-radius: 4px;
        line-height: 1.3;
        white-space: normal;
    }

    .pos-complete-btn i {
        display: block;
        font-size: 18px;
        margin-bottom: 4px;
    }

    .pos-table-footer {
        padding: 10px 12px;
        background: #f5f5f5;
        border: 1px solid #ddd;
        border-top: none;
        text-align: right;
        font-weight: 600;
        color: #555;
    }

    .pos-footer-actions {
        padding: 10px 15px;
        border-top: 1px solid #e0e0e0;
        background: #fafafa;
    }

    .pos-hidden-fields {
        display: none;
    }

    @media (max-width: 991px) {
        .pos-left {
            border-right: none;
            border-bottom: 1px solid #e0e0e0;
        }

        .pos-header-actions {
            justify-content: flex-start;
        }
    }

    .tampil-bayar {
        font-size: 5em;
        text-align: center;
        height: 100px;
    }

    .tampil-terbilang {
        padding: 10px;
        background: #f0f0f0;
    }

    /* Product search only — do not apply to the customer selector */
    #product_selector {
        font-size: 16px !important;
        height: 45px !important;
        padding: 8px 12px !important;
    }

    .pos-header-search .select2-container--default .select2-selection--single {
        height: 45px !important;
        font-size: 16px !important;
        line-height: 45px !important;
        padding: 0 12px !important;
    }

    .pos-header-search .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 45px !important;
        font-size: 16px !important;
        padding-left: 0 !important;
    }

    .pos-header-search .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 45px !important;
        top: 0 !important;
        right: 8px !important;
    }

    .select2-product-dropdown {
        border: 2px solid #3c8dbc !important;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2) !important;
        min-width: 600px !important;
        z-index: 9999 !important;
    }

    .select2-product-dropdown .select2-search--dropdown .select2-search__field {
        height: 45px !important;
        font-size: 18px !important;
        padding: 10px 15px !important;
        border: 2px solid #3c8dbc !important;
        border-radius: 4px !important;
        margin: 10px !important;
        width: calc(100% - 20px) !important;
        outline: none !important;
    }

    .select2-product-dropdown .select2-search--dropdown .select2-search__field:focus {
        border-color: #2e6da4 !important;
        box-shadow: 0 0 8px rgba(60, 141, 188, 0.3) !important;
    }

    .select2-product-dropdown .select2-results {
        max-height: 400px !important;
        padding: 5px 0 !important;
    }

    .select2-product-dropdown .select2-results__option {
        padding: 12px 15px !important;
        font-size: 15px !important;
        line-height: 1.5 !important;
        min-height: 50px !important;
    }

    .select2-product-dropdown .select2-results__option--highlighted[aria-selected] {
        background-color: #3c8dbc !important;
        font-size: 15px !important;
        padding: 12px 15px !important;
    }

    .select2-product-dropdown .select2-results__option[aria-selected=true] {
        background-color: #ddd !important;
    }

    .select2-product-dropdown .select2-results__option .text-muted {
        font-size: 13px !important;
        margin-top: 5px !important;
        display: block !important;
    }

    .select2-product-dropdown .select2-results__option[role=status] {
        padding: 15px !important;
        font-size: 15px !important;
        text-align: center !important;
    }

    .select2-product-dropdown .select2-results__option[aria-disabled=true] {
        padding: 15px !important;
        font-size: 15px !important;
        text-align: center !important;
    }

    .table-penjualan tbody tr:last-child {
        display: none;
    }

    /* Hide DataTables processing overlay to avoid "Processing..." text */
    div.dataTables_processing {
        display: none !important;
    }

    @media(max-width: 768px) {
        .tampil-bayar {
            font-size: 3em;
            height: 70px;
            padding-top: 5px;
        }
    }
    .hiddendatepicker{
       display: none;
 
    }
</style>
@endpush

@section('breadcrumb')
    @parent
    <li class="active">Sales Transactions</li>
@endsection

@section('content')
@php
    $user = auth()->user();
    $posDefaultChannel = in_array($defaultSalesChannel ?? 'direct', ['direct', 'jumia', 'kilimall'], true)
        ? ($defaultSalesChannel ?? 'direct')
        : 'direct';
    $posSelectedChannel = old('salesChannel', $posDefaultChannel);
    if ($posSelectedChannel === '' || !in_array($posSelectedChannel, ['direct', 'jumia', 'kilimall'], true)) {
        $posSelectedChannel = 'direct';
    }
    $posDefaultPayment = $defaultPaymentMode ?? 'Cash';
    $walkIn = $walkIn ?? $memberSelected;
    $posCustomerId = old('id_member', $memberSelected->id_member ?? $walkIn->id_member);
@endphp
<div class="row pos-page">
    <div class="col-lg-12">
        <div class="box">
            <div class="pos-header">
                <form class="form-produk">
                    @csrf
                    <div class="pos-header-top">
                        <div class="pos-header-search">
                            <label for="product_selector">Search Product</label>
                            <input type="hidden" name="id_penjualan" id="id_penjualan" value="{{ $id_penjualan }}">
                            <input type="hidden" name="id_produk" id="id_produk">
                            <select id="product_selector" class="form-control" style="width: 100%;" data-placeholder="Shop code-product or name (e.g. A-12345)"></select>
                        </div>
                        <div class="pos-header-meta">
                            <div class="pos-header-field">
                                <label for="visibleReceiptNo">Receipt</label>
                                <input type="text" id="visibleReceiptNo" class="form-control" name="visibleReceiptNo" value="{{ $penjualan->receiptno ?? '' }}" readonly>
                            </div>
                            <div class="pos-header-field">
                                <label for="saledate">Date</label>
                                <input type="date" id="saledate" class="form-control" name="saledate" value="{{ \Carbon\Carbon::now()->toDateString() }}">
                            </div>
                            <div class="pos-header-field pos-customer-field">
                                <label for="customer_selector">Customer</label>
                                <div class="pos-customer-select-row">
                                    <div class="pos-customer-select-wrap">
                                        <select id="customer_selector" class="form-control"></select>
                                    </div>
                                    <button type="button" class="btn btn-default btn-flat pos-customer-add" id="btn-quick-add-customer" title="Add customer">
                                        <i class="fa fa-user-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="pos-header-actions-row">
                        <div class="pos-header-spacer"></div>
                        <div class="pos-header-actions">
                            <button onclick="tampilQuickAddProduk()" class="btn btn-primary btn-flat" type="button" title="Quick Add New Product">
                                <i class="fa fa-plus"></i> Quick Add
                            </button>
                            @if($user && ($user->hasRole('admin') || $user->hasRole('manager')))
                            <a href="{{ route('transaksi.baru') }}" class="btn btn-primary btn-flat">
                                <i class="fa fa-plus"></i> New Regular Sale
                            </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>

            <div class="row pos-main">
                <div class="col-lg-8 pos-left">
                    <table class="table table-stiped table-bordered table-penjualan">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="8%">Shop</th>
                                <th>Item(s)</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th width="12%">Qty</th>
                                <th>Subtotal</th>
                                <th width="8%"><i class="fa fa-cog"></i></th>
                            </tr>
                        </thead>
                    </table>
                    <div class="pos-table-footer">
                        Total item(s): <span id="pos-total-items">0</span>
                    </div>
                </div>

                <div class="col-lg-4 pos-sidebar">
                    <div class="pos-pay-header tampil-bayar bg-primary">Pay: Ksh 0</div>
                    <div class="pos-pay-terbilang tampil-terbilang">Shillings</div>

                    <div class="pos-sidebar-body">
                        <form action="{{ route('transaksi.simpan') }}" class="form-penjualan" method="post">
                            @csrf
                            <input type="hidden" name="id_penjualan" value="{{ $id_penjualan }}">
                            <input type="hidden" name="total" id="total">
                            <input type="hidden" name="total_item" id="total_item">
                            <input type="hidden" name="bayar" id="bayar">
                            <input type="hidden" name="id_member" id="id_member" value="{{ $posCustomerId }}">
                            <input type="date" id="saledate2" class="hiddendatepicker" name="saledate2">
                            <input type="hidden" name="ReceiptNo" id="ReceiptNo" value="{{ $penjualan->receiptno ?? '' }}">
                            <input type="hidden" name="discount_type" id="discount_type_hidden">
                            <input type="hidden" id="salesChannel" name="salesChannel" value="{{ $posSelectedChannel }}">
                            <input type="hidden" id="default_channel_order_ref" value="">
                            <input type="hidden" id="kembali" name="kembali" value="0">
                            @error('ReceiptNo')
                            <div class="alert alert-danger">{{ $message }}</div>
                            @enderror

                            <div class="row pos-discount-row">
                                <div class="col-xs-6">
                                    <label class="control-label">Discount Type</label>
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="discount_type" id="discount_type_percentage" value="percentage" checked>
                                            Percentage (%)
                                        </label>
                                    </div>
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="discount_type" id="discount_type_fixed" value="fixed">
                                            Fixed Amount
                                        </label>
                                    </div>
                                </div>
                                <div class="col-xs-6">
                                    <div class="form-group">
                                        <label for="diskon" class="control-label">Discount</label>
                                        <input type="number" name="diskon" id="diskon" class="form-control"
                                               value="{{ !empty($memberSelected->id_member) && !$memberSelected->isWalkIn() ? $diskon : 0 }}"
                                               step="0.01" min="0">
                                    </div>
                                </div>
                            </div>

                            <div class="pos-summary-box">
                                <div class="pos-summary-field">
                                    <label for="subtotalBeforeTax">Subtotal</label>
                                    <input type="text" id="subtotalBeforeTax" class="form-control" readonly value="Ksh 0">
                                </div>
                                <div class="pos-summary-field">
                                    <label for="tax">VAT (16%)</label>
                                    <input type="text" id="tax" class="form-control" readonly value="Ksh 0">
                                </div>
                                <div class="pos-summary-field">
                                    <label for="discountDisplay">Discount</label>
                                    <input type="text" id="discountDisplay" class="form-control" readonly value="Ksh 0">
                                </div>
                                <div class="pos-summary-field pos-total-payable">
                                    <label for="bayarrp">Total Payable</label>
                                    <input type="text" id="bayarrp" class="form-control" readonly value="Ksh 0">
                                </div>
                                <div class="pos-summary-complete">
                                    <button type="button" class="btn btn-success btn-flat pos-complete-btn btn-simpan">
                                        <i class="fa fa-check-circle"></i> Complete &amp; Save Transaction
                                    </button>
                                </div>
                            </div>

                            <input type="hidden" id="diterima" name="diterima" value="{{ $penjualan->diterima ?? 0 }}">
                            <input type="hidden" id="payment_status" name="payment_status" value="paid">
                            <input type="hidden" id="paymentMode" name="paymentMode" value="{{ old('paymentMode', $posDefaultPayment) }}">
                            <input type="hidden" id="payment_reference" name="payment_reference" value="">
                            <input type="hidden" id="split_cash" name="split_cash" value="0">
                            <input type="hidden" id="split_mpesa" name="split_mpesa" value="0">
                            <input type="hidden" id="split_card" name="split_card" value="0">

                            <div class="modal fade" id="modal-amount-received" tabindex="-1" role="dialog" data-backdrop="static">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-primary">
                                            <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:1;"><span>&times;</span></button>
                                            <h4 class="modal-title"><i class="fa fa-money"></i> Amount Received</h4>
                                        </div>
                                        <div class="modal-body">
                                            <p class="text-muted" style="margin-bottom:6px;">
                                                Customer: <strong id="pay_modal_customer">Walk-in Customer</strong>
                                            </p>
                                            <p class="pos-pay-modal-total">Total Payable: <span id="pay_modal_total">Ksh 0</span></p>

                                            <div class="form-group">
                                                <label for="diterima_modal">Amount Received</label>
                                                <input type="number" id="diterima_modal" class="form-control pos-pay-modal-amount" min="0" step="0.01" autocomplete="off">
                                            </div>
                                            <div class="row">
                                                <div class="col-xs-6">
                                                    <div class="form-group">
                                                        <label>Balance / Change</label>
                                                        <input type="text" id="balance_display" class="form-control" readonly value="Ksh 0">
                                                    </div>
                                                </div>
                                                <div class="col-xs-6">
                                                    <div class="form-group pos-summary-paystatus">
                                                        <label>Payment Status</label>
                                                        <input type="text" id="payment_status_label" class="form-control" readonly value="PAID">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="paymentMode_modal">Payment Mode</label>
                                                <select id="paymentMode_modal" class="form-control">
                                                    <option value="Cash" {{ old('paymentMode', $posDefaultPayment) === 'Cash' ? 'selected' : '' }}>Cash</option>
                                                    <option value="Mpesa" {{ old('paymentMode', $posDefaultPayment) === 'Mpesa' ? 'selected' : '' }}>Mpesa</option>
                                                    <option value="Card" {{ old('paymentMode', $posDefaultPayment) === 'Card' ? 'selected' : '' }}>Card</option>
                                                    <option value="Split" {{ old('paymentMode', $posDefaultPayment) === 'Split' ? 'selected' : '' }}>Split (Cash/Mpesa/Card)</option>
                                                </select>
                                            </div>
                                            <div id="paymentReferenceWrap" class="form-group" style="display:none;">
                                                <label for="payment_reference_modal">M-Pesa / Payment Reference</label>
                                                <input type="text" id="payment_reference_modal" class="form-control" maxlength="120" placeholder="Optional reference">
                                            </div>
                                            <div id="splitPaymentWrap" style="display:none;">
                                                <div class="row">
                                                    <div class="col-xs-4">
                                                        <div class="form-group">
                                                            <label for="split_cash_modal">Cash</label>
                                                            <input type="number" id="split_cash_modal" class="form-control split-payment-input" value="0" step="0.01" min="0" autocomplete="off">
                                                        </div>
                                                    </div>
                                                    <div class="col-xs-4">
                                                        <div class="form-group">
                                                            <label for="split_mpesa_modal">Mpesa</label>
                                                            <input type="number" id="split_mpesa_modal" class="form-control split-payment-input" value="0" step="0.01" min="0" autocomplete="off">
                                                        </div>
                                                    </div>
                                                    <div class="col-xs-4">
                                                        <div class="form-group">
                                                            <label for="split_card_modal">Card</label>
                                                            <input type="number" id="split_card_modal" class="form-control split-payment-input" value="0" step="0.01" min="0" autocomplete="off">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-default btn-flat" data-dismiss="modal">Cancel</button>
                                            <button type="button" class="btn btn-success btn-flat" id="btn-confirm-payment">
                                                <i class="fa fa-check"></i> Confirm Payment &amp; Save
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="pos-footer-actions">
                <button type="button" class="btn btn-info btn-sm btn-flat btn-unsuspend"><i class="fa fa-play"></i> Resume Suspended Sale</button>
                <button type="button" class="btn btn-warning btn-sm btn-flat btn-suspend"><i class="fa fa-save"></i> Suspend Sale</button>
                <button type="button" class="btn btn-primary btn-sm btn-flat" data-toggle="modal" data-target="#modal-reprint-receipt" id="btn-open-reprint-receipt">
                    <i class="fa fa-print"></i> Reprint Sale Receipt
                </button>
            </div>
        </div>
    </div>
</div>

@includeIf('penjualan_detail.produk')
@includeIf('penjualan_detail.member')
@includeIf('penjualan_detail.suspended')
@includeIf('penjualan_detail.quick_add')

<div class="modal fade" id="modal-quick-customer" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-user-plus"></i> Add Customer</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="qc_nama">Name</label>
                    <input type="text" id="qc_nama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="qc_telepon">Phone</label>
                    <input type="text" id="qc_telepon" class="form-control">
                </div>
                <div class="form-group">
                    <label for="qc_email">Email</label>
                    <input type="email" id="qc_email" class="form-control">
                </div>
                <div class="form-group">
                    <label for="qc_alamat">Address</label>
                    <textarea id="qc_alamat" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btn-save-quick-customer"><i class="fa fa-save"></i> Save &amp; Select</button>
            </div>
        </div>
    </div>
</div>

<!-- Agreed sale price (when product has min/max selling price) -->
<div class="modal fade" id="modal-agreed-price" tabindex="-1" role="dialog" aria-labelledby="modalAgreedPriceLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalAgreedPriceLabel"><i class="fa fa-tag"></i> Agreed sale price</h4>
            </div>
            <div class="modal-body">
                <p class="text-muted" id="agreed_price_product_label" style="margin-bottom: 8px; font-weight: bold;"></p>
                <p class="text-muted" id="agreed_price_hint" style="margin-bottom: 10px; font-size: 13px;"></p>
                <label for="agreed_price_input">Price for this line (Ksh)</label>
                <input type="text" class="form-control input-lg" id="agreed_price_input" inputmode="decimal" placeholder="e.g. 1500.00" autocomplete="off">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btn-agreed-price-confirm"><i class="fa fa-check"></i> Add to cart</button>
            </div>
        </div>
    </div>
</div>

<!-- Jumia / Kilimall line reference -->
<div class="modal fade" id="modal-channel-ref" tabindex="-1" role="dialog" aria-labelledby="modalChannelRefLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalChannelRefLabel"><i class="fa fa-barcode"></i> Marketplace order reference</h4>
            </div>
            <div class="modal-body">
                <p class="text-muted" id="modal-channel-ref-help" style="margin-bottom: 10px;">Enter the marketplace order reference (as shown on the order).</p>
                <input type="text" class="form-control" id="channel_ref_input" maxlength="128" placeholder="Order reference" autocomplete="off">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal" id="btn-channel-ref-cancel">Cancel</button>
                <button type="button" class="btn btn-primary" id="btn-channel-ref-confirm"><i class="fa fa-check" id="btn-channel-ref-confirm-icon"></i> <span id="btn-channel-ref-confirm-label">Continue</span></button>
            </div>
        </div>
    </div>
</div>

<!-- Reprint Receipt Modal -->
<div class="modal fade" id="modal-reprint-receipt" tabindex="-1" role="dialog" aria-labelledby="modalReprintReceiptLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="modalReprintReceiptLabel"><i class="fa fa-print"></i> Reprint Sale Receipt</h4>
      </div>
      <div class="modal-body">
        <div class="alert alert-info" style="margin-bottom:10px;">
            Search receipts and choose which one to print again.
        </div>
        <div class="row">
            <div class="col-sm-4">
                <input type="text" id="reprint-search" class="form-control" placeholder="Search by receipt number, date, or cashier">
            </div>
            <div class="col-sm-2">
                <input type="date" id="reprint-from-date" class="form-control">
            </div>
            <div class="col-sm-2">
                <input type="date" id="reprint-to-date" class="form-control">
            </div>
            <div class="col-sm-2">
                <select id="reprint-branch" class="form-control">
                    <option value="all">All branches</option>
                </select>
            </div>
            <div class="col-sm-2 text-right">
                <button type="button" class="btn btn-default btn-flat" id="btn-reprint-search">
                    <i class="fa fa-search"></i> Search
                </button>
            </div>
        </div>
        <div style="margin-top:12px;">
            <div id="reprint-loading" class="text-center text-muted" style="display:none; padding:10px 0;">
                <i class="fa fa-spinner fa-spin"></i> Loading receipts...
            </div>
            <div id="reprint-empty" class="alert alert-warning" style="display:none;">
                No receipts found.
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-condensed">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Receipt No</th>
                            <th>Cashier</th>
                            <th>Branch</th>
                            <th class="text-right">Total</th>
                            <th width="120">Action</th>
                        </tr>
                    </thead>
                    <tbody id="reprint-tbody">
                        <tr><td colspan="6" class="text-center text-muted">Click search to load receipts.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="clearfix">
                <div class="pull-left text-muted" id="reprint-page-info" style="padding-top:6px;">&nbsp;</div>
                <div class="btn-group pull-right">
                    <button type="button" class="btn btn-default btn-flat btn-sm" id="reprint-prev-page">
                        <i class="fa fa-angle-left"></i> Prev
                    </button>
                    <button type="button" class="btn btn-default btn-flat btn-sm" id="reprint-next-page">
                        Next <i class="fa fa-angle-right"></i>
                    </button>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    let table, table2;
    let discountType = 'percentage'; // Default discount type
    const productSelector = $('#product_selector');
    let lastProductSearchTerm = '';
    /** When set, sent as agreed_price on the next add-to-cart POST (cleared after send). */
    let pendingAgreedPriceForLine = null;

    function parseMoneyInput(raw) {
        if (raw == null) {
            return NaN;
        }
        const s = String(raw).replace(/,/g, '').replace(/\s/g, '').trim();
        if (s === '') {
            return NaN;
        }
        return parseFloat(s);
    }

    /** True if min or max is a usable number (handles null, '', JSON strings, decimals from API). */
    function sellingPriceBoundIsSet(v) {
        if (v === undefined || v === null) {
            return false;
        }
        if (typeof v === 'string') {
            const t = v.trim();
            if (t === '' || t.toLowerCase() === 'null') {
                return false;
            }
        }
        const n = parseFloat(String(v).replace(/,/g, ''));
        return !Number.isNaN(n);
    }

    function productHasSellingBounds(item) {
        if (!item) {
            return false;
        }
        return sellingPriceBoundIsSet(item.min_selling_price) || sellingPriceBoundIsSet(item.max_selling_price);
    }

    function openAgreedPriceModal(item, onConfirm) {
        const listPrice = parseFloat(item.price_per_pack || item.harga_jual || 0) || 0;
        const labelText = (item.text || '').replace(/-/g, '');
        $('#agreed_price_product_label').text(labelText);
        let hint = '';
        const minV = sellingPriceBoundIsSet(item.min_selling_price)
            ? parseFloat(String(item.min_selling_price).replace(/,/g, ''))
            : null;
        const maxV = sellingPriceBoundIsSet(item.max_selling_price)
            ? parseFloat(String(item.max_selling_price).replace(/,/g, ''))
            : null;
        if (minV != null && !isNaN(minV)) {
            hint += 'Minimum: ' + formatCurrency(minV) + '. ';
        }
        if (maxV != null && !isNaN(maxV)) {
            hint += 'Maximum: ' + formatCurrency(maxV) + '.';
        }
        $('#agreed_price_hint').text(hint.trim() || 'Enter the price agreed with the customer for this line.');
        const $modal = $('#modal-agreed-price');
        $modal.data('priceMin', (minV != null && !isNaN(minV)) ? minV : null);
        $modal.data('priceMax', (maxV != null && !isNaN(maxV)) ? maxV : null);

        // Suggested starting value: list price, clamped into [min,max] so the field is never "stuck" by browser validation
        let suggested = listPrice;
        if (suggested > 0) {
            if (minV != null && !isNaN(minV) && suggested < minV) {
                suggested = minV;
            }
            if (maxV != null && !isNaN(maxV) && suggested > maxV) {
                suggested = maxV;
            }
        } else if (minV != null && !isNaN(minV)) {
            suggested = minV;
        } else {
            suggested = NaN;
        }

        const $inp = $('#agreed_price_input');
        $inp.val(!isNaN(suggested) && suggested > 0 ? Number(suggested).toFixed(2) : '');
        $modal.data('onConfirm', onConfirm);
        $modal.modal('show');
        setTimeout(function () {
            $inp.trigger('focus');
            if ($inp[0] && $inp[0].select) {
                $inp[0].select();
            }
        }, 400);
    }

    $(document).on('click', '#btn-agreed-price-confirm', function () {
        const raw = $('#agreed_price_input').val();
        const val = parseMoneyInput(raw);
        if (isNaN(val) || val <= 0) {
            alert('Enter a valid price.');
            $('#agreed_price_input').focus();
            return;
        }
        const $modal = $('#modal-agreed-price');
        const minA = $modal.data('priceMin');
        const maxA = $modal.data('priceMax');
        if (minA != null && typeof minA === 'number' && !isNaN(minA) && val < minA) {
            alert('Price is below the minimum allowed for this product.');
            return;
        }
        if (maxA != null && typeof maxA === 'number' && !isNaN(maxA) && val > maxA) {
            alert('Price is above the maximum allowed for this product.');
            return;
        }
        const cb = $modal.data('onConfirm');
        $modal.modal('hide');
        if (typeof cb === 'function') {
            cb(val);
        }
    });

    // Function to play beep sound when product is added
    function playBeepSound() {
        try {
            // Create audio context
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            
            // Create oscillator for beep sound
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            // Connect oscillator to gain node and gain node to destination
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            // Set beep properties (frequency: 800Hz, duration: 100ms)
            oscillator.frequency.value = 800;
            oscillator.type = 'sine';
            
            // Set volume (gain)
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
            
            // Play beep
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.1);
        } catch (e) {
            // Fallback: Use HTML5 Audio if Web Audio API is not supported
            console.log('Web Audio API not supported, using fallback');
            // You can add a fallback audio file here if needed
        }
    }

    // Currency formatting function
    function formatCurrency(amount) {
        if (!amount || amount === 0) return '0.00';
        return 'Ksh ' + parseFloat(amount).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // Add prescription items to cart when opening POS with ?prescription= (e.g. dispense redirect)
    function addPrescriptionToCart(prescriptionId, onDone) {
        if (!prescriptionId) return;
        $.get('{{ url('prescription') }}/' + prescriptionId)
            .done(function(response) {
                if (response.items && response.items.length > 0) {
                    let addedCount = 0;
                    const totalQty = response.items.reduce(function(sum, itm) { return sum + itm.quantity; }, 0);
                    if (totalQty === 0) {
                        if (typeof onDone === 'function') onDone(response, 0);
                    } else {
                        response.items.forEach(function(item, index) {
                            if (item.product) {
                                setTimeout(function() {
                                    $('#id_produk').val(item.product.id_produk);
                                    $('#kode_produk').val(item.product.kode_produk || item.product.item_code);
                                    for (let i = 0; i < item.quantity; i++) {
                                        setTimeout(function() {
                                            tambahProduk();
                                            addedCount++;
                                            if (addedCount === totalQty && typeof onDone === 'function') {
                                                setTimeout(function() {
                                                    onDone(response, addedCount);
                                                }, 500);
                                            }
                                        }, i * 200);
                                    }
                                }, index * 100);
                            }
                        });
                    }
                } else if (typeof onDone === 'function') {
                    onDone(response, 0);
                }
            })
            .fail(function() {
                if (typeof onDone === 'function') onDone(null, 0);
            });
    }

    // Load prescription items if prescription ID is in URL
    function loadPrescriptionItems() {
        const urlParams = new URLSearchParams(window.location.search);
        const prescriptionId = urlParams.get('prescription');
        if (prescriptionId) {
            setTimeout(function() {
                addPrescriptionToCart(prescriptionId, function(response, addedCount) {
                    if (response) {
                        alert('Prescription items have been added to the cart!\nRx: ' + (response.rx_number || '') + '\nItems: ' + addedCount);
                    }
                });
            }, 1000);
        }
    }

    $(function () {
        // Load prescription items on page load
        loadPrescriptionItems();

        $('body').addClass('sidebar-collapse');

        // Initialize discountType from the checked radio button
        discountType = $('input[name="discount_type"]:checked').val() || 'percentage';

        // Track if the sale has been saved
        let saleSaved = false;
        let saleSubmitting = false;
        const walkInCustomer = {
            id: {{ (int) ($walkIn->id_member ?? 0) }},
            nama: @json($walkIn->nama ?? 'Walk-in Customer'),
            telepon: @json($walkIn->telepon ?? ''),
            is_walk_in: true,
            allow_credit: {{ $walkIn->allowsCredit() ? 'true' : 'false' }},
            outstanding: 0
        };
        let selectedCustomer = {
            id: {{ (int) $posCustomerId }},
            nama: @json($memberSelected->nama ?? 'Walk-in Customer'),
            telepon: @json($memberSelected->telepon ?? ''),
            is_walk_in: {{ $memberSelected->isWalkIn() ? 'true' : 'false' }},
            allow_credit: {{ $memberSelected->allowsCredit() ? 'true' : 'false' }},
            outstanding: 0
        };

        window.isWalkInSelected = function() {
            return !!(selectedCustomer && (selectedCustomer.is_walk_in || parseInt(selectedCustomer.id, 10) === walkInCustomer.id));
        };

        window.paymentStatusLabel = function(status) {
            if (status === 'partial') return 'PARTIALLY PAID';
            if (status === 'credit') return 'CREDIT / UNPAID';
            return 'PAID';
        };

        window.applyCustomerSelection = function(customer) {
            selectedCustomer = customer;
            window.selectedCustomer = customer;
            $('#id_member').val(customer.id);
            if (isWalkInSelected() && !customer.allow_credit) {
                $('#diterima').data('userTouched', false);
            }
            loadForm($('#diskon').val());
        }

        function initCustomerSelector() {
            const $sel = $('#customer_selector');
            if (!$sel.length || typeof $sel.select2 !== 'function') {
                return;
            }
            $sel.select2({
                width: '100%',
                placeholder: 'Search customer',
                allowClear: false,
                dropdownParent: $('body'),
                dropdownCssClass: 'select2-customer-dropdown',
                ajax: {
                    url: '{{ route('customers.search') }}',
                    dataType: 'json',
                    delay: 200,
                    data: function (params) {
                        return { q: params.term || '' };
                    },
                    processResults: function (data) {
                        return { results: data.results || [] };
                    }
                }
            });
            const option = new Option(selectedCustomer.nama, selectedCustomer.id, true, true);
            $sel.append(option).trigger('change.select2');
            $sel.on('select2:select', function (e) {
                const d = e.params.data;
                window.applyCustomerSelection({
                    id: d.id,
                    nama: d.nama || d.text,
                    telepon: d.telepon || '',
                    is_walk_in: !!d.is_walk_in,
                    allow_credit: !!d.allow_credit,
                    outstanding: d.outstanding || 0
                });
            });
        }

        initCustomerSelector();
        window.applyCustomerSelection(selectedCustomer);

        $('#btn-quick-add-customer').on('click', function () {
            $('#qc_nama, #qc_telepon, #qc_email, #qc_alamat').val('');
            $('#modal-quick-customer').modal('show');
        });

        $('#btn-save-quick-customer').on('click', function () {
            const nama = $.trim($('#qc_nama').val());
            if (!nama) {
                alert('Customer name is required.');
                $('#qc_nama').focus();
                return;
            }
            $.post('{{ route('customers.quick-store') }}', {
                _token: $('meta[name="csrf-token"]').attr('content'),
                nama: nama,
                telepon: $('#qc_telepon').val(),
                email: $('#qc_email').val(),
                alamat: $('#qc_alamat').val()
            }).done(function (res) {
                const c = res.customer;
                window.applyCustomerSelection({
                    id: c.id_member || c.id,
                    nama: c.nama,
                    telepon: c.telepon,
                    is_walk_in: false,
                    allow_credit: !!c.allow_credit,
                    outstanding: c.outstanding || 0
                });
                const option = new Option(c.nama, c.id_member || c.id, true, true);
                $('#customer_selector').append(option).trigger('change.select2');
                $('#modal-quick-customer').modal('hide');
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && (xhr.responseJSON.message || (xhr.responseJSON.errors && xhr.responseJSON.errors.nama && xhr.responseJSON.errors.nama[0]))) || 'Unable to save customer';
                alert(msg);
            });
        });

        // Cleanup incomplete sale when navigating away (beforeunload)
        $(window).on('beforeunload', function() {
            // Only cleanup if sale hasn't been saved and there are no items
            if (!saleSaved) {
                let originalTotal = parseFloat($('.total').text().replace(/[^0-9.-]+/g, '')) || 0;
                
                // If there are no items (total is 0), cleanup the incomplete sale
                if (originalTotal === 0 || originalTotal <= 0) {
                    // Use navigator.sendBeacon for reliable cleanup on page unload
                    let formData = new FormData();
                    formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
                    
                    navigator.sendBeacon('{{ route("transaksi.cleanup") }}', formData);
                }
            }
        });

        // Also cleanup when clicking links or navigating away via browser back button
        $(document).on('click', 'a[href]:not([href^="#"])', function(e) {
            if (!saleSaved) {
                let originalTotal = parseFloat($('.total').text().replace(/[^0-9.-]+/g, '')) || 0;
                
                if (originalTotal === 0 || originalTotal <= 0) {
                    // Cleanup before navigating
                    $.ajax({
                        url: '{{ route("transaksi.cleanup") }}',
                        method: 'POST',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        async: false // Synchronous to ensure cleanup completes before navigation
                    });
                }
            }
        });

        table = $('.table-penjualan').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: '{{ route('transaksi.data', $id_penjualan) }}',
            },
            columns: [
                {data: 'DT_RowIndex', searchable: false, sortable: false},
                {data: 'shop'},
                {data: 'items'},
                {data: 'harga_jual'},
                {data: 'stok'},
                {data: 'jumlah'},
                {data: 'subtotal'},
                {data: 'aksi', searchable: false, sortable: false},
            ],
            dom: 'Brt',
            bSort: false,
            paginate: false
        })
        .on('draw.dt', function () {
            loadForm($('#diskon').val());
        });
        table2 = $('.table-produk').DataTable();

        initProductSelector();

        const $salesChannelInit = $('#salesChannel');
        $salesChannelInit.data('prevChannel', $salesChannelInit.val());
        $salesChannelInit.on('focus', function () {
            $(this).data('prevChannel', $(this).val());
        });
        $salesChannelInit.on('change', function () {
            const ch = $(this).val();
            const prev = $(this).data('prevChannel') || 'direct';
            if (ch === 'jumia' || ch === 'kilimall') {
                if (prev === 'direct') {
                    openChannelRefModal('switch');
                }
            } else {
                $('#default_channel_order_ref').val('');
            }
        });

        // Add event listener for discount type change
        $('input[name="discount_type"]').on('change', function() {
            discountType = $(this).val();
            // Update the hidden field for form submission
            $('#discount_type_hidden').val(discountType);
            // Recalculate the form with current discount value
            loadForm($('#diskon').val());
        });
        
        // Initialize discount type hidden field
        $('#discount_type_hidden').val($('input[name="discount_type"]:checked').val() || 'percentage');

        // Add event listener for discount value change
        $('#diskon').on('input', function() {
            if ($(this).val() == "") {
                $(this).val(0).select();
            }
            
            // Just recalculate the form with the new discount value
            // The discount is applied at the sale level, not item level
            loadForm($(this).val());
        });

        let diterimaLoadTimer = null;
        $(document).on('input', '#diterima_modal', function () {
            $('#diterima').data('userTouched', true).val($(this).val());
            copyPayModalToForm();
            syncPaymentStatusFromAmount();
            if (diterimaLoadTimer) {
                clearTimeout(diterimaLoadTimer);
            }
            diterimaLoadTimer = setTimeout(function () {
                loadForm($('#diskon').val());
            }, 200);
        });

        // Debounced quantity update to prevent rapid flicker and repeated recalcs
        let quantityTimers = {};
        $(document).off('input.quantity').on('input.quantity', '.quantity', function () {
            const $input = $(this);
            const id = $input.data('id');
            const maxStock = parseInt($input.data('stock')) || 0;
            const productName = $input.data('product') || 'Product';
            let jumlah = parseInt($input.val());
            const originalValue = $input.data('original-value') || jumlah || 1;

            // Lightweight local clamp to reduce UI jitter while typing
            if (isNaN(jumlah) || jumlah < 1) jumlah = 1;
            if (jumlah > 10000) jumlah = 10000;
            if (maxStock > 0 && jumlah > maxStock) jumlah = maxStock;
            if (parseInt($input.val()) !== jumlah) $input.val(jumlah);

            // Update totals immediately based on current UI
            loadForm($('#diskon').val());

            // Debounce server update
            if (quantityTimers[id]) clearTimeout(quantityTimers[id]);
            quantityTimers[id] = setTimeout(function () {
                // Disable input during request to avoid race
                // (keep enabled so cashier can continue typing quickly)
                $.post(`{{ url('/transaksi') }}/${id}`, {
                        '_token': $('[name=csrf-token]').attr('content'),
                        '_method': 'put',
                        'jumlah': jumlah
                    })
                    .done(() => {
                        $input.data('original-value', jumlah);
                        // Reload table once (hidden processing), totals already updated
                        table.ajax.reload();
                    })
                    .fail(errors => {
                        // Revert to last known good value
                        $input.val(originalValue);
                        let errorMessage = 'Unable to save data';
                        if (errors.responseJSON && errors.responseJSON.message) {
                            errorMessage = errors.responseJSON.message;
                        }
                        alert(errorMessage);
                        table.ajax.reload(() => loadForm($('#diskon').val()));
                    })
            }, 400); // 400ms debounce
        });

        $('.btn-simpan').on('click', function(e) {
            e.preventDefault();
            if (!validateForm(true)) {
                return;
            }
            openAmountReceivedModal();
        });

        $('#btn-confirm-payment').on('click', function () {
            copyPayModalToForm();
            if (!validateForm()) {
                return;
            }
            $('#modal-amount-received').modal('hide');
            $('.form-penjualan').submit();
        });

        $('#diterima_modal').on('keydown', function (e) {
            if (e.key === 'Enter' || e.which === 13) {
                e.preventDefault();
                $('#btn-confirm-payment').click();
            }
        });

        $('#modal-amount-received').on('shown.bs.modal', function () {
            const field = document.getElementById('diterima_modal');
            if (field) {
                field.focus();
                field.select();
            }
        });

        // Resume suspended sale button handler
        $('.btn-unsuspend').on('click', function(e) {
            e.preventDefault();
            tampilSuspended();
        });

        // Suspend sale button handler
        $('.btn-suspend').on('click', function(e) {
            e.preventDefault();
            
            // Validate form but skip payment mode requirement for suspend
            if (!validateForm(true)) {
                return false;
            }

            if (!confirm('Suspend this sale? The sale will be saved and you can continue it later from Suspended Sales. A new sale will be prepared.')) {
                return false;
            }

            // Serialize form data
            let formData = $('.form-penjualan').serialize();
            
            $.ajax({
                url: '{{ route("transaksi.suspend") }}',
                method: 'POST',
                data: formData,
                success: function(response) {
                    alert(response.message || 'Sale suspended successfully.');
                    // Clear current session and start a new sale
                    window.location.href = '{{ route("transaksi.baru") }}';
                },
                error: function(xhr) {
                    let errorMessage = 'Unable to suspend sale';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        errorMessage = xhr.responseJSON.errors[Object.keys(xhr.responseJSON.errors)[0]][0];
                    }
                    alert(errorMessage);
                    return;
                }
            });
        });

        // Update form submit handler to mark sale as saved and validate
        $('.form-penjualan').off('submit').on('submit', function(e) {
            e.preventDefault();
            if (saleSubmitting) {
                return false;
            }
            copyPayModalToForm();
            
            // Validate before submitting
            if (!validateForm()) {
                return false;
            }
            saleSubmitting = true;
            $('.btn-simpan').prop('disabled', true);
            
            // Get form data and log payment mode
            var formData = $(this).serialize();
            console.log('Sales channel:', $('#salesChannel').val(), 'Payment mode:', $('#paymentMode').val());
            console.log('Form data being sent:', formData);
            
            $.ajax({
                url: $(this).attr('action'),
                method: 'post',
                data: formData,
                success: function(response) {
                    saleSaved = true; // Mark as saved to prevent cleanup
                    // Print receipt
                    let printWindow = window.open('{{ route("transaksi.nota_kecil") }}', 'Print Receipt', 'height=500,width=450');
                    printWindow.print();
                    
                    // Clear the form and reset the page after printing
                    setTimeout(function() {
                        printWindow.close();
                        window.location.href = '{{ route("transaksi.baru") }}';
                    }, 1000);
                },
                error: function(xhr) {
                    let errorMessage = 'Unable to save data';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        errorMessage = xhr.responseJSON.errors[Object.keys(xhr.responseJSON.errors)[0]][0];
                    }
                    alert(errorMessage);
                    saleSubmitting = false;
                    $('.btn-simpan').prop('disabled', false);
                    return;
                }
            });
        });

        // Reprint receipt modal
        const reprintListUrl = '{{ route("penjualan.reprint.receipts") }}';
        const reprintTbody = $('#reprint-tbody');
        const reprintLoading = $('#reprint-loading');
        const reprintEmpty = $('#reprint-empty');
        const reprintBranch = $('#reprint-branch');
        const reprintFromDate = $('#reprint-from-date');
        const reprintToDate = $('#reprint-to-date');
        const reprintPageInfo = $('#reprint-page-info');
        const reprintPrevPage = $('#reprint-prev-page');
        const reprintNextPage = $('#reprint-next-page');
        let reprintCurrentPage = 1;
        let reprintLastPage = 1;
        let reprintBranchLoaded = false;
        const isAdminLike = @json(auth()->user() && (auth()->user()->hasRole('admin') || auth()->user()->isSuperAdmin()));

        function loadReprintReceipts(page = 1) {
            const q = ($('#reprint-search').val() || '').trim();
            const fromDate = (reprintFromDate.val() || '').trim();
            const toDate = (reprintToDate.val() || '').trim();
            const branchId = (reprintBranch.val() || 'all').trim();
            reprintLoading.show();
            reprintEmpty.hide();
            reprintTbody.html('<tr><td colspan="6" class="text-center text-muted">Loading...</td></tr>');
            reprintPrevPage.prop('disabled', true);
            reprintNextPage.prop('disabled', true);

            $.get(reprintListUrl, {
                q: q,
                from_date: fromDate,
                to_date: toDate,
                branch_id: branchId,
                page: page,
                per_page: 20
            })
                .done(function(response) {
                    const rows = (response && response.receipts) ? response.receipts : [];
                    const pagination = (response && response.pagination) ? response.pagination : null;
                    if (pagination) {
                        reprintCurrentPage = pagination.current_page || 1;
                        reprintLastPage = pagination.last_page || 1;
                        reprintPageInfo.text(`Page ${reprintCurrentPage} of ${reprintLastPage} • ${pagination.total || 0} receipt(s)`);
                        reprintPrevPage.prop('disabled', reprintCurrentPage <= 1);
                        reprintNextPage.prop('disabled', reprintCurrentPage >= reprintLastPage);
                    } else {
                        reprintPageInfo.text('');
                    }

                    if (isAdminLike && !reprintBranchLoaded && response && Array.isArray(response.branches)) {
                        const opts = ['<option value="all">All branches</option>'];
                        response.branches.forEach(function(b) {
                            const label = `${b.name}${b.code ? ' (' + b.code + ')' : ''}`;
                            opts.push(`<option value="${b.id}">${label}</option>`);
                        });
                        reprintBranch.html(opts.join(''));
                        reprintBranchLoaded = true;
                    }

                    if (!rows.length) {
                        reprintTbody.html('');
                        reprintEmpty.show();
                        return;
                    }

                    const html = rows.map(function(r) {
                        return `
                            <tr>
                                <td>${r.date || '-'}</td>
                                <td><span class="label label-info">${r.receiptno || '-'}</span></td>
                                <td>${r.cashier || 'N/A'}</td>
                                <td>${r.branch || 'N/A'}</td>
                                <td class="text-right">Ksh ${Number(r.total || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                <td>
                                    <button type="button" class="btn btn-primary btn-xs btn-flat btn-reprint-one" data-url="${r.reprint_url}">
                                        <i class="fa fa-print"></i> Reprint
                                    </button>
                                </td>
                            </tr>
                        `;
                    }).join('');

                    reprintTbody.html(html);
                })
                .fail(function() {
                    reprintTbody.html('<tr><td colspan="6" class="text-center text-danger">Unable to load receipts.</td></tr>');
                })
                .always(function() {
                    reprintLoading.hide();
                });
        }

        $('#btn-open-reprint-receipt').on('click', function() {
            reprintCurrentPage = 1;
            if (!isAdminLike) {
                reprintBranch.closest('.col-sm-2').hide();
            }
            loadReprintReceipts(1);
        });

        $('#btn-reprint-search').on('click', function() {
            reprintCurrentPage = 1;
            loadReprintReceipts(1);
        });

        $('#reprint-search').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                reprintCurrentPage = 1;
                loadReprintReceipts(1);
            }
        });

        reprintBranch.on('change', function() {
            reprintCurrentPage = 1;
            loadReprintReceipts(1);
        });

        reprintFromDate.on('change', function() {
            reprintCurrentPage = 1;
            loadReprintReceipts(1);
        });

        reprintToDate.on('change', function() {
            reprintCurrentPage = 1;
            loadReprintReceipts(1);
        });

        reprintPrevPage.on('click', function() {
            if (reprintCurrentPage > 1) {
                loadReprintReceipts(reprintCurrentPage - 1);
            }
        });

        reprintNextPage.on('click', function() {
            if (reprintCurrentPage < reprintLastPage) {
                loadReprintReceipts(reprintCurrentPage + 1);
            }
        });

        $(document).on('click', '.btn-reprint-one', function() {
            const url = $(this).data('url');
            if (!url) return;
            const w = window.open(url, 'Reprint Receipt', 'height=650,width=480');
            if (w) {
                w.focus();
                setTimeout(function() {
                    w.print();
                }, 500);
            }
        });
    });

    function getCurrentProductSearchTerm() {
        const openSearch = $('.select2-container--open .select2-search__field');
        if (openSearch.length) {
            return (openSearch.val() || '').trim();
        }
        return (lastProductSearchTerm || '').trim();
    }

    function tampilQuickAddProduk(prefillName = '') {
        const productName = (typeof prefillName === 'string' && prefillName.trim() !== '')
            ? prefillName.trim()
            : getCurrentProductSearchTerm();
        // Prefill item code from current product code field, if any
        const currentCode = $('#kode_produk').val() || '';
        $('#quick_item_code').val(currentCode);
        $('#quick_nama_produk').val(productName);
        $('#quick_harga_jual').val('');
        $('#quickadd-error').addClass('hide').text('');
        $('#modal-quick-produk').modal('show');
        $('#quick_nama_produk').focus().trigger('select');
    }

    function hideProduk() {
        $('#modal-produk').modal('hide');
    }

    function pilihProduk(id, kode) {
        $('#id_produk').val(id);
        $('#kode_produk').val(kode);
        hideProduk();
        tambahProduk();
    }

    let channelRefModalMode = 'addline';
    let channelRefModalConfirmed = false;

    function openChannelRefModal(mode) {
        channelRefModalMode = mode;
        channelRefModalConfirmed = false;
        const ch = $('#salesChannel').val();
        const def = ($('#default_channel_order_ref').val() || '').trim();
        $('#channel_ref_input').val(def);
        const label = ch === 'jumia' ? 'Jumia' : 'Kilimall';
        if (mode === 'switch') {
            $('#modal-channel-ref-help').text('Enter the ' + label + ' order reference. It will be applied to every line already in the cart without a reference, and to new items you add until you change sales channel.');
            $('#btn-channel-ref-confirm-label').text('Apply');
            $('#btn-channel-ref-confirm-icon').removeClass('fa-cart-plus').addClass('fa-check');
        } else {
            $('#modal-channel-ref-help').text('Enter the ' + label + ' order reference for this product (as on the marketplace order).');
            $('#btn-channel-ref-confirm-label').text('Add to cart');
            $('#btn-channel-ref-confirm-icon').removeClass('fa-check').addClass('fa-cart-plus');
        }
        $('#modal-channel-ref').modal('show');
    }

    function tambahProduk(agreedPrice) {
        if (arguments.length >= 1 && agreedPrice !== undefined && agreedPrice !== null) {
            pendingAgreedPriceForLine = agreedPrice;
        } else {
            pendingAgreedPriceForLine = null;
        }

        let id_penjualan = $('#id_penjualan').val();
        let id_produk = $('#id_produk').val();

        if (!id_penjualan || !id_produk) {
            alert('Missing required fields. Please select a product.');
            return;
        }

        let salesChannel = $('#salesChannel').val();
        if (salesChannel === 'jumia' || salesChannel === 'kilimall') {
            const def = ($('#default_channel_order_ref').val() || '').trim();
            if (def) {
                executeTambahProduk(def);
                return;
            }
            openChannelRefModal('addline');
            return;
        }

        executeTambahProduk('');
    }

    $('#btn-channel-ref-confirm').on('click', function () {
        let ref = ($('#channel_ref_input').val() || '').trim();
        if (!ref) {
            alert('Please enter the marketplace order reference.');
            $('#channel_ref_input').focus();
            return;
        }
        channelRefModalConfirmed = true;
        $('#default_channel_order_ref').val(ref);

        if (channelRefModalMode === 'switch') {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $.post('{{ route('transaksi.apply_channel_refs') }}', {
                id_penjualan: $('#id_penjualan').val(),
                channel_order_reference: ref
            })
                .done(function () {
                    $('#modal-channel-ref').modal('hide');
                    table.ajax.reload(() => loadForm($('#diskon').val()));
                })
                .fail(function (xhr) {
                    channelRefModalConfirmed = false;
                    let msg = 'Unable to apply references.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    alert(msg);
                });
            return;
        }

        $('#modal-channel-ref').modal('hide');
        executeTambahProduk(ref);
    });

    $('#modal-channel-ref').on('shown.bs.modal', function () {
        $('#channel_ref_input').focus();
    });

    $('#modal-channel-ref').on('hidden.bs.modal', function () {
        const confirmed = channelRefModalConfirmed;
        const mode = channelRefModalMode;
        if (mode === 'switch' && !confirmed) {
            const prev = $('#salesChannel').data('prevChannel') || 'direct';
            $('#salesChannel').val(prev);
        }
        channelRefModalConfirmed = false;
        channelRefModalMode = 'addline';
    });

    function executeTambahProduk(channelOrderReference) {
        let id_penjualan = $('#id_penjualan').val();
        let id_produk = $('#id_produk').val();

        if (!id_penjualan || !id_produk) {
            pendingAgreedPriceForLine = null;
            alert('Missing required fields. Please select a product.');
            return;
        }

        let formData = $('.form-produk').serialize();
        formData += '&salesChannel=' + encodeURIComponent($('#salesChannel').val() || '');
        if (channelOrderReference) {
            formData += '&channel_order_reference=' + encodeURIComponent(channelOrderReference);
        }
        if (pendingAgreedPriceForLine !== null && pendingAgreedPriceForLine !== undefined) {
            formData += '&agreed_price=' + encodeURIComponent(pendingAgreedPriceForLine);
        }
        pendingAgreedPriceForLine = null;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        $.post('{{ route('transaksi.store') }}', formData)
            .done(response => {
                playBeepSound();
                $('#kode_produk').focus();
                table.ajax.reload(() => loadForm($('#diskon').val()));
            })
            .fail(errors => {
                console.error('Full error object:', errors);
                let errorMessage = '';
                if (errors.responseJSON && errors.responseJSON.message) {
                    errorMessage = errors.responseJSON.message;
                } else if (errors.responseText) {
                    errorMessage = errors.responseText;
                } else {
                    errorMessage = 'Unknown error occurred';
                }
                alert('Unable to save data. Error: ' + errorMessage);
            });
    }

    // Handle Quick Add Product form submission
    $('#form-quick-produk').on('submit', function (e) {
        e.preventDefault();

        let form = $(this);
        let errorBox = $('#quickadd-error');
        errorBox.addClass('hide').text('');

        let data = form.serialize();

        $.ajax({
            url: '{{ route("produk.quick_add") }}',
            method: 'POST',
            data: data,
            success: function (response) {
                // Close modal
                $('#modal-quick-produk').modal('hide');

                // Set the new product as selected and add to sale
                if (response.id_produk && response.kode_produk) {
                    $('#id_produk').val(response.id_produk);
                    $('#kode_produk').val(response.kode_produk);

                    // Call existing function to add the product to the sale
                    tambahProduk();
                }

                alert(response.message || 'Product added successfully');
            },
            error: function (xhr) {
                let message = 'Unable to quick add product';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                errorBox.removeClass('hide').text(message);
            }
        });
    });

    // Function removed - no longer parsing shop code, just search by product directly

    function focusProductSelectorTyping() {
        setTimeout(function () {
            productSelector.select2('open');
            const searchField = $('.select2-container--open .select2-search__field');
            if (searchField.length) {
                searchField[0].focus();
                searchField[0].select();
            }
        }, 80);
    }

    function initProductSelector() {
        productSelector.select2({
            placeholder: 'Shop code-product or name (e.g. A-12345)',
            allowClear: true,
            closeOnSelect: true,
            width: '100%',
            minimumInputLength: 1,
            escapeMarkup: function(markup) {
                return markup;
            },
            language: {
                noResults: function() {
                    return '<div class="text-center" style="padding: 8px 12px;">No product found.<br><button type="button" class="btn btn-warning btn-xs btn-flat js-open-quick-add-from-search" style="margin-top: 6px;"><i class="fa fa-plus"></i> Quick Add this item</button></div>';
                }
            },
            dropdownParent: $('body'),
            dropdownCssClass: 'select2-product-dropdown',
            ajax: {
                url: '{{ route('produk.list') }}',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    lastProductSearchTerm = (params.term || '').trim();
                    // Direct product search - no shop code needed
                    return {
                        q: params.term || ''
                    };
                },
                processResults: function(data) {
                    if (!data || !Array.isArray(data)) {
                        return { results: [] };
                    }
                    const results = data.map(function(item) {
                        // Remove dashes from item_code for display
                        const displayCode = item.item_code ? item.item_code.replace(/-/g, '') : '';
                        return {
                            id: item.id_produk,
                            text: (displayCode ? displayCode + ' ' : '') + item.nama_produk,
                            kode: item.item_code,
                            stok: item.stok,
                            price_per_unit: item.price_per_unit || 0,
                            price_per_pack: item.price_per_pack || item.harga_jual || 0,
                            harga_jual: item.harga_jual || 0,
                            units_per_pack: item.units_per_pack || 1,
                            min_selling_price: item.min_selling_price != null ? item.min_selling_price : null,
                            max_selling_price: item.max_selling_price != null ? item.max_selling_price : null
                        };
                    });
                    return { results };
                },
                cache: false
            },
            templateResult: function(item) {
                if (!item.id) {
                    // Remove dashes from display text
                    const displayText = item.text ? item.text.replace(/-/g, '') : '';
                    return $('<div style="padding: 12px 15px; font-size: 15px;">' + displayText + '</div>');
                }
                const stockPacks = parseFloat(item.stok);
                const unitsPerPack = parseInt(item.units_per_pack || 1);
                const stockUnits = (!isNaN(stockPacks) && unitsPerPack > 0)
                    ? Math.floor(stockPacks * unitsPerPack)
                    : null;
                let stock = typeof item.stok !== 'undefined' ? item.stok : '-';
                if (!isNaN(stockPacks) && stockUnits !== null) {
                    stock = stockUnits;
                }
                // Remove dashes from display text
                const displayText = item.text ? item.text.replace(/-/g, '') : '';
                
                // Format prices
                const pricePerPack = parseFloat(item.price_per_pack || item.harga_jual || 0);
                const pricePerUnit = parseFloat(item.price_per_unit || 0);
                
                let priceDisplay = '';
                if (pricePerPack > 0) {
                    priceDisplay = `<span style="color: #3c8dbc; font-weight: bold; font-size: 15px;">${formatCurrency(pricePerPack)}</span>`;
                } else if (pricePerUnit > 0) {
                    priceDisplay = `<span style="color: #3c8dbc; font-weight: bold; font-size: 15px;">${formatCurrency(pricePerUnit)}</span>`;
                } else {
                    priceDisplay = '<span style="color: #999; font-size: 13px;">No price set</span>';
                }
                
                return $(`
                    <div style="padding: 8px 15px;">
                        <strong style="font-size: 16px; display: block; margin-bottom: 5px;">${displayText}</strong>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 5px;">
                            <span class="text-muted" style="font-size: 14px; color: #666;">Stock: ${stock} items</span>
                            <span style="margin-left: 15px;">${priceDisplay}</span>
                        </div>
                    </div>
                `);
            },
            templateSelection: function(item) {
                // Ensure dashes are removed from the selected item display
                if (item.text) {
                    return item.text.replace(/-/g, '');
                }
                return item.id;
            }
        });

        productSelector.on('select2:select', function (e) {
            const data = e.params.data;
            if (!data || !data.id) {
                return;
            }

            window.selectedProductData = {
                id: data.id,
                kode: data.kode || '',
                price_per_unit: parseFloat(data.price_per_unit || 0),
                price_per_pack: parseFloat(data.price_per_pack || 0),
                units_per_pack: parseInt(data.units_per_pack || 1)
            };

            function prepareAndAdd(agreed) {
                $('#id_produk').val(data.id);
                $('#kode_produk').val(data.kode || '');
                if (arguments.length >= 1 && agreed !== undefined && agreed !== null) {
                    tambahProduk(agreed);
                } else {
                    tambahProduk();
                }
                setTimeout(function () {
                    productSelector.val(null).trigger('change');
                    productSelector.select2('close');
                }, 200);
            }

            if (productHasSellingBounds(data)) {
                openAgreedPriceModal(data, function (price) {
                    prepareAndAdd(price);
                });
            } else {
                prepareAndAdd();
            }
        });

        // Auto-add dash feature removed - no longer needed since shop code is not required
        
        productSelector.on('select2:open', function () {
            setTimeout(function () {
                const searchField = $('.select2-container--open .select2-search__field');
                if (searchField.length) {
                    searchField[0].focus();
                    searchField.off('input.quickadd').on('input.quickadd', function () {
                        lastProductSearchTerm = ($(this).val() || '').trim();
                    });
                }
            }, 0);
        });

        $(document).off('click.quickadd', '.js-open-quick-add-from-search').on('click.quickadd', '.js-open-quick-add-from-search', function (e) {
            e.preventDefault();
            const typedName = getCurrentProductSearchTerm();
            productSelector.select2('close');
            tampilQuickAddProduk(typedName);
        });

        // Do not auto-open results; cashier opens search when needed.
    }

    function tampilMember() {
        $('#modal-member').modal('show');
    }

    function pilihMember(id, kode) {
        $('#id_member').val(id);
        $('#kode_member').val(kode);
        if (typeof window.applyCustomerSelection === 'function') {
            window.applyCustomerSelection({
                id: id,
                nama: kode,
                is_walk_in: false,
                allow_credit: true,
                outstanding: 0
            });
        }
        hideMember();
    }

    function hideMember() {
        $('#modal-member').modal('hide');
    }

    function tampilSuspended() {
        $('#modal-suspended').modal('show');
        loadSuspendedSales();
    }

    function hideSuspended() {
        $('#modal-suspended').modal('hide');
    }

    function loadSuspendedSales() {
        // Show loading, hide content
        $('#suspended-loading').show();
        $('#suspended-content').hide();
        $('#suspended-empty').hide();

        $.get('{{ route("transaksi.suspended.data") }}')
            .done(function(response) {
                $('#suspended-loading').hide();
                
                if (response.suspendedSales && response.suspendedSales.length > 0) {
                    let tbody = $('#suspended-tbody');
                    tbody.empty();
                    
                    response.suspendedSales.forEach(function(sale) {
                        let row = `
                            <tr>
                                <td width="5%">${sale.index}</td>
                                <td>${sale.date}</td>
                                <td><span class="label label-info">${sale.receiptno}</span></td>
                                <td>${sale.total_item}</td>
                                <td>Ksh ${sale.total_harga}</td>
                                <td>${sale.diskon}</td>
                                <td>${sale.cashier}</td>
                                <td>
                                    <button onclick="pilihSuspended(${sale.id}, '${sale.receiptno}')" 
                                            class="btn btn-success btn-xs btn-flat" 
                                            title="Continue this sale">
                                        <i class="fa fa-play"></i> Continue
                                    </button>
                                </td>
                            </tr>
                        `;
                        tbody.append(row);
                    });
                    
                    $('#suspended-content').show();
                } else {
                    $('#suspended-empty').show();
                }
            })
            .fail(function(errors) {
                $('#suspended-loading').hide();
                $('#suspended-empty').show();
                $('#suspended-empty').html('<i class="fa fa-exclamation-triangle"></i> Unable to load suspended sales.');
            });
    }

    function pilihSuspended(id, receiptno) {
        if (confirm(`Continue suspended sale ${receiptno}? This will load the sale and you can continue adding items.`)) {
            // Redirect to unsuspend route
            window.location.href = '{{ url("/transaksi/unsuspend") }}/' + id;
        }
    }

    function deleteData(url) {
        if (confirm('Are you sure you want to delete selected data?')) {
            $.post(url, {
                    '_token': $('[name=csrf-token]').attr('content'),
                    '_method': 'delete'
                })
                .done((response) => {
                    table.ajax.reload(() => loadForm($('#diskon').val()));
                })
                .fail((errors) => {
                    alert('Unable to delete data');
                    return;
                });
        }
    }

    function validateForm(skipPaymentMode = false) {
        // Get the original total from the items (before discount) - this is the sum of all item subtotals
        let originalTotal = parseFloat($('.total').text().replace(/[^0-9.-]+/g, '')) || 0;
        
        // Check if there are any items by checking the total
        if (originalTotal === 0 || originalTotal <= 0) {
            alert('Please add at least one product to complete the sale.');
            return false;
        }
        
        // Check if the DataTable has any data rows (excluding the hidden total row)
        if (table && table.rows().count() > 0) {
            let visibleRows = table.rows({search: 'applied'}).nodes().length;
            // Subtract 1 for the hidden total row that's always present
            if (visibleRows <= 1) {
                alert('Please add at least one product to complete the sale.');
                return false;
            }
        } else {
            // Fallback: check if total_item hidden field has value
            let totalItem = parseInt($('#total_item').val()) || 0;
            if (totalItem === 0) {
                alert('Please add at least one product to complete the sale.');
                return false;
            }
        }
        
        // Validate payment mode (skip if suspending sale)
        if (!skipPaymentMode) {
            let salesChannel = $('#salesChannel').val();
            if (!salesChannel || salesChannel === '') {
                alert('Please select a sales channel before completing the sale.');
                $('#salesChannel').focus();
                return false;
            }
            let paymentMode = $('#paymentMode').val();
            if (!paymentMode || paymentMode === '') {
                alert('Please select a payment mode before completing the sale.');
                $('#paymentMode_modal').focus();
                return false;
            }

            const due = parseFloat($('#bayar').val()) || 0;
            const received = parseFloat($('#diterima').val()) || 0;
            const cust = window.selectedCustomer || {};
            const walkInBlocksCredit = typeof window.isWalkInSelected === 'function' && window.isWalkInSelected() && !cust.allow_credit;
            if (paymentMode === 'Split') {
                const splitCash = Math.max(0, parseFloat($('#split_cash').val()) || 0);
                const splitMpesa = Math.max(0, parseFloat($('#split_mpesa').val()) || 0);
                const splitCard = Math.max(0, parseFloat($('#split_card').val()) || 0);
                const splitValues = [splitCash, splitMpesa, splitCard];
                const methodsUsed = splitValues.filter(function (v) { return v > 0.009; }).length;
                const splitTotal = splitCash + splitMpesa + splitCard;
                if (methodsUsed < 2) {
                    alert('Split payment requires at least two payment methods with amounts greater than zero.');
                    $('#split_cash_modal').focus();
                    return false;
                }
                if (walkInBlocksCredit && due > 0.01 && splitTotal + 0.009 < due) {
                    alert('Walk-in Customer cannot buy on credit. Split total must cover the full amount payable.');
                    $('#split_cash_modal').focus();
                    return false;
                }
            }
            if (received < 0) {
                alert('Amount paid cannot be negative.');
                $('#diterima_modal').focus();
                return false;
            }
            if (walkInBlocksCredit && due > 0.01 && received + 0.009 < due) {
                alert('Walk-in Customer cannot buy on credit. Enter the full amount received.');
                $('#diterima_modal').focus();
                return false;
            }
        }
        
        return true;
    }

    function detectPaymentStatus(due, paid) {
        due = parseFloat(due) || 0;
        paid = parseFloat(paid) || 0;
        if (paid + 0.009 >= due) {
            return 'paid';
        }
        if (paid > 0.009) {
            return 'partial';
        }
        return 'credit';
    }

    function syncPaymentStatusFromAmount() {
        const due = parseFloat($('#bayar').val()) || parseFloat($('#total').val()) || 0;
        const paid = parseFloat($('#diterima').val()) || 0;
        const status = detectPaymentStatus(due, paid);
        $('#payment_status').val(status);
        const label = typeof window.paymentStatusLabel === 'function'
            ? window.paymentStatusLabel(status)
            : (status === 'partial' ? 'PARTIALLY PAID' : (status === 'credit' ? 'CREDIT / UNPAID' : 'PAID'));
        const $label = $('#payment_status_label');
        $label.val(label)
            .removeClass('is-paid is-partial is-credit')
            .addClass(status === 'partial' ? 'is-partial' : (status === 'credit' ? 'is-credit' : 'is-paid'));
        const balance = Math.max(0, due - paid);
        if (paid - due > 0.009) {
            $('#balance_display').val('Change: Ksh ' + (paid - due).toLocaleString('en-US', { maximumFractionDigits: 2 }));
        } else {
            $('#balance_display').val('Ksh ' + balance.toLocaleString('en-US', { maximumFractionDigits: 2 }));
        }
        return status;
    }
    window.detectPaymentStatus = detectPaymentStatus;

    function copyPayModalToForm() {
        if ($('#diterima_modal').length) {
            $('#diterima').val($('#diterima_modal').val());
        }
        if ($('#paymentMode_modal').length) {
            $('#paymentMode').val($('#paymentMode_modal').val() || 'Cash');
        }
        if ($('#payment_reference_modal').length) {
            $('#payment_reference').val($('#payment_reference_modal').val());
        }
        $('#split_cash').val($('#split_cash_modal').val() || 0);
        $('#split_mpesa').val($('#split_mpesa_modal').val() || 0);
        $('#split_card').val($('#split_card_modal').val() || 0);
    }

    function openAmountReceivedModal() {
        const due = parseFloat($('#bayar').val()) || parseFloat($('#total').val()) || 0;
        const customerName = (window.selectedCustomer && window.selectedCustomer.nama) || 'Walk-in Customer';
        $('#pay_modal_customer').text(customerName);
        $('#pay_modal_total').text($('#bayarrp').val() || ('Ksh ' + due.toLocaleString('en-US', { maximumFractionDigits: 2 })));
        $('#diterima').data('userTouched', false);
        $('#diterima_modal').val(due > 0 ? due.toFixed(2) : '0');
        $('#diterima').val($('#diterima_modal').val());
        if (!$('#paymentMode_modal').val()) {
            $('#paymentMode_modal').val('Cash');
        }
        $('#paymentMode').val($('#paymentMode_modal').val() || 'Cash');
        copyPayModalToForm();
        toggleSplitPaymentFields();
        $('#paymentReferenceWrap').toggle($('#paymentMode_modal').val() === 'Mpesa');
        syncPaymentStatusFromAmount();
        $('#modal-amount-received').modal('show');
    }

    function loadForm(diskon = 0) {
        // Get the current discount type from the radio buttons (always read fresh)
        let currentDiscountType = $('input[name="discount_type"]:checked').val() || 'percentage';
        
        // Get the original total from the display (this is the sum of all items before sale-level discount)
        let total = parseFloat($('.total').text().replace(/[^0-9.-]+/g, '')) || 0;
        
        // Get the discount value from the input field (always read fresh, prioritize input field)
        let discountInputValue = $('#diskon').val();
        let discountValue = 0;
        
        if (discountInputValue !== null && discountInputValue !== undefined && discountInputValue !== '') {
            discountValue = parseFloat(discountInputValue);
        } else if (diskon !== undefined && diskon !== null && diskon !== '') {
            discountValue = parseFloat(diskon);
        }

        // Validate discount value is a valid number
        if (isNaN(discountValue) || discountValue < 0) {
            discountValue = 0;
        }

        // Now calculate the discount based on the discount type
        let calculatedDiskon = 0;
        if (currentDiscountType === 'percentage') {
            // Percentage discount: calculate percentage of total
            // For example: 10% of 3000 = 300
            calculatedDiskon = Math.round((total * discountValue / 100) * 100) / 100;
        } else {
            // Fixed amount discount: use the discount value directly (capped at total)
            // For example: 10 fixed discount on 3000 = subtract exactly 10
            calculatedDiskon = Math.min(Math.abs(discountValue), total);
        }

        // Ensure discount is not negative and doesn't exceed total
        calculatedDiskon = Math.max(0, Math.min(calculatedDiskon, total));

        // Apply discount to get final total
        let finalTotal = Math.max(0, total - calculatedDiskon);

        // Calculate new VAT and subtotal based on final total
        // VAT is 16% inclusive, so tax = finalTotal * (16/116)
        let tax = Math.round((finalTotal * 16 / 116) * 100) / 100;
        let subtotalBeforeTax = Math.round((finalTotal - tax) * 100) / 100;

        $('#total').val(finalTotal);
        // Get total_item from the hidden total_item div in the DataTable
        let totalItemValue = parseFloat($('.total_item').text().replace(/[^0-9.-]+/g, '')) || 0;
        $('#total_item').val(totalItemValue);
        $('#pos-total-items').text(Math.round(totalItemValue));

        const amountReceived = finalTotal;
        if (typeof loadForm.lastFinalTotal === 'undefined') {
            loadForm.lastFinalTotal = null;
        }
        const currentPaid = parseFloat($('#diterima').val()) || 0;
        if (loadForm.lastFinalTotal !== null && Math.abs(finalTotal - loadForm.lastFinalTotal) > 0.009) {
            if (Math.abs(currentPaid - loadForm.lastFinalTotal) <= 0.009) {
                $('#diterima').data('userTouched', false);
            }
        }
        loadForm.lastFinalTotal = finalTotal;
        if (!$('#diterima').data('userTouched')) {
            $('#diterima').val(amountReceived);
        }
        recalculateSplitPaymentReceived(false);
        syncPaymentStatusFromAmount();

        let url = `{{ route('transaksi.loadform', [':diskon', ':total', ':diterima', ':tax', ':subtotal']) }}`;
        const diterimaForServer = parseFloat($('#diterima').val()) || 0;
        url = url.replace(':diskon', calculatedDiskon)
                .replace(':total', finalTotal)
                .replace(':diterima', diterimaForServer)
                .replace(':tax', tax)
                .replace(':subtotal', subtotalBeforeTax);
        
        $.get(url)
            .done(response => {
                // Update display fields with formatted values
                $('#bayarrp').val('Ksh '+ response.bayarrp);
                $('#bayar').val(response.bayar);
                $('#tax').val('Ksh '+ response.taxrp);
                $('#subtotalBeforeTax').val('Ksh '+ response.subtotalBeforeTaxrp);
                $('#discountDisplay').val('Ksh '+ (calculatedDiskon.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 })));
                
                $('#kembali').val('Ksh '+ response.kembalirp);

                const diterimaValue = parseFloat($('#diterima').val()) || 0;
                const due = parseFloat(response.bayar) || 0;
                const changeValue = diterimaValue - due;
                const balance = Math.max(0, due - diterimaValue);
                syncPaymentStatusFromAmount();

                if (changeValue > 0.009) {
                    $('.tampil-bayar').text('Return: Ksh '+ response.kembalirp);
                    $('.tampil-terbilang').text(response.kembali_terbilang);
                } else if (changeValue < -0.009) {
                    $('.tampil-bayar').text('Balance due: Ksh ' + balance.toLocaleString('en-US', { maximumFractionDigits: 0 }));
                    $('.tampil-terbilang').text(((window.selectedCustomer && window.selectedCustomer.nama) || 'Customer') + ' — outstanding Ksh ' + balance.toLocaleString('en-US', { maximumFractionDigits: 0 }));
                } else {
                    $('.tampil-bayar').text('Pay: Ksh '+ response.bayarrp);
                    $('.tampil-terbilang').text(response.terbilang);
                }
            })
            .fail(errors => {
                alert('Unable to display data');
                return;
            });
    }

    function recalculateSplitPaymentReceived(markTouched = true) {
        const mode = $('#paymentMode_modal').val() || $('#paymentMode').val();
        if (mode !== 'Split') {
            return;
        }
        const splitCash = Math.max(0, parseFloat($('#split_cash_modal').val()) || 0);
        const splitMpesa = Math.max(0, parseFloat($('#split_mpesa_modal').val()) || 0);
        const splitCard = Math.max(0, parseFloat($('#split_card_modal').val()) || 0);
        const splitTotal = splitCash + splitMpesa + splitCard;
        $('#split_cash').val(splitCash);
        $('#split_mpesa').val(splitMpesa);
        $('#split_card').val(splitCard);
        $('#diterima').val(splitTotal.toFixed(2));
        $('#diterima_modal').val(splitTotal.toFixed(2));
        if (markTouched) {
            $('#diterima').data('userTouched', true);
        }
        if (typeof syncPaymentStatusFromAmount === 'function') {
            syncPaymentStatusFromAmount();
        }
    }

    function toggleSplitPaymentFields() {
        const isSplit = ($('#paymentMode_modal').val() || $('#paymentMode').val()) === 'Split';
        $('#splitPaymentWrap').toggle(isSplit);
        if (isSplit) {
            recalculateSplitPaymentReceived(false);
        } else {
            $('.split-payment-input').val('0');
            $('#split_cash, #split_mpesa, #split_card').val('0');
        }
    }
</script>
<script>
    $(document).ready(function () {
        // Autofill the hidden date input on page load
        $('#saledate2').val($('#saledate').val());
        
        // Sync receipt number from visible to hidden field
        $('#ReceiptNo').val($('#visibleReceiptNo').val());

        $('#saledate2').datepicker('widget').hide();

        // Update hidden date input when visible date input changes
        $('#saledate').on('change', function () {
            $('#saledate2').val($(this).val());
        });

        // Update hidden receipt number when visible one changes
        $('#visibleReceiptNo').on('change', function() {
            $('#ReceiptNo').val($(this).val());
        });

        toggleSplitPaymentFields();
        $('#paymentMode_modal').on('change', function () {
            $('#paymentMode').val($(this).val() || 'Cash');
            toggleSplitPaymentFields();
            const mode = $(this).val();
            $('#paymentReferenceWrap').toggle(mode === 'Mpesa');
            copyPayModalToForm();
            loadForm($('#diskon').val());
        });
        $('#paymentReferenceWrap').toggle($('#paymentMode_modal').val() === 'Mpesa');
        $('.split-payment-input').on('input', function () {
            recalculateSplitPaymentReceived();
            copyPayModalToForm();
            loadForm($('#diskon').val());
        });
    });
</script>
@endpush
