<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve the oldest record for each user/job pair before adding the constraint.
        $duplicates = DB::table('candidaturas')
            ->select('usuario_id', 'vaga_id')
            ->groupBy('usuario_id', 'vaga_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $ids = DB::table('candidaturas')
                ->where('usuario_id', $duplicate->usuario_id)
                ->where('vaga_id', $duplicate->vaga_id)
                ->orderBy('id')
                ->pluck('id');

            if ($ids->count() > 1) {
                DB::table('candidaturas')->whereIn('id', $ids->slice(1)->all())->delete();
            }
        }

        Schema::table('candidaturas', function (Blueprint $table) {
            $table->unique(['usuario_id', 'vaga_id'], 'candidaturas_usuario_vaga_unique');
        });
    }

    public function down(): void
    {
        Schema::table('candidaturas', function (Blueprint $table) {
            $table->dropUnique('candidaturas_usuario_vaga_unique');
        });
    }
};
