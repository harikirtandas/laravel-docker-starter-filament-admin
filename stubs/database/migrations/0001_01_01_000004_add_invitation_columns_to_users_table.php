<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Última invitación enviada. El link lleva este instante: si se reenvía,
            // los links anteriores dejan de valer.
            $table->timestampTz('invited_at')->nullable();
            $table->timestampTz('invitation_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['invited_at', 'invitation_accepted_at']);
        });
    }
};
