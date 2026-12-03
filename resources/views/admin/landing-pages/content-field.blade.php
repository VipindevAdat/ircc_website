{{-- One input. Needs $field, $value and $suffix, for example "[hero][title]". --}}
@php
    $inputId = 'f' . preg_replace('/[^A-Za-z0-9_]+/', '-', $suffix);
@endphp
<div class="mb-3">
    <label class="form-label" for="{{ $inputId }}">{{ $field['label'] }}</label>

    @switch($field['type'])
        @case('textarea')
            <textarea class="form-control" id="{{ $inputId }}" name="content{{ $suffix }}" rows="3">{{ $value }}</textarea>
            @break
        @case('html')
            <textarea class="form-control js-richtext" id="{{ $inputId }}" name="content{{ $suffix }}" rows="8">{{ $value }}</textarea>
            @break
        @case('date')
            <input type="date" class="form-control" id="{{ $inputId }}" name="content{{ $suffix }}" value="{{ $value }}">
            @break
        @case('select')
            <select class="form-select" id="{{ $inputId }}" name="content{{ $suffix }}">
                @foreach($field['options'] as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected((string) $optionValue === $value)>{{ $optionLabel }}</option>
                @endforeach
            </select>
            @break
        @case('image')
        @case('video')
            <input type="hidden" name="content{{ $suffix }}" value="{{ $value }}">
            @if($value !== '')
                <div class="mb-2">
                    @if($field['type'] === 'image')
                        <img src="{{ url($value) }}" alt="" style="max-height:80px; max-width:220px; background:#ddd;">
                    @else
                        <video src="{{ url($value) }}" style="max-height:120px;" controls preload="none"></video>
                    @endif
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remove{{ $suffix }}" value="1" id="{{ $inputId }}-remove">
                        <label class="form-check-label" for="{{ $inputId }}-remove">Remove</label>
                    </div>
                </div>
            @endif
            <input type="file" class="form-control" id="{{ $inputId }}" name="files{{ $suffix }}"
                   accept="{{ $field['type'] === 'image' ? 'image/jpeg,image/png,image/gif,image/webp' : 'video/mp4,video/webm,video/ogg' }}">
            <div class="form-text">{{ $field['type'] === 'image' ? 'JPG, PNG, GIF or WebP, up to 5 MB.' : 'MP4, WebM or Ogg, up to 100 MB.' }}</div>
            @break
        @default
            <input type="text" class="form-control" id="{{ $inputId }}" name="content{{ $suffix }}" value="{{ $value }}">
    @endswitch

    @if(!empty($field['help']))
        <div class="form-text">{{ $field['help'] }}</div>
    @endif
</div>
