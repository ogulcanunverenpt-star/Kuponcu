<section class="surface mx-auto mt-5 max-w-3xl p-5 sm:p-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h2 class="font-display text-base font-bold text-white">{{ __('Browser push') }}</h2>
            <p class="mt-1 text-[11px] text-slate-500">{{ __('Enable alerts on this device. A VAPID public key must be configured.') }}</p>
        </div>
        <div class="flex gap-2">
            <button type="button" id="push-enable" class="btn-primary btn-sm">{{ __('Enable') }}</button>
            <button type="button" id="push-disable" class="btn-secondary btn-sm">{{ __('Disable') }}</button>
        </div>
    </div>
    <p id="push-status" class="mt-3 text-[11px] text-slate-400"></p>
</section>

@once
    <script src="{{ asset('assets/push-notifications.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const status = document.getElementById('push-status');
            const options = {
                vapidPublicKey: {{ Js::from(config('services.webpush.vapid_public_key')) }},
                subscribeUrl: {{ Js::from(route('push-subscriptions.store')) }},
                unsubscribeUrl: {{ Js::from(url('/push-subscriptions')) }},
                csrfToken: {{ Js::from(csrf_token()) }},
            };

            document.getElementById('push-enable')?.addEventListener('click', async () => {
                try {
                    await window.PreditPushNotifications.subscribe(options);
                    status.textContent = {{ Js::from(__('Push notifications are enabled for this device.')) }};
                } catch (error) {
                    status.textContent = error.message;
                }
            });

            document.getElementById('push-disable')?.addEventListener('click', async () => {
                try {
                    await window.PreditPushNotifications.unsubscribe(options);
                    status.textContent = {{ Js::from(__('Push notifications are disabled for this device.')) }};
                } catch (error) {
                    status.textContent = error.message;
                }
            });
        });
    </script>
@endonce
