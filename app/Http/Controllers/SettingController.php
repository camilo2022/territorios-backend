<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    use ApiResponser;

    public function all()
    {
        return $this->successResponse(Setting::all_values());
    }

    public function update(Request $request)
    {
        try {
            $data = $request->validate([
                'partial_block_weight' => ['sometimes', 'numeric', 'between:0,1'],
                'stale_days' => ['sometimes', 'integer', 'between:1,3650'],
                'warn_recent_days' => ['sometimes', 'integer', 'between:0,365'],
            ], [], [
                'partial_block_weight' => 'Valor de una manzana parcial', 'stale_days' => 'Días para considerar "hace tiempo"', 'warn_recent_days' => 'Días para advertir',
            ]);
            foreach ($data as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }

            return $this->successResponse(Setting::all_values());
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }
}
