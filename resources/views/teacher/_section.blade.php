{{-- Section picker. Needs $sections and $section. Extra fields go in the slot of the including page. --}}
<label class="visually-hidden" for="section">Section</label>
<select class="form-select w-auto mw-100" id="section" name="section" onchange="this.form.submit()">
    @foreach ($sections as $s)<option value="{{ $s->id }}" @selected($s->id === $section->id)>{{ $s->label() }}</option>@endforeach
</select>
<noscript><button class="btn btn-outline-primary">Show</button></noscript>
