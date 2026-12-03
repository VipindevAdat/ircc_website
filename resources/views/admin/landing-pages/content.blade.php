@extends('admin.layouts.app')

@section('page-title', 'Landing Page Content ' . $landingPage->year)

@section('head')
<style>
    .content-row { border: 1px solid rgba(0, 0, 0, .15); border-radius: 8px; padding: 12px; margin-bottom: 12px; }
    .ck-editor__editable { min-height: 220px; color: #212529; }
</style>
@endsection

@section('content')
<div class="mb-4">
    <nav style="--bs-breadcrumb-divider: '>';" aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.landing-pages.index') }}">Landing Pages</a></li>
            <li class="breadcrumb-item active">{{ $landingPage->year }} content</li>
        </ol>
    </nav>
</div>

@if(session('success_message'))
    <div class="alert alert-success">{{ session('success_message') }}</div>
@endif
@if(session('error_message'))
    <div class="alert alert-danger">{{ session('error_message') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">
        Nothing was saved. Please correct the following. Choose any new files again.
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <p class="mb-2">
            Content of the <strong>{{ $landingPage->year }}</strong> page
            ({{ $landingPage->is_active ? 'Active: changes are public as soon as you save' : 'Inactive: not public' }}).
            A section with nothing filled in is hidden.
            Type <code>{year}</code> or <code>{short_year}</code> to insert {{ $landingPage->year }} or {{ substr((string) $landingPage->year, -2) }}.
        </p>
        <p class="text-muted small mb-2">
            Logos, top banner image and main video are on <a href="{{ route('admin.landing-pages.edit', $landingPage->id) }}">the page settings</a>.
            Speakers, committee and reviews are managed in their own admin menus.
        </p>
        @if($landingPage->is_active)
            <a href="{{ route('year.landing', $landingPage->year) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">View page</a>
        @endif

        @if($copySources->count())
            <hr>
            @if($landingPage->is_active)
                <p class="text-muted small mb-0">To copy content from another year, make this page Inactive first.</p>
            @else
                <form method="POST" action="{{ route('admin.landing-pages.content.copy', $landingPage->id) }}" class="d-flex gap-2 align-items-center flex-wrap"
                      onsubmit="return confirm('Replace ALL content of the {{ $landingPage->year }} page with a copy of the chosen year?');">
                    @csrf
                    <label for="source_id" class="mb-0">Copy content from</label>
                    <select name="source_id" id="source_id" class="form-select" style="width:auto;">
                        @foreach($copySources as $source)
                            <option value="{{ $source->id }}">{{ $source->year }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-outline-secondary">Copy</button>
                </form>
            @endif
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.landing-pages.content.update', $landingPage->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <ul class="nav nav-tabs mb-3" role="tablist">
                @foreach($schema as $sectionKey => $section)
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-{{ $sectionKey }}" role="tab">{{ $section['label'] }}</button>
                    </li>
                @endforeach
            </ul>

            <div class="tab-content">
                @foreach($schema as $sectionKey => $section)
                    <div class="tab-pane {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $sectionKey }}" role="tabpanel">
                        @if(!empty($section['help']))
                            <p class="text-muted small">{{ $section['help'] }}</p>
                        @endif

                        @foreach($section['fields'] as $key => $field)
                            @if($field['type'] !== 'list')
                                @include('admin.landing-pages.content-field', [
                                    'field' => $field,
                                    'value' => $content[$sectionKey][$key],
                                    'suffix' => "[$sectionKey][$key]",
                                ])
                            @else
                                <div class="mb-4" data-repeater-box>
                                    <h6>{{ $field['label'] }}</h6>
                                    <div data-rows>
                                        @foreach($content[$sectionKey][$key] as $index => $row)
                                            @include('admin.landing-pages.content-row', ['index' => $index, 'row' => $row])
                                        @endforeach
                                    </div>
                                    <template>
                                        @include('admin.landing-pages.content-row', ['index' => '__INDEX__', 'row' => []])
                                    </template>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-action="add">Add row</button>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>

            <hr>
            <button type="submit" class="btn btn-primary">Save content</button>
            <a href="{{ route('admin.landing-pages.index') }}" class="btn btn-secondary">Back</a>
            {{-- Must stay the last field: the server uses it to detect a cut-off request. --}}
            <input type="hidden" name="form_complete" value="1">
        </form>
    </div>
</div>
@endsection

@section('script')
<script src="{{ url('libs/ckeditor5/ckeditor.js') }}"></script>
<script>
    document.querySelectorAll('textarea.js-richtext').forEach(function (element) {
        ClassicEditor.create(element, {
            toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', '|', 'undo', 'redo']
        }).catch(function (error) { console.error(error); });
    });

    var newRowCounter = 0;
    document.querySelectorAll('[data-repeater-box]').forEach(function (box) {
        box.addEventListener('click', function (event) {
            var button = event.target.closest('[data-action]');
            if (!button) {
                return;
            }
            var rows = box.querySelector('[data-rows]');
            var row = button.closest('[data-row]');
            var action = button.getAttribute('data-action');

            if (action === 'add') {
                var html = box.querySelector('template').innerHTML.split('__INDEX__').join('new' + Date.now() + (newRowCounter++));
                rows.insertAdjacentHTML('beforeend', html);
            } else if (action === 'remove' && confirm('Remove this row? It is removed for good when you save.')) {
                row.remove();
            } else if (action === 'up' && row.previousElementSibling) {
                rows.insertBefore(row, row.previousElementSibling);
            } else if (action === 'down' && row.nextElementSibling) {
                rows.insertBefore(row.nextElementSibling, row);
            }
        });
    });
</script>
@endsection
