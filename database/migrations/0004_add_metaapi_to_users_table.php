<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Colonnes pour HFM via MetaApi
            $table->text('metaapi_token_encrypted')->nullable()->after('api_passphrase_encrypted');
            $table->text('metaapi_account_id_encrypted')->nullable()->after('metaapi_token_encrypted');
            $table->integer('metaapi_sync_days')->default(90)->after('metaapi_account_id_encrypted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['metaapi_token_encrypted', 'metaapi_account_id_encrypted', 'metaapi_sync_days']);
        });
    }
};
