@if($errors->any())
    <div class="alert alert-danger" role="alert" aria-live="polite" tabindex="-1" data-validation-summary>
        <p class="fw-semibold mb-2">يرجى مراجعة البيانات التالية:</p>
        <ul class="mb-0" data-validation-summary-list>
            @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
