<?php
// ================================================================
// PATCH à appliquer dans app/Services/BrokerService.php
// ================================================================
// 1. Dans fetchAccount(), ajoutez dans le match() :
//    'hfm' => $this->hfmFetchAccount(),
//
// 2. Dans fetchTrades(), ajoutez dans le match() :
//    'hfm' => $this->hfmFetchTrades($limit),
//
// 3. Ajoutez ces méthodes privées dans la classe BrokerService :

private function hfmFetchAccount(): array
{
    $hfm = new \App\Services\HFMService($this->user);
    return $hfm->fetchAccount();
}

private function hfmFetchTrades(int $limit): array
{
    $hfm  = new \App\Services\HFMService($this->user);
    $days = 90; // 3 mois par défaut
    return array_merge(
        $hfm->fetchTradeHistory($days),
        $hfm->fetchOpenPositions()
    );
}

// ================================================================
// PATCH User model — ajoutez dans $fillable :
// 'metaapi_token', 'metaapi_account_id'
//
// Et dans casts() :
// 'metaapi_token'      => 'encrypted',
// 'metaapi_account_id' => 'string',
//
// Et ajoutez getBrokerLabel() :
// 'hfm' => 'HFM (HotForex) — MT',
// ================================================================

// ================================================================
// MIGRATION — créez une nouvelle migration :
// php artisan make:migration add_metaapi_fields_to_users_table
// ================================================================
