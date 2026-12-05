@php($value = $value ?? '')
@if(in_array($field->type, ['textarea'], true))
<textarea name="{{ $name }}" rows="3" @required($field->is_required)>{{ is_array($value) ? implode(',', $value) : $value }}</textarea>
@elseif($field->type === 'radio')
<div class="stack">@foreach($field->options as $option)<label class="checkbox-line"><input type="radio" name="{{ $name }}" value="{{ $option->value }}" @checked((string)$value === (string)$option->value) @required($field->is_required)>{{ $option->label }}</label>@endforeach</div>
@elseif(in_array($field->type, ['select', 'multiselect'], true))
<select name="{{ $name }}{{ $field->type === 'multiselect' ? '[]' : '' }}" @required($field->is_required) @multiple($field->type === 'multiselect')>
    @if($field->type !== 'multiselect')<option value="">Wybierz</option>@endif
    @foreach($field->options as $option)<option value="{{ $option->value }}" @selected($field->type === 'multiselect' ? in_array($option->value, (array) $value, true) : (string)$value === (string)$option->value)>{{ $option->label }}</option>@endforeach
</select>
@elseif($field->type === 'checkbox')
<input type="checkbox" name="{{ $name }}" value="1" @checked($value) @required($field->is_required)>
@else
<input type="{{ $field->type === 'phone' ? 'tel' : $field->type }}" name="{{ $name }}" value="{{ is_array($value) ? implode(',', $value) : $value }}" @required($field->is_required)>
@endif
