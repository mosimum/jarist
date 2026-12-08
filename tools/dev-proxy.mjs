import http from 'node:http'
import fs from 'node:fs'
import path from 'node:path'

const ROOT = 'C:/Users/mostafa/Desktop/Jarist/phase1-demo/dist'
const BACKEND = { host: '127.0.0.1', port: 8000 }
const PORT = 8090

const types = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.webp': 'image/webp',
  '.woff2': 'font/woff2',
  '.woff': 'font/woff',
  '.mp4': 'video/mp4',
  '.webmanifest': 'application/manifest+json',
  '.ico': 'image/x-icon',
}

const proxyPrefixes = ['/api/', '/admin', '/livewire', '/storage/', '/fonts/filament', '/vendor/', '/livewire-', '/css/', '/js/']

const server = http.createServer((req, res) => {
  const url = req.url || '/'
  if (proxyPrefixes.some((p) => url.startsWith(p))) {
    const publicHost = req.headers.host || `${BACKEND.host}:${BACKEND.port}`
    const proto = publicHost.includes('loca.lt') || publicHost.includes('trycloudflare.com') || publicHost.includes('serveousercontent.com') ? 'https' : 'http'
    const upstream = http.request(
      {
        host: BACKEND.host,
        port: BACKEND.port,
        method: req.method,
        path: url,
        headers: {
          ...req.headers,
          host: publicHost,
          'x-forwarded-proto': proto,
          'x-forwarded-host': publicHost,
        },
      },
      (up) => {
        res.writeHead(up.statusCode || 502, up.headers)
        up.pipe(res)
      },
    )
    upstream.on('error', () => {
      res.writeHead(502, { 'content-type': 'text/plain' })
      res.end('bad gateway')
    })
    req.pipe(upstream)
    return
  }

  const clean = decodeURIComponent(url.split('?')[0])
  let file = path.join(ROOT, clean)
  if (!file.startsWith(path.resolve(ROOT))) {
    res.writeHead(403)
    res.end('forbidden')
    return
  }
  if (fs.existsSync(file) && fs.statSync(file).isFile()) {
    res.writeHead(200, { 'content-type': types[path.extname(file)] || 'application/octet-stream' })
    fs.createReadStream(file).pipe(res)
    return
  }
  res.writeHead(200, { 'content-type': 'text/html; charset=utf-8' })
  fs.createReadStream(path.join(ROOT, 'index.html')).pipe(res)
})

server.listen(PORT, '127.0.0.1', () => console.log(`proxy on http://127.0.0.1:${PORT}`))
