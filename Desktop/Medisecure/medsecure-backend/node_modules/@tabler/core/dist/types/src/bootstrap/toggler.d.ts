/**
 * --------------------------------------------------------------------------
 * Bootstrap toggler.ts
 * Licensed under MIT (https://github.com/twbs/bootstrap/blob/main/LICENSE)
 * --------------------------------------------------------------------------
 */
import BaseComponent from './base-component';
import type { JQueryCollectionLike } from './types';
type TogglerConfig = {
    attribute: string;
    value: string | number | boolean | null;
};
type TogglerConfigInput = Partial<TogglerConfig> & Record<string, unknown>;
/**
 * Class definition
 */
declare class Toggler extends BaseComponent {
    _element: HTMLElement;
    _config: TogglerConfig;
    constructor(element?: Element | string | null, config?: TogglerConfigInput | null);
    static get Default(): TogglerConfig;
    static get DefaultType(): Record<keyof TogglerConfig, string>;
    static get NAME(): string;
    toggle(): void;
    _execute(): void;
    static jQueryInterface(this: JQueryCollectionLike, config?: unknown): unknown;
}
export default Toggler;
export type { TogglerConfig };
