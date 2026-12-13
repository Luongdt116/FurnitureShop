import type { ChatPreferences, ChatProduct } from './storage';

export interface WebhookRequest {
  message: string;
  timestamp: string;
  sessionId: string;
  context: {
    url: string;
  };
  preferences?: ChatPreferences;
}

export interface WebhookResponse {
  response: string;
  products?: ChatProduct[];
  suggestedQuestions?: string[];
}

export class WebhookService {
  private readonly url: string;
  private controller: AbortController | null = null;

  constructor(webhookUrl: string) {
    this.url = webhookUrl;
  }

  public async sendMessage(request: WebhookRequest): Promise<WebhookResponse> {
    // Cancel any existing request
    if (this.controller) {
      this.controller.abort();
    }

    this.controller = new AbortController();

    try {
      const webhookUrl = new URL(this.url, window.location.origin);
      if (webhookUrl.origin !== window.location.origin) {
        throw new Error('Chat webhook must use this website domain.');
      }

      const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
      const response = await fetch(webhookUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        },
        body: JSON.stringify(request),
        credentials: 'same-origin',
        signal: this.controller.signal,
      });

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }

      const data: unknown = await response.json();
      this.controller = null;
      if (!data || typeof data !== 'object' || typeof (data as Record<string, unknown>).response !== 'string') {
        throw new Error('Invalid chat response.');
      }

      const payload = data as Record<string, unknown>;
      const products = Array.isArray(payload.products) ? payload.products.filter((product): product is ChatProduct => {
        if (!product || typeof product !== 'object') return false;
        const card = product as Record<string, unknown>;
        return Number.isInteger(card.id)
          && typeof card.name === 'string'
          && typeof card.url === 'string'
          && typeof card.price === 'number';
      }).slice(0, 5) : undefined;
      const suggestedQuestions = Array.isArray(payload.suggestedQuestions)
        ? payload.suggestedQuestions.filter((question): question is string => typeof question === 'string').slice(0, 4)
        : undefined;

      return {
        response: (payload.response as string).slice(0, 1200),
        ...(products ? { products } : {}),
        ...(suggestedQuestions ? { suggestedQuestions } : {}),
      };
    } catch (error) {
      if (error instanceof Error && error.name === 'AbortError') {
        throw new Error('Request cancelled');
      }
      throw error;
    }
  }

  public cancelRequest(): void {
    if (this.controller) {
      this.controller.abort();
      this.controller = null;
    }
  }
}
