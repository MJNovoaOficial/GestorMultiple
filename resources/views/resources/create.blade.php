<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        {{-- Encabezado --}}
        <div>
            <h1 class="text-3xl font-bold text-slate-900 dark:text-white">
                Registrar Recurso TI
            </h1>
            <p class="mt-2 text-slate-600 dark:text-slate-400">
                Registra equipos, dispositivos y recursos tecnológicos.
            </p>
        </div>
        {{-- Mensajes de validación --}}
        @if ($errors->any())
            <div class="rounded-xl border border-red-300 bg-red-50 p-4
                        text-red-700 dark:border-red-800 dark:bg-red-950
                        dark:text-red-300">
                <p class="font-semibold mb-2">
                    Revisa los siguientes errores:
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Formulario --}}
        <div class="rounded-2xl border border-slate-200
                    bg-white p-6 dark:border-slate-800
                    dark:bg-[#111827] sm:p-8">
            <form
                action="{{ route('resources.store') }}"
                method="POST"
                class="space-y-6"
            >
                @csrf
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    {{-- Nombre --}}
                    <div class="md:col-span-2">
                        <label for="name"
                               class="mb-2 block text-sm font-semibold
                                      text-slate-700 dark:text-slate-300">
                            Nombre del recurso *
                        </label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Ej. Notebook, Monitor, Teclado"
                            maxlength="255"
                            required
                            autofocus
                            class="w-full rounded-xl border-slate-300
                                   bg-white text-slate-900
                                   focus:border-blue-500 focus:ring-blue-500
                                   dark:border-slate-700 dark:bg-slate-900
                                   dark:text-white"
                        >
                    </div>
                    {{-- Marca --}}
                    <div>
                        <label for="brand"
                               class="mb-2 block text-sm font-semibold
                                      text-slate-700 dark:text-slate-300">
                            Marca *
                        </label>
                        <input
                            type="text"
                            id="brand"
                            name="brand"
                            value="{{ old('brand') }}"
                            placeholder="Ej. HP, Dell, Lenovo"
                            maxlength="255"
                            required
                            class="w-full rounded-xl border-slate-300
                                   bg-white text-slate-900
                                   focus:border-blue-500 focus:ring-blue-500
                                   dark:border-slate-700 dark:bg-slate-900
                                   dark:text-white"
                        >
                    </div>
                    {{-- Modelo --}}
                    <div>
                        <label for="model"
                               class="mb-2 block text-sm font-semibold
                                      text-slate-700 dark:text-slate-300">
                            Modelo *
                        </label>
                        <input
                            type="text"
                            id="model"
                            name="model"
                            value="{{ old('model') }}"
                            placeholder="Ej. ThinkPad E14"
                            maxlength="255"
                            required
                            class="w-full rounded-xl border-slate-300
                                   bg-white text-slate-900
                                   focus:border-blue-500 focus:ring-blue-500
                                   dark:border-slate-700 dark:bg-slate-900
                                   dark:text-white"
                        >
                    </div>
                    {{-- Código de barras --}}
                    <div>
                        <label for="barcode"
                            class="mb-2 block text-sm font-semibold
                            text-slate-700 dark:text-slate-300">
                            Código de barras
                        </label>
                        <input
                            type="text"
                            id="barcode"
                            name="barcode"
                            value="{{ old('barcode') }}"
                            placeholder="Código único del recurso"
                            maxlength="100"
                            required
                            class="w-full rounded-xl border-slate-300
                                   bg-white text-slate-900
                                   focus:border-blue-500 focus:ring-blue-500
                                   dark:border-slate-700 dark:bg-slate-900
                                   dark:text-white"
                        >
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Puede ser el código original o uno interno.
                        </p>
                    </div>

                    {{-- Número de serie --}}
                    <div>
                        <label for="serial_number"
                               class="mb-2 block text-sm font-semibold
                                      text-slate-700 dark:text-slate-300">
                            Número de serie
                        </label>
                        <input
                            type="text"
                            id="serial_number"
                            name="serial_number"
                            value="{{ old('serial_number') }}"
                            placeholder="Opcional"
                            maxlength="255"
                            class="w-full rounded-xl border-slate-300
                                   bg-white text-slate-900
                                   focus:border-blue-500 focus:ring-blue-500
                                   dark:border-slate-700 dark:bg-slate-900
                                   dark:text-white"
                        >
                    </div>
                    {{-- Cantidad --}}
                    <div>
                        <label for="quantity"
                               class="mb-2 block text-sm font-semibold
                                      text-slate-700 dark:text-slate-300">
                            Cantidad inicial *
                        </label>
                        <input
                            type="number"
                            id="quantity"
                            name="quantity"
                            value="{{ old('quantity', 0) }}"
                            min="0"
                            step="1"
                            required
                            class="w-full rounded-xl border-slate-300
                                   bg-white text-slate-900
                                   focus:border-blue-500 focus:ring-blue-500
                                   dark:border-slate-700 dark:bg-slate-900
                                   dark:text-white"
                        >
                    </div>
                    {{-- Stock mínimo --}}
                    <div>
                        <label for="minimum_stock"
                               class="mb-2 block text-sm font-semibold
                                      text-slate-700 dark:text-slate-300">
                            Stock mínimo *
                        </label>
                        <input
                            type="number"
                            id="minimum_stock"
                            name="minimum_stock"
                            value="{{ old('minimum_stock', 1) }}"
                            min="0"
                            step="1"
                            required
                            class="w-full rounded-xl border-slate-300
                                   bg-white text-slate-900
                                   focus:border-blue-500 focus:ring-blue-500
                                   dark:border-slate-700 dark:bg-slate-900
                                   dark:text-white"
                        >
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Se utilizará para identificar stock bajo.
                        </p>
                    </div>

                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Los campos marcados con * son obligatorios.
                </p>
                {{-- Botones --}}
                <div class="flex flex-col-reverse gap-3 border-t
                            border-slate-200 pt-5 dark:border-slate-800
                            sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('resources.index') }}"
                        class="inline-flex justify-center rounded-xl border
                               border-slate-300 px-5 py-3 font-semibold
                               text-slate-700 transition hover:bg-slate-100
                               dark:border-slate-700 dark:text-slate-300
                               dark:hover:bg-slate-800"
                    >
                        Cancelar
                    </a>
                    <button
                        type="submit"
                        class="inline-flex justify-center rounded-xl
                               bg-blue-600 px-5 py-3 font-semibold
                               text-white transition hover:bg-blue-700"
                    >
                        Registrar recurso
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
