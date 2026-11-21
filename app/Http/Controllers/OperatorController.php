<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetDocument;
use Illuminate\Http\Request;

class OperatorController extends Controller
{
    /**
     * List the assets assigned to the logged-in operator.
     */
    public function index()
    {
        $assets = auth()->user()
            ->operatedAssets()
            ->withCount([
                'documents',
                'documents as pending_documents_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->orderBy('title')
            ->get();

        return view('operator.index', compact('assets'));
    }

    /**
     * Asset page: upload form + the operator's document history.
     */
    public function show(Asset $asset)
    {
        $this->authorizeAsset($asset);

        $documents = $asset->documents()->with('reviewer')->latest()->get();
        $types = AssetDocument::TYPES;

        return view('operator.show', compact('asset', 'documents', 'types'));
    }

    /**
     * Upload a business-transparency document. Always starts as "pending".
     */
    public function upload(Request $request, Asset $asset)
    {
        $this->authorizeAsset($asset);

        $data = $request->validate([
            'type'            => 'required|in:' . implode(',', array_keys(AssetDocument::TYPES)),
            'title'           => 'required|string|max:255',
            'period'          => 'nullable|string|max:50',
            'reported_amount' => 'nullable|numeric|min:0|max:999999999999',
            'file'            => 'required|file|mimes:pdf,xlsx,csv,doc,docx,jpg,jpeg,png|max:20480',
        ]);

        // A profit report without a figure is useless for verification
        if ($data['type'] === 'profit_report' && !isset($data['reported_amount'])) {
            return back()
                ->withInput()
                ->withErrors(['reported_amount' => 'Enter the reported profit amount for a profit report.']);
        }

        $file = $request->file('file');

        $asset->documents()->create([
            'uploaded_by'     => auth()->id(),
            'type'            => $data['type'],
            'title'           => $data['title'],
            'period'          => $data['period'] ?? null,
            'reported_amount' => $data['reported_amount'] ?? null,
            // Private disk (storage/app/private) - never publicly reachable
            'file_path'       => $file->store("asset-documents/{$asset->id}", 'local'),
            'original_name'   => $file->getClientOriginalName(),
            'status'          => 'pending',
        ]);

        return back()->with('success', 'Document uploaded. It will be visible to investors once a manager verifies it.');
    }

    /**
     * Operators may delete their own documents only while still pending.
     */
    public function destroy(AssetDocument $document)
    {
        $this->authorizeAsset($document->asset);

        if ($document->status !== 'pending') {
            return back()->with('error', 'Only pending documents can be withdrawn.');
        }

        \Illuminate\Support\Facades\Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Document withdrawn.');
    }

    private function authorizeAsset(Asset $asset): void
    {
        abort_unless($asset->operator_id === auth()->id(), 403);
    }
}
