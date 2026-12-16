{{-- Renders one TeamCategory node from TeamCategory::publicTree(): its members, then its sub-categories (recursive).
     $category: node; $depth: 0 for the page root (no heading); $variant: 'committee' | 'speaker' --}}
@php
    $depth = $depth ?? 0;
    $variant = $variant ?? 'committee';
    $headingTag = 'h' . min(6, ($variant === 'speaker' ? 2 : 3) + max(0, $depth - 1));
@endphp
@if($depth > 0)
    @if($variant === 'speaker')
    <div class="speaker-panel">
        <div class="speaker-panel-title">
            <{{ $headingTag }}>{{ $category->name }}</{{ $headingTag }}>
        </div>
    @else
    <div class="section-head text-center mt-4">
        <{{ $headingTag }} class="section-title">{{ $category->name }}</{{ $headingTag }}>
    </div>
    @endif
@endif
@if($category->members->isNotEmpty())
<div class="row committee-members justify-content-center">
    @foreach($category->members as $member)
        @include('partials.team-card', ['member' => $member])
    @endforeach
</div>
@endif
@foreach($category->publicChildren as $child)
    @include('partials.team-category-section', ['category' => $child, 'depth' => $depth + 1, 'variant' => $variant])
@endforeach
@if($depth > 0 && $variant === 'speaker')
    </div>
@endif
