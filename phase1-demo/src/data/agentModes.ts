import type { WorkspaceKey } from './workspaces'

export type ModePermission = 'read' | 'plan' | 'write'

export interface AgentModeOption {
  id: string
  label: string
  description: string
  permission: ModePermission
}

export interface WorkspaceModes {
  defaultId: string
  options: AgentModeOption[]
  starters: string[]
}

export const permissionLabel: Record<ModePermission, string> = {
  read: 'فقط خواندن',
  plan: 'بدون تغییر',
  write: 'نوشتن با تأیید',
}

export const agentModes: Record<WorkspaceKey, WorkspaceModes> = {
  seo: {
    defaultId: 'seo-research',
    options: [
      { id: 'seo-research', label: 'پژوهش کلمات', description: 'از جست‌وجوی واقعی، GSC و رقبا کلمه و نیت پیدا می‌کنم.', permission: 'read' },
      { id: 'seo-gap', label: 'شکاف و رقبا', description: 'نقشهٔ شکاف محتوا و قالب برندهٔ رقبا را نشان می‌دهم.', permission: 'read' },
      { id: 'seo-plan', label: 'برنامهٔ محتوا', description: 'خوشه، اولویت و تقویم انتشار را می‌سازم.', permission: 'plan' },
      { id: 'seo-write', label: 'تولید محتوا', description: 'بریف، پیش‌نویس، متا و تصویر مقاله یا صفحه.', permission: 'write' },
      { id: 'seo-refresh', label: 'بازسازی محتوا', description: 'مقالهٔ قدیمی را با حفظ ساختار و داده تازه می‌کنم.', permission: 'write' },
      { id: 'seo-rank', label: 'تحلیل رتبه', description: 'رتبه، CTR، افت و فرصت‌های Search Console را تحلیل می‌کنم.', permission: 'read' },
    ],
    starters: [
      'کلمات کلیدی با فرصت بالا را پیدا کن.',
      'رقبا روی چه چیزی رتبه می‌گیرند؟',
      'شکاف محتوای سایت را نشان بده.',
      'برای «خرید چای‌ساز» یک بریف بساز.',
    ],
  },
  optimize: {
    defaultId: 'opt-audit',
    options: [
      { id: 'opt-audit', label: 'بررسی فنی', description: 'سرعت، متا، alt، لینک و ایندکس را با شاهد بررسی می‌کنم.', permission: 'read' },
      { id: 'opt-plan', label: 'برنامهٔ اصلاح', description: 'یافته‌ها را بر اساس اثر و تلاش اولویت‌بندی می‌کنم.', permission: 'plan' },
      { id: 'opt-fix', label: 'اصلاح با تأیید', description: 'تغییر را قبل از اعمال نشان می‌دهم؛ با تأیید و بازگشت.', permission: 'write' },
      { id: 'opt-product', label: 'بهینه‌سازی محصول', description: 'عنوان، توضیح، متا و تصاویر محصولات را اصلاح می‌کنم.', permission: 'write' },
      { id: 'opt-speed', label: 'عملکرد و سرعت', description: 'Core Web Vitals و سنگینی صفحه را تحلیل می‌کنم.', permission: 'read' },
    ],
    starters: [
      'امتیاز سایت را بررسی کن و ۵ مشکل مهم را بگو.',
      'سرعت موبایل را تحلیل کن.',
      'کدام محصولات سئوی ضعیف دارند؟',
      '۵ عنوان و متای تکراری را اصلاح کن.',
    ],
  },
  content: {
    defaultId: 'content-idea',
    options: [
      { id: 'content-idea', label: 'ایده و تقویم', description: 'موضوع‌های ماه و تقویم انتشار را پیشنهاد می‌دهم.', permission: 'plan' },
      { id: 'content-brief', label: 'بریف', description: 'ساختار، پیام، منابع و کلمات کلیدی هر قطعه.', permission: 'read' },
      { id: 'content-draft', label: 'تولید پیش‌نویس', description: 'متن کامل با QA، لحن برند و منابع.', permission: 'write' },
      { id: 'content-review', label: 'بازبینی و بهبود', description: 'نسخهٔ فعلی را نقد و اصلاح می‌کنم.', permission: 'write' },
      { id: 'content-asset', label: 'دارایی بصری', description: 'عکس، کاور یا ویدیوی کوتاه با هویت برند.', permission: 'write' },
    ],
    starters: [
      'برای این هفته سه ایدهٔ محتوا بده.',
      'یک بریف برای مقالهٔ چای‌ساز بساز.',
      'این متن را با لحن برند بازنویسی کن.',
      'یک کاور ۱۲۰۰×۶۳۰ برای مقاله بساز.',
    ],
  },
  branding: {
    defaultId: 'brand-discover',
    options: [
      { id: 'brand-discover', label: 'کشف برند', description: 'هویت را از پاسخ‌ها و Brand Brain جمع‌بندی می‌کنم.', permission: 'read' },
      { id: 'brand-direction', label: 'جهت خلاق', description: 'سه مسیر بصری و کلامی متفاوت پیشنهاد می‌دهم.', permission: 'plan' },
      { id: 'brand-build', label: 'ساخت هویت', description: 'لوگو، پالت، تایپوگرافی و لحن را می‌سازم.', permission: 'write' },
      { id: 'brand-audit', label: 'بازبینی انطباق', description: 'دارایی‌ها را با هویت برند مقایسه می‌کنم.', permission: 'read' },
    ],
    starters: [
      'هویت فعلی برند را خلاصه کن.',
      'سه جهت خلاق برای پکیج هدیه بده.',
      'پالت رنگ را با هویت برند چک کن.',
      'لوگوی نسخهٔ افقی را بازبینی کن.',
    ],
  },
  web: {
    defaultId: 'web-architecture',
    options: [
      { id: 'web-architecture', label: 'معماری و محتوا', description: 'سایتمپ، وایرفریم و متن صفحه را می‌سازم.', permission: 'plan' },
      { id: 'web-design', label: 'طراحی صفحه', description: 'یک صفحه را می‌سازم یا بازطراحی می‌کنم.', permission: 'write' },
      { id: 'web-ux', label: 'بازبینی UX', description: 'دسترس‌پذیری، سرعت و قواعد طراحی را بررسی می‌کنم.', permission: 'read' },
      { id: 'web-launch', label: 'انتشار', description: 'QA نهایی و رفتن به staging یا لایو با تأیید.', permission: 'write' },
    ],
    starters: [
      'برای لندینگ کمپین پاییزه یک ساختار بده.',
      'صفحهٔ محصول را از نظر UX بررسی کن.',
      'سه بهبود برای سرعت موبایل پیشنهاد بده.',
      'آمادهٔ انتشار staging هستیم؟',
    ],
  },
  care: {
    defaultId: 'care-diagnose',
    options: [
      { id: 'care-diagnose', label: 'تشخیص', description: 'علت احتمالی را با شاهد و سطح اثر می‌گویم.', permission: 'read' },
      { id: 'care-fix', label: 'رفع با تأیید', description: 'اقدام کم‌خطر با بکاپ و امکان بازگشت.', permission: 'write' },
      { id: 'care-report', label: 'گزارش سلامت', description: 'وضعیت فعلی و روند را خلاصه می‌کنم.', permission: 'read' },
      { id: 'care-emergency', label: 'درخواست اضطراری', description: 'مسیر سریع با اطلاع‌رسانی به تیم.', permission: 'write' },
    ],
    starters: [
      'سایت الان سالم است؟',
      'هشدار SSL را بررسی کن.',
      'کندی دیشب چه علتی داشت؟',
      'یک گزارش سلامت کوتاه بده.',
    ],
  },
  marketing: {
    defaultId: 'mkt-research',
    options: [
      { id: 'mkt-research', label: 'پژوهش بازار', description: 'مخاطب، رقبا و پیام اصلی را بررسی می‌کنم.', permission: 'read' },
      { id: 'mkt-campaign', label: 'طراحی کمپین', description: 'کانال، بودجه و تقویم کمپین را می‌چینم.', permission: 'plan' },
      { id: 'mkt-asset', label: 'تولید دارایی', description: 'کپی، بنر و ایمیل کمپین را می‌سازم.', permission: 'write' },
      { id: 'mkt-report', label: 'گزارش عملکرد', description: 'نتیجه، یادگیری و قدم بعدی را می‌گویم.', permission: 'read' },
    ],
    starters: [
      'مخاطب کمپین پاییزه را تحلیل کن.',
      'یک کمپین تخفیف ۱۰ روزه بچین.',
      'سه بنر برای این کمپین بساز.',
      'گزارش عملکرد کمپین قبل را بده.',
    ],
  },
  workflow: {
    defaultId: 'wf-suggest',
    options: [
      { id: 'wf-suggest', label: 'پیشنهاد ورک‌فلو', description: 'قالب مناسب و Trigger را پیشنهاد می‌دهم.', permission: 'plan' },
      { id: 'wf-build', label: 'ساخت ورک‌فلو', description: 'نودها، شرط‌ها و Action را می‌سازم.', permission: 'write' },
      { id: 'wf-test', label: 'تست Dry Run', description: 'بدون اثر واقعی اجرا و نتیجه را بررسی می‌کنم.', permission: 'read' },
      { id: 'wf-enable', label: 'فعال‌سازی', description: 'ورک‌فلو را با تأیید روشن و پایش می‌کنم.', permission: 'write' },
    ],
    starters: [
      'برای گزارش هفتگی سئو چه ورک‌فلویی مناسب است؟',
      'سرنخ فرم تماس را به CRM وصل کن.',
      'Dry Run آخرین ورک‌فلو را اجرا کن.',
      'چرا اجرای دیشب ناموفق بود؟',
    ],
  },
  home: {
    defaultId: 'home-status',
    options: [
      { id: 'home-status', label: 'وضعیت امروز', description: 'کارهای مهم و نیازمند تأیید را نشان می‌دهم.', permission: 'read' },
      { id: 'home-plan', label: 'برنامه‌ریزی', description: 'کارها را اولویت‌بندی و زمان‌بندی می‌کنم.', permission: 'plan' },
      { id: 'home-start', label: 'شروع کار', description: 'به ابزار درست می‌رویم و کار را شروع می‌کنیم.', permission: 'read' },
    ],
    starters: [
      'امروز چه کاری مهم است؟',
      'کارهای نیازمند تأیید را نشان بده.',
      'برای این هفته یک برنامه بده.',
      'از کجا شروع کنم؟',
    ],
  },
}

const fallback: WorkspaceModes = agentModes.home

export function modesForWorkspace(workspace: WorkspaceKey): WorkspaceModes {
  return agentModes[workspace] ?? fallback
}

export function modeOptionFor(workspace: WorkspaceKey, modeId: string): AgentModeOption {
  const modes = modesForWorkspace(workspace)
  return modes.options.find((option) => option.id === modeId) ?? modes.options[0]
}

export function defaultModeFor(workspace: WorkspaceKey): AgentModeOption {
  const modes = modesForWorkspace(workspace)
  return modes.options.find((option) => option.id === modes.defaultId) ?? modes.options[0]
}
