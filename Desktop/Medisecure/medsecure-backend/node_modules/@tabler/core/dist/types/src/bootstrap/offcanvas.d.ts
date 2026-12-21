/**
 * --------------------------------------------------------------------------
 * Bootstrap offcanvas.ts
 * Licensed under MIT (https://github.com/twbs/bootstrap/blob/main/LICENSE)
 * --------------------------------------------------------------------------
 */
import BaseComponent from './base-component';
import Backdrop from './util/backdrop';
import FocusTrap from './util/focustrap';
import Swipe from './util/swipe';
import type { JQueryCollectionLike } from './types';
type ComponentConfig = {
    backdrop: boolean | 'static';
    keyboard: boolean;
    scroll: boolean;
    swipe: boolean;
};
type ComponentConfigInput = Partial<ComponentConfig> & Record<string, unknown>;
/**
 * Class definition
 */
declare class Offcanvas extends BaseComponent {
    _element: HTMLElement;
    _config: ComponentConfig;
    _isShown: boolean;
    _locksScroll: boolean;
    _backdrop: Backdrop;
    _focustrap: FocusTrap;
    _returnFocusTarget: HTMLElement | SVGElement | null;
    _swipeHelper: Swipe | null;
    constructor(element: HTMLElement | string, config?: ComponentConfigInput);
    static get Default(): ComponentConfig;
    static get DefaultType(): Record<keyof ComponentConfig, string>;
    static get NAME(): string;
    toggle(relatedTarget?: HTMLElement): Promise<void> | void;
    show(relatedTarget?: HTMLElement): Promise<void> | void;
    hide(): Promise<void> | void;
    dispose(): void;
    _unlockScroll(): void;
    _initializeBackDrop(): Backdrop;
    _initializeFocusTrap(): FocusTrap;
    _addEventListeners(): void;
    _initSwipe(): void;
    static jQueryInterface(this: JQueryCollectionLike, config?: unknown): unknown;
}
export default Offcanvas;
