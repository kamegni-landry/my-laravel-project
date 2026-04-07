<?php

namespace App\Services;

use App\Models\User;
use App\Models\Trade;
use App\Models\BrokerAccount;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Service central pour communiquer avec les brokers réels.
 * Chaque broker a sa propre méthode d'adaptation.
 */
class BrokerService
{
    protected User $user;
    protected string $broker;

    public function __construct(User $user)
    {
        $this->user   = $user;
        $this->broker = $user->broker ?? 'demo';
    }

    // =========================================================
    //  POINT D'ENTRÉE : récupère le compte + historique trades
    // =========================================================

    public function syncAll(): array
    {
        try {
            $account = $this->fetchAccount();
            $trades  = $this->fetchTrades();
            $this->storeTrades($trades);

            return [
                'success' => true,
                'account' => $account,
                'trades_count' => count($trades),
            ];
        } catch (\Throwable $e) {
            Log::error('BrokerService::syncAll error', [
                'broker' => $this->broker,
                'user'   => $this->user->id,
                'error'  => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // =========================================================
    //  COMPTE : Solde & infos
    // =========================================================

    public function fetchAccount(): array
    {
        return match($this->broker) {
            'binance'  => $this->binanceFetchAccount(),
            'coinbase' => $this->coinbaseFetchAccount(),
            'alpaca'   => $this->alpacaFetchAccount(),
            'kraken'   => $this->krakenFetchAccount(),
            'bybit'    => $this->bybitFetchAccount(),
            default    => $this->demoFetchAccount(),
        };
    }

    // =========================================================
    //  TRADES : Historique des ordres
    // =========================================================

    public function fetchTrades(int $limit = 500): array
    {
        return match($this->broker) {
            'binance'  => $this->binanceFetchTrades($limit),
            'coinbase' => $this->coinbaseFetchTrades($limit),
            'alpaca'   => $this->alpacaFetchTrades($limit),
            'kraken'   => $this->krakenFetchTrades($limit),
            'bybit'    => $this->bybitFetchTrades($limit),
            default    => $this->demoFetchTrades(),
        };
    }

    // =========================================================
    //  BINANCE - https://binance-docs.github.io
    // =========================================================

    private function binanceFetchAccount(): array
    {
        $client    = $this->makeHttpClient('https://api.binance.com');
        $timestamp = now()->timestamp * 1000;
        $params    = "timestamp={$timestamp}";
        $signature = hash_hmac('sha256', $params, $this->user->api_secret);

        $response = $client->get("/api/v3/account?{$params}&signature={$signature}", [
            'headers' => ['X-MBX-APIKEY' => $this->user->api_key],
        ]);

        $data = json_decode($response->getBody(), true);

        // Calcul du solde total en USDT
        $totalUsdt = 0;
        $usdtBalance = collect($data['balances'] ?? [])
            ->firstWhere('asset', 'USDT');

        if ($usdtBalance) {
            $totalUsdt = (float) $usdtBalance['free'] + (float) $usdtBalance['locked'];
        }

        $account = BrokerAccount::updateOrCreate(
            ['user_id' => $this->user->id, 'broker' => 'binance'],
            [
                'total_balance'     => $totalUsdt,
                'available_balance' => (float) ($usdtBalance['free'] ?? 0),
                'currency'          => 'USDT',
                'last_synced_at'    => now(),
                'raw_data'          => $data,
            ]
        );

        return $account->toArray();
    }

    private function binanceFetchTrades(int $limit): array
    {
        $client    = $this->makeHttpClient('https://api.binance.com');
        $symbols   = ['BTCUSDT', 'ETHUSDT', 'BNBUSDT', 'SOLUSDT']; // Paires à surveiller
        $trades    = [];

        foreach ($symbols as $symbol) {
            $timestamp = now()->timestamp * 1000;
            $params    = "symbol={$symbol}&limit={$limit}&timestamp={$timestamp}";
            $signature = hash_hmac('sha256', $params, $this->user->api_secret);

            try {
                $response = $client->get("/api/v3/myTrades?{$params}&signature={$signature}", [
                    'headers' => ['X-MBX-APIKEY' => $this->user->api_key],
                ]);

                $data = json_decode($response->getBody(), true);

                foreach ($data as $trade) {
                    $trades[] = $this->normalizeBinanceTrade($trade, $symbol);
                }
            } catch (\Throwable $e) {
                Log::warning("Binance trade fetch failed for {$symbol}: " . $e->getMessage());
            }
        }

        return $trades;
    }

    private function normalizeBinanceTrade(array $t, string $symbol): array
    {
        $qty   = (float) $t['qty'];
        $price = (float) $t['price'];
        $fee   = (float) $t['commission'];
        $side  = $t['isBuyer'] ? 'buy' : 'sell';

        // PNL simplifié (pour un calcul exact, il faut croiser avec les ordres précédents)
        $pnl = $side === 'sell' ? ($qty * $price) - $fee : -($qty * $price) - $fee;

        return [
            'broker_trade_id' => (string) $t['id'],
            'symbol'          => $symbol,
            'side'            => $side,
            'type'            => 'market',
            'status'          => 'closed',
            'quantity'        => $qty,
            'entry_price'     => $price,
            'exit_price'      => $price,
            'pnl'             => $pnl,
            'pnl_percent'     => 0,
            'fee'             => $fee,
            'broker'          => 'binance',
            'opened_at'       => now()->setTimestampMs($t['time']),
            'closed_at'       => now()->setTimestampMs($t['time']),
            'raw_data'        => $t,
        ];
    }

    // =========================================================
    //  COINBASE PRO
    // =========================================================

    private function coinbaseFetchAccount(): array
    {
        $client    = $this->makeHttpClient('https://api.exchange.coinbase.com');
        $timestamp = time();
        $path      = '/accounts';
        $signature = base64_encode(hash_hmac(
            'sha256',
            $timestamp . 'GET' . $path . '',
            base64_decode($this->user->api_secret),
            true
        ));

        $response = $client->get($path, [
            'headers' => [
                'CB-ACCESS-KEY'        => $this->user->api_key,
                'CB-ACCESS-SIGN'       => $signature,
                'CB-ACCESS-TIMESTAMP'  => $timestamp,
                'CB-ACCESS-PASSPHRASE' => decrypt($this->user->api_passphrase_encrypted ?? ''),
            ],
        ]);

        $accounts = json_decode($response->getBody(), true);
        $usdAccount = collect($accounts)->firstWhere('currency', 'USD');

        $account = BrokerAccount::updateOrCreate(
            ['user_id' => $this->user->id, 'broker' => 'coinbase'],
            [
                'total_balance'     => (float) ($usdAccount['balance'] ?? 0),
                'available_balance' => (float) ($usdAccount['available'] ?? 0),
                'currency'          => 'USD',
                'last_synced_at'    => now(),
                'raw_data'          => $accounts,
            ]
        );

        return $account->toArray();
    }

    private function coinbaseFetchTrades(int $limit): array
    {
        // À implémenter selon la doc Coinbase Pro /fills
        return [];
    }

    // =========================================================
    //  ALPACA (Actions US)
    // =========================================================

    private function alpacaFetchAccount(): array
    {
        $baseUrl  = config('services.alpaca.base_url', 'https://paper-api.alpaca.markets');
        $client   = $this->makeHttpClient($baseUrl);

        $response = $client->get('/v2/account', [
            'headers' => [
                'APCA-API-KEY-ID'     => $this->user->api_key,
                'APCA-API-SECRET-KEY' => $this->user->api_secret,
            ],
        ]);

        $data = json_decode($response->getBody(), true);

        $account = BrokerAccount::updateOrCreate(
            ['user_id' => $this->user->id, 'broker' => 'alpaca'],
            [
                'total_balance'     => (float) $data['portfolio_value'],
                'available_balance' => (float) $data['buying_power'],
                'unrealized_pnl'    => (float) ($data['unrealized_pl'] ?? 0),
                'currency'          => 'USD',
                'last_synced_at'    => now(),
                'raw_data'          => $data,
            ]
        );

        return $account->toArray();
    }

    private function alpacaFetchTrades(int $limit): array
    {
        $baseUrl = config('services.alpaca.base_url', 'https://paper-api.alpaca.markets');
        $client  = $this->makeHttpClient($baseUrl);

        $response = $client->get('/v2/account/activities/FILL', [
            'headers' => [
                'APCA-API-KEY-ID'     => $this->user->api_key,
                'APCA-API-SECRET-KEY' => $this->user->api_secret,
            ],
            'query' => ['page_size' => $limit],
        ]);

        $data = json_decode($response->getBody(), true);
        $trades = [];

        foreach ($data as $fill) {
            $qty   = (float) $fill['qty'];
            $price = (float) $fill['price'];

            $trades[] = [
                'broker_trade_id' => $fill['id'],
                'symbol'          => $fill['symbol'],
                'side'            => $fill['side'],
                'type'            => 'market',
                'status'          => 'closed',
                'quantity'        => $qty,
                'entry_price'     => $price,
                'exit_price'      => $price,
                'pnl'             => 0, // Calculé depuis /v2/positions
                'fee'             => 0,
                'broker'          => 'alpaca',
                'opened_at'       => \Carbon\Carbon::parse($fill['transaction_time']),
                'closed_at'       => \Carbon\Carbon::parse($fill['transaction_time']),
                'raw_data'        => $fill,
            ];
        }

        return $trades;
    }

    // =========================================================
    //  KRAKEN
    // =========================================================

    private function krakenFetchAccount(): array
    {
        $nonce    = time() * 1000;
        $path     = '/0/private/Balance';
        $postData = "nonce={$nonce}";
        $secret   = base64_decode($this->user->api_secret);
        $hash     = hash('sha256', $nonce . $postData, true);
        $mac      = hash_hmac('sha512', $path . $hash, $secret, true);
        $sign     = base64_encode($mac);

        $client   = $this->makeHttpClient('https://api.kraken.com');
        $response = $client->post($path, [
            'headers' => [
                'API-Key'  => $this->user->api_key,
                'API-Sign' => $sign,
            ],
            'form_params' => ['nonce' => $nonce],
        ]);

        $data = json_decode($response->getBody(), true);
        $balances = $data['result'] ?? [];
        $usdBalance = (float) ($balances['ZUSD'] ?? $balances['USD'] ?? 0);

        $account = BrokerAccount::updateOrCreate(
            ['user_id' => $this->user->id, 'broker' => 'kraken'],
            [
                'total_balance'     => $usdBalance,
                'available_balance' => $usdBalance,
                'currency'          => 'USD',
                'last_synced_at'    => now(),
                'raw_data'          => $data,
            ]
        );

        return $account->toArray();
    }

    private function krakenFetchTrades(int $limit): array
    {
        // Implémentation Kraken /0/private/TradesHistory
        return [];
    }

    // =========================================================
    //  BYBIT
    // =========================================================

    private function bybitFetchAccount(): array
    {
        $timestamp = now()->timestamp * 1000;
        $params    = "accountType=UNIFIED&timestamp={$timestamp}&api_key={$this->user->api_key}";
        $signature = hash_hmac('sha256', $params, $this->user->api_secret);

        $client   = $this->makeHttpClient('https://api.bybit.com');
        $response = $client->get("/v5/account/wallet-balance?accountType=UNIFIED", [
            'headers' => [
                'X-BAPI-API-KEY'   => $this->user->api_key,
                'X-BAPI-SIGN'      => $signature,
                'X-BAPI-TIMESTAMP' => $timestamp,
            ],
        ]);

        $data    = json_decode($response->getBody(), true);
        $account_list = $data['result']['list'][0] ?? [];
        $totalEquity  = (float) ($account_list['totalEquity'] ?? 0);

        $account = BrokerAccount::updateOrCreate(
            ['user_id' => $this->user->id, 'broker' => 'bybit'],
            [
                'total_balance'     => $totalEquity,
                'available_balance' => (float) ($account_list['totalAvailableBalance'] ?? 0),
                'unrealized_pnl'    => (float) ($account_list['totalUnrealisedPnl'] ?? 0),
                'currency'          => 'USDT',
                'last_synced_at'    => now(),
                'raw_data'          => $data,
            ]
        );

        return $account->toArray();
    }

    private function bybitFetchTrades(int $limit): array
    {
        return [];
    }

    // =========================================================
    //  DÉMO (données simulées pour tester sans vrai compte)
    // =========================================================

    private function demoFetchAccount(): array
    {
        $account = BrokerAccount::updateOrCreate(
            ['user_id' => $this->user->id, 'broker' => 'demo'],
            [
                'total_balance'     => 24831.50,
                'available_balance' => 8420.00,
                'unrealized_pnl'    => 1243.20,
                'currency'          => 'USD',
                'last_synced_at'    => now(),
            ]
        );

        return $account->toArray();
    }

    private function demoFetchTrades(): array
    {
        $symbols = ['BTC/USDT', 'ETH/USDT', 'SOL/USDT', 'AAPL', 'NVDA', 'TSLA'];
        $trades  = [];

        // Génère 60 jours de trades simulés
        for ($i = 0; $i < 80; $i++) {
            $symbol    = $symbols[array_rand($symbols)];
            $side      = rand(0, 1) ? 'buy' : 'sell';
            $price     = match(true) {
                str_contains($symbol, 'BTC')  => rand(60000, 70000),
                str_contains($symbol, 'ETH')  => rand(3000, 4000),
                str_contains($symbol, 'SOL')  => rand(150, 200),
                str_contains($symbol, 'AAPL') => rand(200, 230),
                str_contains($symbol, 'NVDA') => rand(800, 950),
                default                        => rand(150, 250),
            };
            $qty       = round(rand(1, 100) / 100, 4);
            $pnl       = round((rand(-500, 800) / 10), 2);
            $date      = now()->subDays(rand(0, 60))->subHours(rand(0, 23));

            $trades[] = [
                'broker_trade_id' => 'DEMO-' . uniqid(),
                'symbol'          => $symbol,
                'side'            => $side,
                'type'            => 'market',
                'status'          => 'closed',
                'quantity'        => $qty,
                'entry_price'     => $price,
                'exit_price'      => $price + rand(-200, 200),
                'pnl'             => $pnl,
                'pnl_percent'     => round($pnl / ($price * $qty) * 100, 2),
                'fee'             => round($price * $qty * 0.001, 4),
                'broker'          => 'demo',
                'opened_at'       => $date,
                'closed_at'       => $date->copy()->addHours(rand(1, 48)),
            ];
        }

        return $trades;
    }

    // =========================================================
    //  SAUVEGARDE EN BASE
    // =========================================================

    private function storeTrades(array $trades): void
    {
        foreach ($trades as $trade) {
            Trade::updateOrCreate(
                [
                    'user_id'         => $this->user->id,
                    'broker_trade_id' => $trade['broker_trade_id'],
                ],
                array_merge($trade, ['user_id' => $this->user->id])
            );
        }
    }

    // =========================================================
    //  HTTP CLIENT
    // =========================================================

    private function makeHttpClient(string $baseUrl): \GuzzleHttp\Client
    {
        return new \GuzzleHttp\Client([
            'base_uri' => $baseUrl,
            'timeout'  => 15,
            'headers'  => ['Content-Type' => 'application/json'],
        ]);
    }
}
