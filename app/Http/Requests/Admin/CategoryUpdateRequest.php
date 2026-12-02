<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Validation\Rule;

class CategoryUpdateRequest extends CategoryStoreRequest
{
    public function rules(): array
    {
        $category = $this->route('category');

        $categoryId = $category instanceof Category
            ? $category->id
            : $category;

        $rules = parent::rules();
        $rules['code'] = ['required', 'string', 'max:50', Rule::unique('categories', 'code')->ignore($categoryId)];

        return $rules;
    }
}
