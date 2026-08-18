<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    public function index()
    {
        return view('setting.index');
    }

    public function show()
    {
        $setting = Setting::first();

        if ($setting) {
            return response()->json($setting);
        }

        return response()->json([
            'nama_perusahaan' => '',
            'telepon' => '',
            'alamat' => '',
            'diskon' => 0,
            'tipe_nota' => 1,
            'receipt_location' => '',
            'receipt_telephone' => '',
            'receipt_policy_text' => '',
            'receipt_title' => 'Sales Receipt',
            'receipt_tagline' => '',
            'receipt_whatsapp' => '',
            'receipt_eoe_text' => 'E.&O.E.',
            'path_logo' => '',
            'path_kartu_member' => '/img/member.png',
        ]);
    }

    public function update(Request $request)
    {
        try {
            $request->validate([
                'nama_perusahaan' => 'required|string|max:255',
                'telepon' => 'required|string|max:100',
                'alamat' => 'required|string|max:1000',
                'tipe_nota' => 'required|in:1,2',
            ]);

            $setting = $this->getOrCreateSetting();

            $setting->nama_perusahaan = $request->nama_perusahaan;
            $setting->telepon = $request->telepon;
            $setting->alamat = $request->alamat;
            $setting->diskon = $setting->diskon ?? 0;
            $setting->tipe_nota = (int) $request->tipe_nota;

            if (Schema::hasColumn('setting', 'receipt_location')) {
                $setting->receipt_location = $request->input('receipt_location');
            }
            if (Schema::hasColumn('setting', 'receipt_telephone')) {
                $setting->receipt_telephone = $request->input('receipt_telephone');
            }
            if (Schema::hasColumn('setting', 'receipt_policy_text')) {
                $setting->receipt_policy_text = $request->input('receipt_policy_text');
            }
            if (Schema::hasColumn('setting', 'receipt_title')) {
                $setting->receipt_title = $request->input('receipt_title');
            }
            if (Schema::hasColumn('setting', 'receipt_tagline')) {
                $setting->receipt_tagline = $request->input('receipt_tagline');
            }
            if (Schema::hasColumn('setting', 'receipt_whatsapp')) {
                $setting->receipt_whatsapp = $request->input('receipt_whatsapp');
            }
            if (Schema::hasColumn('setting', 'receipt_eoe_text')) {
                $setting->receipt_eoe_text = $request->input('receipt_eoe_text');
            }

            if ($request->hasFile('path_logo')) {
                $file = $request->file('path_logo');
                $nama = 'logo-' . date('YmdHis') . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('/img'), $nama);

                $setting->path_logo = "/img/$nama";
            }

            $setting->save();

            return response()->json(['message' => 'Data saved successfully'], 200);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->validator->errors()->first()], 422);
        } catch (\Exception $e) {
            \Log::error('Error updating settings: ' . $e->getMessage());

            return response()->json(['message' => 'Error saving data: ' . $e->getMessage()], 500);
        }
    }

    private function getOrCreateSetting(): Setting
    {
        $setting = Setting::first();

        if ($setting) {
            return $setting;
        }

        return Setting::create([
            'nama_perusahaan' => 'My Shop',
            'telepon' => '',
            'alamat' => '',
            'diskon' => 0,
            'tipe_nota' => 1,
            'path_logo' => '',
            'path_kartu_member' => '/img/member.png',
        ]);
    }
}
