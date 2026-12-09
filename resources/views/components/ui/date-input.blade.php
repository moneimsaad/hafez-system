@props(['label' => null, 'name', 'value' => null, 'required' => false, 'type' => 'date'])
@php($helpId = $name.'-date-help')
@php($formatHint = $type === 'datetime' ? 'اكتب اليوم/الشهر/السنة ثم الوقت بنظام 24 ساعة وفق توقيت المنصة المحلي، أو اخترهما من التقويم.' : 'اكتب اليوم/الشهر/السنة، أو اختر التاريخ من التقويم.')
@php($describedBy = trim($helpId.' '.($attributes->get('aria-describedby') ?? '')))
<div class="mb-3">
    <label class="form-label" for="{{ $name }}">{{ $label ?? $name }} @if($required)<span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">مطلوب</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="text" inputmode="text" autocomplete="off" placeholder="{{ $type === 'datetime' ? 'يوم/شهر/سنة - ساعة:دقيقة' : 'يوم/شهر/سنة' }}" data-hafez-date="{{ $type }}" value="{{ old($name, $value) }}" {{ $required ? 'required' : '' }} aria-describedby="{{ $describedBy }}" @if($errors->has($name)) aria-invalid="true" @endif {{ $attributes->except('aria-describedby')->merge(['class' => 'form-control'.($errors->has($name) ? ' is-invalid' : '')]) }}>
    <div id="{{ $helpId }}" class="form-text">{{ $formatHint }}</div>
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
