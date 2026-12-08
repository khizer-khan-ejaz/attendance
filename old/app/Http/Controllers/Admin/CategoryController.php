<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

/** Module 13 - Admin: Employee category master */
class CategoryController extends Controller {
    public function index() {
        return view('admin.master.categories', [
            'categories' => Category::orderBy('id', 'asc')->get(),
        ]);
    }

    public function store(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ]);
        Category::create($request->only('name'));
        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, Category $category) {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
        ]);
        $category->update($request->only('name'));
        return back()->with('success', 'Category updated.');
    }

    public function destroy(Category $category) {
        $category->delete();
        return back()->with('success', 'Category removed.');
    }
}
