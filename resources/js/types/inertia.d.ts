declare global {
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

    interface ImportMetaEnv {
        VITE_APP_NAME: string;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
    }
}

export {};
