/**
 * --------------------------------------------------------------------------
 * Tabler phone-countries.ts
 * Licensed under MIT (https://github.com/tabler/tabler/blob/dev/LICENSE)
 * --------------------------------------------------------------------------
 */
declare const TRUNK_ZERO: Set<string>;
declare const KEEP_ZERO: Set<string>;
declare const formatOfCountry: (iso: string) => string;
declare const formatNumber: (digits: string, pattern: string) => string;
type PhoneCountry = {
    iso: string;
    dial: string;
};
declare const PHONE_COUNTRIES: PhoneCountry[];
declare const countryOfDial: (dial: string) => string | undefined;
export { countryOfDial, formatNumber, formatOfCountry, KEEP_ZERO, PHONE_COUNTRIES, TRUNK_ZERO };
export type { PhoneCountry };
