@php
    if(!isset($type))
        $type = "text";

    if(!isset($value))
        $value = null;

    if(!isset($attribute))
        $attribute = '';
@endphp

<div class="form-group">
    <label for="{{$name}}">{{$label}}</label>
@if ($type === 'password')
    <div class="password-input">
        <input class="{{$class}}" value="{{$value}}" type="{{$type}}" name="{{$name}}" id="{{$name}}" {{$attribute}}>
        <button type="button" class="password-input-toggle" data-password-toggle="{{$name}}"
            data-show-label="{{ trans('admin.Show password') }}" data-hide-label="{{ trans('admin.Hide password') }}"
            aria-label="{{ trans('admin.Show password') }}">
            <i class="fas fa-eye"></i>
        </button>
    </div>
@else
    <input class="{{$class}}" value="{{$value}}" type="{{$type}}" name="{{$name}}" id="{{$name}}" {{$attribute}}>
@endif
    @error($name)
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

{{-- <div class="col-lg-6">
    @include('components.form.input', [
        'type' => 'text',
        'name' => "name",
        'label' => 'label',
        'value' => 20,
        'attribute' => 'required',
        'class' => 'form-control',
    ])
</div> --}}