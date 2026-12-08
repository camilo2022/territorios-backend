<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentType\DocumentTypeAllRequest;
use App\Http\Requests\DocumentType\DocumentTypeDeleteRequest;
use App\Http\Requests\DocumentType\DocumentTypeFindRequest;
use App\Http\Requests\DocumentType\DocumentTypeRestoreRequest;
use App\Http\Requests\DocumentType\DocumentTypeStoreRequest;
use App\Http\Requests\DocumentType\DocumentTypeUpdateRequest;
use App\Http\Resources\DocumentType\DocumentTypeCollection;
use App\Http\Resources\DocumentType\DocumentTypeResource;
use App\Models\Catalogs\DocumentType;
use App\Traits\ApiMessage;
use App\Traits\ApiResponser;
use Illuminate\Support\Facades\DB;

/** Catálogo «tipo de documento» (tabla subitems): all, find, store, update, delete, restore. Respuestas en DocumentTypeResource / DocumentTypeCollection. */
class DocumentTypeController extends Controller
{
    use ApiMessage, ApiResponser;

    public function all(DocumentTypeAllRequest $request)
    {
        try {
            $document_types = DocumentType::with(['personTypes:id,name'])->when($request->filled('search'), function ($query) use ($request) {
                return $query->search($request->input('search'));
            })
                ->when($request->boolean('with_trashed'), function ($query) {
                    return $query->withTrashed();
                })
                ->when($request->filled('column') && $request->filled('dir'), function ($query) use ($request) {
                    return $query->sort($request->input('column'), $request->input('dir'));
                });

            $document_types = $document_types->paginate($request->integer('per_page', max($document_types->count(), 1)));

            return $this->successResponse(
                new DocumentTypeCollection($document_types),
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

    public function find(DocumentTypeFindRequest $request, $id)
    {
        try {
            $document_type = DocumentType::withTrashed()->with(['personTypes:id,name'])->findOrFail($id);

            return $this->successResponse(
                new DocumentTypeResource($document_type),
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

    public function store(DocumentTypeStoreRequest $request)
    {
        try {
            $document_type = DB::transaction(function () use ($request) {
                $document_type = new DocumentType();
                $document_type->name = $request->input('name');
                $document_type->description = $request->input('description');
                $document_type->save();
                $document_type->personTypes()->sync($request->input('related_ids', []));

                return $document_type;
            });
            $document_type->load('personTypes:id,name');

            return $this->successResponse(
                new DocumentTypeResource($document_type),
                $this->getMessage('Success'),
                201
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

    public function update(DocumentTypeUpdateRequest $request, $id)
    {
        try {
            $document_type = DB::transaction(function () use ($request, $id) {
                $document_type = DocumentType::findOrFail($id);
                $document_type->name = $request->input('name');
                $document_type->description = $request->input('description');
                $document_type->save();
                if ($request->has('related_ids')) {
                    $document_type->personTypes()->sync($request->input('related_ids', []));
                }

                return $document_type;
            });
            $document_type->load('personTypes:id,name');

            return $this->successResponse(
                new DocumentTypeResource($document_type),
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

    public function delete(DocumentTypeDeleteRequest $request, $id)
    {
        try {
            $document_type = DocumentType::with(['personTypes:id,name'])->findOrFail($id);
            $document_type->delete();

            return $this->successResponse(
                new DocumentTypeResource($document_type),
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

    public function restore(DocumentTypeRestoreRequest $request, $id)
    {
        try {
            $document_type = DocumentType::withTrashed()->with(['personTypes:id,name'])->findOrFail($id);
            $document_type->restore();

            return $this->successResponse(
                new DocumentTypeResource($document_type),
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
