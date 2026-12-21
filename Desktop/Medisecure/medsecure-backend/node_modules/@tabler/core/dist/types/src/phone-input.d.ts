/**
 * --------------------------------------------------------------------------
 * Tabler phone-input.ts
 * Licensed under MIT (https://github.com/tabler/tabler/blob/dev/LICENSE)
 * --------------------------------------------------------------------------
 */
import BaseComponent from './bootstrap/base-component';
import Combobox from './combobox';
import type { PhoneCountry } from './phone-countries';
type ComponentConfig = {
    autoDetect: boolean;
    container: string | HTMLElement | null;
    country: string;
    countryLabel: string;
    format: boolean;
    hiddenInput: string | null;
    locale: string | null;
    onlyCountries: string[] | string | null;
    preferredCountries: string[] | string;
    searchPlaceholder: string;
};
type ComponentConfigInput = Partial<ComponentConfig> & Record<string, unknown>;
/**
 * Class definition
 *
 * A telephone `<input>` gets a country picker in front of it. The picker is a
 * Combobox built from a hidden `<select>`; the input itself keeps the national
 * number, and `getNumber()` (or the optional hidden input) gives the full
 * number in the international format.
 */
declare class PhoneInput extends BaseComponent {
    _element: HTMLInputElement;
    _config: ComponentConfig;
    _countries: PhoneCountry[];
    _names: Map<string, string>;
    _country: PhoneCountry;
    _select: HTMLSelectElement;
    _combobox: Combobox;
    _wrapper: HTMLElement;
    _hidden: HTMLInputElement | null;
    _initialCountry: PhoneCountry;
    _offFormReset: () => void;
    constructor(element: HTMLInputElement | string, config?: ComponentConfigInput);
    static get Default(): ComponentConfig;
    static get DefaultType(): Record<keyof ComponentConfig, string>;
    static get NAME(): string;
    getNumber(): string;
    getCountry(): string;
    getDialCode(): string;
    setCountry(iso: string): void;
    setNumber(number: string): void;
    isValid(): boolean;
    dispose(): void;
    _listCountries(): PhoneCountry[];
    _createSelect(): HTMLSelectElement;
    _wrap(): HTMLElement;
    _createCombobox(): Combobox;
    _nationalDigits(): string;
    _internationalDigits(): string | null;
    _pickCountry(dial: string): PhoneCountry | undefined;
    _applyCountry(country: PhoneCountry): void;
    _updateHidden(): void;
    _onCountryChange: () => void;
    _onInput: () => void;
    _formatValue(): void;
}
export default PhoneInput;
