<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Destinataires d'un document (cases à cocher de l'administrateur) :
     *  - send_to_members : tous les membres (filtrés éventuellement par statut via member_type)
     *  - send_to_board   : membres du Bureau exécutif (fiches reliées à un compte utilisateur)
     */
    public function up(): void
    {
        Schema::table('document', function (Blueprint $table) {
            $table->boolean('send_to_members')->default(false)->after('member_type');
            $table->boolean('send_to_board')->default(false)->after('send_to_members');
        });

        // Les documents existants restent destinés aux membres, avec leur filtre de statut actuel.
        DB::table('document')->update(['send_to_members' => true]);

        Schema::table('board_members', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('board_members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('document', function (Blueprint $table) {
            $table->dropColumn(['send_to_members', 'send_to_board']);
        });
    }
};
