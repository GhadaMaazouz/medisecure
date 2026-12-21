/**
 * --------------------------------------------------------------------------
 * Bootstrap combobox.ts
 * Licensed under MIT (https://github.com/twbs/bootstrap/blob/main/LICENSE)
 * --------------------------------------------------------------------------
 */
import * as Popper from '@popperjs/core';
import BaseComponent from './bootstrap/base-component';
import type { AllowList, SanitizeFn } from './bootstrap/types';
type ComponentConfig = {
    allowList: AllowList;
    boundary: Popper.Boundary;
    container: string | HTMLElement | null;
    maxItems: number | null;
    multiple: boolean;
    name: string | null;
    noResultsText: string;
    offset: number[] | string;
    placeholder: string;
    placement: string | null;
    sanitize: boolean;
    sanitizeFn: SanitizeFn | null;
    search: boolean | null;
    searchNormalize: boolean;
    searchPlaceholder: string;
    tagsOverflow: 'count' | 'wrap';
};
type ComponentConfigInput = Partial<ComponentConfig> & Record<string, unknown>;
/**
 * Class definition
 *
 * Two modes share one implementation. On a `<button>` the items are written in
 * the markup; on a `<select>` the toggle and the menu are built from its
 * `<option>`s and the select stays in the DOM as the real form field.
 */
declare class Combobox extends BaseComponent {
    _element: HTMLElement;
    _config: ComponentConfig;
    _select: HTMLSelectElement | null;
    _form: HTMLFormElement | null;
    _clearsDefault: boolean;
    _highlighted: HTMLElement | null;
    _uid: string;
    _toggle: HTMLElement;
    _menu: HTMLElement;
    _valueDisplay: HTMLElement;
    _searchInput: HTMLInputElement | null;
    _list: HTMLElement;
    _noResults: HTMLElement | null;
    _hiddenInput: HTMLInputElement | null;
    _popper: Popper.Instance | null;
    _optionByItem: Map<HTMLElement, HTMLOptionElement>;
    _isSyncing: boolean;
    _resizeObserver: ResizeObserver | null;
    constructor(element: HTMLElement | string, config?: ComponentConfigInput);
    static get Default(): ComponentConfig;
    static get DefaultType(): Record<keyof ComponentConfig, string>;
    static get NAME(): string;
    toggle(): void;
    show(): void;
    hide(): void;
    update(): void;
    sync(): void;
    refresh(): void;
    dispose(): void;
    _getConfig(config?: ComponentConfigInput): ComponentConfig;
    _scrollToSelected(): void;
    _createList(): HTMLElement;
    _isShown(): boolean;
    _isMultipleTags(): boolean;
    _getPopperConfig(): Partial<Popper.Options>;
    _createToggle(select: HTMLSelectElement): HTMLElement;
    _clearDefaultSelection(): void;
    _buildMenu(): void;
    _appendOption(option: HTMLOptionElement, groupDisabled: boolean): void;
    _sanitize(html: string): string;
    _createSearch(): void;
    _setAriaAttributes(): void;
    _toggleAttribute(element: HTMLElement, name: string, on: boolean): void;
    _createHiddenInput(): void;
    _syncInitialSelection(): void;
    _onNativeChange: () => void;
    _onFormReset: () => void;
    _onNativeFocus: () => void;
    _onSearchInput: () => void;
    _addEventListeners(): void;
    _onOutsideClick: (event: MouseEvent) => void;
    _onOutsideKeyup: (event: KeyboardEvent) => void;
    _addOutsideListeners(): void;
    _removeOutsideListeners(): void;
    _selectItem(item: HTMLElement): void;
    _removeValue(value: string): void;
    _removeLastValue(): void;
    _commit(item: HTMLElement): void;
    _getItemLabel(item: HTMLElement): string;
    _labelNodes(item: HTMLElement): Node[];
    _updateToggleText(): void;
    _layoutValue(): void;
    _layoutList(labels: string[]): void;
    _layoutTags(): void;
    _createTag(item: HTMLElement): HTMLElement;
    _showPlaceholder(): void;
    _updateHiddenInput(): void;
    _getSelectedItems(): HTMLElement[];
    _getVisibleItems(): HTMLElement[];
    _filterItems(query: string): void;
    _highlight(item: HTMLElement | null): void;
    _normalizeText(text: string): string;
    _focusItem(items: HTMLElement[], index: 'first' | 'last'): void;
    _handleToggleKeydown(event: KeyboardEvent): void;
    _handleMenuKeydown(event: KeyboardEvent): void;
}
export default Combobox;
