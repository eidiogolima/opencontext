<?php

declare(strict_types=1);

namespace App\Actions\ContextNodes;

use App\Enums\ContextNodeType;
use App\Models\ContextBase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class UploadContextFilesAction
{
    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function handle(ContextBase $contextBase, array $files, ?int $parentId): int
    {
        foreach ($files as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $path = $file->storeAs(
                "context-bases/{$contextBase->id}",
                Str::uuid()->toString().($extension !== '' ? ".{$extension}" : ''),
                'local',
            );

            $contextBase->contextNodes()->create([
                'parent_id' => $parentId,
                'type' => ContextNodeType::File,
                'name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        return count($files);
    }
}
