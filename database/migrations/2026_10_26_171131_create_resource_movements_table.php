
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE resource_movements (
                id BIGINT IDENTITY(1,1) NOT NULL PRIMARY KEY,

                resource_id BIGINT NOT NULL,
                user_id BIGINT NULL,

                type NVARCHAR(10) NOT NULL
                    CHECK (type IN ('add', 'remove', 'delete')),

                quantity INT NOT NULL,
                old_quantity INT NOT NULL,
                new_quantity INT NOT NULL,

                created_at DATETIME2 NOT NULL
                    CONSTRAINT DF_resource_movements_created_at
                    DEFAULT GETDATE(),

                CONSTRAINT FK_resource_movements_resource
                    FOREIGN KEY (resource_id)
                    REFERENCES resources(id)
                    ON DELETE CASCADE,

                CONSTRAINT FK_resource_movements_user
                    FOREIGN KEY (user_id)
                    REFERENCES users(id)
                    ON DELETE NO ACTION
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_movements');
    }
};
