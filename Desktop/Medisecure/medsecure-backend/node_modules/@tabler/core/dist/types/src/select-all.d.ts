/**
 * --------------------------------------------------------------------------
 * Tabler select-all.ts
 * Licensed under MIT (https://github.com/tabler/tabler/blob/dev/LICENSE)
 * --------------------------------------------------------------------------
 */
import BaseComponent from './bootstrap/base-component';
import type { ElementSelector } from './bootstrap/types';
type ComponentConfig = {
    /** selector of the item checkboxes inside the element */
    items: string;
    /** shift-click checks or unchecks every item between the last two clicked */
    range: boolean;
};
type ComponentConfigInput = Partial<ComponentConfig> & Record<string, unknown>;
/**
 * Class definition
 *
 * Ties a "select all" checkbox to the item checkboxes of a table or a list.
 * The checkbox checks or unchecks every enabled item, turns indeterminate
 * while only some are checked, and the counters show how many are selected.
 * Listeners sit on the element itself, and rows added or removed later
 * refresh the state on their own.
 */
declare class SelectAll extends BaseComponent {
    _element: HTMLElement;
    _config: ComponentConfig;
    _lastItem: HTMLInputElement | null;
    _silent: boolean;
    _observer: MutationObserver | null;
    _offFormReset: (() => void) | null;
    _onChange: (event: Event) => void;
    _onClick: (event: Event) => void;
    constructor(element: ElementSelector, config?: ComponentConfigInput);
    static get Default(): ComponentConfig;
    static get DefaultType(): Record<keyof ComponentConfig, string>;
    static get NAME(): string;
    getSelected(): HTMLInputElement[];
    selectAll(): void;
    deselectAll(): void;
    update(): void;
    dispose(): void;
    _checks(): HTMLInputElement[];
    _items(): HTMLInputElement[];
    _setAll(checked: boolean): void;
    _handleChange(event: Event): void;
    _handleClick(event: MouseEvent): void;
    _handleMutations(records: MutationRecord[]): void;
    _isItem(element: HTMLElement): element is HTMLInputElement;
    _dispatch(changed: HTMLInputElement[]): void;
    _commit(changed: HTMLInputElement[]): void;
}
export default SelectAll;
