<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE cost_centers (
                id BIGINT IDENTITY(1,1) NOT NULL PRIMARY KEY,
                name NVARCHAR(150) NOT NULL,
                code NVARCHAR(50) NOT NULL,
                description NVARCHAR(500) NULL,
                is_active BIT NOT NULL DEFAULT 1,
                created_by BIGINT NULL,
                updated_by BIGINT NULL,
                created_at DATETIME2 NOT NULL
                    CONSTRAINT DF_cost_centers_created_at DEFAULT GETDATE(),
                updated_at DATETIME2 NULL,

                CONSTRAINT UQ_cost_centers_code UNIQUE (code),

                CONSTRAINT FK_cost_centers_created_by
                    FOREIGN KEY (created_by) REFERENCES users(id)
                    ON DELETE NO ACTION,

                CONSTRAINT FK_cost_centers_updated_by
                    FOREIGN KEY (updated_by) REFERENCES users(id)
                    ON DELETE NO ACTION
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_centers');
    }
};
