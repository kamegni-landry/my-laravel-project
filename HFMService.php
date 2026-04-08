<?php

namespace App\Services;

use App\Models\Trade;
use App\Models\BrokerAccount;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service HFM via MetaApi Cloud
 * 
 * SETUP :
 * 1. Créez un compte sur https://metaapi.cloud (gratuit)
 * 2. Ajoutez votre compte HFM MT4/MT5 dans MetaApi dashboard
 * 3. Copiez le token et l'account ID dans .env
 * 
 * Dans .env :
 *   METAAPI_TOKEN=votre_token
 *   METAAPI_ACCOUNT_ID=votre_account_id
 */
class HFMService
{
    protected string $token;
    protected string $accountId;
    protected string $baseUrl = 'https://mt-client-api-v1.london.agiliumtrade.ai';
    protected User $user;

    public function __construct(User $user)
    {
        $this->user      = $user;
        $this->token     = $user->metaapi_token ?? config('services.metaapi.token', '');
        $this->accountId = $user->metaapi_account_id ?? config('services.metaapi.account_id', '');
    }

    // =========================================================
    //  COMPTE : solde, equity, marge
    // =========================================================

    public function fetchAccount(): array
    {
        $response = Http::withToken($this->token)
            ->timeout(30)
            ->get("{$this->baseUrl}/users/current/accounts/{$this->accountId}/account-information");

        if (!$response->successful()) {
            throw new \RuntimeException("MetaApi account error: " . $response->body());
        }

        $data = $response->json();

        // Ex de réponse MetaApi :
        // { "balance": 1250.50, "equity": 1300.20, "margin": 150.0,
        //   "freeMargin": 1150.20, "marginLevel": 867.0, "currency": "USD" }

        $account = BrokerAccount::updateOrCreate(
            ['user_id' => $this->user->id, 'broker' => 'hfm'],
            [
                'total_balance'     => $data['equity']      ?? 0,
                'available_balance' => $data['freeMargin']  ?? 0,
                'unrealized_pnl'    => ($data['equity'] ?? 0) - ($data['balance'] ?? 0),
                'currency'          => $data['currency']    ?? 'USD',
                'last_synced_at'    => now(),
                'raw_data'          => $data,
            ]
        );

        return $account->toArray();
    }

    // =========================================================
    //  POSITIONS OUVERTES
    // =========================================================

    public function fetchOpenPositions(): array
    {
        $response = Http::withToken($this->token)
            ->timeout(30)
            ->get("{$this->baseUrl}/users/current/accounts/{$this->accountId}/positions");

        if (!$response->successful()) {
            throw new \RuntimeException("MetaApi positions error: " . $response->body());
        }

        $positions = $response->json();
        $trades    = [];

        foreach ($positions as $pos) {
            // Normalisation d'une position ouverte HFM/MT
            $trades[] = [
                'broker_trade_id' => (string) ($pos['id'] ?? uniqid()),
                'symbol'          => $pos['symbol'] ?? '',
                'side'            => strtolower($pos['type'] ?? 'buy') === 'position_type_buy' ? 'buy' : 'sell',
                'type'            => 'market',
                'status'          => 'open',
                'quantity'        => $pos['volume'] ?? 0,
                'entry_price'     => $pos['openPrice'] ?? 0,
                'current_price'   => $pos['currentPrice'] ?? 0,
                'pnl'             => $pos['profit'] ?? 0,
                'pnl_percent'     => 0,
                'fee'             => ($pos['swap'] ?? 0) + ($pos['commission'] ?? 0),
                'broker'          => 'hfm',
                'opened_at'       => isset($pos['time']) ? \Carbon\Carbon::parse($pos['time']) : now(),
                'raw_data'        => $pos,
            ];
        }

        return $trades;
    }

    // =========================================================
    //  HISTORIQUE DES TRADES FERMÉS
    // =========================================================

    public function fetchTradeHistory(int $days = 30): array
    {
        $startTime = now()->subDays($days)->toIso8601String();
        $endTime   = now()->toIso8601String();

        // Deals = trades fermés dans MetaApi
        $response = Http::withToken($this->token)
            ->timeout(30)
            ->get("{$this->baseUrl}/users/current/accounts/{$this->accountId}/history-deals/time/{$startTime}/{$endTime}");

        if (!$response->successful()) {
            throw new \RuntimeException("MetaApi history error: " . $response->body());
        }

        $deals  = $response->json();
        $trades = [];

        // MetaApi retourne des "deals" — chaque ordre fermé = 2 deals (ouverture + fermeture)
        // On regroupe par positionId pour calculer le PNL réel
        $grouped = collect($deals)->groupBy('positionId');

        foreach ($grouped as $positionId => $dealGroup) {
            $openDeal  = $dealGroup->firstWhere('entryType', 'DEAL_ENTRY_IN');
            $closeDeal = $dealGroup->firstWhere('entryType', 'DEAL_ENTRY_OUT');

            if (!$openDeal || !$closeDeal) continue;

            $pnl  = $closeDeal['profit'] ?? 0;
            $fee  = ($openDeal['commission'] ?? 0) + ($closeDeal['commission'] ?? 0)
                  + ($openDeal['swap'] ?? 0) + ($closeDeal['swap'] ?? 0);
            $qty  = $openDeal['volume'] ?? 0;
            $open = $openDeal['price'] ?? 0;
            $close= $closeDeal['price'] ?? 0;
            $side = strtolower($openDeal['type'] ?? '') === 'deal_type_buy' ? 'buy' : 'sell';

            $pnlPct = $open > 0 ? round((($close - $open) / $open) * 100 * ($side === 'buy' ? 1 : -1), 4) : 0;

            $trades[] = [
                'broker_trade_id' => (string) $positionId,
                'symbol'          => $openDeal['symbol'] ?? '',
                'side'            => $side,
                'type'            => 'market',
                'status'          => 'closed',
                'quantity'        => $qty,
                'entry_price'     => $open,
                'exit_price'      => $close,
                'pnl'             => round($pnl, 2),
                'pnl_percent'     => $pnlPct,
                'fee'             => round($fee, 4),
                'broker'          => 'hfm',
                'opened_at'       => isset($openDeal['time'])
                    ? \Carbon\Carbon::parse($openDeal['time']) : now(),
                'closed_at'       => isset($closeDeal['time'])
                    ? \Carbon\Carbon::parse($closeDeal['time']) : now(),
                'raw_data'        => ['open' => $openDeal, 'close' => $closeDeal],
            ];
        }

        return $trades;
    }

    // =========================================================
    //  SYNC COMPLÈTE
    // =========================================================

    public function syncAll(int $days = 90): array
    {
        try {
            $account    = $this->fetchAccount();
            $history    = $this->fetchTradeHistory($days);
            $open       = $this->fetchOpenPositions();

            $allTrades = array_merge($history, $open);
            $this->storeTrades($allTrades);

            return [
                'success'       => true,
                'account'       => $account,
                'trades_count'  => count($allTrades),
                'open_count'    => count($open),
                'closed_count'  => count($history),
            ];
        } catch (\Throwable $e) {
            Log::error('HFMService::syncAll', [
                'user'  => $this->user->id,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // =========================================================
    //  SAUVEGARDE
    // =========================================================

    private function storeTrades(array $trades): void
    {
        foreach ($trades as $trade) {
            Trade::updateOrCreate(
                [
                    'user_id'         => $this->user->id,
                    'broker_trade_id' => $trade['broker_trade_id'],
                    'broker'          => 'hfm',
                ],
                array_merge($trade, ['user_id' => $this->user->id])
            );
        }
    }

    // =========================================================
    //  HELPER : trouver le serveur HFM pour MetaApi
    // =========================================================

    public static function getHFMServers(): array
    {
        return [
            'HFMarketsGlobal-Demo02' => 'HFM Global — Démo',
            'HFMarketsGlobal-Demo03' => 'HFM Global — Démo 2',
            'HFMarketsGlobal-Live5'  => 'HFM Global — Live 5',
            'HFMarketsGlobal-Live6'  => 'HFM Global — Live 6',
            'HFMarketsGlobal-Live7'  => 'HFM Global — Live 7',
            'HFMarketsGlobal-Live8'  => 'HFM Global — Live 8',
            'HFMarketsEU-Demo02'     => 'HFM Europe — Démo',
            'HFMarketsEU-Live5'      => 'HFM Europe — Live 5',
        ];
    }
}
