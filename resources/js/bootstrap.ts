import axios from "axios";

declare global {
    interface Window {
        axios: typeof axios;
    }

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

window.axios = axios;

window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";
