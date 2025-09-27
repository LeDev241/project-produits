<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProduitRequest;
use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProduitController extends Controller
{
    public function index(Request $request)
    {
        // Liste uniquement les produits de l’utilisateur connecté
        return Produit::where('user_id', $request->user()->id)->get();
    }


    public function store(StoreProduitRequest $request)
    {
        $data = $request->validated();
        $produit = $request->user()->produits()->create($data);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('produits', 'public');
            $produit->update(['image' => $path]);
        }

        return response()->json($produit, 201);
    }

    public function show(Produit $produit)
    {
        $this->authorize('view', $produit);
        return $produit;
    }

    public function update(Request $request, Produit $produit)
    {
        $this->authorize('update', $produit);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'prix' => 'sometimes|numeric',
            'image' => 'nullable|image|max:2048'
        ]);

        $data = $request->only(['name', 'description', 'prix']);

        if ($request->hasFile('image')) {
            if ($produit->image) {
                Storage::disk('public')->delete($produit->image);
            }
            $path = $request->file('image')->store('produits', 'public');
            $data['image'] = $path;
        }

        $produit->update($data);

        return response()->json($produit);
    }

    public function destroy(Produit $produit)
    {
        $this->authorize('delete', $produit);

        if ($produit->image) {
            Storage::disk('public')->delete($produit->image);
        }

        $produit->delete();

        return response()->json(['message' => 'Produit supprimé']);
    }
}
