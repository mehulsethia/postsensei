import type { SaveResult } from '@/types';

/**
 * "3 new, 1 updated, 5 unchanged, 2 held for tomorrow": what a save did, for the popup and the
 * Import all panel.
 */
export const describeSave = (
    result: Pick<SaveResult, 'created' | 'updated' | 'duplicates' | 'held'>,
): string => {
    const unchanged = result.duplicates - result.updated;
    const parts = [
        { count: result.created, label: 'new' },
        { count: result.updated, label: 'updated' },
        { count: unchanged, label: 'unchanged' },
        { count: result.held, label: 'held for tomorrow (daily limit)' },
    ]
        .filter((part) => part.count > 0)
        .map((part) => `${part.count} ${part.label}`);

    if (parts.length === 0) {
        return 'nothing to save';
    }

    return parts.join(', ');
};
