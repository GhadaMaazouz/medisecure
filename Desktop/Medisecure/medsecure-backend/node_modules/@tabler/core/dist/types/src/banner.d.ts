/**
 * --------------------------------------------------------------------------
 * Tabler banner.ts
 * Licensed under MIT (https://github.com/tabler/tabler/blob/dev/LICENSE)
 * --------------------------------------------------------------------------
 */
import BaseComponent from './bootstrap/base-component';
/**
 * Class definition
 */
declare class Banner extends BaseComponent {
    _element: HTMLElement;
    static get NAME(): string;
    close(): void;
    static isClosed(id: string): boolean;
    static reset(id?: string): void;
}
export default Banner;
