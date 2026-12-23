@extends('layouts.app')

@section('title', 'Categories — SubShield')

@section('content')
<div x-data="{{ $errors->default->any() ? 'openDisclosure' : 'disclosure' }}">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">Categories</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Manage system default categories and your personal tags.</p>
        </div>
        <button type="button" @click="show" class="ss-btn ss-btn-primary py-2 text-xs">
            <i class="bi bi-plus-lg"></i><span>Add Category</span>
        </button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($categories as $category)
            @php
                $isEditingThis = (int) session('edit_category_id') === (int) $category->id && $errors->updateCategory->any();
            @endphp
            <div x-data="{{ $isEditingThis ? 'openDisclosure' : 'disclosure' }}" class="ss-card p-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-base font-bold"
                         style="background:{{ $category->color }}22;color:{{ $category->color }};">
                        {{ strtoupper(substr($category->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h2 class="truncate text-sm font-bold text-slate-900 dark:text-white">{{ $category->name }}</h2>
                            @if($category->isSystem())
                                <span class="ss-badge border border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Default</span>
                            @else
                                <span class="ss-badge border border-brand-500/30 bg-brand-600/12 text-brand-700 dark:text-brand-300">Custom</span>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            {{ $category->subscriptions_count }} subscription{{ $category->subscriptions_count !== 1 ? 's' : '' }}
                        </p>
                    </div>

                    @if(! $category->isSystem())
                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button" @click="show" class="ss-btn-sm ss-btn-outline-primary px-2" title="Edit category" aria-label="Edit category {{ $category->name }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('categories.destroy', $category) }}" method="POST"
                                  data-confirm="Delete category {{ $category->name }}? Your subscriptions in this category will become uncategorised.">
                                @csrf @method('DELETE')
                                <button type="submit" class="ss-btn-sm ss-btn-outline-danger px-2" title="Delete category" aria-label="Delete category {{ $category->name }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>

                @if(! $category->isSystem())
                    {{-- Edit Category Modal --}}
                    <dialog x-show="open" x-cloak @keydown.escape.window="hide" open aria-modal="true" aria-label="Edit Category"
                            class="fixed inset-0 z-50 m-0 flex h-dvh max-h-none w-screen max-w-none items-center justify-center border-0 bg-transparent p-4">
                        <button type="button" @click="hide" data-modal-backdrop aria-label="Close modal"
                                class="fixed inset-0 h-full w-full cursor-default border-0 bg-black/75 backdrop-blur-xs"></button>
                        <div class="relative z-10 w-full max-w-sm rounded-2xl border border-[#e2dfd5] bg-white p-5 shadow-2xl dark:border-surface-700 dark:bg-surface-850">
                            <div class="mb-4 flex items-center justify-between">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Edit Category</h3>
                                <button type="button" @click="hide" aria-label="Close" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                                    <i class="bi bi-x-lg text-xs"></i>
                                </button>
                            </div>
                            <form action="{{ route('categories.update', $category) }}" method="POST" class="space-y-4">
                                @csrf @method('PUT')
                                <div>
                                    <label for="category_name_{{ $category->id }}" class="ss-label">Name</label>
                                    <input type="text" name="name" id="category_name_{{ $category->id }}"
                                           class="ss-input {{ $isEditingThis && $errors->updateCategory->has('name') ? 'ss-input-invalid' : '' }}"
                                           value="{{ $isEditingThis ? old('name', $category->name) : $category->name }}" required>
                                    @if($isEditingThis)
                                        @error('name', 'updateCategory')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                                    @endif
                                </div>
                                <div>
                                    <label for="category_color_{{ $category->id }}" class="ss-label">Color</label>
                                    <input type="color" name="color" id="category_color_{{ $category->id }}"
                                           class="h-10 w-full cursor-pointer rounded-xl border border-slate-300 bg-white p-1 dark:border-slate-700 dark:bg-slate-900"
                                           value="{{ $isEditingThis ? old('color', $category->color) : $category->color }}" required>
                                    @if($isEditingThis)
                                        @error('color', 'updateCategory')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                                    @endif
                                </div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="hide" class="ss-btn-sm ss-btn-secondary">Cancel</button>
                                    <button type="submit" class="ss-btn-sm ss-btn-primary px-4">Save</button>
                                </div>
                            </form>
                        </div>
                    </dialog>
                @endif
            </div>
        @empty
            <div class="ss-card py-12 text-center text-xs text-slate-500 sm:col-span-2 lg:col-span-3 dark:text-slate-400">
                <i class="bi bi-tags mb-2 block text-3xl text-slate-400"></i>
                No categories found.
                <button type="button" @click="show" class="ml-1 cursor-pointer font-semibold text-brand-700 hover:text-brand-600 dark:text-brand-400">Add one!</button>
            </div>
        @endforelse
    </div>

    {{-- New Category Modal --}}
    <dialog id="addCategoryModal" x-show="open" x-cloak @keydown.escape.window="hide" open aria-modal="true" aria-label="New Category"
            class="fixed inset-0 z-50 m-0 flex h-dvh max-h-none w-screen max-w-none items-center justify-center border-0 bg-transparent p-4">
        <button type="button" @click="hide" data-modal-backdrop aria-label="Close modal"
                class="fixed inset-0 h-full w-full cursor-default border-0 bg-black/75 backdrop-blur-xs"></button>
        <div class="relative z-10 w-full max-w-sm rounded-2xl border border-[#e2dfd5] bg-white p-5 shadow-2xl dark:border-surface-700 dark:bg-surface-850">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">New Category</h3>
                <button type="button" @click="hide" aria-label="Close" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
            <form action="{{ route('categories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="new_category_name" class="ss-label">Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="new_category_name" value="{{ $errors->default->any() ? old('name') : '' }}" placeholder="e.g. Health & Fitness" required
                           class="ss-input @error('name') ss-input-invalid @enderror">
                    @error('name')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="new_category_color" class="ss-label">Color <span class="text-rose-500">*</span></label>
                    <input type="color" name="color" id="new_category_color" value="{{ $errors->default->any() ? old('color', '#0d7460') : '#0d7460' }}" required
                           class="h-10 w-full cursor-pointer rounded-xl border border-slate-300 bg-white p-1 dark:border-slate-700 dark:bg-slate-900">
                    @error('color')<p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>@enderror
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="hide" class="ss-btn-sm ss-btn-secondary">Cancel</button>
                    <button type="submit" class="ss-btn-sm ss-btn-primary px-4">Create</button>
                </div>
            </form>
        </div>
    </dialog>
</div>
@endsection
