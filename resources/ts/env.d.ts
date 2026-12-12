declare module 'bootstrap' {
    export class Modal {
        constructor(element: Element | string, options?: Record<string, unknown>);
        show(): void;
        hide(): void;
        static getOrCreateInstance(element: Element | string, options?: Record<string, unknown>): Modal;
    }
    export class Offcanvas {
        constructor(element: Element | string, options?: Record<string, unknown>);
        show(): void;
        hide(): void;
        static getOrCreateInstance(element: Element | string, options?: Record<string, unknown>): Offcanvas;
    }
    export class Toast {
        constructor(element: Element | string, options?: Record<string, unknown>);
        show(): void;
        hide(): void;
        static getOrCreateInstance(element: Element | string, options?: Record<string, unknown>): Toast;
    }
}
