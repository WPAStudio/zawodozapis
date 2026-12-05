<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class PaymentSettingController extends Controller
{
    public function edit(): View { return view('admin.payments.settings', ['settings' => PaymentSetting::firstOrNew(['provider' => 'przelewy24']), 'paynow' => PaymentSetting::firstOrNew(['provider' => 'paynow']), 'autopay' => PaymentSetting::firstOrNew(['provider' => 'autopay'])]); }
    public function update(Request $request): \Illuminate\Http\RedirectResponse
    {
        $provider = $request->input('provider', 'przelewy24');
        $data = $request->validate(['provider' => ['required', 'in:przelewy24,paynow,autopay'], 'enabled' => ['nullable', 'boolean'], 'environment' => ['required', 'in:sandbox,production'], 'merchant_id' => ['nullable', 'integer', 'min:1'], 'pos_id' => ['nullable', 'integer', 'min:1'], 'service_id' => ['nullable', 'string', 'max:32'], 'hash_algorithm' => ['nullable', 'in:sha256,sha512'], 'crc' => ['nullable', 'string', 'max:255'], 'secret' => ['nullable', 'string', 'max:255'], 'api_key' => ['nullable', 'string', 'max:255'], 'signature_key' => ['nullable', 'string', 'max:255'], 'shared_key' => ['nullable', 'string', 'max:255']]);
        $settings = PaymentSetting::firstOrNew(['provider' => $provider]);
        $settings->fill(['enabled' => $request->boolean('enabled'), 'environment' => $data['environment'], 'merchant_id' => $data['merchant_id'] ?? null, 'pos_id' => $data['pos_id'] ?? null, 'service_id' => $data['service_id'] ?? null, 'hash_algorithm' => $data['hash_algorithm'] ?? null]);
        if ($provider === 'paynow') { if ($request->filled('api_key')) $settings->crc_encrypted = Crypt::encryptString($data['api_key']); if ($request->filled('signature_key')) $settings->secret_encrypted = Crypt::encryptString($data['signature_key']); }
        elseif ($provider === 'autopay') { if ($request->filled('shared_key')) $settings->secret_encrypted = Crypt::encryptString($data['shared_key']); }
        else { if ($request->filled('crc')) $settings->crc_encrypted = Crypt::encryptString($data['crc']); if ($request->filled('secret')) $settings->secret_encrypted = Crypt::encryptString($data['secret']); }
        $settings->save();
        app(\App\Services\SecurityLog::class)->record('payment_settings_changed', null, null, ['provider' => $provider, 'enabled' => (bool) $settings->enabled, 'environment' => $settings->environment, 'secrets_changed' => $request->hasAny(['crc', 'secret', 'api_key', 'signature_key', 'shared_key']) && collect(['crc', 'secret', 'api_key', 'signature_key', 'shared_key'])->contains(fn ($k) => $request->filled($k))]);
        return back()->with('success', 'Zapisano ustawienia płatności.');
    }
    public function test(Request $request, PaymentService $payments): \Illuminate\Http\RedirectResponse
    {
        $provider = $request->input('provider', 'przelewy24');
        try { $result = $payments->gateway($provider)->testAccess(); return back()->with($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Połączenie działa.' : ($result['error'] ?? 'Nie udało się potwierdzić konfiguracji.')); } catch (\Throwable $e) { return back()->with('error', 'Nie udało się przetestować połączenia: '.$e->getMessage()); }
    }
}
