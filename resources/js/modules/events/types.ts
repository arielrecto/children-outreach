import { Heart, ShoppingBag } from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import type { Tint } from '@/lib/tints';

export type EventType = 'outreach' | 'bazaar';

export type OutreachEvent = {
    id: number;
    type: EventType;
    name: string;
    event_date: string;
    location: string | null;
    description: string | null;
    is_open: boolean;
    attendances_count?: number;
};

export type CalendarEvent = Pick<
    OutreachEvent,
    'id' | 'type' | 'name' | 'event_date' | 'location' | 'is_open'
>;

export const eventTypeTints: Record<EventType, Tint> = {
    outreach: 'green',
    bazaar: 'purple',
};

export const eventTypeIcons: Record<EventType, LucideIcon> = {
    outreach: Heart,
    bazaar: ShoppingBag,
};
