<?php

declare(strict_types=1);

namespace App\Enums;

enum ContextNodeType: string
{
    case Folder = 'folder';
    case Page = 'page';
    case File = 'file';
}
