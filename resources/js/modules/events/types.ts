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
