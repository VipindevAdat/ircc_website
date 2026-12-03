{{-- One row of a list field. Needs $field, $sectionKey, $key, $index and $row. --}}
<div class="content-row" data-row>
    <div class="d-flex justify-content-end gap-1 mb-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-action="up" title="Move up">&uarr;</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-action="down" title="Move down">&darr;</button>
        <button type="button" class="btn btn-sm btn-outline-danger" data-action="remove">Remove</button>
    </div>
    @foreach($field['fields'] as $rowKey => $rowField)
        @include('admin.landing-pages.content-field', [
            'field' => $rowField,
            'value' => $row[$rowKey] ?? '',
            'suffix' => "[$sectionKey][$key][$index][$rowKey]",
        ])
    @endforeach
</div>
