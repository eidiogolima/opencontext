<?php

declare(strict_types=1);

namespace App\Http\Requests\ContextNodes;

class UploadContextFilesRequest extends ContextNodeRequest
{
    public const EXTENSIONS = 'pdf,txt,md,csv,json,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,webp,gif';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['file', 'max:20480', 'extensions:'.self::EXTENSIONS],
            'parent_id' => ['nullable', 'integer'],
        ];
    }
}
