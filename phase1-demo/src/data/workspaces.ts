import type { Icon } from 'iconsax-react'
import {
  Chart21,
  Hierarchy,
  Home2,
  MagicStar,
  PenTool,
  SearchNormal,
  ShieldTick,
  Speedometer,
  VideoPlay,
} from 'iconsax-react'

export type WorkspaceKey =
  | 'home'
  | 'branding'
  | 'web'
  | 'care'
  | 'seo'
  | 'optimize'
  | 'content'
  | 'marketing'
  | 'workflow'

export interface Workspace {
  key: WorkspaceKey
  to: string
  publicPath: string
  label: string
  short: string
  icon: Icon
  metric: string
  metricLabel: string
  status: string
  tone: 'brand' | 'info' | 'warning' | 'success'
  description: string
}

export const workspaces: Workspace[] = [
  {
    key: 'seo',
    to: '/app/seo',
    publicPath: '/seo',
    label: 'سئو سایت',
    short: 'سئو',
    icon: SearchNormal,
    metric: '۳',
    metricLabel: 'کلمه در top 10',
    status: '۱۲٬۴۸۰ کلیک',
    tone: 'brand',
    description: 'کلمات کلیدی، محتوا، رتبه و رشد ترافیک ارگانیک.',
  },
  {
    key: 'optimize',
    to: '/app/optimize',
    publicPath: '/optimization',
    label: 'بهینه سازی سایت',
    short: 'بهینه سازی',
    icon: Speedometer,
    metric: '۶۸',
    metricLabel: 'امتیاز سایت',
    status: '۱۲ مورد باز',
    tone: 'warning',
    description: 'سرعت، سلامت فنی، متا، تصاویر و بهینه‌سازی محصولات.',
  },
  {
    key: 'content',
    to: '/app/content',
    publicPath: '/content',
    label: 'تولید محتوا',
    short: 'محتوا',
    icon: VideoPlay,
    metric: '۱۲',
    metricLabel: 'دارایی در ماه',
    status: '۲ پیش‌نویس',
    tone: 'info',
    description: 'مقاله، عکس و ویدیو با پرامپت و Brand Brain.',
  },
  {
    key: 'branding',
    to: '/app/branding',
    publicPath: '/branding',
    label: 'برندینگ',
    short: 'برندینگ',
    icon: MagicStar,
    metric: '۸۲٪',
    metricLabel: 'کامل‌بودن برند',
    status: '۲ بازبینی',
    tone: 'warning',
    description: 'هویت، لوگو، لحن و Brand Kit.',
  },
  {
    key: 'web',
    to: '/app/web-design',
    publicPath: '/web-design',
    label: 'طراحی سایت',
    short: 'طراحی',
    icon: PenTool,
    metric: '۵',
    metricLabel: 'صفحه',
    status: 'Staging آماده',
    tone: 'info',
    description: 'از بریف تا انتشار، با QA و بازبینی.',
  },
  {
    key: 'care',
    to: '/app/care',
    publicPath: '/care',
    label: 'پشتیبانی سایت',
    short: 'پشتیبانی',
    icon: ShieldTick,
    metric: '۹۴',
    metricLabel: 'سلامت سایت',
    status: '۱ هشدار',
    tone: 'success',
    description: 'پایش، تشخیص و رفع امن مشکلات سایت.',
  },
  {
    key: 'marketing',
    to: '/app/marketing',
    publicPath: '/marketing',
    label: 'مارکتینگ',
    short: 'مارکتینگ',
    icon: Chart21,
    metric: '۱',
    metricLabel: 'کمپین فعال',
    status: '۲ گزارش',
    tone: 'brand',
    description: 'پژوهش بازار، کمپین و گزارش عملکرد.',
  },
  {
    key: 'workflow',
    to: '/app/workflows',
    publicPath: '/workflow',
    label: 'ساخت ورک فلو',
    short: 'ورک فلو',
    icon: Hierarchy,
    metric: '۴',
    metricLabel: 'ورک‌فلو',
    status: '۳ اجرا',
    tone: 'info',
    description: 'اتوماسیون فرایندهای تکراری با قالب آماده.',
  },
]

export const homeWorkspace: Workspace = {
  key: 'home',
  to: '/app',
  publicPath: '/',
  label: 'خانه',
  short: 'خانه',
  icon: Home2,
  metric: '۳',
  metricLabel: 'کار مهم',
  status: 'امروز',
  tone: 'brand',
  description: 'صندوق کار و نمای کلی.',
}

export function workspaceFromPath(pathname: string): Workspace {
  if (pathname.startsWith('/app/optimize')) return workspaces.find((item) => item.key === 'optimize')!
  if (pathname.startsWith('/app/seo')) return workspaces.find((item) => item.key === 'seo')!
  if (pathname.startsWith('/app/content')) return workspaces.find((item) => item.key === 'content')!
  if (pathname.startsWith('/app/branding')) return workspaces.find((item) => item.key === 'branding')!
  if (pathname.startsWith('/app/web-design')) return workspaces.find((item) => item.key === 'web')!
  if (pathname.startsWith('/app/care')) return workspaces.find((item) => item.key === 'care')!
  if (pathname.startsWith('/app/marketing')) return workspaces.find((item) => item.key === 'marketing')!
  if (pathname.startsWith('/app/workflows')) return workspaces.find((item) => item.key === 'workflow')!
  return homeWorkspace
}

export function workspaceByKey(key: string | null | undefined): Workspace {
  if (!key || key === 'home') return homeWorkspace
  return workspaces.find((item) => item.key === key) ?? homeWorkspace
}

/** Public landing/header order: exactly the same as the in-app tool rail. */
export const publicTools = workspaces

