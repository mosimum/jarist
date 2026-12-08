export interface AgentPageContext {
  workspace: string
  label: string
  prompts: string[]
}

const defaults: AgentPageContext = {
  workspace: 'خانه',
  label: 'داشبورد',
  prompts: ['از کجا شروع کنم؟', 'کارهای مهم امروز را بگو', 'یک گزارش کوتاه بده'],
}

const map: Array<{ match: (path: string) => boolean; context: AgentPageContext }> = [
  {
    match: (path) => path.startsWith('/app/optimize/audit'),
    context: {
      workspace: 'بهینه سازی سایت',
      label: 'بررسی سایت',
      prompts: ['۵ یافتهٔ مهم را بگو', 'این یافته را اصلاح کن', 'امتیاز سایت را تحلیل کن'],
    },
  },
  {
    match: (path) => path.startsWith('/app/seo/keywords'),
    context: {
      workspace: 'سئو سایت',
      label: 'کلمات کلیدی',
      prompts: ['کلمهٔ با فرصت بالا را بگو', 'شکاف محتوای سایت را نشان بده', 'رقبا روی چه چیزی رتبه می‌گیرند؟'],
    },
  },
  {
    match: (path) => path.startsWith('/app/optimize/products'),
    context: {
      workspace: 'بهینه سازی سایت',
      label: 'بهینه‌سازی محصولات',
      prompts: ['۵ محصول ضعیف را اصلاح کن', 'عنوان و متای محصول را بازنویسی کن', 'کدام محصول alt ندارد؟'],
    },
  },
  {
    match: (path) => path.startsWith('/app/optimize/monitor'),
    context: {
      workspace: 'بهینه سازی سایت',
      label: 'پایش و تحلیل',
      prompts: ['چه چیزی امروز تغییر کرده؟', 'سرعت سایت را تحلیل کن', 'پایش را متوقف کن'],
    },
  },
  {
    match: (path) => path.startsWith('/app/optimize/reports'),
    context: {
      workspace: 'بهینه سازی سایت',
      label: 'گزارش بهینه‌سازی',
      prompts: ['گزارش قبل/بعد بساز', 'چه اصلاح‌هایی بیشترین اثر داشت؟', 'Core Web Vitals را خلاصه کن'],
    },
  },
  {
    match: (path) => path.startsWith('/app/seo/reports'),
    context: {
      workspace: 'سئو سایت',
      label: 'گزارش‌ها',
      prompts: ['گزارش ماهانه بساز', 'رشد این ماه را خلاصه کن', 'فایل Search Console را تحلیل کن'],
    },
  },
  {
    match: (path) => path.startsWith('/app/seo/content'),
    context: {
      workspace: 'سئو سایت',
      label: 'محتوای سئو',
      prompts: ['یک بریف بساز', 'این مقاله را بازبینی کن', 'کدام مقالهٔ قدیمی را بازسازی کنم؟'],
    },
  },
  {
    match: (path) => path.startsWith('/app/seo/rank'),
    context: {
      workspace: 'سئو سایت',
      label: 'رتبه',
      prompts: ['افت این هفته را تحلیل کن', 'کلمات نزدیک top 10 را بگو', 'یک گزارش رتبه بده'],
    },
  },
  {
    match: (path) => path.startsWith('/app/seo'),
    context: {
      workspace: 'سئو سایت',
      label: 'سئو',
      prompts: ['کلمات با فرصت بالا را پیدا کن', 'شکاف محتوای سایت را نشان بده', 'گزارش رشد ارگانیک بده'],
    },
  },
  {
    match: (path) => path.startsWith('/app/optimize'),
    context: {
      workspace: 'بهینه سازی سایت',
      label: 'بهینه سازی',
      prompts: ['سایت را از نظر فنی بررسی کن', 'سرعت موبایل را تحلیل کن', 'کدام محصولات مشکل متا دارند؟'],
    },
  },
  {
    match: (path) => path.startsWith('/app/content'),
    context: {
      workspace: 'تولید محتوا',
      label: 'استودیوی محتوا',
      prompts: ['یک ویدیوی ۱۵ ثانیه‌ای بساز', '۵ پست اینستاگرام بساز', 'این عکس را ادیت کن'],
    },
  },
  {
    match: (path) => path.startsWith('/app/care'),
    context: {
      workspace: 'پشتیبانی سایت',
      label: 'پشتیبانی',
      prompts: ['سایت را چک کن', 'علت خطا را پیدا کن', 'یک بکاپ بگیر'],
    },
  },
  {
    match: (path) => path.startsWith('/app/marketing'),
    context: {
      workspace: 'مارکتینگ',
      label: 'مارکتینگ',
      prompts: ['یک کمپین بچین', 'رقبا را تحلیل کن', 'گزارش عملکرد بده'],
    },
  },
  {
    match: (path) => path.startsWith('/app/web-design'),
    context: {
      workspace: 'طراحی سایت',
      label: 'طراحی وب',
      prompts: ['یک لندینگ بساز', 'این صفحه را بازطراحی کن', 'QA سایت را بگو'],
    },
  },
  {
    match: (path) => path.startsWith('/app/workflows'),
    context: {
      workspace: 'ورکفلو آماده',
      label: 'ورکفلو',
      prompts: ['گزارش هفتگی سئو بساز', 'سرنخ را به CRM بفرست', 'یک ورک‌فلو تست کن'],
    },
  },
  {
    match: (path) => path.startsWith('/app/branding'),
    context: {
      workspace: 'برندینگ',
      label: 'برندینگ',
      prompts: ['یک هویت بساز', 'لوگو را ساده‌تر کن', 'Brand Kit را کامل کن'],
    },
  },
  {
    match: (path) => path.startsWith('/app/brand'),
    context: {
      workspace: 'مغز برند',
      label: 'Brand Brain',
      prompts: ['این برند چه شخصیتی دارد؟', 'لحن را بهبود بده', 'یک بازبینی برند بده'],
    },
  },
  {
    match: (path) => path.startsWith('/app/library'),
    context: {
      workspace: 'کتابخانه',
      label: 'کتابخانه',
      prompts: ['آخرین دارایی‌ها را نشان بده', 'یک دارایی جدید بساز', 'این دارایی را ادیت کن'],
    },
  },
  {
    match: (path) => path.startsWith('/app/threads'),
    context: {
      workspace: 'گفتگوها',
      label: 'تاریخچه',
      prompts: ['خلاصهٔ گفتگوهای این هفته', 'یک گفتگوی جدید شروع کن', 'ادامهٔ آخرین گفتگو'],
    },
  },
]

export function agentContextForPath(pathname: string): AgentPageContext {
  return map.find((item) => item.match(pathname))?.context ?? defaults
}
