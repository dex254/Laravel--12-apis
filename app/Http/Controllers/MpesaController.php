<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Carbon\Carbon;

class MpesaController extends Controller
{
    protected $env;
    protected $baseUrl;

    public function __construct()
    {
        $this->env = config('services.mpesa.env', 'sandbox');
        $this->baseUrl = $this->env === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    public function showForm()
    {
        return view('MPESA.SendMoney'); // see blade below
    }

    // 1) Initiate STK Push
    public function initiateStkPush(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'amount' => 'required|numeric|min:1',
        ]);

        // Normalize phone to 2547XXXXXXXX
        $phone = preg_replace('/\D+/', '', $request->phone);
        if (Str::startsWith($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        } elseif (Str::startsWith($phone, '+')) {
            $phone = ltrim($phone, '+');
        }

        $shortcode = config('services.mpesa.shortcode');
        $passkey = config('services.mpesa.passkey');

        // timestamp and password (base64 of shortcode+passkey+timestamp)
        $timestamp = Carbon::now()->format('YmdHis'); // YYYYMMDDHHMMSS
        $password = base64_encode($shortcode . $passkey . $timestamp);

        // 1) Get access token
        $tokenResponse = Http::withBasicAuth(
            config('services.mpesa.consumer_key'),
            config('services.mpesa.consumer_secret')
        )->get($this->baseUrl . '/oauth/v1/generate?grant_type=client_credentials');

        if (!$tokenResponse->successful()) {
            return back()->with('error', 'Unable to get access token');
        }

        $accessToken = $tokenResponse->json('access_token');

        // Prepare STK Push payload
        $body = [
            'BusinessShortCode' => $shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline', // required for Lipa Na M-Pesa Online
            'Amount' => (int) $request->amount,
            'PartyA' => $phone,   // the MSISDN sending money
            'PartyB' => $shortcode, // the business short code receiving payment
            'PhoneNumber' => $phone,
            'CallBackURL' => config('services.mpesa.callback_url'),
            'AccountReference' => 'Payment', // customize as needed
            'TransactionDesc' => 'Payment via website'
        ];

        $stkResponse = Http::withToken($accessToken)
            ->post($this->baseUrl . '/mpesa/stkpush/v1/processrequest', $body);

        // Save initial request to DB (response may contain CheckoutRequestID)
        $payment = Payment::create([
            'phone' => $phone,
            'amount' => $request->amount,
            'response_code' => $stkResponse->json('ResponseCode'),
            'response_description' => $stkResponse->json('ResponseDescription'),
            'merchant_request_id' => $stkResponse->json('MerchantRequestID'),
            'checkout_request_id' => $stkResponse->json('CheckoutRequestID'),
            'status' => 'pending',
        ]);

        if ($stkResponse->successful() && $stkResponse->json('ResponseCode') == '0') {
            return back()->with('success', 'STK Push sent — check the phone for prompt.');
        }

        return back()->with('error', 'STK Push failed: ' . $stkResponse->body());
    }

    // 2) Callback endpoint that Safaricom calls with result
    public function stkCallback(Request $request)
    {
        $payload = $request->all();

        // Basic guard
        if (!isset($payload['Body']['stkCallback'])) {
            // return 200 to Safaricom to avoid re-delivery
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Invalid payload'], 200);
        }

        $stk = $payload['Body']['stkCallback'];

        $merchantRequestId = $stk['MerchantRequestID'] ?? null;
        $checkoutRequestId = $stk['CheckoutRequestID'] ?? null;
        $resultCode = $stk['ResultCode'] ?? null;
        $resultDesc = $stk['ResultDesc'] ?? null;

        // Find payment by checkout_request_id or merchant_request_id
        $payment = Payment::where('checkout_request_id', $checkoutRequestId)
            ->orWhere('merchant_request_id', $merchantRequestId)
            ->first();

        // Save callback payload and update fields
        if ($payment) {
            $payment->result_code = $resultCode;
            $payment->result_desc = $resultDesc;
            $payment->callback_response = $payload;
            $payment->status = ($resultCode === 0) ? 'success' : 'failed';

            // If success, extract useful items from CallbackMetadata
            if ($resultCode === 0 && isset($stk['CallbackMetadata']['Item'])) {
                $items = $stk['CallbackMetadata']['Item'];
                $meta = [];
                foreach ($items as $item) {
                    if (isset($item['Name'])) {
                        $meta[$item['Name']] = $item['Value'] ?? null;
                    }
                }
                // You may save the parsed metadata in callback_response as well
                $payment->callback_response = array_merge($payload, ['parsed_metadata' => $meta]);
            }

            $payment->save();
        } else {
            // Optionally store an orphan callback (not matched)
            // create a record or log for later investigation
        }

        // Return 200 OK (Daraja expects a 200)
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted'], 200);
    }
}
