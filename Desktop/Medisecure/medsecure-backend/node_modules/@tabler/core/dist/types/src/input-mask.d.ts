/**
 * --------------------------------------------------------------------------
 * Tabler input-mask.ts
 * Licensed under MIT (https://github.com/tabler/tabler/blob/dev/LICENSE)
 * --------------------------------------------------------------------------
 */
import BaseComponent from './bootstrap/base-component';
import type { ElementSelector } from './bootstrap/types';
type MaskFunction = (unmaskedValue: string) => string;
interface IMaskInstance {
    value: string;
    unmaskedValue: string;
    updateValue(): void;
    updateOptions(options: Record<string, unknown>): void;
    destroy(): void;
}
type ComponentConfig = {
    /** a pattern string, or a function that returns one for the current unmasked value */
    mask: string | MaskFunction;
    /** show the mask only as far as the user has typed */
    lazy: boolean;
    /** the character that stands for an empty slot when `lazy` is `false` */
    placeholderChar: string;
    /** extra pattern characters, each with the RegExp one typed character has to match */
    tokens: Record<string, RegExp>;
    /** `'number'` formats a number and `'date'` a date instead of a fixed pattern; `'pattern'` keeps a pattern native when IMask is loaded */
    type?: 'pattern' | 'number' | 'date';
    /** date: the format, from `YYYY`, `MM`, `DD`, `HH`, `mm` and `ss` (default `DD/MM/YYYY`) */
    format?: string;
    /** pattern: the allowed range of each group of digits, in order, such as `[[0, 255], [0, 255]]` */
    ranges?: [number, number][];
    /** number: digits after the radix, `0` for integers (default `2`) */
    scale?: number;
    /** number: the fractional separator (default `.`) */
    radix?: string;
    /** number: the character that groups thousands (default none) */
    thousandsSeparator?: string;
    /** number: other characters typed as the radix (default `,` for `.` and `.` for `,`) */
    mapToRadix?: string[];
    /** number: the lowest value; a `min` of `0` or more also forbids the minus sign */
    min?: number;
    /** number: the highest value */
    max?: number;
    /** number: text before the number, such as a currency symbol */
    prefix?: string;
    /** number: text after the number */
    suffix?: string;
    /** number: add zeros up to `scale` when the field loses focus */
    padFractionalZeros?: boolean;
};
type ComponentConfigInput = Partial<ComponentConfig> & Record<string, unknown>;
type Slot = {
    token: RegExp | null;
    char: string;
};
type NumberOptions = {
    scale: number;
    radix: string;
    thousandsSeparator: string;
    radixChars: string[];
    min: number | null;
    max: number | null;
    prefix: string;
    suffix: string;
    pad: boolean;
};
type Segment = {
    length: number;
    min: number;
    max: number;
    kind: '' | 'D' | 'M' | 'Y';
};
/**
 * Class definition
 *
 * A native input mask. Pattern characters: `0` a digit, `a` a letter, `*` any
 * character; `\` makes the next one a literal. Add more with the `tokens` option.
 * With `type: 'number'` it formats a number instead.
 */
declare class InputMask extends BaseComponent {
    _element: HTMLInputElement;
    _config: ComponentConfig;
    _legacy: IMaskInstance | null;
    _unmasked: string;
    _complete: boolean;
    _number: NumberOptions | null;
    _mask: string | MaskFunction;
    _segments: Segment[];
    _offFormReset: (() => void) | null;
    _onBlur: () => void;
    _onInput: (event: Event) => void;
    constructor(element: ElementSelector, config?: ComponentConfigInput);
    static get Default(): ComponentConfig;
    static get DefaultType(): Record<keyof ComponentConfig, string>;
    static get NAME(): string;
    /** The value as shown in the input, with the literals. */
    get value(): string;
    /** Only what the user typed, without the literals and the placeholders. */
    get unmaskedValue(): string;
    set unmaskedValue(value: string);
    /** `true` when every slot of the mask is filled. */
    get isComplete(): boolean;
    get mask(): this | IMaskInstance | null;
    /** Re-applies the mask after the value was changed from code. */
    update(): void;
    updateValue(): void;
    destroy(): void;
    dispose(): void;
    _listen(): void;
    _keepAffixes(value: string, caret: number): string;
    _slots(unmasked: string): Slot[];
    _align(raw: string, caret: number): {
        raw: string;
        caret: number;
        single: number;
        fixed: boolean;
    };
    _extract(raw: string, caret?: number | null, single?: number, fixed?: boolean): {
        unmasked: string;
        count: number | null;
    };
    _format(unmasked: string): {
        text: string;
        ends: number[];
        complete: boolean;
    };
    _render(unmasked: string, typed: number | null): void;
    _handleInput(event: Event): void;
    _finish(): void;
    _mergeConfigObj(config?: Record<string, unknown>, element?: HTMLElement): Record<string, unknown>;
}
export default InputMask;
export type { IMaskInstance };
