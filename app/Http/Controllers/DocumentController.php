<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DocumentController extends Controller
{
    public function index(Request $request, DocumentCategory $category)
    {
        $search = $request->input('search');
        /*
        |--------------------------------------------------------------------------
        | CONSTRUIR RUTA DE NAVEGACIÓN (BREADCRUMB)
        |--------------------------------------------------------------------------
        */

        $breadcrumbs = collect();

        $currentCategory = $category;

        while ($currentCategory) {

            $breadcrumbs->prepend($currentCategory);

            $currentCategory = $currentCategory->parent;
        }

        // Obtener las subcarpetas de la categoría actual
        $subcategories = $category->children()
            ->where('is_active', true)
            ->withCount([
                'documents' => function ($query) {
                    $query->where('is_active', true);
                },
                'children' => function ($query) {
                    $query->where('is_active', true);
                },
            ])
            ->orderBy('name')
            ->get();
        
        foreach ($subcategories as $subcategory) {
            $subcategory->last_activity = $this->getLastActivityForCategory($subcategory);
        }

        // Obtener los documentos de la categoría actual
        $documents = $category->documents()
            ->where('is_active', true)
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('file_name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $documentAudits = AuditLog::query()
            ->with('user')
            ->where('action', '!=', 'created')
            ->latest('created_at')
            ->get();

        foreach ($documents as $document) {
            $document->last_activity = $documentAudits->first(function ($audit) use ($document) {
                $newValues = $audit->new_values ?? [];
                $oldValues = $audit->old_values ?? [];

                return
                    (isset($newValues['id']) && (int) $newValues['id'] === (int) $document->id) ||
                    (isset($oldValues['id']) && (int) $oldValues['id'] === (int) $document->id);
            });
        }

        return view(
            'documentacion.category',
            compact(
                'category',
                'subcategories',
                'documents',
                'search',
                'breadcrumbs'
            )
        );
    }

    public function create(DocumentCategory $category)
    {
        return view(
            'documentacion.partials.document-upload-modal',
            compact('category')
        );
    }

    public function store(Request $request, DocumentCategory $category)
    {
        $files = $request->file('files', []);

        if (empty($files)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se recibieron archivos.',
                ], 422);
            }
            return back()->with('error', 'No se recibieron archivos.');
        }

        $uploaded = 0;
        $failed = [];

        /*
        |--------------------------------------------------------------------------
        | PROCESAR CADA DOCUMENTO INDIVIDUALMENTE
        |--------------------------------------------------------------------------
        */
        foreach ($files as $index => $file) {
            $documentName = $request->input("names.$index");
            $description = $request->input("descriptions.$index");
            /*
            |--------------------------------------------------------------------------
            | VALIDAR DOCUMENTO
            |--------------------------------------------------------------------------
            */
            $validator = Validator::make(
                [
                    'file' => $file,
                    'name' => $documentName,
                    'description' => $description,
                ],
                [
                    'file' => 'required|file|max:51200',
                    'name' => 'required|string|max:255',
                    'description' => 'nullable|string',
                ]
            );
            if ($validator->fails()) {
                $failed[] = [
                    'index' => $index,
                    'file_name' => $file
                        ? $file->getClientOriginalName()
                        : 'Archivo desconocido',
                    'name' => $documentName,
                    'errors' => $validator->errors()->all(),
                ];
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | COMPROBAR SI EL DOCUMENTO YA EXISTE
            |--------------------------------------------------------------------------
            */
            $existingDocument = Document::query()
                ->where('category_id', $category->id)
                ->where('file_name', $file->getClientOriginalName())
                ->where('is_active', true)
                ->first();

            $replaceDocumentId = $request->input('replace_document_id');

            if (
                $existingDocument &&
                (int) $replaceDocumentId !== (int) $existingDocument->id
            ) {
                return response()->json([
                    'success' => false,
                    'requires_confirmation' => true,
                    'document_id' => $existingDocument->id,
                    'file_name' => $file->getClientOriginalName(),
                ], 409);
            }

            /*
            |--------------------------------------------------------------------------
            | TRANSACCIÓN INDIVIDUAL
            |--------------------------------------------------------------------------
            */
            DB::beginTransaction();
            $storedPath = null;

            try {
                /*
                |--------------------------------------------------------------------------
                | GUARDAR ARCHIVO FÍSICO
                |--------------------------------------------------------------------------
                */
                $storedPath = $file->store(
                    'documentacion/' . $category->id,
                    'public'
                );
                if ($storedPath === false) {
                    throw new \RuntimeException(
                        'No fue posible guardar el archivo en el almacenamiento.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | REEMPLAZAR DOCUMENTO EXISTENTE
                |--------------------------------------------------------------------------
                */
                if (
                    $existingDocument &&
                    (int) $replaceDocumentId === (int) $existingDocument->id
                ) {
                    $oldPath = $existingDocument->file_path;
                    $oldValues = [
                        'id' => $existingDocument->id,
                        'category_id' => $existingDocument->category_id,
                        'name' => $existingDocument->name,
                        'description' => $existingDocument->description,
                        'file_path' => $existingDocument->file_path,
                        'file_name' => $existingDocument->file_name,
                        'file_type' => $existingDocument->file_type,
                        'file_size' => $existingDocument->file_size,
                    ];
                    $existingDocument->update([
                        'file_path' => $storedPath,
                        'file_name' => $file->getClientOriginalName(),
                        'file_type' => $file->getClientOriginalExtension(),
                        'file_size' => $file->getSize(),
                    ]);
                    AuditLog::create([
                        'user_id' => auth()->id(),
                        'action' => 'replaced',
                        'description' =>
                            'Se reemplazó el archivo del documento "' .
                            $existingDocument->name . '"',
                        'old_values' => $oldValues,
                        'new_values' => [
                            'id' => $existingDocument->id,
                            'category_id' => $existingDocument->category_id,
                            'name' => $existingDocument->name,
                            'description' => $existingDocument->description,
                            'file_path' => $existingDocument->file_path,
                            'file_name' => $existingDocument->file_name,
                            'file_type' => $existingDocument->file_type,
                            'file_size' => $existingDocument->file_size,
                        ],
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);

                    DB::commit();
                    if (
                        $oldPath &&
                        $oldPath !== $storedPath &&
                        Storage::disk('public')->exists($oldPath)
                    ) {
                        Storage::disk('public')->delete($oldPath);
                    }
                    $uploaded++;
                    continue;
                }
                /*
                |--------------------------------------------------------------------------
                | CREAR DOCUMENTO NUEVO
                |--------------------------------------------------------------------------
                */
                $document = Document::create([
                    'category_id' => $category->id,
                    'name' => $documentName,
                    'description' => $description,
                    'file_path' => $storedPath,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientOriginalExtension(),
                    'file_size' => $file->getSize(),
                    'created_by' => auth()->id(),
                ]);

                // CONFIRMAR LA TRANSACCIÓN Y CONTABILIZAR LA SUBIDA
                DB::commit();
                $uploaded++;
            } catch (\Throwable $e) {
                DB::rollBack();
                /*ELIMINAR ARCHIVO SI ALCANZÓ A GUARDARSE*/
                if (
                    $storedPath &&
                    Storage::disk('public')->exists($storedPath)
                ) {
                    Storage::disk('public')->delete($storedPath);
                }
                /*
                |--------------------------------------------------------------------------
                | REGISTRAR ERROR
                |--------------------------------------------------------------------------
                */
                Log::error('Error al subir documento individual', [
                    'category_id' => $category->id,
                    'user_id' => auth()->id(),
                    'file_name' => $file->getClientOriginalName(),
                    'error' => $e->getMessage(),
                ]);

                $failed[] = [
                    'index' => $index,
                    'file_name' => $file->getClientOriginalName(),
                    'name' => $documentName,
                    'errors' => [
                        'No fue posible guardar el documento.',
                    ],
                ];
                continue;
            }
        }
        /*
        |--------------------------------------------------------------------------
        | RESPUESTA AJAX
        |--------------------------------------------------------------------------
        */
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'uploaded' => $uploaded,
                'failed' => $failed,
            ]);
        }
        /*
        |--------------------------------------------------------------------------
        | PETICIÓN NORMAL
        |--------------------------------------------------------------------------
        */
        return redirect()
            ->route('documentacion.category', $category)
            ->with(
                'success',
                "Se subieron {$uploaded} documento(s)."
            );
    }

    /**
     * Prepara la estructura de carpetas para una importación.
     */
    public function prepareFolderUpload(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                'exists:document_categories,id',
            ],

            'folders' => [
                'required',
                'array',
                'min:1',
            ],

            'folders.*' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $parentId = $validated['parent_id'] ?? null;

        /*
        |--------------------------------------------------------------------------
        | CACHE DE CARPETAS CREADAS / ENCONTRADAS
        |--------------------------------------------------------------------------
        */
        $categoryMap = [];
        foreach ($validated['folders'] as $folderPath) {

            /*
            |--------------------------------------------------------------------------
            | NORMALIZAR RUTA
            |--------------------------------------------------------------------------
            */

            $folderPath = str_replace('\\', '/', $folderPath);
            $folderPath = trim($folderPath, '/');

            if ($folderPath === '') {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | EVITAR TRAVERSAL
            |--------------------------------------------------------------------------
            */

            $parts = explode('/', $folderPath);
            $parts = array_values(
                array_filter(
                    $parts,
                    fn ($part) => $part !== '' && $part !== '.' && $part !== '..'
                )
            );
            if (empty($parts)) {
                continue;
            }
            /*
            |--------------------------------------------------------------------------
            | CREAR CADA NIVEL DE LA ESTRUCTURA
            |--------------------------------------------------------------------------
            */

            $currentParentId = $parentId;
            $currentPath = '';
            foreach ($parts as $folderName) {

                $currentPath = $currentPath === ''
                    ? $folderName
                    : $currentPath . '/' . $folderName;

                /*
                |--------------------------------------------------------------------------
                | SI YA LA PROCESAMOS EN ESTA PETICIÓN
                |--------------------------------------------------------------------------
                */

                if (isset($categoryMap[$currentPath])) {
                    $currentParentId = $categoryMap[$currentPath];
                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | BUSCAR SI YA EXISTE EN ESE NIVEL
                |--------------------------------------------------------------------------
                */

                $category = DocumentCategory::query()
                    ->where('name', $folderName)
                    ->where('parent_id', $currentParentId)
                    ->where('is_active', true)
                    ->first();

                /*
                |--------------------------------------------------------------------------
                | SI NO EXISTE, CREARLA
                |--------------------------------------------------------------------------
                */

                if (!$category) {
                    $category = DocumentCategory::create([
                        'name' => $folderName,
                        'description' => null,
                        'image' => null,
                        'created_by' => auth()->id(),
                        'parent_id' => $currentParentId,
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | AUDITORÍA
                    |--------------------------------------------------------------------------
                    */
                    AuditLog::create([
                        'user_id' => auth()->id(),
                        'action' => 'create',
                        'description' =>
                            'Creación de carpeta "' .
                            $category->name .
                            '" mediante importación de carpeta',

                        'old_values' => null,

                        'new_values' => [
                            'id' => $category->id,
                            'name' => $category->name,
                            'description' => $category->description,
                            'image' => $category->image,
                            'parent_id' => $category->parent_id,
                            'created_by' => $category->created_by,
                        ],

                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);
                }
                /*
                |--------------------------------------------------------------------------
                | GUARDAR EN MAPA
                |--------------------------------------------------------------------------
                */

                $categoryMap[$currentPath] = $category->id;

                $currentParentId = $category->id;
            }
        }

        $rootCategoryPath = array_key_first($categoryMap);

        return response()->json([
            'success' => true,
            'root_category_id' => $categoryMap[$rootCategoryPath] ?? null,
            'categories' => $categoryMap,
        ]);
    }

    /**
     * Sube un lote de archivos pertenecientes a una carpeta importada.
     */
    public function uploadFolderBatch(Request $request, DocumentCategory $category)
    {
        $files = $request->file('files', []);
        if (empty($files)) {
            return response()->json([
                'success' => false,
                'message' => 'No se recibieron archivos.',
            ], 422);
        }
        $uploaded = 0;
        $failed = [];

        foreach ($files as $index => $file) {

            /*
            |--------------------------------------------------------------------------
            | RUTA RELATIVA
            |--------------------------------------------------------------------------
            */

            $relativePath = $request->input(
                "relative_paths.$index"
            );
            if (!$relativePath) {
                $failed[] = [
                    'index' => $index,
                    'file_name' => $file->getClientOriginalName(),
                    'errors' => [
                        'No se recibió la ruta relativa del archivo.',
                    ],
                ];

                continue;
            }
            /*
            |--------------------------------------------------------------------------
            | VALIDAR ARCHIVO
            |--------------------------------------------------------------------------
            */
            $validator = Validator::make(
                [
                    'file' => $file,
                ],
                [
                    'file' => 'required|file|max:51200',
                ]
            );

            if ($validator->fails()) {
                $failed[] = [
                    'index' => $index,
                    'file_name' => $file->getClientOriginalName(),
                    'errors' => $validator->errors()->all(),
                ];
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | NORMALIZAR RUTA
            |--------------------------------------------------------------------------
            */

            $relativePath = str_replace('\\', '/', $relativePath);
            $relativePath = trim($relativePath, '/');
            $parts = explode('/', $relativePath);
            $parts = array_values(
                array_filter(
                    $parts,
                    fn ($part) => $part !== '' && $part !== '.' && $part !== '..'
                )
            );

            if (count($parts) < 2) {
                $failed[] = [
                    'index' => $index,
                    'file_name' => $file->getClientOriginalName(),
                    'errors' => [
                        'La ruta del archivo no contiene una carpeta válida.',
                    ],
                ];
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | OBTENER RUTA DE LA CARPETA
            |--------------------------------------------------------------------------
            */

            array_pop($parts);
            $folderPath = implode('/', $parts);

            /*
            |--------------------------------------------------------------------------
            | BUSCAR CATEGORÍA DESTINO
            |--------------------------------------------------------------------------
            */

            $folderParts = explode('/', $folderPath);
            $currentCategory = $category;
            foreach ($folderParts as $folderName) {
                /*
                | La primera carpeta debe ser la categoría recibida
                */
                if ($folderName === $currentCategory->name) {
                    continue;
                }
                $currentCategory = $currentCategory
                    ->children()
                    ->where('name', $folderName)
                    ->where('is_active', true)
                    ->first();

                if (!$currentCategory) {
                    $failed[] = [
                        'index' => $index,
                        'file_name' => $file->getClientOriginalName(),
                        'errors' => [
                            'No fue posible encontrar la carpeta destino.',
                        ],
                    ];
                    continue 2;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | GUARDAR DOCUMENTO
            |--------------------------------------------------------------------------
            */
            DB::beginTransaction();
            $storedPath = null;
            try {

                $storedPath = $file->store(
                    'documentacion/' . $currentCategory->id,
                    'public'
                );

                $document = Document::create([
                    'category_id' => $currentCategory->id,
                    'name' => pathinfo(
                        $file->getClientOriginalName(),
                        PATHINFO_FILENAME
                    ),
                    'description' => null,
                    'file_path' => $storedPath,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientOriginalExtension(),
                    'file_size' => $file->getSize(),
                    'created_by' => auth()->id(),
                ]);

                /*
                |--------------------------------------------------------------------------
                | AUDITORÍA
                |--------------------------------------------------------------------------
                */

                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'created',
                    'description' =>
                        'Se ha subido el documento "' .
                        $document->name .
                        '" mediante importación de carpeta',
                    'old_values' => null,
                    'new_values' => [
                        'id' => $document->id,
                        'name' => $document->name,
                        'description' => $document->description,
                        'category_id' => $document->category_id,
                        'file_name' => $document->file_name,
                        'file_type' => $document->file_type,
                        'file_size' => $document->file_size,
                    ],
                ]);

                DB::commit();
                $uploaded++;

            } catch (\Throwable $e) {
                DB::rollBack();
                if (
                    $storedPath &&
                    Storage::disk('public')->exists($storedPath)
                ) {
                    Storage::disk('public')->delete($storedPath);
                }

                Log::error(
                    'Error al subir documento mediante importación de carpeta',
                    [
                        'category_id' => $currentCategory->id ?? null,
                        'user_id' => auth()->id(),
                        'file_name' => $file->getClientOriginalName(),
                        'error' => $e->getMessage(),
                    ]
                );

                $failed[] = [
                    'index' => $index,
                    'file_name' => $file->getClientOriginalName(),
                    'errors' => [
                        'No fue posible guardar el documento.',
                    ],
                ];
            }
        }
        return response()->json([
            'success' => true,
            'uploaded' => $uploaded,
            'failed' => $failed,
        ]);
    }

    public function download(Document $document)
    {
        if (!$document->is_active) {
            abort(404);
        }
        if (!Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'El archivo no existe.');
        }
        return Storage::disk('public')->download(
            $document->file_path,
            $document->file_name
        );
    }
    
    public function downloadCategoryZip(DocumentCategory $category)
    {
        abort_unless($category->is_active, 404);
        // Verificar que PHP tenga habilitada la extensión ZIP.
        if (!class_exists(\ZipArchive::class)) {
            abort(500, 'La extensión ZIP de PHP no está habilitada.');
        }

        $zipName = \Illuminate\Support\Str::slug($category->name)
            . '-' . $category->id . '.zip';
        $tempPath = tempnam(sys_get_temp_dir(), 'multigestor_zip_');

        if ($tempPath === false) {
            abort(500, 'No fue posible preparar el archivo ZIP.');
        }
        $zip = new \ZipArchive();
        $zipOpened = false;
        try {
            if (
                $zip->open(
                    $tempPath,
                    \ZipArchive::CREATE | \ZipArchive::OVERWRITE
                ) !== true
            ) {
                throw new \RuntimeException('No fue posible crear el ZIP.');
            }
            $zipOpened = true;

            /*
            |--------------------------------------------------------------------------
            | OBTENER LA CARPETA Y TODAS SUS SUBCARPETAS
            |--------------------------------------------------------------------------
            */
            $categoryIds = [$category->id];
            $folderPaths = [
                $category->id => str_replace(
                    ['/', '\\'],
                    '-',
                    $category->name
                ),
            ];
            $pendingIds = [$category->id];
            while (!empty($pendingIds)) {
                $parentId = array_shift($pendingIds);
                $children = DocumentCategory::query()
                    ->where('parent_id', $parentId)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'parent_id']);
                foreach ($children as $child) {
                    $categoryIds[] = $child->id;
                    $safeName = str_replace(
                        ['/', '\\'],
                        '-',
                        $child->name
                    );
                    $folderPaths[$child->id] =
                        $folderPaths[$parentId] . '/' . $safeName;
                    $pendingIds[] = $child->id;
                }
            }
            /*
            |--------------------------------------------------------------------------
            | CREAR LA ESTRUCTURA DE CARPETAS DEL ZIP
            |--------------------------------------------------------------------------
            */
            foreach ($folderPaths as $folderPath) {
                $zip->addEmptyDir($folderPath);
            }
            /*
            |--------------------------------------------------------------------------
            | AGREGAR DOCUMENTOS ACTIVOS
            |--------------------------------------------------------------------------
            */
            Document::query()
                ->whereIn('category_id', $categoryIds)
                ->where('is_active', true)
                ->orderBy('id')
                ->chunk(200, function ($documents) use ($zip, $folderPaths) {
                    foreach ($documents as $document) {
                        $disk = Storage::disk('public');
                        if (
                            !$document->file_path ||
                            !$disk->exists($document->file_path)
                        ) {
                            continue;
                        }
                        $filePath = $disk->path($document->file_path);
                        $fileName = basename($document->file_name);
                        $entryName = $folderPaths[$document->category_id]
                            . '/' . $fileName;
                        // Evitar nombres duplicados dentro del ZIP.
                        $originalEntryName = $entryName;
                        $counter = 1;
                        while ($zip->locateName($entryName) !== false) {
                            $extension = pathinfo(
                                $originalEntryName,
                                PATHINFO_EXTENSION
                            );

                            $baseName = pathinfo(
                                $originalEntryName,
                                PATHINFO_FILENAME
                            );

                            $entryName = dirname($originalEntryName)
                                . '/' . $baseName . ' (' . $counter++ . ')'
                                . ($extension ? '.' . $extension : '');
                        }

                        if (!$zip->addFile($filePath, $entryName)) {
                            throw new \RuntimeException(
                                'No fue posible agregar un documento al ZIP.'
                            );
                        }
                    }
                });
            if (!$zip->close()) {
                $zipOpened = false;

                throw new \RuntimeException(
                    'No fue posible finalizar el archivo ZIP.'
                );
            }
            $zipOpened = false;
            /*
            |--------------------------------------------------------------------------
            | DESCARGAR Y ELIMINAR EL TEMPORAL
            |--------------------------------------------------------------------------
            */
            return response()
                ->download($tempPath, $zipName)
                ->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            if ($zipOpened) {
                $zip->close();
            }
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }
            \Illuminate\Support\Facades\Log::error(
                'Error al generar ZIP de documentación',
                [
                    'category_id' => $category->id,
                    'user_id' => auth()->id(),
                    'error' => $e->getMessage(),
                ]
            );

            abort(500, 'No fue posible generar el ZIP de esta carpeta.');
        }
    }


    public function move(Request $request, Document $document)
    {
        if (!$document->is_active) {
            abort(404);
        }

        $validated = $request->validate([
            'category_id' => [
                'required',
                'integer',
                'exists:document_categories,id',
                function ($attribute, $value, $fail) use ($document) {
                    if ((int) $value === (int) $document->category_id) {
                        $fail('El documento ya se encuentra en esa carpeta.');
                    }
                },
            ],
        ]);

        $newCategory = DocumentCategory::query()
            ->where('id', $validated['category_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $oldCategory = $document->category;

        $oldPath = $document->file_path;
        $fileName = $document->file_name;
        $newPath = 'documentacion/' . $newCategory->id . '/' . $fileName;

        if (!Storage::disk('public')->exists($oldPath)) {
            return back()->with('error', 'No se encontró el archivo físico del documento.');
        }

        if (Storage::disk('public')->exists($newPath)) {
            return back()->with(
                'error',
                'Ya existe un archivo con el mismo nombre en la carpeta de destino.'
            );
        }

        DB::beginTransaction();

        try {
            if (!Storage::disk('public')->move($oldPath, $newPath)) {
                throw new \RuntimeException('No fue posible mover el archivo físico.');
            }

            $oldValues = [
                'category_id' => $document->category_id,
                'file_path' => $oldPath,
            ];

            $document->category_id = $newCategory->id;
            $document->file_path = $newPath;
            $document->save();

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'moved',
                'description' => 'Documento "' . $document->name . '" movido de "' . $oldCategory->name . '" a "' . $newCategory->name . '"',
                'old_values' => $oldValues,
                'new_values' => [
                    'category_id' => $document->category_id,
                    'file_path' => $document->file_path,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();

            return back()->with(
                'success',
                'El documento fue movido correctamente.'
            );
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('Error al mover documento', [
                'document_id' => $document->id,
                'old_category_id' => $oldCategory->id,
                'new_category_id' => $newCategory->id,
                'old_path' => $oldPath,
                'new_path' => $newPath,
                'error' => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'No fue posible mover el documento.'
            );
        }
    }

    public function moveTargets(Document $document)
    {
        if (!$document->is_active) {
            abort(404);
        }

        $categories = DocumentCategory::query()
            ->where('is_active', true)
            ->where('id', '!=', $document->category_id)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'parent_id',
            ]);

        return response()->json([
            'targets' => $categories,
        ]);
    }

    public function trash()
    {
        //cargamos la categoría a la que pertenece el documento
        $categories = DocumentCategory::onlyTrashed()
            ->withCount([
                'documents' => function ($query) {
                    $query->withTrashed();
                }
            ])
            ->latest('deleted_at')
            ->get();
        //preparamos el documento para enviarse a la papelera
        $documents = Document::onlyTrashed()
            ->with([
                'creator',
                'category' => function ($query) {
                    $query->withTrashed();
                }
            ])
            ->latest('deleted_at')
            ->get();
        return view(
            'documentacion.trash',
            compact(
                'categories',
                'documents'
            )
        );
    }

    public function update(Request $request, Document $document)
    {
        if (!$document->is_active) {
            abort(404);
        }
        //se valida el nombre y descripción del documento.
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);
        // se rescata los nombres antiguos
        $oldValues = [
            'id' => $document->id,
            'category_id' => $document->category_id,
            'name' => $document->name,
            'description' => $document->description,
        ];
        //se actualizan los datos del documento
        $document->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);
        //Auditoría de actualización del documento
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'updated',
            'description' =>
                'El documento "' .
                $document->name .
                '" ha sido actualizado',
            'old_values' => $oldValues,
            'new_values' => [
                'id' => $document->id,
                'category_id' => $document->category_id,
                'name' => $document->name,
                'description' => $document->description,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
        return redirect()
            ->route(
                'documentacion.category',
                $document->category_id
            )
            ->with(
                'success',
                'El documento fue actualizado correctamente.'
            );
    }
    
    public function destroy(Request $request, Document $document)
    {
        //Primero verificamos si el archivo no se haya eliminado antes
        if (!$document->is_active) {
            abort(404);
        }
        //preparamos los datos del documento
        $oldValues = [
            'id' => $document->id,
            'category_id' => $document->category_id,
            'name' => $document->name,
            'description' => $document->description,
            'file_path' => $document->file_path,
            'file_name' => $document->file_name,
            'file_type' => $document->file_type,
            'file_size' => $document->file_size,
            'created_by' => $document->created_by,
            'is_active' => $document->is_active,
            'deleted_with_category' => $document->deleted_with_category,
        ];
        //como este es eliminado directamente, sin carpeta, este no habilita el eliminado con categoría
        $document->deleted_with_category = false;
        $document->save();
        //Elimina el documento (se envía a papelera)
        $document->delete();
        //Creación de la auditoría    
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'deleted',
            'description' =>
                'El documento "' .
                $document->name .
                '" ha sido enviado a la papelera',
            'old_values' => $oldValues,
            'new_values' => [
                'id' => $document->id,
                'name' => $document->name,
                'deleted_at' => $document->deleted_at,
                'deleted_with_category' => false,
            ],

            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('documentacion.category', $document->category_id)
            ->with(
                'success',
                'El documento fue enviado a la papelera.'
            );
    }
 
    public function restore(Request $request, $id)
    {
        //Buscamos el archivo en la papelera
        $document = Document::withTrashed()
            ->findOrFail($id);
        //Aquí validamos si el archivo está en papelera
        if (!$document->deleted_at) {
            abort(404);
        }
        //Recuperamos los datos del documento
        $oldValues = [
            'id' => $document->id,
            'category_id' => $document->category_id,
            'name' => $document->name,
            'description' => $document->description,
            'file_path' => $document->file_path,
            'file_name' => $document->file_name,
            'file_type' => $document->file_type,
            'file_size' => $document->file_size,
            'created_by' => $document->created_by,
            'is_active' => $document->is_active,
            'deleted_at' => $document->deleted_at,
            'deleted_with_category' => $document->deleted_with_category,
        ];
        //aquí procedemos a restaurar el archivo
        $document->restore();
        $document->is_active = true;
        $document->deleted_with_category = false;
        $document->save();
        //Creamos la auditoría de la restauración
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'reactivated',
            'description' =>
                'Documento "' .
                $document->name .
                '" restaurado',
            'old_values' => $oldValues,
            'new_values' => [
                'id' => $document->id,
                'name' => $document->name,
                'description' => $document->description,
                'is_active' => true,
                'deleted_at' => null,
                'deleted_with_category' => false,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
        return redirect()
            ->route('documentacion.trash')
            ->with(
                'success',
                'El documento fue restaurado correctamente.'
            );
    }

    public function permanentDelete(Request $request, $id)
    {
        //Busca el documento en la papelera
        $document = Document::withTrashed()
            ->findOrFail($id);
        //Valida que si exista
        if (!$document->deleted_at) {
            abort(404);
        }
        // Guarda sus valores
        $oldValues = [
            'id' => $document->id,
            'category_id' => $document->category_id,
            'name' => $document->name,
            'description' => $document->description,
            'file_path' => $document->file_path,
            'file_name' => $document->file_name,
            'file_type' => $document->file_type,
            'file_size' => $document->file_size,
            'created_by' => $document->created_by,
            'is_active' => $document->is_active,
            'deleted_at' => $document->deleted_at,
            'deleted_with_category' => $document->deleted_with_category,
        ];
        //elimina el documento de la lista de la papelera
        if (
            $document->file_path &&
            Storage::disk('public')->exists($document->file_path)
        ) {
            Storage::disk('public')->delete(
                $document->file_path
            );
        }
        //lo deshabilita en la base de datos
        $document->is_active = false;
        $document->save();
        // registra la auditoría
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'deleted_permanently',
            'description' =>
                'Documento "' .
                $document->name .
                '" eliminado definitivamente',
            'old_values' => $oldValues,
            'new_values' => [
                'id' => $document->id,
                'name' => $document->name,
                'is_active' => false,
                'file_deleted' => true,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
        return redirect()
            ->route('documentacion.trash')
            ->with(
                'success',
                'El documento fue eliminado definitivamente.'
            );
    }    

    private function getLastActivityForCategory(DocumentCategory $category)
    {
        $categoryIds = collect([$category->id]);

        $findChildren = function ($parentId) use (&$findChildren, &$categoryIds) {
            $children = DocumentCategory::query()
                ->where('parent_id', $parentId)
                ->where('is_active', true)
                ->get(['id']);

            foreach ($children as $child) {
                $categoryIds->push($child->id);
                $findChildren($child->id);
            }
        };

        $findChildren($category->id);

        $audits = AuditLog::query()
            ->with('user')
            ->latest('created_at')
            ->get();

        foreach ($audits as $audit) {
            $newValues = $audit->new_values ?? [];
            $oldValues = $audit->old_values ?? [];

            $relatedCategoryIds = collect();

            if (isset($newValues['category_id'])) {
                $relatedCategoryIds->push((int) $newValues['category_id']);
            }

            if (isset($oldValues['category_id'])) {
                $relatedCategoryIds->push((int) $oldValues['category_id']);
            }

            if (isset($newValues['id'])) {
                $relatedCategoryIds->push((int) $newValues['id']);
            }

            if (isset($oldValues['id'])) {
                $relatedCategoryIds->push((int) $oldValues['id']);
            }

            if ($relatedCategoryIds->intersect($categoryIds)->isNotEmpty()) {
                return $audit;
            }
        }

        return null;
    }
}