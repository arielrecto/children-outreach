export type Tint = 'blue' | 'yellow' | 'coral' | 'green' | 'purple';

/** Soft background with readable text. The colours are set in app.css. */
export const tints: Record<Tint, string> = {
    blue: 'bg-tint-blue text-tint-blue-foreground',
    yellow: 'bg-tint-yellow text-tint-yellow-foreground',
    coral: 'bg-tint-coral text-tint-coral-foreground',
    green: 'bg-tint-green text-tint-green-foreground',
    purple: 'bg-tint-purple text-tint-purple-foreground',
};
