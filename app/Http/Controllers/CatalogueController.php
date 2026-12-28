<?php

namespace App\Http\Controllers;

use App\Services\CatalogueDataService;
use App\Services\CataloguePdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CatalogueController extends Controller
{
    public function index(Request $request, CatalogueDataService $catalogueDataService)
    {
        $search = $request->query('q');
        $vertical = $request->query('vertical');
        $category = $request->query('category');

        $verticals = $catalogueDataService->getVerticals(
            is_string($search) ? $search : null,
            is_string($vertical) ? $vertical : null,
            is_string($category) ? $category : null,
        );
        $categories = $catalogueDataService->getAvailableCategories();

        return view('pages.products.catalogue', compact('verticals', 'categories', 'search', 'vertical', 'category'));
    }

    public function downloadPdf(CataloguePdfService $cataloguePdfService): Response
    {
        $pdf = $cataloguePdfService->getCataloguePdf();

        return response($pdf['bytes'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf['filename'].'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
