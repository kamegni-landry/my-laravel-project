<?php

namespace App\Http\Controllers;

use App\Services\BrokerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class BrokerController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        return view('broker.settings', compact('user'));
    }

    public function connect(Request $request)
    {
        $broker = $request->broker;

        // Validation selon le type de broker
        if ($broker === 'hfm') {
            $request->validate([
                'broker'      => ['required', Rule::in(['binance','coinbase','alpaca','kraken','bybit','demo','hfm'])],
                'api_key'     => ['required', 'string'], // MetaApi Token
                'api_secret'  => ['required', 'string'], // MetaApi Account ID
                'sync_days'   => ['nullable', 'integer', 'min:30', 'max:365'],
            ]);
        } else {
            $request->validate([
                'broker'      => ['required', Rule::in(['binance','coinbase','alpaca','kraken','bybit','demo','hfm'])],
                'api_key'     => ['required_unless:broker,demo', 'nullable', 'string'],
                'api_secret'  => ['required_unless:broker,demo', 'nullable', 'string'],
                'passphrase'  => ['nullable', 'string'], // Pour Coinbase
            ]);
        }

        $user = Auth::user();
        $data = ['broker' => $broker, 'broker_connected' => false];

        if ($broker === 'demo') {
            // Mode démo - pas de stockage de clés
        } elseif ($broker === 'hfm') {
            // HFM via MetaApi
            $data['metaapi_token_encrypted']      = encrypt($request->api_key);
            $data['metaapi_account_id_encrypted'] = encrypt($request->api_secret);
            $data['metaapi_sync_days']            = $request->sync_days ?? 90;
        } else {
            // Autres brokers (Binance, Bybit, etc)
            $data['api_key_encrypted']    = encrypt($request->api_key);
            $data['api_secret_encrypted'] = encrypt($request->api_secret);

            if ($request->passphrase) {
                $data['api_passphrase_encrypted'] = encrypt($request->passphrase);
            }
        }

        $user->update($data);

        // Test de connexion
        $brokerService = new BrokerService($user->fresh());
        $result = $brokerService->syncAll();

        if ($result['success']) {
            $user->update([
                'broker_connected'    => true,
                'broker_connected_at' => now(),
            ]);

            return redirect()->route('dashboard')
                ->with('success', "Connexion réussie au broker {$user->getBrokerLabel()} !");
        }

        return back()->with('error', "Connexion échouée: {$result['error']}");
    }

    public function disconnect()
    {
        Auth::user()->update([
            'broker'                     => 'demo',
            'broker_connected'           => false,
            'api_key_encrypted'          => null,
            'api_secret_encrypted'       => null,
            'api_passphrase_encrypted'   => null,
            'metaapi_token_encrypted'    => null,
            'metaapi_account_id_encrypted' => null,
        ]);

        return redirect()->route('broker.settings')
            ->with('success', 'Broker déconnecté. Mode démo activé.');
    }
}
