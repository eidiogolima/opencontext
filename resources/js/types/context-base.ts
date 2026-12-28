export type ContextBaseColor = 'lilac' | 'green' | 'orange' | 'blue' | 'coral';

export type ContextBase = {
    id: number;
    name: string;
    description: string | null;
    color: ContextBaseColor;
    created_at: string | null;
    can_update: boolean;
    can_delete: boolean;
};

export type ContextNodeType = 'folder' | 'page' | 'file';

export type ContextNode = {
    id: number;
    parent_id: number | null;
    type: ContextNodeType;
    name: string;
    mime_type: string | null;
    size: number | null;
    index_status: 'pending' | 'indexed' | 'failed' | 'unsupported' | null;
    index_error: string | null;
    updated_at: string | null;
};

export type RagStats = {
    documents: number;
    indexed: number;
    chunks: number;
    semantic: boolean;
};

export type SearchResult = {
    score: number;
    content: string;
    heading: string | null;
    position: number;
    document: { id: number; name: string; type: string };
    base: { id: number; name: string };
    url: string;
};

export type ContextBlockType =
    | 'paragraph'
    | 'h1'
    | 'h2'
    | 'h3'
    | 'bullet'
    | 'number'
    | 'todo'
    | 'quote'
    | 'code'
    | 'callout'
    | 'divider';

export type ContextBlock = {
    id: string;
    type: ContextBlockType;
    text: string;
    checked: boolean;
};

export type ContextPage = {
    id: number;
    name: string;
    parent_id: number | null;
    content: ContextBlock[];
    updated_at: string | null;
};
