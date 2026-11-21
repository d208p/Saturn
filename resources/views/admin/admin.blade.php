@extends('layouts.app')
@section('title', 'Admin Panel')

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <div>
            <h2>Admin Panel</h2>
            <span class="muted">
                {{ auth()->user()->isManager() ? 'Platform administration, revenue analytics, and asset management' : 'Financial metrics, fee ledger, and profit distributions' }}
            </span>
        </div>
        <span class="badge positive" style="text-transform: uppercase; letter-spacing: 1px;">
            Role: {{ auth()->user()->role ?? 'Admin' }}
        </span>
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

    <!-- Platform Financial Metrics (Visible to Managers & Accountants) -->
    <div class="grid grid-3" style="margin-bottom: 24px;">
        <div class="card" style="border-left: 4px solid #ffd700;">
            <div class="stat-label">Total Platform Fees Earned</div>
            <div class="stat-value" style="color: #ffd700;">€{{ number_format($stats['total_fees_collected'] ?? 0, 2) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Fees Collected Today</div>
            <div class="stat-value">€{{ number_format($stats['today_fees'] ?? 0, 2) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Total User Cash Balances</div>
            <div class="stat-value">€{{ number_format($stats['total_user_balances'] ?? 0, 2) }}</div>
        </div>
    </div>

    <!-- Platform User Stats -->
    <div class="grid grid-3" style="margin-bottom: 24px;">
        <div class="card">
            <div class="stat-label">Total Registered Users</div>
            <div class="stat-value">{{ $stats['total_users'] ?? 0 }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Total Assets Emitted</div>
            <div class="stat-value">{{ $stats['total_assets'] ?? 0 }}</div>
        </div>
        <div class="card">
            <div class="stat-label">Total Transaction Volume</div>
            <div class="stat-value">€{{ number_format($stats['total_volume'] ?? 0, 2) }}</div>
        </div>
    </div>

    <!-- RECENT PLATFORM FEES TABLE (Visible to Managers & Accountants) -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="section-title">Recent Fee Earnings</div>
        <table style="width: 100%; text-align: left; border-collapse: collapse; margin-top: 12px;">
            <thead>
                <tr style="border-bottom: 1px solid var(--card-border);">
                    <th style="padding: 10px 0;">User</th>
                    <th>Asset</th>
                    <th>Source</th>
                    <th>Rate</th>
                    <th>Amount Earned</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentFees as $fee)
                    <tr style="border-bottom: 1px solid var(--card-border);">
                        <td style="padding: 10px 0;">{{ $fee->user->name ?? 'User #' . $fee->user_id }}</td>
                        <td>{{ $fee->asset->title ?? 'N/A' }}</td>
                        <td><span style="text-transform: capitalize;">{{ str_replace('_', ' ', $fee->source) }}</span></td>
                        <td>{{ number_format($fee->fee_percentage, 1) }}%</td>
                        <td style="color: #00e676; font-weight: bold;">+€{{ number_format($fee->amount, 2) }}</td>
                        <td class="muted">{{ $fee->created_at->format('M d, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="muted" style="text-align: center; padding: 15px 0;">No platform fees recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- DISTRIBUTE PROFITS FORM (Visible to Managers & Accountants) -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="section-title">Distribute Profits (Dividends)</div>
        <p class="muted" style="font-size: 0.85rem; margin-bottom: 16px;">
            Distribute a specific profit amount across all users who currently own shares in an asset. The system will calculate the split automatically based on how many shares each user holds.
        </p>
        <form action="{{ route('admin.assets.distribute') }}" method="POST" style="display: grid; gap: 16px;">
            @csrf
            <div>
                <label>Select Asset</label>
                <select name="asset_id" required style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                    <option value="">-- Choose an active asset --</option>
                    @foreach($assets as $asset)
                        <option value="{{ $asset->id }}">{{ $asset->title }} ({{ $asset->total_shares - $asset->available_shares }} shares circulating)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Total Amount to Distribute (€)</label>
                <input type="number" step="0.01" name="total_amount" placeholder="e.g. 5000.00" required style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
            </div>
            <button type="submit" class="btn btn-gold" style="padding: 10px 16px; cursor: pointer; border: none; font-weight: bold; max-width: 250px;">
                Distribute to Shareholders
            </button>
        </form>
    </div>

    {{-- ============================================================== --}}
    {{-- 🔒 MANAGER-ONLY SECTIONS                                       --}}
    {{-- ============================================================== --}}
    @if(auth()->user()->isManager())

        <!-- PENDING OPERATOR DOCUMENTS (manager verification queue) -->
        <div class="card" style="margin-bottom: 24px; {{ $pendingDocuments->count() ? 'border-left: 4px solid #ffd700;' : '' }}">
            <div class="section-title">
                Documents Awaiting Verification
                @if($pendingDocuments->count())
                    <span class="badge neutral" style="margin-left: 8px;">{{ $pendingDocuments->count() }}</span>
                @endif
            </div>
            <p class="muted" style="font-size: 0.85rem; margin-bottom: 16px;">
                Operator-submitted profit reports and transparency documents. Only verified documents become visible to shareholders.
            </p>
            <table style="width: 100%; text-align: left; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--card-border);">
                        <th style="padding: 10px 0;">Asset</th>
                        <th>Document</th>
                        <th>Period</th>
                        <th>Reported Amount</th>
                        <th>Uploaded By</th>
                        <th>Review</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingDocuments as $doc)
                        <tr style="border-bottom: 1px solid var(--card-border);">
                            <td style="padding: 10px 0;"><strong>{{ $doc->asset->title }}</strong></td>
                            <td>
                                {{ $doc->title }}
                                <div class="muted" style="font-size: 0.8rem;">
                                    {{ $doc->typeLabel() }} &middot;
                                    <a href="{{ route('documents.download', $doc->id) }}" style="color: var(--gold); font-weight: 600;">Download</a>
                                </div>
                            </td>
                            <td>{{ $doc->period ?? '—' }}</td>
                            <td>{{ $doc->reported_amount !== null ? '€' . number_format($doc->reported_amount, 2) : '—' }}</td>
                            <td class="muted">
                                {{ $doc->uploader->name ?? 'User #' . $doc->uploaded_by }}
                                <div style="font-size: 0.8rem;">{{ $doc->created_at->format('M d, Y H:i') }}</div>
                            </td>
                            <td>
                                <form action="{{ route('admin.documents.review', $doc->id) }}" method="POST" style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                    @csrf
                                    <input type="text" name="rejection_reason" placeholder="Reason (required to reject)" maxlength="1000"
                                           style="padding: 6px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px; min-width: 190px;">
                                    <button type="submit" name="decision" value="verified" class="btn btn-gold btn-sm" style="padding: 6px 12px; cursor: pointer;">
                                        Verify
                                    </button>
                                    <button type="submit" name="decision" value="rejected" class="btn btn-danger-outline btn-sm"
                                            style="padding: 6px 12px; cursor: pointer; color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.1); border-radius: 6px;">
                                        Reject
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="muted" style="text-align: center; padding: 15px 0;">No documents waiting for review.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- CREATE BUYOUT OFFER FORM -->
        <div class="card" style="margin-bottom: 24px;">
            <div class="section-title">List Corporate Buyout Offer</div>
            <p class="muted" style="font-size: 0.85rem; margin-bottom: 16px;">
                Initiate a corporate buyout voting process for an asset. Shareholder voting will be share-weighted (66% threshold to pass).
            </p>
            <form action="{{ route('admin.buyout.create') }}" method="POST" style="display: grid; gap: 16px;">
                @csrf
                <div>
                    <label>Select Asset</label>
                    <select name="asset_id" required style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                        <option value="">-- Choose an active asset --</option>
                        @foreach($assets->where('status', 'funded') as $asset)
                            <option value="{{ $asset->id }}">{{ $asset->title }} (€{{ number_format($asset->total_valuation, 2) }} Valuation)</option>
                        @endforeach
                    </select>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div>
                        <label>Purchasing Entity / Buyer Name</label>
                        <input type="text" name="buyer_name" placeholder="e.g. Blackstone Horizon Group" required style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                    </div>
                    <div>
                        <label>Offered Buyout Amount (€)</label>
                        <input type="number" step="0.01" name="offered_amount" placeholder="e.g. 1200000.00" required style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                    </div>
                </div>
                <div>
                    <label>Voting Window (Days)</label>
                    <input type="number" name="voting_days" value="7" min="1" max="30" required style="width: 100%; padding: 8px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                </div>
                <button type="submit" class="btn btn-gold" style="padding: 10px 16px; cursor: pointer; border: none; font-weight: bold; max-width: 250px;">
                    List Buyout Proposal
                </button>
            </form>
        </div>

        <!-- ACTIVE BUYOUT PROPOSALS MANAGEMENT TABLE -->
        <div class="card" style="margin-bottom: 24px;">
            <div class="section-title">Corporate Buyout Orders & Approvals</div>
            <table style="width: 100%; text-align: left; border-collapse: collapse; margin-top: 12px;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--card-border);">
                        <th style="padding: 10px 0;">Asset</th>
                        <th>Buyer</th>
                        <th>Offer Amount</th>
                        <th>YES Votes</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($buyoutProposals as $proposal)
                        @php
                            $totalShares = $proposal->asset->total_shares;
                            $yesVotes = $proposal->totalYesVotes();
                            $yesPercent = $totalShares > 0 ? round(($yesVotes / $totalShares) * 100, 1) : 0;
                        @endphp
                        <tr style="border-bottom: 1px solid var(--card-border);">
                            <td style="padding: 10px 0;"><strong>{{ $proposal->asset->title }}</strong></td>
                            <td>{{ $proposal->buyer_name }}</td>
                            <td>€{{ number_format($proposal->offered_amount, 2) }}</td>
                            <td>
                                <span style="color: {{ $yesPercent >= 66 ? '#00e676' : '#fff' }}; font-weight: bold;">
                                    {{ $yesPercent }}%
                                </span>
                                ({{ number_format($yesVotes) }} / {{ number_format($totalShares) }})
                            </td>
                            <td>
                                <span class="badge {{ $proposal->status === 'completed' ? 'positive' : 'neutral' }}">
                                    {{ str_replace('_', ' ', ucfirst($proposal->status)) }}
                                </span>
                            </td>
                            <td>
                                @if(in_array($proposal->status, ['voting', 'approved_pending_payout']) && $yesPercent >= 66)
                                    <form action="{{ route('admin.buyout.approve', $proposal->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-gold btn-sm" style="padding: 6px 12px; cursor: pointer;">
                                            Execute & Pay Shareholders
                                        </button>
                                    </form>
                                @elseif($proposal->status === 'completed')
                                    <span class="muted" style="font-size: 0.85rem;">Paid & Closed</span>
                                @else
                                    <span class="muted" style="font-size: 0.85rem;">Awaiting 66%</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="muted" style="text-align: center; padding: 15px 0;">No corporate buyout proposals active.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Create New Opportunity Form -->
        <div class="card" style="margin-bottom: 24px;">
            <div class="section-title">Emit New Investment Opportunity</div>

            <form
                action="{{ route('admin.assets.store') }}"
                method="POST"
                enctype="multipart/form-data"
                style="display: grid; gap: 16px; margin-top: 16px;"
            >
                @csrf

                <div>
                    <label>Title</label>
                    <input type="text" name="title" required style="width: 100%; padding: 8px;">
                </div>

                <div>
                    <label>Category</label>
                    <input type="text" name="category" placeholder="e.g. Hospitality, Energy" required style="width: 100%; padding: 8px;">
                </div>

                <div>
                    <label>Country</label>
                    <input type="text" name="country" placeholder="e.g. Romania" required style="width: 100%; padding: 8px;">
                </div>

                <div class="field">
                    <label for="images">Asset Images (Select multiple)</label>
                    <input type="file" name="images[]" id="images" multiple accept="image/png, image/jpeg, image/webp" required>
                    <p class="field-hint">You can select multiple photos to feature in the asset gallery carousel.</p>
                </div>

                <div>
                    <label>Valuation (€)</label>
                    <input type="number" step="0.01" name="total_valuation" required style="width: 100%; padding: 8px;">
                </div>

                <div>
                    <label>Total Shares</label>
                    <input type="number" name="total_shares" required style="width: 100%; padding: 8px;">
                </div>

                <div>
                    <label>Share Price (€)</label>
                    <input type="number" step="0.01" name="share_price" required style="width: 100%; padding: 8px;">
                </div>

                <div>
                    <label>Description</label>
                    <textarea name="description" style="width: 100%; padding: 8px;"></textarea>
                </div>

                <button type="submit" style="padding: 10px 16px; cursor: pointer;">
                    Emit Opportunity
                </button>
            </form>
        </div>

        <!-- Active Opportunities List -->
        <div class="card" style="margin-bottom: 24px;">
            <div class="section-title">Emitted Opportunities</div>
            <table style="width: 100%; text-align: left; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--card-border);">
                        <th style="padding: 10px 0;">Title</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Available Shares</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $asset)
                        <tr style="border-bottom: 1px solid var(--card-border);">
                            <td style="padding: 10px 0;"><strong>{{ $asset->title }}</strong></td>
                            <td>{{ $asset->category }}</td>
                            <td>€{{ number_format($asset->share_price, 2) }}</td>
                            <td>{{ number_format($asset->available_shares) }} / {{ number_format($asset->total_shares) }}</td>
                            <td>
                                <span class="badge {{ $asset->status === 'active' ? 'positive' : 'neutral' }}">
                                    {{ ucfirst($asset->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.assets.edit', $asset->id) }}" style="color: var(--gold); font-weight: 600; font-size: 0.85rem; margin-right: 12px;">Edit Details</a>
                                @if($asset->status === 'active')
                                    <form action="{{ route('admin.assets.endTerm', $asset->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to terminate this opportunity? All shareholders will be refunded at €{{ number_format($asset->share_price, 2) }}/share.');">
                                        @csrf
                                        <button type="submit" class="btn btn-danger-outline btn-sm" style="padding: 6px 12px; cursor: pointer; color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.1); border-radius: 6px;">
                                            End Term
                                        </button>
                                    </form>
                                @else
                                    <span class="muted" style="font-size: 0.85rem;">N/A</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="muted" style="text-align: center; padding: 15px 0;">No opportunities emitted yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- ADMIN & ROLE MANAGEMENT TABLE -->
        <div class="card">
            <div class="section-title">Admin Access & Role Management</div>
            <p class="muted" style="font-size: 0.85rem; margin-bottom: 16px;">
                Admins must be a Manager or Accountant. Operators are regular (non-admin) users who manage the assets assigned to them (assign operators on each asset's Edit page). Removing the operator role releases their assets.
            </p>
            <table style="width: 100%; text-align: left; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--card-border);">
                        <th style="padding: 10px 0;">User</th>
                        <th>Email</th>
                        <th>Admin Status</th>
                        <th>Assigned Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $managedUser)
                        <tr style="border-bottom: 1px solid var(--card-border);">
                            <td style="padding: 10px 0;">
                                <strong>{{ $managedUser->name }}</strong>
                                @if($managedUser->id === auth()->id())
                                    <span class="muted" style="font-size: 0.8rem;">(You)</span>
                                @endif
                            </td>
                            <td class="muted">{{ $managedUser->email }}</td>
                            @if($managedUser->id === auth()->id())
                                <td><span class="badge positive">Admin</span></td>
                                <td style="text-transform: capitalize;">{{ $managedUser->role }}</td>
                                <td class="muted" style="font-size: 0.85rem;">Locked</td>
                            @else
                                <form action="{{ route('admin.users.role', $managedUser->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <td>
                                        <select name="is_admin" onchange="const roleSel = this.closest('tr').querySelector('select[name=role]'); if (this.value === '0' && roleSel.value !== 'operator') roleSel.value = '';" style="padding: 6px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                                            <option value="0" {{ !$managedUser->is_admin ? 'selected' : '' }}>Regular User</option>
                                            <option value="1" {{ $managedUser->is_admin ? 'selected' : '' }}>Admin</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="role" style="padding: 6px; background: rgba(0,0,0,0.2); border: 1px solid var(--card-border); color: #fff; border-radius: 6px;">
                                            <option value="">-- Select Role --</option>
                                            <option value="accountant" {{ $managedUser->role === 'accountant' ? 'selected' : '' }}>Accountant</option>
                                            <option value="manager" {{ $managedUser->role === 'manager' ? 'selected' : '' }}>Manager</option>
                                            <option value="operator" {{ $managedUser->role === 'operator' ? 'selected' : '' }}>Operator</option>
                                        </select>
                                    </td>
                                    <td>
                                        <button type="submit" class="btn btn-gold btn-sm" style="padding: 6px 12px; cursor: pointer;">
                                            Save
                                        </button>
                                    </td>
                                </form>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    @endif
@endsection