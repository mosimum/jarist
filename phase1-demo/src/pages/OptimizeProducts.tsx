import { Link } from 'react-router-dom'
import { Package, ShoppingBag, Wrench } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Stat } from '../components/ui'
import { OptimizeNav } from '../components/OptimizeNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

interface ProductRow {
  id: string
  name: string
  url?: string | null
  score?: number
  issues?: string[]
  image_url?: string | null
}

interface ProductsPayload {
  available: boolean
  message: string
  products: ProductRow[]
}

export function OptimizeProducts() {
  const { activeProject } = useProject()
  const { showToast, refresh } = useDemo()
  const products = useApiQuery<ProductsPayload>(
    activeProject ? `/projects/${activeProject.id}/optimize/products` : null,
    [activeProject?.id],
  )

  const fix = async (product: ProductRow) => {
    if (!activeProject) return
    try {
      await api.post(`/projects/${activeProject.id}/optimize/products/${product.id}/fix`)
      showToast('پیشنهاد اصلاح محصول ساخته شد و در صف تأیید است.', 'info')
      await refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  if (!activeProject) {
    return <div className="page"><Card><CardHeader title="ابتدا پروژه را انتخاب کنید" /><Link to="/app"><Button>بازگشت</Button></Link></Card></div>
  }

  const data = products.data
  const needsFix = (data?.products ?? []).filter((product) => (product.issues ?? []).length > 0).length

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">بهینه‌سازی · محصولات</span>
          <h1>محصولات را برای جست‌وجو آماده کنید</h1>
          <p className="muted">عنوان، توضیح، متا و alt محصولات ووکامرس — خوانده‌شده از خود فروشگاه.</p>
        </div>
        <div className="page-actions">
          <Button variant="secondary" onClick={() => void products.refresh()}><Package size={16} /> به‌روزرسانی</Button>
        </div>
      </div>

      <OptimizeNav />

      <div className="stat-grid">
        <Stat label="وضعیت اتصال" value={data?.available ? 'متصل' : 'متصل نیست'} change={data?.available ? 'ووکامرس' : 'نیازمند اتصال'} tone={data?.available ? 'success' : 'danger'} hint="از تنظیمات سایت" icon={<ShoppingBag size={18} />} />
        <Stat label="محصولات" value={(data?.products?.length ?? 0).toLocaleString('fa-IR')} change="دریافت‌شده" tone="brand" hint="از فروشگاه" icon={<Package size={18} />} />
        <Stat label="نیازمند اصلاح" value={needsFix.toLocaleString('fa-IR')} change="قابل تأیید" tone={needsFix ? 'danger' : 'success'} hint="عنوان/متا/alt" icon={<Wrench size={18} />} />
      </div>

      <Card>
        <CardHeader title="محصولات" subtitle={data?.message ?? 'برای دریافت محصولات، اتصال وردپرس را فعال کنید.'} />
        <div className="table-wrap">
          <table className="data-table">
            <thead><tr><th>محصول</th><th>امتیاز</th><th>موارد</th><th /></tr></thead>
            <tbody>
              {(data?.products ?? []).map((product) => (
                <tr key={product.id}>
                  <td>
                    <strong>{product.name}</strong>
                    {product.url ? <span className="j-cell-sub" dir="ltr">{product.url}</span> : null}
                  </td>
                  <td><Badge tone={(product.score ?? 0) >= 80 ? 'success' : (product.score ?? 0) >= 50 ? 'warning' : 'danger'}>{product.score ?? '—'}</Badge></td>
                  <td>{(product.issues ?? []).join('، ') || '—'}</td>
                  <td>
                    {(product.issues ?? []).length > 0 ? (
                      <Button size="sm" variant="secondary" onClick={() => void fix(product)}><Wrench size={14} /> اصلاح</Button>
                    ) : <Badge tone="success">سالم</Badge>}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!products.loading && (data?.products ?? []).length === 0 ? (
          <p className="muted small">{data?.message ?? 'هنوز محصولی دریافت نشده است.'}</p>
        ) : null}
      </Card>
    </div>
  )
}
