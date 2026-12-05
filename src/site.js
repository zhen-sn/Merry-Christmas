const match = location.pathname.match(/\/([A-Za-z0-9]{5})\/?$/)
export const siteSlug = match ? match[1] : ''
export const siteMode = Boolean(siteSlug)

const endpoint = path => `/${path}?slug=${encodeURIComponent(siteSlug)}`

async function parse(response) {
  const text = await response.text()
  let data = {}
  try { data = text ? JSON.parse(text) : {} } catch {}
  if (!response.ok) throw new Error(data.error || ('http-' + response.status))
  return data
}

export async function siteLoad() {
  return parse(await fetch(endpoint('api.php'), { cache: 'no-store' }))
}

export async function siteSave(patch) {
  return parse(await fetch(endpoint('api.php'), {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify(patch),
  }))
}

export async function siteUploadPhotos(files) {
  const form = new FormData()
  for (const file of files) form.append('photos[]', file, file.name)
  const data = await parse(await fetch(endpoint('upload.php') + '&type=photo', {
    method: 'POST', body: form,
  }))
  return data.photos || []
}

export async function siteDeletePhoto(id) {
  return parse(await fetch(endpoint('upload.php') + '&action=delete&pid=' + encodeURIComponent(id), {
    method: 'POST',
  }))
}

export async function siteUploadAudio(file) {
  const form = new FormData()
  form.append('file', file, file.name)
  return parse(await fetch(endpoint('upload.php') + '&type=audio', {
    method: 'POST', body: form,
  }))
}

export async function siteUnlock(token) {
  return parse(await fetch(endpoint('unlock.php'), {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify({ token }),
  }))
}
