/**
 * --------------------------------------------------------------------------
 * Bootstrap dropzone.ts
 * Licensed under MIT (https://github.com/twbs/bootstrap/blob/main/LICENSE)
 * --------------------------------------------------------------------------
 */
import BaseComponent from './bootstrap/base-component';
import type { ElementSelector } from './bootstrap/types';
type ComponentConfig = {
    accept: string | null;
    autoUpload: boolean;
    headers: Record<string, string> | null;
    maxFiles: number | null;
    maxSize: number | null;
    method: string;
    paramName: string | null;
    textFailed: string;
    textInvalidType: string;
    textRemove: string;
    textTooLarge: string;
    textTooMany: string;
    url: string | null;
};
type ComponentConfigInput = Partial<ComponentConfig> & Record<string, unknown>;
type RejectReason = 'type' | 'size' | 'count';
type ItemStatus = 'ready' | 'uploading' | 'success' | 'error' | 'rejected';
type DropzoneItem = {
    element: HTMLElement;
    file: File;
    meta: HTMLElement;
    progress: HTMLElement | null;
    status: ItemStatus;
    xhr: XMLHttpRequest | null;
};
/**
 * Class definition
 *
 * The real `<input type="file">` inside `.dropzone` stays the source of truth:
 * without the `url` option the chosen files are written back to it, so they
 * are sent with an ordinary form submit. With `url` every file is uploaded on
 * its own and the input is kept empty.
 */
declare class Dropzone extends BaseComponent {
    _element: HTMLElement;
    _config: ComponentConfig;
    _input: HTMLInputElement;
    _list: HTMLElement;
    _ownsList: boolean;
    _items: DropzoneItem[];
    _onChange: () => void;
    _onDragOver: (event: Event) => void;
    _onDragLeave: (event: Event) => void;
    _onDrop: (event: Event) => void;
    _onListClick: (event: Event) => void;
    _onReset: () => void;
    constructor(element: ElementSelector, config?: ComponentConfigInput);
    static get Default(): ComponentConfig;
    static get DefaultType(): Record<keyof ComponentConfig, string>;
    static get NAME(): string;
    getFiles(): File[];
    addFiles(files: Iterable<File> | ArrayLike<File>): void;
    removeFile(file: File): void;
    clear(): void;
    upload(): void;
    dispose(): void;
    _addEventListeners(): void;
    _isFileDrag(event: DragEvent): boolean;
    _validate(file: File): RejectReason | null;
    _rejectText(reason: RejectReason): string;
    _createItem(file: File, reason: RejectReason | null): DropzoneItem;
    _setStatus(item: DropzoneItem, status: ItemStatus): void;
    _setProgress(item: DropzoneItem, value: number): void;
    _destroyItem(item: DropzoneItem): void;
    _removeItem(item: DropzoneItem): void;
    _removeAll(): void;
    _sync(): void;
    _upload(item: DropzoneItem): void;
}
export default Dropzone;
