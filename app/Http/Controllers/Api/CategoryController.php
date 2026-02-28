<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\KategoriMenu;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = KategoriMenu::all();
        return response()->json($categories);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:100'
        ]);

        $category = KategoriMenu::create([
            'nama_kategori' => $request->nama_kategori
        ]);

        return response()->json($category, 201);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:100'
        ]);

        $category = KategoriMenu::findOrFail($id);
        $category->update([
            'nama_kategori' => $request->nama_kategori
        ]);

        return response()->json($category);
    }

    public function destroy($id)
    {
        $category = KategoriMenu::findOrFail($id);
        
        // Check if category has menus
        if ($category->menu()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete category with existing menu items'
            ], 400);
        }

        $category->delete();
        return response()->json(['message' => 'Category deleted successfully']);
    }
}
