type Endpoint = { url: string; method: string };

function firstError(body: unknown): string | undefined {
    const { errors, message } = (body ?? {}) as {
        errors?: Record<string, string[]>;
        message?: string;
    };

    return Object.values(errors ?? {})[0]?.[0] ?? message;
}

/** The server may or may not have handled the request. */
export class UnconfirmedError extends Error {}

/** Call a JSON endpoint. Rejects with a message that can be shown as is. */
export async function sendJson<T>(
    { url, method }: Endpoint,
    data: Record<string, unknown> = {},
): Promise<T> {
    const token = /(?:^|; )XSRF-TOKEN=([^;]*)/.exec(document.cookie)?.[1] ?? '';
    let response: Response;

    try {
        response = await fetch(url, {
            method: method.toUpperCase(),
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(token),
            },
            body: JSON.stringify(data),
        });
    } catch {
        throw new UnconfirmedError(
            'No connection. Scan again when you are back online. It will not count twice.',
        );
    }

    const body: unknown = await response.json().catch(() => null);

    if (response.ok && body === null) {
        throw new UnconfirmedError('The reply was cut off. Please scan again.');
    }

    if (response.ok) {
        return body as T;
    }

    if (response.status === 401 || response.status === 419) {
        throw new Error('You were logged out. Reload the page and log in.');
    }

    if (response.status >= 500) {
        throw new UnconfirmedError('Something went wrong. Please try again.');
    }

    throw new Error(firstError(body) ?? 'That did not work.');
}

/** A random UUID. crypto.randomUUID is missing on plain http pages. */
export function newRequestId(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0'));

    return hex.join('').replace(/^(.{8})(.{4})(.{4})(.{4})/, '$1-$2-$3-$4-');
}
