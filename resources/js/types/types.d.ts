declare global {
    interface Window {
        Laravel: {
            csrfToken: string;
        };
    }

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

    interface Auth {
        user: User | null;
    }

    interface AppPageProps {
        auth: Auth;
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

    interface Ziggy {
        url: string;
        location: string;
        [key: string]: any;
    }

    function route(
        name: string,
        params?: Record<string, any> | any[],
        absolute?: boolean,
        config?: Ziggy,
    ): string;

    function route(): {
        current: (name?: string) => string | boolean;
        has: (name: string) => boolean;
    };
}

export {};
