{{-- Needs $years. Pass autoSubmit => true when the filter sits in a plain GET form. --}}
<select name="year" id="year-filter" class="form-select filter" aria-label="Filter by year"
    @if(!empty($autoSubmit)) onchange="this.form.submit()" @endif>
    <option value="">All years</option>
    @foreach($years as $year)
        <option value="{{ $year }}" @selected((string) request('year') === (string) $year)>{{ $year }}</option>
    @endforeach
</select>
