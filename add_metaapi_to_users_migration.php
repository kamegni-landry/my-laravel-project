<?php
// database/migrations/xxxx_add_metaapi_fields_to_users_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('metaapi_token')->nullable()->after('api_passphrase_encrypted');
            $table->string('metaapi_account_id')->nullable()->after('metaapi_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['metaapi_token', 'metaapi_account_id']);
        });
    }
};
