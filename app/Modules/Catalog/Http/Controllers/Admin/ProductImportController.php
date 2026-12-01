<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\ImportProductsRequest;
use App\Modules\Catalog\Services\Import\ProductImportReader;
use App\Modules\Catalog\Services\Import\ProductImportService;
use InvalidArgumentException;

class ProductImportController extends Controller
{
    public function __construct(
        private readonly ProductImportReader $productImportReader,
        private readonly ProductImportService $productImportService,
    ) {}

    public function store(ImportProductsRequest $request)
    {
        $file = $request->file('file');

        try {
            $rows = $this->productImportReader->read($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => ['file' => [$exception->getMessage()]],
            ], 422);
        }

        return response()->json($this->productImportService->import($rows, $request->boolean('dry_run')));
    }
}
