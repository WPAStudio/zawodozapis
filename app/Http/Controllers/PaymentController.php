<?php
namespace App\Http\Controllers;
use App\Models\PaymentSetting;
use App\Models\RegistrationOrder;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
class PaymentController extends Controller
{
    public function start(RegistrationOrder $order, PaymentService $service): RedirectResponse
    {
        try { [, $token] = $service->start($order); return redirect('https://'.(PaymentSetting::where('provider', 'przelewy24')->value('environment') === 'production' ? 'secure' : 'sandbox').'.przelewy24.pl/trnRequest/'.$token); }
        catch (\Throwable $e) { Log::warning('Nie udało się rozpocząć płatności P24', ['order_id' => $order->id, 'error' => $e->getMessage()]); return back()->withErrors(['payment' => 'Nie udało się rozpocząć płatności online. Spróbuj ponownie.']); }
    }
    public function startProvider(RegistrationOrder $order, string $provider, PaymentService $service): RedirectResponse|View
    { try { [, $url, $result] = $service->start($order, $provider); return $provider === 'autopay' ? view('site.autopay-redirect', ['action' => $url, 'fields' => $result['form']]) : redirect($url); } catch (\Throwable $e) { Log::warning('Nie udało się rozpocząć płatności online', ['order_id' => $order->id, 'provider' => $provider, 'error' => $e->getMessage()]); return back()->withErrors(['payment' => 'Nie udało się rozpocząć płatności online.']); } }
    public function paymentReturn(Request $request, RegistrationOrder $order): View
    {
        $sessionKey = 'order_access_urls.'.$order->public_id;
        $orderUrl = $request->session()->get($sessionKey);

        // A provider return (or knowledge of the UUID) is not authorization.
        // Reuse only a previously authorized URL for this order; never issue a new one.
        if (! is_string($orderUrl)
            || strtok($orderUrl, '?') !== route('orders.show', ['order' => $order->public_id])
            || ! URL::hasValidSignature(Request::create($orderUrl))) {
            $request->session()->forget($sessionKey);
            $orderUrl = null;
        }

        return view('site.payment-return', compact('orderUrl'));
    }
    public function notify(Request $request, PaymentService $service): \Illuminate\Http\Response
    { try { $service->handleNotification($request->json()->all() ?: $request->all()); return response('OK', 200); } catch (\Throwable $e) { Log::warning('Nieprawidłowe powiadomienie P24', ['error' => $e->getMessage()]); return response('Invalid notification', 400); } }
    public function paynowNotify(Request $request, PaymentService $service): \Illuminate\Http\Response
    { try { $service->handlePaynowNotification($request->json()->all() ?: $request->all(), $request->getContent(), $request->header('Signature')); return response('', 200); } catch (\Throwable $e) { Log::warning('Nieprawidłowe powiadomienie Paynow', ['error' => $e->getMessage()]); return response('', 400); } }
    public function autopayNotify(Request $request, PaymentService $service): \Illuminate\Http\Response
    { try { return response($service->handleAutopayItn((string) $request->input('transactions')), 200)->header('Content-Type', 'application/xml'); } catch (\Throwable $e) { Log::warning('Nieprawidłowe ITN Autopay', ['error' => $e->getMessage()]); return response('', 400)->header('Content-Type', 'application/xml'); } }
}
