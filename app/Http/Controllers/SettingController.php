<?php

namespace App\Http\Controllers;

use App\Http\Requests\Setting\SettingAllRequest;
use App\Http\Requests\Setting\SettingUpdateRequest;
use App\Models\Setting;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

/** Parámetros generales: un objeto {clave: valor} (no es un CRUD, no lleva Resource). */
class SettingController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(SettingAllRequest $request)
    {
        try {
            return $this->successResponse(
                Setting::all_values(),
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }

    public function update(SettingUpdateRequest $request)
    {
        try {
            DB::transaction(function () use ($request) {
                foreach ($request->validated() as $key => $value) {
                    Setting::updateOrCreate(['key' => $key], ['value' => $value]);
                }
            });

            return $this->successResponse(
                Setting::all_values(),
                $this->getMessage('Success'),
                200
            );
        } catch (\Throwable $e) {
            return $this->errorResponse(
                [
                    'message' => $this->getMessage(class_basename($e)),
                    'error' => $e->getMessage()
                ],
                $this->getCode(class_basename($e))
            );
        }
    }
}
