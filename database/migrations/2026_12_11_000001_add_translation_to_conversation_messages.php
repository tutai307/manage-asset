<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table) {
            // The Vietnamese meaning of a companion line, shown as a subtitle under the English to
            // students whose level gets Vietnamese help. Written with the line, never added later.
            $table->text('translation_vi')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('conversation_messages', fn (Blueprint $table) => $table->dropColumn('translation_vi'));
    }
};
