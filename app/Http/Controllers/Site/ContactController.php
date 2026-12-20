<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Banquet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function __invoke(Request $request): View
    {
        $venue = null;
        $slug = trim((string) $request->query('venue', ''));

        if ($slug !== '') {
            $venue = Banquet::query()
                ->approved()
                ->where('slug', $slug)
                ->first();
        }

        return view('site.contact', [
            'venue' => $venue,
        ]);
    }
}
