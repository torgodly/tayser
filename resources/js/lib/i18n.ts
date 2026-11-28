import { createInstance } from 'i18next';
import type { i18n, ResourceLanguage } from 'i18next';

/** Builds an i18next instance synchronously from the translations the server shared. */
export function createI18n(
    locale: string,
    translations: ResourceLanguage,
): i18n {
    const instance = createInstance();

    void instance.init({
        lng: locale,
        resources: { [locale]: translations },
        defaultNS: 'common',
        fallbackLng: false,
        interpolation: { escapeValue: false },
        initAsync: false,
    });

    return instance;
}
