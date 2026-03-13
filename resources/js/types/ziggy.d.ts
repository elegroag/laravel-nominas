// Importar tipos de ziggy-js
declare global {
    function route(
        name: string,
        params?: Record<string, any> | any[],
        absolute?: boolean,
    ): string;

    function route(): {
        current: (name?: string) => string | boolean;
        has: (name: string) => boolean;
    };
}

export {};
