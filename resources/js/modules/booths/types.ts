import type { Tint } from '@/lib/tints';

export type BoothType = 'food' | 'items' | 'game';

export const boothTypeLabels: Record<BoothType, string> = {
    food: 'Food',
    items: 'Items',
    game: 'Game',
};

export const boothTypeTints: Record<BoothType, Tint> = {
    food: 'coral',
    items: 'blue',
    game: 'green',
};
