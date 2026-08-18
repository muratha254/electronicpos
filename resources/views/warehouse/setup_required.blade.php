@extends('layouts.master')

@section('title')
    Store & shop stock
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Store</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-10 col-lg-offset-1">
        <div class="box box-warning">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-archive"></i> Set up your two locations</h3>
            </div>
            <div class="box-body">
                <p>You have two places: a <strong>store</strong> (where you keep stock) and a <strong>shop</strong> (where you sell). The app needs both as separate locations.</p>
                <ol>
                    <li>Open <a href="{{ route('shop.index') }}">Locations</a> (your list of places).</li>
                    <li>Add or edit <strong>two</strong> entries — for example code <code>STORE</code> / name “Main store”, and code <code>SHOP</code> / name “Front shop”.</li>
                    <li>Edit the one that is your <strong>store</strong> (central stock) and tick <strong>This is the store (central stock)</strong>, then save.</li>
                    <li>Leave the other entry as your selling <strong>shop</strong> (do not tick the store box).</li>
                </ol>
                <p class="text-muted">After that, use <strong>Store stock</strong> and <strong>Move stock</strong> in the menu to send items from the store to the shop and to trace them in both places.</p>
                <a href="{{ route('shop.index') }}" class="btn btn-primary btn-flat"><i class="fa fa-building"></i> Open locations</a>
            </div>
        </div>
    </div>
</div>
@endsection
