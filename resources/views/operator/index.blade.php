@extends('layouts.app')
@section('title', 'Operator Panel')

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <div>
            <h2>Operator Panel</h2>
            <span class="muted">Assets assigned to you. Upload profit reports and transparency documents for manager verification.</span>
        </div>
        <span class="badge positive" style="text-transform: uppercase; letter-spacing: 1px;">Role: Operator</span>
    </div>

    @if(session('success'))
        <div style="padding: 12px; background: rgba(0, 200, 100, 0.1); border: 1px solid green; margin-bottom: 20px; border-radius: 6px;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="padding: 12px; background: rgba(200, 0, 0, 0.1); border: 1px solid red; margin-bottom: 20px; border-radius: 6px;">
            {{ session('error') }}
        </div>
    @endif

    <div class="card">
        <div class="section-title">My Assets</div>
        <table style="width: 100%; text-align: left; border-collapse: collapse; margin-top: 12px;">
            <thead>
                <tr style="border-bottom: 1px solid var(--card-border);">
                    <th style="padding: 10px 0;">Asset</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Circulating Shares</th>
                    <th>Documents</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $asset)
                    <tr style="border-bottom: 1px solid var(--card-border);">
                        <td style="padding: 10px 0;"><strong>{{ $asset->title }}</strong></td>
                        <td>{{ $asset->category }}</td>
                        <td>
                            <span class="badge {{ $asset->status === 'active' ? 'positive' : 'neutral' }}">{{ ucfirst($asset->status) }}</span>
                        </td>
                        <td>{{ number_format($asset->total_shares - $asset->available_shares) }} / {{ number_format($asset->total_shares) }}</td>
                        <td>
                            {{ $asset->documents_count }}
                            @if($asset->pending_documents_count)
                                <span class="muted" style="font-size: 0.8rem;">({{ $asset->pending_documents_count }} pending)</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('operator.assets.show', $asset->id) }}" style="color: var(--gold); font-weight: 600; font-size: 0.85rem;">Manage &amp; Upload</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="muted" style="text-align: center; padding: 15px 0;">No assets have been assigned to you yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
