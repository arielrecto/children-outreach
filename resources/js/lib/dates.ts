/** Format a plain YYYY-MM-DD date without shifting it across time zones. */
export function formatDate(date: string): string {
    return new Date(`${date.slice(0, 10)}T00:00:00`).toLocaleDateString(
        'en-US',
        { month: 'short', day: 'numeric', year: 'numeric' },
    );
}
