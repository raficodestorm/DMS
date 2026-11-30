<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Slide;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $staticUrls = [
            ['loc' => route('home-page'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('shop'),      'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('deals'),     'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('about'),     'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('contact'),   'priority' => '0.6', 'changefreq' => 'monthly'],
        ];

        $products = Product::where('status', 1)
            ->select(['id', 'updated_at'])
            ->latest('updated_at')
            ->get();

        $slides = Slide::active()
            ->ordered()
            ->select(['id', 'updated_at'])
            ->get();

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($staticUrls as $item) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e($item['loc']) . "</loc>\n";
            $xml .= '    <changefreq>' . $item['changefreq'] . "</changefreq>\n";
            $xml .= '    <priority>' . $item['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($slides as $slide) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e(route('slide.offers', $slide->id)) . "</loc>\n";
            if ($slide->updated_at) {
                $xml .= '    <lastmod>' . $slide->updated_at->toAtomString() . "</lastmod>\n";
            }
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.7</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($products as $product) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . e(route('products.show', $product->id)) . "</loc>\n";
            if ($product->updated_at) {
                $xml .= '    <lastmod>' . $product->updated_at->toAtomString() . "</lastmod>\n";
            }
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.8</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
