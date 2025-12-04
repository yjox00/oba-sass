/**
 * Strong 8k IPTV Panel Integration Service
 * API Documentation: https://my8k.me/api/
 */

export interface Strong8kM3UResponse {
    status: string;
    user_id: string;
    notes: string;
    country: string;
    message: string;
    url: string; // M3U URL with username/password
}

export interface Strong8kBouquet {
    id: string;
    name: string;
}

export interface Strong8kResellerInfo {
    status: string;
    username: string;
    credits: string;
    enabled: string;
}

export interface Strong8kDeviceInfo {
    status: string;
    username: string;
    password: string;
    expire: string; // Date string "YYYY-MM-DD"
    country: string;
    user_id: string;
    note: string;
    url: string;
    enabled: string;
}

export class Strong8kPanel {
    private apiUrl: string;
    private apiKey: string;

    constructor(apiUrl: string, apiKey: string) {
        this.apiUrl = Strong8kPanel.normalizeApiUrl(apiUrl);
        this.apiKey = (apiKey || '').trim();
    }

    private static normalizeApiUrl(apiUrl: string): string {
        const trimmed = (apiUrl || '').trim();
        if (!trimmed) {
            throw new Error("Strong 8k API URL is required");
        }

        const [base] = trimmed.split('?');
        return base.replace(/[?&]+$/, '');
    }

    private buildParams(baseParams: Record<string, string>): URLSearchParams {
        if (!this.apiKey) {
            throw new Error("Strong 8k API key is missing");
        }

        const params = new URLSearchParams(baseParams);
        if (!params.has('api_key')) {
            params.append('api_key', this.apiKey);
        }
        return params;
    }

    private buildUrl(params: URLSearchParams): string {
        return `${this.apiUrl}?${params.toString()}`;
    }

    private async request<T = unknown>(params: URLSearchParams): Promise<T> {
        const response = await fetch(this.buildUrl(params), { cache: 'no-store' });

        if (!response.ok) {
            throw new Error(`Strong 8k API error: ${response.statusText}`);
        }

        return response.json() as Promise<T>;
    }

    /**
     * Create a new M3U subscription
     */
    async createM3U(params: {
        sub: number; // 1, 3, 6, 12 months
        pack: string; // Package ID
        country?: string; // 2-letter country code or "ALL" for VPN
        notes?: string;
    }): Promise<Strong8kM3UResponse> {
        const queryParams = this.buildParams({
            action: 'new',
            type: 'm3u',
            sub: params.sub.toString(),
            pack: params.pack,
        });

        if (params.country) {
            queryParams.append('country', params.country);
        }
        if (params.notes) {
            queryParams.append('notes', params.notes);
        }

        const data = await this.request<Strong8kM3UResponse | Strong8kM3UResponse[]>(queryParams);

        // API returns array with single object
        if (Array.isArray(data) && data.length > 0) {
            return data[0];
        }

        if (!Array.isArray(data)) {
            return data;
        }

        throw new Error('Invalid Strong 8k API response format');
    }

    /**
     * Renew an existing M3U subscription
     */
    async renewM3U(params: {
        username: string;
        password: string;
        sub: number; // 1, 3, 6, 12 months
    }): Promise<{ status: string; message: string }> {
        const queryParams = this.buildParams({
            action: 'renew',
            type: 'm3u',
            username: params.username,
            password: params.password,
            sub: params.sub.toString(),
        });

        const data = await this.request<{ status: string; message: string } | Array<{ status: string; message: string }>>(queryParams);
        return Array.isArray(data) ? data[0] : data;
    }

    /**
     * Get all available bouquets (packages)
     */
    async getBouquets(): Promise<Strong8kBouquet[]> {
        const queryParams = this.buildParams({ action: 'bouquet' });
        const data = await this.request<Strong8kBouquet[] | Strong8kBouquet>(queryParams);
        return Array.isArray(data) ? data : [data];
    }

    /**
     * Get reseller account information
     */
    async getResellerInfo(): Promise<Strong8kResellerInfo> {
        const queryParams = this.buildParams({ action: 'reseller' });
        const data = await this.request<Strong8kResellerInfo | Strong8kResellerInfo[]>(queryParams);
        return Array.isArray(data) ? data[0] : data;
    }

    /**
     * Get device information (M3U)
     */
    async getDeviceInfo(params: {
        username: string;
        password: string;
    }): Promise<Strong8kDeviceInfo> {
        const queryParams = this.buildParams({
            action: 'device_info',
            username: params.username,
            password: params.password,
        });

        const data = await this.request<Strong8kDeviceInfo | Strong8kDeviceInfo[]>(queryParams);
        return Array.isArray(data) ? data[0] : data;
    }

    /**
     * Enable or disable a device
     */
    async setDeviceStatus(params: {
        user_id: string;
        status: 'enable' | 'disable';
    }): Promise<{ status: string; message: string }> {
        const queryParams = this.buildParams({
            action: 'device_status',
            id: params.user_id,
            status: params.status,
        });

        const data = await this.request<{ status: string; message: string } | Array<{ status: string; message: string }>>(queryParams);
        return Array.isArray(data) ? data[0] : data;
    }

    /**
     * Extract Xtream credentials from M3U URL
     */
    static parseM3UUrl(m3uUrl: string): {
        host: string;
        username: string;
        password: string;
    } | null {
        try {
            const url = new URL(m3uUrl);
            const username = url.searchParams.get('username');
            const password = url.searchParams.get('password');

            if (!username || !password) {
                return null;
            }

            // Extract host (protocol + hostname)
            const host = `${url.protocol}//${url.hostname}${url.port ? ':' + url.port : ''}`;

            return {
                host,
                username,
                password,
            };
        } catch {
            return null;
        }
    }
}
