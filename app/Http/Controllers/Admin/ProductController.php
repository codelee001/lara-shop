<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ProductController extends Controller
{
    public function index(): Response
    {
        $products = Product::with('category:id,name')
            ->latest()
            ->paginate(20)
            ->through(fn ($p) => [
                'id'           => $p->id,
                'name'         => $p->name,
                'base_price'   => $p->base_price,
                'product_type' => $p->product_type->value,
                'type_label'   => $p->product_type->label(),
                'is_active'    => $p->is_active,
                'sort_order'   => $p->sort_order,
                'category'     => $p->category ? ['id' => $p->category->id, 'name' => $p->category->name] : null,
            ]);

        // 传递分类和供应商列表给前端表单
        $categories = \App\Models\Category::orderBy('sort_order')->get(['id', 'name']);
        $suppliers  = \App\Models\ApiSupplier::where('is_active', true)->get(['id', 'name']);

        return Inertia::render('admin/products/index', [
            'products'   => $products,
            'categories' => $categories,
            'suppliers'  => $suppliers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id'          => ['required', 'integer', 'exists:gm_categories,id'],
            'name'                 => ['required', 'string', 'max:200'],
            'description'          => ['nullable', 'string'],
            'base_price'           => ['required', 'numeric', 'min:0'],
            'min_quantity'         => ['integer', 'min:1'],
            'max_quantity'         => ['integer', 'min:0'],
            'product_type'         => ['required', Rule::enum(ProductType::class)],
            'api_supplier_id'      => ['nullable', 'integer'],
            'supplier_product_id'  => ['nullable', 'string'],
            'params_config'        => ['nullable', 'array'],
            'sort_order'           => ['integer', 'min:0'],
            'is_active'            => ['boolean'],
        ]);

        Product::create($data);

        return back()->with('success', '商品创建成功');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name'                => ['required', 'string', 'max:200'],
            'description'         => ['nullable', 'string'],
            'base_price'          => ['required', 'numeric', 'min:0'],
            'min_quantity'        => ['integer', 'min:1'],
            'max_quantity'        => ['integer', 'min:0'],
            'api_supplier_id'     => ['nullable', 'integer'],
            'supplier_product_id' => ['nullable', 'string'],
            'params_config'       => ['nullable', 'array'],
            'sort_order'          => ['integer', 'min:0'],
            'is_active'           => ['boolean'],
        ]);

        $product->update($data);

        return back()->with('success', '商品更新成功');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return back()->with('success', '商品已删除');
    }
}
