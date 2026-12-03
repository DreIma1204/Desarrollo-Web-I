<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentCompareController extends Controller
{
    public function show(Request $request, Document $document): View
    {
        $validated = $request->validate([
            'from' => ['required', 'integer'],
            'to' => ['required', 'integer', 'different:from'],
        ]);
        $versions = $document->versions()->whereIn('id', [$validated['from'], $validated['to']])->get()->keyBy('id');
        abort_unless($versions->count() === 2, 404);
        $from = $versions->get((int) $validated['from']);
        $to = $versions->get((int) $validated['to']);

        return view('documents.compare', compact('document', 'from', 'to'));
    }
}
