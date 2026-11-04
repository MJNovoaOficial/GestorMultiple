
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resource_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('withdrawal_id')->nullable();

            $table->foreign('withdrawal_id', 'FK_resource_movements_withdrawal')
                ->references('id')
                ->on('resource_withdrawals')
                ->onDelete('no action');
        });
    }

    public function down(): void
    {
        Schema::table('resource_movements', function (Blueprint $table) {
            $table->dropForeign('FK_resource_movements_withdrawal');
            $table->dropColumn('withdrawal_id');
        });
    }
};
