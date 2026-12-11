<x-guest-layout>
    <section class="hafez-auth-flow" aria-labelledby="register-title">
        <div class="hafez-auth-flow__intro">
            <span class="hafez-auth-flow__eyebrow">حساب منظم</span>
            <h2 id="register-title">ابدأ إدارة مسابقاتك بثقة</h2>
            <p>أنشئ حساب الجهة المنظمة، ثم فعّل بريدك الإلكتروني برمز تحقق قصير.</p>
        </div>

        <x-ui.validation-errors />

        <form method="POST" action="{{ route('organizer.register.store') }}" data-auth-submit data-analytics-signup-form data-loading-text="جاري إنشاء الحساب..." data-password-form data-focus-first-invalid novalidate>
            @csrf
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="name" class="form-label">الاسم</label>
                    <input id="name" class="form-control @error('name') is-invalid @enderror" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" aria-describedby="{{ $errors->has('name') ? 'name-error' : '' }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                    @error('name') <div id="name-error" class="invalid-feedback d-block" data-field-error data-field-error-for="name">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="organization_name" class="form-label">اسم الجهة</label>
                    <input id="organization_name" class="form-control @error('organization_name') is-invalid @enderror" type="text" name="organization_name" value="{{ old('organization_name') }}" required aria-describedby="{{ $errors->has('organization_name') ? 'organization-name-error' : '' }}" aria-invalid="{{ $errors->has('organization_name') ? 'true' : 'false' }}">
                    @error('organization_name') <div id="organization-name-error" class="invalid-feedback d-block" data-field-error data-field-error-for="organization_name">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="username" class="form-label">اسم المستخدم</label>
                    <div class="hafez-username-field" dir="ltr">
                        <input id="username" class="form-control @error('username') is-invalid @enderror" type="text" name="username" value="{{ old('username') }}" required pattern="[A-Za-z0-9_]{3,50}" minlength="3" maxlength="50" dir="ltr" autocomplete="username" aria-describedby="username-help username-availability-status username-suggestion-status {{ $errors->has('username') ? 'username-error' : '' }}" aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}">
                        <button id="username-suggestion" class="hafez-username-suggestion" type="button" data-suggestion-url="{{ route('organizer.username-suggestion') }}" aria-label="اقتراح اسم مستخدم" title="توليد اسم مستخدم متاح" aria-controls="username">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="m12 3 1.6 5.4L19 10l-5.4 1.6L12 17l-1.6-5.4L5 10l5.4-1.6L12 3Z" />
                                <path d="m19 15 .8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15Z" />
                                <path d="m5 3 .6 1.4L7 5l-1.4.6L5 7l-.6-1.4L3 5l1.4-.6L5 3Z" />
                            </svg>
                        </button>
                    </div>
                    <div id="username-help" class="form-text">3 أحرف على الأقل؛ أحرف إنجليزية أو أرقام أو شرطة سفلية. سيظهر في رابط التسجيل العام.</div>
                    <div id="username-availability-status" class="small mt-1" role="status" aria-live="polite"></div>
                    <div id="username-suggestion-status" class="form-text" role="status" aria-live="polite"></div>
                    @error('username') <div id="username-error" class="invalid-feedback d-block" data-field-error data-field-error-for="username">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="email" class="form-label">البريد الإلكتروني</label>
                    <input id="email" class="form-control @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" aria-describedby="{{ $errors->has('email') ? 'email-error' : '' }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                    @error('email') <div id="email-error" class="invalid-feedback d-block" data-field-error data-field-error-for="email">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="phone" class="form-label">رقم الهاتف</label>
                    <input id="phone" class="form-control @error('phone') is-invalid @enderror" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" aria-describedby="phone-help {{ $errors->has('phone') ? 'phone-error' : '' }}" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
                    <div id="phone-help" class="form-text">يستخدم للتواصل وإدارة الحساب.</div>
                    @error('phone') <div id="phone-error" class="invalid-feedback d-block" data-field-error data-field-error-for="phone">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="password" class="form-label">كلمة المرور</label>
                    <div class="hafez-password-field">
                        <input id="password" class="form-control @error('password') is-invalid @enderror" type="password" name="password" required minlength="8" autocomplete="new-password" data-password-input data-password-role="primary" aria-describedby="password-help password-error" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                        <button type="button" class="hafez-password-toggle" data-password-toggle data-password-target="password" data-show-label="إظهار" data-hide-label="إخفاء" aria-label="إظهار كلمة المرور" aria-controls="password" aria-pressed="false"><span data-password-toggle-label>إظهار</span></button>
                    </div>
                    <div id="password-help" class="form-text hafez-password-guidance">استخدم 8 أحرف على الأقل، ويفضّل الجمع بين الحروف والأرقام والرموز.</div>
                    @error('password') <div id="password-error" class="invalid-feedback d-block" data-field-error data-field-error-for="password" role="alert">{{ $message }}</div> @else <div id="password-error" class="visually-hidden">كلمة المرور مطلوبة.</div> @enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="password_confirmation" class="form-label">تأكيد كلمة المرور</label>
                    <div class="hafez-password-field">
                        <input id="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" type="password" name="password_confirmation" required autocomplete="new-password" data-password-confirmation aria-describedby="password-confirmation-error" aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}">
                        <button type="button" class="hafez-password-toggle" data-password-toggle data-password-target="password_confirmation" data-show-label="إظهار" data-hide-label="إخفاء" aria-label="إظهار تأكيد كلمة المرور" aria-controls="password_confirmation" aria-pressed="false"><span data-password-toggle-label>إظهار</span></button>
                    </div>
                    <div id="password-confirmation-error" class="hafez-field-error @error('password_confirmation') d-block @enderror" data-password-match-error data-field-error-for="password_confirmation" role="alert" aria-live="polite" @if($errors->has('password_confirmation')) data-server-error="true" @else hidden @endif>@error('password_confirmation'){{ $message }}@else تأكيد كلمة المرور غير مطابق.@enderror</div>
                </div>
            </div>

            <div class="hafez-auth-flow__actions">
                <a class="hafez-auth-flow__link" href="{{ route('login') }}">لديك حساب؟ سجّل الدخول</a>
                <button class="btn btn-success hafez-auth-flow__submit" type="submit">إنشاء الحساب</button>
            </div>
        </form>
    </section>
    <script>
        (() => {
            const button = document.getElementById('username-suggestion');
            const username = document.getElementById('username');
            const name = document.getElementById('name');
            const status = document.getElementById('username-suggestion-status');
            const availabilityStatus = document.getElementById('username-availability-status');
            const email = document.getElementById('email');
            const form = username?.form;
            const availabilityUrl = @json(route('organizer.username-availability'));
            const usernamePattern = /^[a-z0-9_]{3,50}$/i;
            let availabilityTimer = null;
            let requestSequence = 0;
            let availabilityState = 'idle';
            let checkedUsername = '';

            const setAvailabilityMessage = (message, tone = '') => {
                if (!availabilityStatus) return;
                availabilityStatus.className = `small mt-1${tone ? ` text-${tone}` : ''}`;
                availabilityStatus.textContent = message;
            };

            const clearUsernameServerError = () => {
                document.getElementById('username-error')?.remove();
                username?.classList.remove('is-invalid');
                username?.setAttribute('aria-invalid', 'false');
            };

            const checkAvailability = async (value, sequence) => {
                availabilityState = 'checking';
                checkedUsername = value.toLowerCase();
                setAvailabilityMessage('جارٍ التحقق من اسم المستخدم...');

                try {
                    const response = await fetch(availabilityUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        },
                        body: JSON.stringify({ username: value, email: email?.value ?? '' }),
                    });
                    const result = await response.json();
                    if (sequence !== requestSequence || username?.value.trim() !== value) return;

                    if (response.ok && typeof result.available === 'boolean') {
                        availabilityState = result.available ? 'available' : 'taken';
                        username?.classList.toggle('is-invalid', !result.available);
                        username?.setAttribute('aria-invalid', String(!result.available));
                        setAvailabilityMessage(
                            result.available ? 'اسم المستخدم متاح.' : 'اسم المستخدم مستخدم بالفعل، يرجى اختيار اسم آخر.',
                            result.available ? 'success' : 'danger',
                        );
                        return;
                    }

                    availabilityState = 'unknown';
                    setAvailabilityMessage(response.status === 429
                        ? 'تم الوصول إلى حد التحقق مؤقتاً، يرجى المحاولة بعد قليل.'
                        : 'تعذر التحقق حاليًا، يرجى المحاولة مرة أخرى.', 'warning');
                } catch {
                    if (sequence !== requestSequence || username?.value.trim() !== value) return;
                    availabilityState = 'unknown';
                    setAvailabilityMessage('تعذر التحقق حاليًا، يرجى المحاولة مرة أخرى.', 'warning');
                }
            };

            username?.addEventListener('input', () => {
                clearTimeout(availabilityTimer);
                requestSequence += 1;
                clearUsernameServerError();
                const value = username.value.trim();
                availabilityState = 'idle';
                checkedUsername = '';
                if (!value) {
                    setAvailabilityMessage('');
                    return;
                }
                if (value.length < 3) {
                    availabilityState = 'invalid';
                    username.classList.add('is-invalid');
                    username.setAttribute('aria-invalid', 'true');
                    setAvailabilityMessage('يجب أن يتكون اسم المستخدم من ثلاثة أحرف على الأقل.', 'danger');
                    return;
                }
                if (!usernamePattern.test(value)) {
                    availabilityState = 'invalid';
                    username.classList.add('is-invalid');
                    username.setAttribute('aria-invalid', 'true');
                    setAvailabilityMessage('استخدم الحروف الإنجليزية والأرقام والشرطة السفلية فقط.', 'danger');
                    return;
                }
                username.classList.remove('is-invalid');
                username.setAttribute('aria-invalid', 'false');
                const sequence = requestSequence;
                availabilityTimer = window.setTimeout(() => checkAvailability(value, sequence), 450);
            });

            email?.addEventListener('input', () => {
                if (username?.value.trim()) username.dispatchEvent(new Event('input', { bubbles: true }));
            });

            form?.addEventListener('submit', (event) => {
                const value = username?.value.trim() ?? '';
                const knownTaken = availabilityState === 'taken' && checkedUsername === value.toLowerCase();
                const invalidSyntax = availabilityState === 'invalid' && value !== '';
                if (!knownTaken && !invalidSyntax) return;

                event.preventDefault();
                event.stopImmediatePropagation();
                username?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                username?.focus({ preventScroll: true });
            }, true);

            button?.addEventListener('click', async () => {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                status.textContent = 'جارٍ اقتراح اسم مستخدم...';

                try {
                    const response = await fetch(button.dataset.suggestionUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        },
                        body: JSON.stringify({ name: name?.value ?? '' }),
                    });
                    const result = await response.json();

                    if (!response.ok || !result.username) {
                        throw new Error(result.message ?? 'تعذر توليد اسم مستخدم الآن.');
                    }

                    username.value = result.username;
                    username.dispatchEvent(new Event('input', { bubbles: true }));
                    status.textContent = 'تم اقتراح اسم مستخدم متاح. سيعاد التحقق عند إنشاء الحساب.';
                } catch (error) {
                    status.textContent = error.message ?? 'تعذر توليد اسم مستخدم الآن.';
                } finally {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                }
            });
        })();
    </script>
</x-guest-layout>
