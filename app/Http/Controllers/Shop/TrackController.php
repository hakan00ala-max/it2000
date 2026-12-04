<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\ClickEvent;
use Illuminate\Http\Request;

class TrackController extends Controller
{
    private const ALLOWED = ['call_click', 'map_google', 'map_neshan', 'map_balad', 'share_click', 'share_copy'];

    public function click(Request $r)
    {
        $e = (string) $r->input('event');
        if (in_array($e, self::ALLOWED, true)) {
            ClickEvent::create(['event' => $e, 'page_path' => substr((string) $r->input('page'), 0, 250), 'visitor_token' => $r->cookie('vt'), 'created_at' => now()]);
        }

        return response()->noContent();
    }
}
