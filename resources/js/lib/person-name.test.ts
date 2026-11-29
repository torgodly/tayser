import { describe, expect, it } from 'vite-plus/test';

import { givenName, initialsOf } from './person-name';

describe('givenName', () => {
    it('keeps a single given name', () => {
        expect(givenName('هدى القماطي')).toBe('هدى');
        expect(givenName('  مالك  ')).toBe('مالك');
    });

    it('keeps «عبد …» and «أبو …» compounds whole', () => {
        expect(givenName('عبد الرحمن الورفلي')).toBe('عبد الرحمن');
        expect(givenName('عبد الله محمد الحاسي')).toBe('عبد الله');
        expect(givenName('أبو بكر الصديق')).toBe('أبو بكر');
        expect(givenName('ابو بكر سالم')).toBe('ابو بكر');
    });

    it('keeps «… الدين» and «… الله» compounds whole, but not a family name with «ال»', () => {
        expect(givenName('نور الدين الشريف')).toBe('نور الدين');
        expect(givenName('فتح الله بن علي')).toBe('فتح الله');
        expect(givenName('محمد الحاسي')).toBe('محمد');
    });

    it('handles Latin names and compounds', () => {
        expect(givenName('Huda Qamati')).toBe('Huda');
        expect(givenName('Abdul Rahman Warfalli')).toBe('Abdul Rahman');
        expect(givenName('')).toBe('');
    });
});

describe('initialsOf', () => {
    it('skips the article «ال» on the family name', () => {
        expect(initialsOf('هدى القماطي')).toBe('ه ق');
        expect(initialsOf('محمد الحاسي')).toBe('م ح');
    });

    it('takes the family initial after a compound given name', () => {
        expect(initialsOf('عبد الرحمن الورفلي')).toBe('ع و');
        expect(initialsOf('عبد الله')).toBe('ع');
        expect(initialsOf('أبو بكر سالم')).toBe('أ س');
    });

    it('skips lineage words', () => {
        expect(initialsOf('محمد بن علي')).toBe('م ع');
    });

    it('joins Latin initials without a space and upper-cases them', () => {
        expect(initialsOf('huda al-qamati')).toBe('HQ');
        expect(initialsOf('Abdul Rahman Warfalli')).toBe('AW');
        expect(initialsOf('Malik')).toBe('M');
    });
});
