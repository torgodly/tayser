import type { StatCardEntry } from '@/components/stat-card-row';

/** Demo-seed figures for the composites preview (Arabic sample data; amounts in dirham). */
export const sampleTrend = [12, 18, 14, 22, 19, 27, 24, 31];

export const sampleKpis: Omit<StatCardEntry, 'chart'>[] = [
    {
        id: 'sales',
        tone: 'brand',
        label: 'مبيعات التقسيط',
        sub: 'بالدينار · أكتوبر',
        value: '412,300',
        decimals: '.00',
        delta: '+12.4%',
        tail: 'عن سبتمبر',
    },
    {
        id: 'new',
        tone: 'warning',
        label: 'طلبات جديدة',
        sub: 'بانتظارك',
        value: '4',
        delta: '+2',
        tail: 'من أمس',
    },
    {
        id: 'ready',
        tone: 'info',
        label: 'جاهزة للتسليم',
        sub: 'استلام وتوصيل',
        value: '6',
        delta: '3',
        tail: 'اليوم',
    },
    {
        id: 'month',
        tone: 'brand',
        label: 'أقساط هذا الشهر',
        sub: 'يحولها المصرف يوم 25',
        value: '54,780',
        decimals: '.00',
    },
];

export const sampleMonths = [
    { label: 'نوف', value: 236_000 },
    { label: 'ديس', value: 251_500 },
    { label: 'ينا', value: 262_300 },
    { label: 'فبر', value: 298_100 },
    { label: 'مار', value: 285_900 },
    { label: 'أبر', value: 322_400 },
    { label: 'ماي', value: 311_800 },
    { label: 'يون', value: 338_700 },
    { label: 'يول', value: 331_200 },
    { label: 'أغس', value: 365_400 },
    { label: 'سبت', value: 378_900 },
    { label: 'أكت', value: 412_300 },
];

export const sampleSplit = [
    { label: 'مقبول', value: 412 },
    { label: 'مقبول بفرق في المرتب', value: 70 },
    { label: 'بانتظار مستند', value: 46 },
    { label: 'مرفوض', value: 52 },
];

export type SampleRow = {
    id: string;
    customer: string;
    phone: string;
    product: string;
    amountDirham: number;
    status: 'new' | 'accepted' | 'ready' | 'with_driver' | 'rejected';
};

export const sampleRows: SampleRow[] = [
    {
        id: 'TS-10532',
        customer: 'سالم الورفلي',
        phone: '091 ••• 5678',
        product: 'غسالة LG 9 كيلو',
        amountDirham: 4_500_000,
        status: 'new',
    },
    {
        id: 'TS-10531',
        customer: 'هدى الككلي',
        phone: '092 ••• 3318',
        product: 'سامسونج Galaxy A55',
        amountDirham: 2_850_000,
        status: 'accepted',
    },
    {
        id: 'TS-10528',
        customer: 'أسامة العربي',
        phone: '094 ••• 2210',
        product: 'ثلاجة LG 18 قدم',
        amountDirham: 3_410_000,
        status: 'ready',
    },
    {
        id: 'TS-10524',
        customer: 'نوال الرعيض',
        phone: '091 ••• 7741',
        product: 'لابتوب Lenovo IdeaPad',
        amountDirham: 2_956_520,
        status: 'with_driver',
    },
    {
        id: 'TS-10519',
        customer: 'مهند الزوي',
        phone: '093 ••• 9902',
        product: 'مكيف جري 18 وحدة',
        amountDirham: 1_826_090,
        status: 'rejected',
    },
];

export const sampleTimeline = [
    {
        title: 'أُرسل الطلب',
        time: '19 أكتوبر 2026 · 10:24 ص',
        state: 'done' as const,
    },
    {
        title: 'وافق المصرف',
        time: '19 أكتوبر 2026 · 1:05 م',
        state: 'done' as const,
    },
    {
        title: 'وقّعت العقد',
        time: '20 أكتوبر 2026 · 9:12 ص',
        state: 'done' as const,
    },
    {
        title: 'التاجر يجهّز طلبك',
        time: 'متوقع خلال يومين',
        state: 'current' as const,
    },
    { title: 'تم التسليم', state: 'upcoming' as const },
];

export const sampleWizard = [
    { title: 'البيانات الشخصية', meta: 'اكتملت', state: 'done' as const },
    { title: 'صورة الهوية', meta: 'اكتملت', state: 'done' as const },
    {
        title: 'القدرة والتسعير',
        meta: 'بانتظار تأكيدك',
        state: 'current' as const,
    },
    {
        title: 'المستندات',
        meta: 'ناقص كشف المرتب',
        state: 'attention' as const,
    },
    {
        title: 'موافقة المصرف',
        meta: 'بانتظار المصرف',
        state: 'waiting' as const,
    },
    { title: 'التوقيع', meta: 'بعد الموافقة', state: 'upcoming' as const },
];
