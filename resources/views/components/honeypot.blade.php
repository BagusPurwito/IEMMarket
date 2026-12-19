@php
    $fieldName = \App\Http\Middleware\VerifyHoneypot::FIELD_NAME;
@endphp
<div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">
    <label for="{{ $fieldName }}_input">Website</label>
    <input type="text" id="{{ $fieldName }}_input" name="{{ $fieldName }}" value="" tabindex="-1" autocomplete="off">
</div>
