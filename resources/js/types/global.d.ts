import type { Page } from '@inertiajs/core';

declare global {
  // Tipos para Inertia
  interface PageProps {
    auth: {
      user: User | null;
    };
    canLogin: boolean;
    canRegister: boolean;
    laravelVersion: string;
    phpVersion: string;
    ziggy?: {
      location: string;
      url: string;
      [key: string]: any;
    };
    [key: string]: any;
  }

  // Tipos para Laravel Jetstream
  interface Team {
    id: number;
    name: string;
    user_id: number;
    personal_team: boolean;
    created_at?: string;
    updated_at?: string;
  }

  interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    created_at?: string;
    updated_at?: string;
    profile_photo_url?: string;
    current_team?: Team;
    current_team_id?: number;
    all_teams?: Team[];
    two_factor_confirmed_at?: string;
  }

  // Tipos para Ziggy
  function route(
    name: string,
    params?: Record<string, any> | any[],
    absolute?: boolean
  ): string;
  
  function route(): {
    current: (name?: string) => string | boolean;
    has: (name: string) => boolean;
  };

  // Tipos para Window
  interface Window {
    Laravel: {
      csrfToken: string;
    };
    axios: typeof import('axios').default;
  }
}

export {};
