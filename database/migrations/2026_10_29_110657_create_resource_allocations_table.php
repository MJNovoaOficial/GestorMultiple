
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE resource_allocations (
                id BIGINT IDENTITY(1,1) NOT NULL PRIMARY KEY,
                resource_movement_id BIGINT NOT NULL,
                cost_center_id BIGINT NOT NULL,
                quantity INT NOT NULL CHECK (quantity > 0),
                assigned_by BIGINT NULL,
                assigned_at DATETIME2 NOT NULL DEFAULT GETDATE(),
                created_at DATETIME2 NOT NULL DEFAULT GETDATE(),

                CONSTRAINT FK_resource_allocations_movement
                    FOREIGN KEY (resource_movement_id)
                    REFERENCES resource_movements(id)
                    ON DELETE NO ACTION,

                CONSTRAINT FK_resource_allocations_cost_center
                    FOREIGN KEY (cost_center_id)
                    REFERENCES cost_centers(id)
                    ON DELETE NO ACTION,

                CONSTRAINT FK_resource_allocations_user
                    FOREIGN KEY (assigned_by)
                    REFERENCES users(id)
                    ON DELETE NO ACTION
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_allocations');
    }
};
