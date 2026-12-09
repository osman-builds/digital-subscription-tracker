<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Gate;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    /**
     * The key to be used for the view error bag.
     *
     * @var string
     */
    protected $errorBag = 'updateCategory';

    public function authorize(): Response|bool
    {
        $category = $this->route('category');
        $user = $this->user();

        if (! $category instanceof Category || $user === null) {
            return false;
        }

        return Gate::forUser($user)->inspect('update', $category);
    }

    protected function ignoreCategoryId(): ?int
    {
        $category = $this->route('category');

        return $category instanceof Category ? (int) $category->id : null;
    }

    protected function failedValidation(Validator $validator): void
    {
        $category = $this->route('category');
        if ($category instanceof Category && $this->hasSession()) {
            $this->session()->flash('edit_category_id', (int) $category->id);
        }

        parent::failedValidation($validator);
    }
}
