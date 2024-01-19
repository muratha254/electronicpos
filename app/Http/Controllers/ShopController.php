<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Shop;
use App\Models\Setting;


class ShopController extends Controller
{
    //
    public function index()
    {
        return view('shop.index');
    }

    public function data()
    {
        $shop = Shop::orderBy('id')->get();

        return datatables()
            ->of($shop)
            ->addIndexColumn()
            ->addColumn('select_all', function ($shop) {
                return '
                    <input type="checkbox" name="id_shop[]" value="'. $shop->id.'">
                ';
            })
            ->addColumn('shop_code', function ($shop) {
                return '<span class="label label-success">'. $shop->shop_code .'<span>';
            })
            ->addColumn('action', function ($shop) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`'. route('shop.update', $shop->id) .'`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-pencil"></i></button>
                    <button type="button" onclick="deleteData(`'. route('shop.destroy', $shop->id) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>
                </div>
                ';
            })
            ->rawColumns(['action', 'select_all', 'shop_code'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $shop = Shop::latest()->first() ?? new Shop();
       // $shop_code = (int) $shop->kode_member +1;

        $shop = new Shop();
       // $member->kode_member = tambah_nol_didepan($kode_member, 5);
        $shop->shop_code = $request->shop_code;
        $shop->shop_name = $request->shop_name;
       
        $shop->save();

        return response()->json('Data saved successfully', 200);
    }

     public function show($id)
    {
        $shop = Shop::find($id);

        return response()->json($shop);
    }

    public function update(Request $request, $id)
    {
        $shop = Shop::find($id)->update($request->all());

        return response()->json('Data saved successfully', 200);
    }

    public function destroy($id)
    {
        $shop = Shop::find($id);
        $shop->delete();

        return response(null, 204);
    }

}
