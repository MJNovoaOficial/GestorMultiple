<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DeviceTypeController;
use App\Http\Controllers\IpStatusController;
use App\Http\Controllers\IpRangeImportController;
use App\Http\Controllers\IpAddressController;
use App\Http\Controllers\EmailCredentialController;
use App\Http\Controllers\PasswordGeneratorController;
use App\Http\Controllers\PasswordRevealController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SupplyController;
use App\Http\Controllers\EmployeePhoneController;
use App\Http\Controllers\NotebookController;
use App\Http\Controllers\RadioFrequencyController;
use App\Http\Controllers\DvrController;
use App\Http\Controllers\DocumentCategoryController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\InventoryScannerController;
use App\Http\Controllers\ResourceAssignmentController;
use App\Http\Controllers\CostCenterController;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');  
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
    Route::middleware(['auth'])->group(function () {
        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware(['auth', 'verified'])
            ->name('dashboard');
        /*
        |--------------------------------------------------------------------------
        | Módulo de Usuarios
        |--------------------------------------------------------------------------
        */
        Route::resource('users', UserController::class);
        /*
        |--------------------------------------------------------------------------
        | Módulo Gestor Passwords
        |--------------------------------------------------------------------------
        */
        Route::post('/passwords/generate',[PasswordGeneratorController::class, 'generate'])
            ->name('passwords.generate');
        Route::post('/passwords/{password}/reveal',[PasswordRevealController::class, 'reveal'])
            ->name('passwords.reveal');
        Route::resource('passwords', EmailCredentialController::class);
        /*
        |--------------------------------------------------------------------------
        | Módulo Gestor IP
        |--------------------------------------------------------------------------
        */
        Route::get('/ip-addresses', [IpAddressController::class, 'index'])
            ->name('ip-addresses.index');
        Route::put('/ip-addresses/{ipAddress}', [IpAddressController::class, 'update'])
            ->name('ip-addresses.update');
        Route::post('/ip-addresses/ping', [IpAddressController::class, 'ping'])
            ->name('ip-addresses.ping');
        Route::post('/ip-addresses/{ip}/release', [IpAddressController::class, 'release'])
            ->name('ip-addresses.release');
        Route::post('/ip-addresses/export', [IpAddressController::class, 'export'])
            ->name('ip-addresses.export');
        Route::post('/ip-addresses/export-pdf', [IpAddressController::class, 'exportPdf'])
            ->name('ip-addresses.export-pdf');
        Route::post('/ip-addresses/print-pdf',[IpAddressController::class, 'printPdf'])
            ->name('ip-addresses.print-pdf');
        /*
        |--------------------------------------------------------------------------
        | Módulo de Stock: Anexo suministros de impresoras
        |--------------------------------------------------------------------------
        */
        Route::get('/supplies', [SupplyController::class, 'index'])
            ->name('supplies.index');
        Route::get('/supplies/create', [SupplyController::class, 'create'])
            ->name('supplies.create');
        Route::get('/supplies/{supply}/edit', [SupplyController::class, 'edit'])
            ->name('supplies.edit');
        Route::put('/supplies/{supply}', [SupplyController::class, 'update'])
            ->name('supplies.update');
        Route::post('/supplies', [SupplyController::class, 'store'])
            ->name('supplies.store');
        Route::post('/supplies/{supply}/add',[SupplyController::class, 'addStock'])
            ->name('supplies.add');
        Route::post('/supplies/{supply}/remove',[SupplyController::class, 'removeStock'])
            ->name('supplies.remove');
        Route::delete('/supplies/{supply}',[SupplyController::class, 'destroy'])
            ->name('supplies.destroy');
        Route::get('/supplies/scanner',[SupplyController::class, 'scanner'])
            ->name('supplies.scanner');
        Route::post('/supplies/scanner/find',[SupplyController::class, 'findByBarcode']) 
            ->name('supplies.scanner.find');
        Route::post('/supplies/scanner/process',[SupplyController::class, 'processScannerMovement'])
            ->name('supplies.scanner.process');
        Route::post('/supplies/scanner/keep-alive', function () {
            return response()->json(['success' => true]);})
            ->name('supplies.scanner.keepalive');
        /*
        |--------------------------------------------------------------------------
        | Módulo de Stock: Anexo Recursos de TI
        |--------------------------------------------------------------------------
        */
        Route::get('/resources',[ResourceController::class, 'index'])
            ->name('resources.index');
        Route::get('/resources/create', [ResourceController::class, 'create'])
            ->name('resources.create');
        Route::get('/resources/{resource}/edit', [ResourceController::class, 'edit'])
            ->name('resources.edit');
        Route::put('/resources/{resource}', [ResourceController::class, 'update'])
            ->name('resources.update');
        Route::post('/resources', [ResourceController::class, 'store'])
            ->name('resources.store');
        Route::post('/resources/{resource}/add',[ResourceController::class, 'addStock'])
            ->name('resources.add');
        Route::post('/resources/{resource}/remove',[ResourceController::class, 'removeStock'])
            ->name('resources.remove');
        Route::delete('/resources/{resource}', [ResourceController::class, 'destroy'])
            ->name('resources.destroy');
        Route::post('/scanner/find', [InventoryScannerController::class, 'findByBarcode'])
            ->name('scanner.find');
        Route::post('/scanner/process', [InventoryScannerController::class, 'processMovement'])
            ->name('scanner.process');
        Route::get('/resource-assignments/history', [ ResourceAssignmentController::class, 'history'])
            ->name('resource-assignments.history');
        Route::get('/resource-assignments/reports', [ ResourceAssignmentController::class, 'reports'])
            ->name('resource-assignments.reports');
        Route::get('/resource-assignments/reports/pdf', [ResourceAssignmentController::class, 'exportPdf'])
            ->name('resource-assignments.reports.pdf');
        Route::get('/resource-assignments/reports/excel', [ResourceAssignmentController::class, 'exportExcel'])
            ->name('resource-assignments.reports.excel');
        // Asignaciones de Recursos TI
        Route::prefix('resource-assignments')
            ->name('resource-assignments.')
            ->controller(ResourceAssignmentController::class)
            ->group(function () {

                Route::get('/', 'index')
                    ->name('index');

                Route::get('/{withdrawal}', 'show')
                    ->name('show');

                Route::post('/{withdrawal}', 'store')
                    ->name('store');
            });
        
        /*
        |--------------------------------------------------------------------------
        | Módulo de dispositivos
        |--------------------------------------------------------------------------
        */
        Route::post('/employee-phones/import',[EmployeePhoneController::class, 'import'])
            ->name('employee-phones.import');
        Route::get('/employee-phones/export',[EmployeePhoneController::class, 'export'])
            ->name('employee-phones.export');
        Route::resource('employee-phones',EmployeePhoneController::class);
        Route::get('/notebooks/export',[NotebookController::class, 'export'])
            ->name('notebooks.export');
        Route::resource('notebooks',NotebookController::class);
        Route::get('/radio-frequencies/export',[RadioFrequencyController::class, 'export'])
            ->name('radio-frequencies.export');
        Route::resource('radio-frequencies', RadioFrequencyController::class);
        Route::get('/dvrs/export', [DvrController::class, 'export'])
            ->name('dvrs.export');
        Route::resource('dvrs', DvrController::class);
        Route::get('/dvrs/{dvr}/password', [DvrController::class, 'password']);
        Route::patch('/dvrs/{dvr}/retire', [DvrController::class, 'retire'])
            ->name('dvrs.retire');
        /*
        |--------------------------------------------------------------------------
        | Módulo de Manuales y documentos sql
        |--------------------------------------------------------------------------
        */  
        Route::get('/documentacion/papelera', [DocumentCategoryController::class, 'trash'])
            ->name('documentacion.trash');
        Route::patch('/documentacion/{id}/restore',[DocumentCategoryController::class, 'restore'])
            ->name('documentacion.restore');
        Route::delete('/documentacion/{id}/permanent-delete',[DocumentCategoryController::class, 'permanentDelete'])
            ->name('documentacion.permanent-delete');
        Route::get('/documentacion/{category}',[DocumentController::class, 'index'])
            ->name('documentacion.category');
        Route::post('/documentacion/upload-folder', [DocumentController::class, 'prepareFolderUpload'])
            ->name('documentacion.folder.prepare');
        Route::post('/documentacion/{category}/upload-folder', [DocumentController::class, 'uploadFolderBatch'])
            ->name('documentacion.folder.upload');
        Route::post('/documentacion/{category}/documents',[DocumentController::class, 'store'])
            ->name('documentacion.documents.store');
        Route::get('/documentacion/documentos/{document}/download',[DocumentController::class, 'download'])
            ->name('documentacion.documents.download');
        Route::put('/documentacion/documentos/{document}',[DocumentController::class, 'update'])
            ->name('documentacion.documents.update');
        Route::delete('/documentacion/documentos/{document}', [DocumentController::class, 'destroy'])
            ->name('documentacion.documents.destroy');
        Route::patch('/documentacion/documentos/{id}/restore', [DocumentController::class, 'restore'])
            ->name('documentacion.documents.restore');
        Route::delete('/documentacion/documentos/{id}/permanent-delete', [DocumentController::class, 'permanentDelete'])
            ->name('documentacion.documents.permanent-delete');
        Route::resource('documentacion', DocumentCategoryController::class)
            ->except(['create', 'show']);
        Route::patch('/documentacion/{documentacion}/move',[DocumentCategoryController::class, 'move'])
            ->name('documentacion.move');
        Route::get('/documentacion/{documentacion}/move-targets', [DocumentCategoryController::class, 'moveTargets'])
            ->name('documentacion.move-targets');
        Route::post('/documentacion/documentos/{document}/move', [DocumentController::class, 'move'])
            ->name('documentacion.documents.move');
        Route::get('/documentacion/documentos/{document}/move-targets', [DocumentController::class, 'moveTargets'])
            ->name('documentacion.documents.move-targets');
        Route::get('/documentacion/{category}/download-zip', [DocumentController::class, 'downloadCategoryZip'])
            ->name('documentacion.category.download-zip');
        /*
        |--------------------------------------------------------------------------
        | Módulo de Auditoría
        |--------------------------------------------------------------------------
        */
        Route::get('/audits',[AuditController::class, 'index'])
            ->name('audits.index');
        /*
        |--------------------------------------------------------------------------
        | Solo Superadmin
        |--------------------------------------------------------------------------
        */
        Route::middleware(['superadmin'])->group(function () {
            // Centros de costo / Empresas         
            Route::get('/cost-centers', [CostCenterController::class, 'index'])
                ->name('cost-centers.index');

            Route::post('/cost-centers', [CostCenterController::class, 'store'])
                ->name('cost-centers.store');

            Route::put('/cost-centers/{costCenter}', [CostCenterController::class, 'update'])
                ->name('cost-centers.update');

            Route::delete('/cost-centers/{costCenter}', [CostCenterController::class, 'destroy'])
                ->name('cost-centers.destroy');
        
            /*
            |--------------------------------------------------------------------------
            | Sucursales
            |--------------------------------------------------------------------------
            */
            Route::get('/branches', [BranchController::class, 'index'])
                ->name('branches.index');

            Route::get('/branches/create', [BranchController::class, 'create'])
                ->name('branches.create');

            Route::post('/branches', [BranchController::class, 'store'])
                ->name('branches.store');

            Route::get('/branches/{branch}/edit', [BranchController::class, 'edit'])
                ->name('branches.edit');

            Route::put('/branches/{branch}', [BranchController::class, 'update'])
                ->name('branches.update');

            Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])
                ->name('branches.destroy');

            /*
            |--------------------------------------------------------------------------
            | Departments
            |--------------------------------------------------------------------------
            */

            Route::get('/departments', [DepartmentController::class, 'index'])
                ->name('departments.index');

            Route::get('/departments/create', [DepartmentController::class, 'create'])
                ->name('departments.create');

            Route::post('/departments', [DepartmentController::class, 'store'])
                ->name('departments.store');

            Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])
                ->name('departments.edit');

            Route::put('/departments/{department}', [DepartmentController::class, 'update'])
                ->name('departments.update');

            Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])
                ->name('departments.destroy');

            /*
            |--------------------------------------------------------------------------
            | Device Types
            |--------------------------------------------------------------------------
            */

            Route::get('/device-types', [DeviceTypeController::class, 'index'])
                ->name('device-types.index');

            Route::get('/device-types/create', [DeviceTypeController::class, 'create'])
                ->name('device-types.create');

            Route::post('/device-types', [DeviceTypeController::class, 'store'])
                ->name('device-types.store');

            Route::get('/device-types/{deviceType}/edit', [DeviceTypeController::class, 'edit'])
                ->name('device-types.edit');

            Route::put('/device-types/{deviceType}', [DeviceTypeController::class, 'update'])
                ->name('device-types.update');

            Route::delete('/device-types/{deviceType}', [DeviceTypeController::class, 'destroy'])
                ->name('device-types.destroy');

            /*
            |--------------------------------------------------------------------------
            | Estados IP
            |--------------------------------------------------------------------------
            */
            Route::get('/ip-statuses', [IpStatusController::class, 'index'])
                ->name('ip-statuses.index');

            Route::get('/ip-statuses/create', [IpStatusController::class, 'create'])
                ->name('ip-statuses.create');

            Route::post('/ip-statuses', [IpStatusController::class, 'store'])
                ->name('ip-statuses.store');

            Route::get('/ip-statuses/{ipStatus}/edit', [IpStatusController::class, 'edit'])
                ->name('ip-statuses.edit');

            Route::put('/ip-statuses/{ipStatus}', [IpStatusController::class, 'update'])
                ->name('ip-statuses.update');

            Route::delete('/ip-statuses/{ipStatus}', [IpStatusController::class, 'destroy'])
                ->name('ip-statuses.destroy');
            /*
            |--------------------------------------------------------------------------
            | Importador Rangos IP
            |--------------------------------------------------------------------------
            */
            Route::get('/ip-ranges/import', [IpRangeImportController::class, 'create'])
                ->name('ip-ranges.create');

            Route::post('/ip-ranges/import', [IpRangeImportController::class, 'store'])
                ->name('ip-ranges.store');
        });
    });
});

require __DIR__.'/auth.php';
