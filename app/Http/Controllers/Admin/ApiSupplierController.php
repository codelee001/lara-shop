<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiSupplier;
use App\Services\ApiSupplierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ApiSupplierController extends Controller
{
    public function __construct(
        private readonly ApiSupplierService $supplierService,
    ) {}

    public function index(): Response
    {
        $suppliers = ApiSupplier::latest()->get()->map(fn ($s) => [
            'id'             => $s->id,
            'name'           => $s->name,
            'api_url'        => $s->api_url,
            'timeout_seconds'=> $s->timeout_seconds,
            'max_retries'    => $s->max_retries,
            'fail_count'     => $s->fail_count,
            'fail_threshold' => $s->fail_threshold,
            'is_active'      => $s->is_active,
        ]);

        return Inertia::render('admin/api-suppliers/index', ['suppliers' => $suppliers]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'api_url'         => ['required', 'url'],
            'api_key'         => ['required', 'string'],
            'timeout_seconds' => ['integer', 'min:5', 'max:120'],
            'max_retries'     => ['integer', 'min:0', 'max:10'],
            'fail_threshold'  => ['integer', 'min:1'],
        ]);

        ApiSupplier::create($data + ['is_active' => true]);

        return back()->with('success', 'API 供应商添加成功');
    }

    public function update(Request $request, ApiSupplier $apiSupplier): RedirectResponse
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'api_url'         => ['required', 'url'],
            'api_key'         => ['nullable', 'string'],
            'timeout_seconds' => ['integer', 'min:5', 'max:120'],
            'max_retries'     => ['integer', 'min:0', 'max:10'],
            'fail_threshold'  => ['integer', 'min:1'],
            'is_active'       => ['boolean'],
        ]);

        // 不更新空 api_key
        if (empty($data['api_key'])) {
            unset($data['api_key']);
        }

        $apiSupplier->update($data);

        return back()->with('success', 'API 供应商更新成功');
    }

    public function test(ApiSupplier $apiSupplier): JsonResponse
    {
        $result = $this->supplierService->testConnection($apiSupplier);

        return response()->json($result);
    }
}
