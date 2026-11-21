{{--
    Investor-facing list of VERIFIED transparency documents.
    Include on the public asset page:

        @include('partials.verified-documents', ['asset' => $asset])

    Download links only work for users who hold shares in the asset
    (see Admin\DocumentController@download). Non-shareholders see the list
    but get a 403 on download; wrap the link in a Holding check if you
    would rather hide the list entirely.
--}}
@php
    $verifiedDocuments = $asset->documents()->verified()->latest('reviewed_at')->get();
@endphp

<div class="card" style="margin-bottom: 24px;">
    <div class="section-title">Business Transparency</div>
    <p class="muted" style="font-size: 0.85rem; margin-bottom: 12px;">
        Documents submitted by the asset operator and verified by the platform.
    </p>

    @forelse($verifiedDocuments as $doc)
        <div style="display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--card-border);">
            <div>
                <strong>{{ $doc->title }}</strong>
                <div class="muted" style="font-size: 0.8rem;">
                    {{ $doc->typeLabel() }}
                    @if($doc->period) &middot; {{ $doc->period }} @endif
                    @if($doc->reported_amount !== null) &middot; Reported profit €{{ number_format($doc->reported_amount, 2) }} @endif
                    &middot; Verified {{ $doc->reviewed_at?->format('M d, Y') }}
                </div>
            </div>
            <a href="{{ route('documents.download', $doc->id) }}" style="color: var(--gold); font-weight: 600; font-size: 0.85rem; white-space: nowrap;">Download</a>
        </div>
    @empty
        <p class="muted" style="font-size: 0.9rem;">No verified documents have been published for this asset yet.</p>
    @endforelse
</div>
