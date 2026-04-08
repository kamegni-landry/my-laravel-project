<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'broker',
        'broker_connected',
        'currency',
        'timezone',
        'api_key_encrypted',
        'api_secret_encrypted',
        'api_passphrase_encrypted',
        'metaapi_token_encrypted',
        'metaapi_account_id_encrypted',
        'metaapi_sync_days',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'broker_connected' => 'boolean',
        ];
    }

    /**
     * Get broker accounts for this user
     */
    public function brokerAccounts(): HasMany
    {
        return $this->hasMany(BrokerAccount::class);
    }

    /**
     * Get decrypted MetaApi token
     */
    public function getMetaapiToken(): ?string
    {
        return $this->metaapi_token_encrypted
            ? decrypt($this->metaapi_token_encrypted)
            : null;
    }

    /**
     * Get decrypted MetaApi account ID
     */
    public function getMetaapiAccountId(): ?string
    {
        return $this->metaapi_account_id_encrypted
            ? decrypt($this->metaapi_account_id_encrypted)
            : null;
    }

    /**
     * Get the broker label
     */
    public function getBrokerLabel(): string
    {
        $labels = [
            'demo' => 'Demo',
            'okx' => 'OKX',
            'kraken' => 'Kraken',
            'coinbase' => 'Coinbase',
            'binance' => 'Binance',
            'bybit' => 'Bybit',
            'deribit' => 'Deribit',
            'alpaca' => 'Alpaca',
            'hfm' => 'HFM',
        ];

        return $labels[$this->broker] ?? ucfirst($this->broker);
    }
}
