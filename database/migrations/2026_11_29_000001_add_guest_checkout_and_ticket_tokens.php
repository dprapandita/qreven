<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_orders', function (Blueprint $table) {
            $table->foreignUuid('user_id')->nullable()->change();
            $table->string('nama_pembeli')->nullable()->after('user_id');
            $table->string('email_pembeli')->nullable()->after('nama_pembeli');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->string('token_hash')->nullable()->unique()->after('kode_tiket');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropUnique(['token_hash']);
            $table->dropColumn('token_hash');
        });

        Schema::table('ticket_orders', function (Blueprint $table) {
            $table->dropColumn(['nama_pembeli', 'email_pembeli']);
        });
    }
};
