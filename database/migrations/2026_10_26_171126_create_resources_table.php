
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE resources (
                id BIGINT IDENTITY(1,1) NOT NULL PRIMARY KEY,
                name NVARCHAR(255) NOT NULL,
                brand NVARCHAR(255) NOT NULL,
                model NVARCHAR(255) NOT NULL,
                barcode NVARCHAR(100) NOT NULL UNIQUE,
                serial_number NVARCHAR(255) NULL,
                quantity INT NOT NULL DEFAULT 0,
                minimum_stock INT NOT NULL DEFAULT 1,
                is_active BIT NOT NULL DEFAULT 1,
                created_by BIGINT NULL,
                updated_by BIGINT NULL,
                created_at DATETIME2 NOT NULL
                    CONSTRAINT DF_resources_created_at DEFAULT GETDATE(),
                updated_at DATETIME2 NULL,

                CONSTRAINT FK_resources_created_by
                    FOREIGN KEY (created_by) REFERENCES users(id)
                    ON DELETE NO ACTION,

                CONSTRAINT FK_resources_updated_by
                    FOREIGN KEY (updated_by) REFERENCES users(id)
                    ON DELETE NO ACTION
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('resources');
    }
};
