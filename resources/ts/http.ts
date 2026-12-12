export interface ApiFetchOptions {
    withCsrf?: boolean;
    fallbackToken?: string;
}

export function getCsrfToken(fallback = ''): string {
    const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
    return meta?.content || fallback;
}

export async function refreshCsrfToken(): Promise<string> {
    const resp = await fetch('/csrf-token', {
        method: 'GET',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!resp.ok) {
        return getCsrfToken();
    }

    const data = (await resp.json()) as { csrf_token?: string };
    const novoToken = data.csrf_token || '';
    if (novoToken) {
        const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
        if (meta) {
            meta.content = novoToken;
        }
    }

    return novoToken;
}

/**
 * Wrapper HTTP padrão da aplicação:
 * - Sempre envia `credentials: 'same-origin'` e `Accept: application/json`.
 * - Quando `withCsrf` está ativo (rotas autenticadas do painel Admin/KDS),
 *   renova automaticamente o token CSRF e repete a requisição 1x em caso de HTTP 419.
 */
export async function apiFetch(
    url: string,
    init: RequestInit = {},
    opts: ApiFetchOptions = {}
): Promise<Response> {
    const withCsrf = opts.withCsrf ?? false;

    const buildHeaders = (token?: string): Headers => {
        const headers = new Headers(init.headers || {});
        if (!headers.has('Accept')) {
            headers.set('Accept', 'application/json');
        }
        headers.set('X-Requested-With', 'XMLHttpRequest');
        if (withCsrf) {
            const csrf = token ?? getCsrfToken(opts.fallbackToken || '');
            if (csrf) {
                headers.set('X-CSRF-TOKEN', csrf);
            }
        }
        return headers;
    };

    const resp = await fetch(url, {
        ...init,
        credentials: 'same-origin',
        headers: buildHeaders(),
    });

    if (resp.status === 419 && withCsrf) {
        const novoToken = await refreshCsrfToken();
        if (novoToken) {
            return fetch(url, {
                ...init,
                credentials: 'same-origin',
                headers: buildHeaders(novoToken),
            });
        }
    }

    return resp;
}
