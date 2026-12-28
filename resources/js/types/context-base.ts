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
