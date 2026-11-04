
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE resource_withdrawals (
                id BIGINT IDENTITY(1,1) NOT NULL PRIMARY KEY,
                withdrawn_by BIGINT NULL,
                withdrawn_at DATETIME2 NOT NULL DEFAULT GETDATE(),
                assigned_by BIGINT NULL,
                assigned_at DATETIME2 NULL,
                status NVARCHAR(20) NOT NULL DEFAULT 'pending'
                    CHECK (status IN ('pending', 'partial', 'assigned')),
                notes NVARCHAR(1000) NULL,
                created_at DATETIME2 NOT NULL DEFAULT GETDATE(),

                CONSTRAINT FK_resource_withdrawals_withdrawn_by
                    FOREIGN KEY (withdrawn_by) REFERENCES users(id)
                    ON DELETE NO ACTION,

                CONSTRAINT FK_resource_withdrawals_assigned_by
                    FOREIGN KEY (assigned_by) REFERENCES users(id)
                    ON DELETE NO ACTION
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_withdrawals');
    }
};
