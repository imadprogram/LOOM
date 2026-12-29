@extends('layouts.console')
@section('title','Listing reports')
@section('heading')Listing <em>reports.</em>@endsection
@section('workspace')
    <div class="sheet">
        @forelse($reports as $report)
            <div class="admin-row" style="--order:{{ $loop->index }}">
                <div class="lead">
                    @if($report->annonce)
                        <a href="{{ route('product.details',$report->annonce->id) }}">{{ $report->annonce->title }} ↗</a>
                    @else Listing unavailable @endif
                    <small>Reported by {{ $report->user?->first_name }} #{{ $report->user_id }} · {{ $report->created_at?->diffForHumans() }}</small>
                    <p>{{ $report->reason }}</p>
                </div>
                <span class="tag {{ $report->status }}">{{ ucfirst($report->status) }}</span>
                @if($report->status === 'pending')
                    <form method="post" action="{{ route('resolve.report',$report->id) }}" data-confirm="Resolve this report?" data-note="This closes the report and leaves the listing unchanged.">
                        @csrf @method('PATCH')
                        <button class="pill solid">Resolve</button>
                    </form>
                @endif
            </div>
        @empty<p class="empty">No reports to review.</p>@endforelse
    </div>
    @include('components.admin-pages',['items'=>$reports])
@endsection
