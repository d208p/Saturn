<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssetDocument;
use App\Models\Holding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    /**
     * Manager verifies or rejects an operator-submitted document.
     * Re-checked here so it stays safe even if the route is moved by mistake.
     */
    public function review(Request $request, AssetDocument $document)
    {
        abort_unless(auth()->user()->isManager(), 403);

        $data = $request->validate([
            'decision'         => 'required|in:verified,rejected',
            'rejection_reason' => 'required_if:decision,rejected|nullable|string|max:1000',
        ]);

        $document->update([
            'status'           => $data['decision'],
            'reviewed_by'      => auth()->id(),
            'reviewed_at'      => now(),
            'rejection_reason' => $data['decision'] === 'rejected' ? $data['rejection_reason'] : null,
        ]);

        return back()->with('success', "Document \"{$document->title}\" marked as {$data['decision']}.");
    }

    /**
     * Streams a document from the private disk after an access check.
     *
     *  - managers / accountants: everything
     *  - operator: documents of their own assets
     *  - shareholders: VERIFIED documents of assets they hold shares in
     */
    public function download(AssetDocument $document)
    {
        $user = auth()->user();

        $allowed = $user->isManager()
            || $user->isAccountant()
            || ($user->isOperator() && $document->asset->operator_id === $user->id)
            || (
                $document->status === 'verified'
                && Holding::where('user_id', $user->id)
                    ->where('asset_id', $document->asset_id)
                    ->where('shares_owned', '>', 0)
                    ->exists()
            );

        abort_unless($allowed, 403);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }
}
