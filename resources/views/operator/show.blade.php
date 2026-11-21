@extends('layouts.app')
@section('title', 'Operator - ' . $asset->title)

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <div>
            <h2>{{ $asset->title }}</h2>
            <span class="muted">{{ $asset->category }} &middot; {{ $asset->country }}</span>
        </div>
        <a href="{{ route('operator.index') }}" class="muted">&larr; Back to my assets</a>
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

    @if($errors->any())
        <div style="padding: 12px; background: rgba(200, 0, 0, 0.1); border: 1px solid red; margin-bottom: 20px; border-radius: 6px;">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <!-- UPLOAD FORM -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="section-title">Upload Document</div>
        <p class="muted" style="font-size: 0.85rem; margin-bottom: 16px;">
            Uploaded documents stay private until a manager verifies them. Accepted: PDF, Excel, CSV, Word, JPG, PNG (max 20&nbsp;MB).
        </p>
        <form action="{{ route('operator.documents.upload', $asset->id) }}" method="POST" enctype="multipart/form-data" style="display: grid; gap: 16px;">
            @csrf

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <label for="type">Document Type</label>
                    <select name="type" id="type" required style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                        @foreach($types as $value => $label)
                            <option value="{{ $value }}" {{ old('type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="title">Title</label>
                    <input type="text" name="title" id="title" value="{{ old('title') }}" placeholder="e.g. Q3 2026 profit statement" required maxlength="255" style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <label for="period">Period (optional)</label>
                    <input type="text" name="period" id="period" value="{{ old('period') }}" placeholder="e.g. 2026-Q3" maxlength="50" style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                </div>
                <div>
                    <label for="reported_amount">Reported Profit (€) - required for profit reports</label>
                    <input type="number" step="0.01" min="0" name="reported_amount" id="reported_amount" value="{{ old('reported_amount') }}" placeholder="e.g. 5000.00" style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                </div>
            </div>

            <div>
                <label for="file">File</label>
                <input type="file" name="file" id="file" accept=".pdf,.xlsx,.csv,.doc,.docx,.jpg,.jpeg,.png" required>
            </div>

            <button type="submit" class="btn btn-gold" style="padding: 10px 16px; cursor: pointer; border: none; font-weight: bold; max-width: 250px;">
                Upload for Verification
            </button>
        </form>
    </div>

    <!-- DOCUMENT HISTORY -->
    <div class="card">
        <div class="section-title">My Documents</div>
        <table style="width: 100%; text-align: left; border-collapse: collapse; margin-top: 12px;">
            <thead>
                <tr style="border-bottom: 1px solid var(--card-border);">
                    <th style="padding: 10px 0;">Document</th>
                    <th>Period</th>
                    <th>Reported</th>
                    <th>Status</th>
                    <th>Uploaded</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                    <tr style="border-bottom: 1px solid var(--card-border);">
                        <td style="padding: 10px 0;">
                            <strong>{{ $doc->title }}</strong>
                            <div class="muted" style="font-size: 0.8rem;">
                                {{ $doc->typeLabel() }} &middot;
                                <a href="{{ route('documents.download', $doc->id) }}" style="color: var(--gold); font-weight: 600;">{{ $doc->original_name }}</a>
                            </div>
                            @if($doc->status === 'rejected' && $doc->rejection_reason)
                                <div style="font-size: 0.8rem; color: #f87171; margin-top: 4px;">
                                    Rejected: {{ $doc->rejection_reason }}
                                </div>
                            @endif
                        </td>
                        <td>{{ $doc->period ?? '—' }}</td>
                        <td>{{ $doc->reported_amount !== null ? '€' . number_format($doc->reported_amount, 2) : '—' }}</td>
                        <td>
                            <span class="badge {{ $doc->status === 'verified' ? 'positive' : 'neutral' }}"
                                  @if($doc->status === 'rejected') style="color: #f87171;" @endif>
                                {{ ucfirst($doc->status) }}
                            </span>
                            @if($doc->reviewed_at)
                                <div class="muted" style="font-size: 0.75rem;">{{ $doc->reviewed_at->format('M d, Y') }}</div>
                            @endif
                        </td>
                        <td class="muted">{{ $doc->created_at->format('M d, Y H:i') }}</td>
                        <td>
                            @if($doc->status === 'pending')
                                <form action="{{ route('operator.documents.destroy', $doc->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Withdraw this document?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger-outline btn-sm" style="padding: 6px 12px; cursor: pointer; color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.1); border-radius: 6px;">
                                        Withdraw
                                    </button>
                                </form>
                            @else
                                <span class="muted" style="font-size: 0.85rem;">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="muted" style="text-align: center; padding: 15px 0;">No documents uploaded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
